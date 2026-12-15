<?php

namespace App\CMS\Application\Pages;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Blocks\BlockEditorHydrator;
use App\CMS\Blocks\BlockIdentityManager;
use App\CMS\Capabilities\BlockCapabilityCatalog;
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
    public function __construct(private readonly PageInputValidator $validator, private readonly PageWritePolicy $policy, private readonly PagePersistence $persistence) {}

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

        return app(McpTokenService::class)->manage(fn () => app(McpReadOnlyGuard::class)->pageMutation(fn () => DB::transaction(function () use ($tool, $request, $input, $actor): array {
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
                $this->policy->page(Page::findOrFail($result['page_id']), $actor, true);

                return [...$result, 'replayed' => true];
            }
            $result = $this->run($request, $actor, false);
            if (strlen(json_encode($result, JSON_THROW_ON_ERROR)) > config('king-mcp.max_output_bytes') - 2048) {
                throw new PageMutationException('response_too_large');
            }
            app(McpSecurityAudit::class)->record('page_write_attempt', (int) $actor->token->user_id, (int) $actor->token->id);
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
                $blocks[] = $this->newBlock($block, $actor, 'blocks.'.$index);
            }
        } elseif (isset($input['blocks'])) {
            // A whole-document candidate is computation only; real mutations address stable IDs.
            if (! $dryRun) {
                throw ValidationException::withMessages(['blocks' => 'برای تغییر صفحه موجود از عملیات مبتنی بر block_id استفاده کنید.']);
            }
            $blocks = [];
            foreach ($input['blocks'] as $index => $block) {
                $blocks[] = $this->newBlock($block, $actor, 'blocks.'.$index);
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
            $blocks = $this->operation($blocks, $operation, $actor, 'operations.'.$index, $canonicalizations);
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

    private function newBlock(array $block, McpActor $actor, string $path): array
    {
        $this->validator->keys($block, ['type', 'data'], $path);
        if (! is_array($block['data'] ?? null) || filled($block['data']['block_id'] ?? null)) {
            throw ValidationException::withMessages([$path.'.data' => 'داده بلوک لازم است؛ شناسه جدید را سرور تولید می‌کند.']);
        }
        $input = Arr::except($block['data'], ['block_id']);
        $block = app(BlockIdentityManager::class)->regenerateBlockId($block);
        $prepared = $this->validator->block($block, $actor, $input, $path);
        foreach (Arr::dot($input) as $key => $value) {
            if ($value !== null && $value !== '' && $value !== [] && ! Arr::has($prepared, $key)) {
                throw ValidationException::withMessages([$path.'.data.'.$key => 'این مقدار در حالت انتخاب‌شده ذخیره نمی‌شود؛ حالت یا ورودی را اصلاح کنید.']);
            }
        }

        return ['type' => $block['type'], 'data' => $prepared];
    }

    private function operation(array $blocks, array $operation, McpActor $actor, string $path, array &$canonicalizations): array
    {
        $op = $operation['op'] ?? null;
        $keys = match ($op) {
            'add' => ['op', 'block', 'after_block_id'], 'update' => ['op', 'block_id', 'data', 'upgrade_legacy'],
            'remove' => ['op', 'block_id'], 'reorder' => ['op', 'block_ids'], 'assign_block_ids' => ['op'],
            default => throw ValidationException::withMessages([$path.'.op' => 'عملیات پشتیبانی نمی‌شود.']),
        };
        $this->validator->keys($operation, $keys, $path);
        if ($op === 'assign_block_ids') {
            return app(BlockIdentityManager::class)->ensureUniqueBlockIds($blocks);
        }
        if ($op === 'add') {
            if (! is_array($operation['block'] ?? null)) {
                throw ValidationException::withMessages([$path.'.block' => 'بلوک لازم است.']);
            }
            $new = $this->newBlock($operation['block'], $actor, $path.'.block');
            $index = array_key_exists('after_block_id', $operation) ? ($operation['after_block_id'] === null ? 0 : $this->index($blocks, $operation['after_block_id'], $path) + 1) : count($blocks);
            array_splice($blocks, $index, 0, [$new]);

            return $blocks;
        }
        if ($op === 'reorder') {
            $ids = array_map(fn ($block) => data_get($block, 'data.block_id'), $blocks);
            $requested = $operation['block_ids'] ?? null;
            if (! is_array($requested) || ! array_is_list($requested) || count(array_filter($ids, 'is_string')) !== count($ids)
                || count(array_unique($ids)) !== count($ids) || count($requested) !== count($ids) || array_diff($requested, $ids) || count(array_unique($requested)) !== count($ids)) {
                throw ValidationException::withMessages([$path.'.block_ids' => 'ترتیب باید همه شناسه‌های پایدار را دقیقاً یک‌بار داشته باشد؛ ابتدا در صورت نیاز assign_block_ids را اجرا کنید.']);
            }

            return array_map(fn ($id) => $blocks[array_search($id, $ids, true)], $requested);
        }
        $index = $this->index($blocks, $operation['block_id'] ?? null, $path);
        if ($op === 'remove') {
            array_splice($blocks, $index, 1);

            return $blocks;
        }
        $patch = $operation['data'] ?? null;
        if (! is_array($patch) || isset($patch['block_id']) || array_key_exists('block_id', $patch)) {
            throw ValidationException::withMessages([$path.'.data' => 'patch معتبر بدون تغییر block_id لازم است.']);
        }
        $block = $blocks[$index];
        $metadata = app(BlockCapabilityCatalog::class)->all()[$block['type']] ?? null;
        if (! $metadata) {
            throw ValidationException::withMessages([$path.'.block_id' => 'ویرایش نوع ناشناخته مجاز نیست؛ داده آن حفظ می‌شود.']);
        }
        $legacy = $metadata['version'] !== null && (data_get($block, 'data.schema_version') !== $metadata['version']);
        if ($legacy && ($operation['upgrade_legacy'] ?? false) !== true) {
            throw ValidationException::withMessages([$path.'.upgrade_legacy' => 'تبدیل همین بلوک Legacy باید صریح باشد؛ ابتدا dry_run با upgrade_legacy=true بررسی شود.']);
        }
        $base = $legacy ? app(BlockEditorHydrator::class)->hydrateV2([$block])[0]['data'] : $block['data'];
        $candidate = ['type' => $block['type'], 'data' => PageInputValidator::merge($base, $patch)];
        $prepared = $this->validator->block($candidate, $actor, $patch, $path);
        if ($legacy) {
            $blocks[$index]['data'] = PageInputValidator::merge($block['data'], $prepared);
        } else {
            $storedPatch = [];
            foreach (Arr::dot($patch) as $key => $value) {
                if (! Arr::has($prepared, $key) && $value !== null && $value !== '' && $value !== []) {
                    throw ValidationException::withMessages([$path.'.data.'.$key => 'مقدار در حالت فعلی حفظ نمی‌شود؛ ورودی را اصلاح کنید.']);
                }
            }
            foreach ($this->patchPaths($patch) as $key) {
                data_set($storedPatch, $key, data_get($prepared, $key));
            }
            $blocks[$index]['data'] = PageInputValidator::merge($block['data'], $storedPatch);
        }
        $canonicalizations[] = ['block_id' => $base['block_id'], 'legacy_upgrade' => $legacy, 'requested' => $patch, 'stored' => $blocks[$index]['data']];

        return $blocks;
    }

    private function patchPaths(array $patch, string $prefix = ''): array
    {
        $paths = [];
        foreach ($patch as $key => $value) {
            $paths = [...$paths, ...(is_array($value) && ! array_is_list($value) ? $this->patchPaths($value, $prefix.$key.'.') : [$prefix.$key])];
        }

        return $paths;
    }

    private function index(array $blocks, mixed $id, string $path): int
    {
        $matches = array_keys(array_filter($blocks, fn ($block) => is_string($id) && data_get($block, 'data.block_id') === $id));
        if (count($matches) !== 1) {
            throw ValidationException::withMessages([$path.'.block_id' => 'شناسه پایدار یکتا یافت نشد؛ index آرایه پذیرفته نیست.']);
        }

        return $matches[0];
    }

    private function document(Page $page): array
    {
        return [...Arr::only($page->toArray(), PageInputValidator::FIELDS), 'blocks' => $page->blocks ?? [], 'status' => $page->status, 'published_at' => $page->published_at?->toISOString()];
    }

    private function diff(array $before, array $after): array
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
