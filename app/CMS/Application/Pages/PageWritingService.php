<?php

namespace App\CMS\Application\Pages;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Blocks\BlockIdentityManager;
use App\Mcp\Security\McpReadOnlyGuard;
use App\Mcp\Security\McpSecurityAudit;
use App\Mcp\Security\McpTokenService;
use App\Models\Page;
use App\Models\Revision;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PageWritingService
{
    public function __construct(private readonly PageInputValidator $validator, private readonly PageWritePolicy $policy, private readonly PagePersistence $persistence, private readonly BlockMutationService $blocks) {}

    public function execute(string $tool, array $input, McpActor $actor): array
    {
        $actor = $this->policy->fresh($actor, $tool);
        if ($tool === 'list_page_references') {
            return app(PageSpecialReferences::class)->list($input, $actor);
        }
        if ($tool === 'preview_page') {
            $page = Page::findOrFail($input['page_id']);
            $this->policy->page($page, $actor, false);

            return ['page_id' => $page->id, 'fingerprint' => $this->persistence->fingerprint($page),
                'preview_url' => route('admin.preview.pages.show', $page), 'requires_active_admin_session' => true, 'robots' => 'noindex, nofollow'];
        }
        $request = $this->request($tool, $input);
        $dryRun = $tool === 'validate_page' || ($input['dry_run'] ?? false);
        if ($dryRun) {
            return $this->run($request, $actor, true);
        }

        return $this->mutate($tool, $input, $actor,
            fn (McpActor $fresh) => $this->run($request, $fresh, false),
            fn (array $result, McpActor $fresh) => $this->policy->page(Page::findOrFail($result['page_id']), $fresh, true));
    }

    /** Internal shared transaction boundary. Callers must supply their record-specific replay check. */
    public function mutate(string $tool, array $input, McpActor $actor, callable $run, callable $authorizeReplay): array
    {
        return app(McpTokenService::class)->manage(fn () => app(McpReadOnlyGuard::class)->pageMutation(fn () => DB::transaction(function () use ($tool, $input, $actor, $run, $authorizeReplay): array {
            $actor = $this->policy->fresh($actor, $tool);
            if (! isset($input['idempotency_key']) || ! preg_match('/\A[A-Za-z0-9._:-]{8,128}\z/D', $input['idempotency_key'])) {
                throw ValidationException::withMessages(['idempotency_key' => 'کلید یکتای ۸ تا ۱۲۸ کاراکتری لازم است.']);
            }
            $key = hash('sha256', config('king-mcp.installation_id').':'.$this->policy->authority($actor).':'.$input['idempotency_key']);
            $hash = hash('sha256', json_encode([$tool, Arr::except($input, ['idempotency_key', 'dry_run'])], JSON_THROW_ON_ERROR));
            DB::table('king_mcp_page_operations')->insertOrIgnore(['id' => $key, 'request_hash' => $hash, 'created_at' => now()]);
            $receipt = DB::table('king_mcp_page_operations')->where('id', $key)->lockForUpdate()->first();
            if (! hash_equals($receipt->request_hash, $hash)) {
                throw new PageMutationException('idempotency_conflict');
            }
            if ($receipt->result !== null) {
                $result = json_decode($receipt->result, true, flags: JSON_THROW_ON_ERROR);
                $authorizeReplay($result, $actor);

                return [...$result, 'replayed' => true];
            }
            $result = $run($actor);
            if (strlen(json_encode($result, JSON_THROW_ON_ERROR)) > config('king-mcp.max_output_bytes') - 2048) {
                throw new PageMutationException('response_too_large');
            }
            app(McpSecurityAudit::class)->record(str_contains($tool, 'post') ? 'post_write_attempt' : (str_contains($tool, 'template') ? 'template_write_attempt' : 'page_write_attempt'), (int) $actor->token->user_id, (int) $actor->token->id);
            DB::table('king_mcp_page_operations')->where('id', $key)->update(['result' => json_encode($result, JSON_THROW_ON_ERROR)]);

            return $result;
        }, 3)));
    }

    private function request(string $tool, array $input): array
    {
        $request = $input;
        $request['create'] = $tool === 'create_page' || $tool === 'validate_page' && ! isset($input['page_id']);
        $request['validate_all'] = $tool === 'validate_page';
        $request['tool'] = $tool;
        $request['operations'] = match ($tool) {
            'add_block' => [['op' => 'add', ...Arr::only($input, ['block', 'after_block_id'])]],
            'update_block' => [['op' => 'update', ...Arr::only($input, ['block_id', 'data', 'upgrade_legacy'])]],
            'remove_block' => [['op' => 'remove', 'block_id' => $input['block_id']]],
            'reorder_blocks' => [['op' => 'reorder', 'block_ids' => $input['block_ids']]],
            default => $input['operations'] ?? [],
        };

        return $request;
    }

    private function run(array $input, McpActor $actor, bool $dryRun): array
    {
        $create = $input['create'];
        $source = null;
        if (! $create) {
            $query = Page::whereKey($input['page_id']);
            $source = ($dryRun ? $query : $query->lockForUpdate())->firstOrFail();
            $this->policy->page($source, $actor, $input['tool'] !== 'validate_page');
            $fingerprint = $this->persistence->fingerprint($source);
            if ((! $dryRun || isset($input['expected_fingerprint'])) && (! isset($input['expected_fingerprint']) || ! hash_equals($fingerprint, $input['expected_fingerprint']))) {
                throw new PageMutationException('conflict', ['current_fingerprint' => $fingerprint]);
            }
        }
        $fork = $source !== null && $source->status !== 'draft';
        $before = $source ? $this->document($source) : null;
        $fields = $source ? Arr::only($source->toArray(), PageInputValidator::FIELDS) : ['template' => 'default', 'robots_index' => true, 'robots_follow' => true];
        if ($fork) {
            // This slug is an explicit system change on a distinct draft, never the public page's slug.
            $fields['slug'] = Str::limit($source->slug, 210, '').'-ai-'.strtolower((string) Str::ulid());
        }
        $patch = $input['fields'] ?? [];
        $this->validator->keys($patch, PageInputValidator::FIELDS, 'fields');
        $fields = array_replace($fields, $patch);
        $blocks = $source?->blocks ?? [];
        if ($create) {
            $blocks = [];
            foreach ($input['blocks'] ?? [] as $index => $block) {
                $blocks[] = $this->blocks->newBlock($block, $actor, 'blocks.'.$index);
            }
        } elseif (isset($input['blocks'])) {
            // A whole-document candidate is computation only; real mutations address stable IDs.
            if (! $dryRun) {
                throw ValidationException::withMessages(['blocks' => 'برای تغییر صفحه موجود از عملیات مبتنی بر block_id استفاده کنید.']);
            }
            $blocks = [];
            foreach ($input['blocks'] as $index => $block) {
                $blocks[] = $this->blocks->newBlock($block, $actor, 'blocks.'.$index);
            }
        }
        if ($fork) {
            $blocks = app(BlockIdentityManager::class)->ensureUniqueBlockIds($blocks);
        }
        $restoredFrom = null;
        if (isset($input['restore_revision_id'])) {
            if (! $source || $fork || $patch !== [] || $input['operations'] !== []) {
                throw ValidationException::withMessages(['restore_revision_id' => 'بازگشت رونوشت فقط روی همان Draft و بدون عملیات دیگر انجام می‌شود.']);
            }
            $revision = Revision::where('revisionable_type', $source->getMorphClass())->where('revisionable_id', $source->id)->findOrFail($input['restore_revision_id']);
            $fields = Arr::only($revision->snapshot, PageInputValidator::FIELDS);
            $blocks = $revision->snapshot['blocks'] ?? [];
            foreach ($blocks as $index => $block) {
                $current = collect($source->blocks ?? [])->first(fn ($item) => is_array($item) && data_get($item, 'data.block_id') === data_get($block, 'data.block_id'));
                if ($current !== $block) {
                    $this->validator->block($block, $actor, [], 'revision.blocks.'.$index);
                }
            }
            $restoredFrom = (int) $revision->id;
        }
        $canonicalizations = [];
        foreach ($input['operations'] as $index => $operation) {
            if (! is_array($operation)) {
                throw ValidationException::withMessages(['operations.'.$index => 'عملیات باید object باشد.']);
            }
            $blocks = $this->blocks->operation($blocks, $operation, $actor, 'operations.'.$index, $canonicalizations);
        }
        if (count($blocks) > 100) {
            throw ValidationException::withMessages(['blocks' => 'حداکثر ۱۰۰ بلوک در این مرحله قابل ذخیره است.']);
        }
        $this->validator->page($fields, $create ? null : ($fork ? $source->replicate() : $source), $actor,
            $create || $restoredFrom ? array_keys($fields) : array_keys($patch));
        if ($dryRun && ($input['validate_all'] ?? false)) {
            foreach ($blocks as $index => $block) {
                $this->validator->block($block, $actor, [], 'blocks.'.$index);
            }
        }
        $after = [...$fields, 'blocks' => array_values($blocks), 'status' => 'draft', 'published_at' => $create || $fork ? null : $source->published_at?->toISOString()];
        $result = ['valid' => true, 'dry_run' => $dryRun, 'created' => $create, 'forked' => $fork, 'source_page_id' => $fork ? $source->id : null,
            'before' => $before, 'after' => $after, 'changes' => $this->diff($before ?? [], $after), 'canonicalizations' => $canonicalizations,
            'replayed' => false];
        if ($dryRun) {
            return [...$result, 'page_id' => $source?->id, 'fingerprint' => $source ? $this->persistence->fingerprint($source) : null];
        }
        $this->policy->fresh($actor, $input['tool']);
        if ($create || $fork) {
            $page = $this->persistence->create($after, (int) $actor->token->user_id);
            DB::table('king_mcp_page_drafts')->insert(['page_id' => $page->id, 'source_page_id' => $fork ? $source->id : null,
                'source_fingerprint' => $fork ? $this->persistence->fingerprint($source) : null,
                'installation_id' => config('king-mcp.installation_id'), 'user_id' => $actor->token->user_id, 'authority' => $this->policy->authority($actor), 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $page = $this->persistence->update($source, $after, (int) $actor->token->user_id, $restoredFrom);
        }

        return [...$result, 'page_id' => (int) $page->id, 'fingerprint' => $this->persistence->fingerprint($page->fresh()),
            'revision_id' => $page->revisions()->latest('revision_number')->value('id'), 'preview_url' => route('admin.preview.pages.show', $page)];
    }

    private function document(Page $page): array
    {
        return [...Arr::only($page->toArray(), PageInputValidator::FIELDS), 'blocks' => $page->blocks ?? [], 'status' => $page->status, 'published_at' => $page->published_at?->toISOString()];
    }

    public function diff(array $before, array $after): array
    {
        $left = Arr::dot($before);
        $right = Arr::dot($after);
        $changes = [];
        foreach (array_unique([...array_keys($left), ...array_keys($right)]) as $path) {
            if (($left[$path] ?? null) !== ($right[$path] ?? null) || array_key_exists($path, $left) !== array_key_exists($path, $right)) {
                $changes[] = ['path' => $path, 'before' => $left[$path] ?? null, 'after' => $right[$path] ?? null];
            }
        }

        return $changes;
    }
}
