<?php

namespace App\CMS\Application\Pages;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Blocks\BlockIdentityManager;
use App\Models\Revision;
use App\Models\Template;
use App\Services\ModuleService;
use App\Services\TemplateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A Template adapter over the existing draft mutation, validation and persistence boundaries. */
final class TemplateWritingService
{
    public function __construct(
        private readonly PageWritePolicy $credentials,
        private readonly PageInputValidator $validator,
        private readonly BlockMutationService $blocks,
        private readonly PagePersistence $persistence,
    ) {}

    public function execute(string $tool, array $input, McpActor $actor): array
    {
        $actor = $this->credentials->fresh($actor, $tool);
        if ($tool === 'get_template' || $tool === 'preview_template') {
            $template = $this->find($input);
            $this->authorize($template, $actor, false);

            return $tool === 'get_template'
                ? ['template_id' => $template->id, 'template' => $this->persistence->templateDocument($template),
                    'fingerprint' => $this->persistence->templateFingerprint($template),
                    'active' => app(TemplateService::class)->findTemplateFor($template->type)?->id === $template->id,
                    'revisions' => $template->revisions()->latest('revision_number')->limit(30)->get(['id', 'revision_number', 'event', 'checksum'])->toArray()]
                : ['template_id' => $template->id, 'fingerprint' => $this->persistence->templateFingerprint($template),
                    'preview_url' => route('admin.preview.templates.show', $template), 'requires_active_admin_session' => true,
                    'robots' => 'noindex, nofollow'];
        }
        $dryRun = $tool === 'validate_template' || ($input['dry_run'] ?? false);
        if ($dryRun) {
            return $this->run($tool, $input, $actor, true);
        }

        return app(PageWritingService::class)->mutate($tool, $input, $actor,
            fn (McpActor $fresh) => $this->run($tool, $input, $fresh, false),
            fn (array $result, McpActor $fresh) => $this->authorize(Template::findOrFail($result['template_id']), $fresh, true));
    }

    private function find(array $input, bool $lock = false): Template
    {
        if (! isset($input['template_id'])) {
            $template = app(TemplateService::class)->findTemplateFor($input['target'] ?? 'service_index');
            abort_unless($template, 404);

            return $template;
        }
        $query = Template::whereKey($input['template_id']);

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function authorize(Template $template, McpActor $actor, bool $write): void
    {
        // This increment intentionally supports the archive that has a complete context-free preview.
        if ($template->type !== 'service_index' || ! in_array($template->status, ['draft', 'published'], true) || ! app(ModuleService::class)->publicServicesEnabled()
            || ! $actor->has('templates:read') || $template->status !== 'published' && ! $actor->has('templates:drafts:read')) {
            throw new PageMutationException('forbidden');
        }
        $owner = $template->revisions()->oldest('revision_number')->first()?->snapshot['_mcp_draft'] ?? null;
        if ($owner !== null && $template->status === 'draft') {
            if (($owner['installation_id'] ?? null) !== config('king-mcp.installation_id')
                || ($owner['user_id'] ?? null) !== $actor->token->user_id
                || ($owner['authority'] ?? null) !== $this->credentials->authority($actor)) {
                throw new PageMutationException('forbidden');
            }
            $source = Template::find($owner['source_template_id'] ?? null);
            if (! $source || $source->type !== $template->type || $source->status !== 'published') {
                throw new PageMutationException('forbidden');
            }
            if (DB::transactionLevel() > 0) {
                $source = Template::whereKey($source->id)->lockForUpdate()->firstOrFail();
                if ($source->status !== 'published' || $source->type !== $template->type) {
                    throw new PageMutationException('forbidden');
                }
            }
            $id = (int) $source->id;
        } else {
            $id = (int) $template->id;
        }
        if (! $actor->mayRead('templates', $id) || $write && ! $actor->mayRead('template_writes', $id)) {
            throw new PageMutationException('forbidden');
        }
    }

    private function run(string $tool, array $input, McpActor $actor, bool $dryRun): array
    {
        $source = $this->find($input, ! $dryRun);
        $this->authorize($source, $actor, $tool === 'update_template');
        $fingerprint = $this->persistence->templateFingerprint($source);
        if (($tool === 'update_template' || isset($input['expected_fingerprint']))
            && ! hash_equals($fingerprint, $input['expected_fingerprint'] ?? '')) {
            throw new PageMutationException('conflict', ['current_fingerprint' => $fingerprint]);
        }
        $before = $this->persistence->templateDocument($source);
        $blocks = $source->blocks ?? [];
        $fork = $source->status !== 'draft';
        if ($fork) {
            $blocks = app(BlockIdentityManager::class)->ensureUniqueBlockIds($blocks);
        }
        $canonicalizations = [];
        $operations = $input['operations'] ?? [];
        $restoredFrom = $input['restore_revision_id'] ?? null;
        if ($restoredFrom !== null) {
            if ($fork || $operations !== []) {
                throw ValidationException::withMessages(['restore_revision_id' => 'بازگشت فقط روی همان Draft و بدون عملیات دیگر مجاز است.']);
            }
            $revision = Revision::where('revisionable_type', $source->getMorphClass())->where('revisionable_id', $source->id)->findOrFail($restoredFrom);
            $blocks = $revision->snapshot['blocks'] ?? [];
            foreach ($blocks as $index => $block) {
                $current = collect($source->blocks ?? [])->first(fn ($item) => data_get($item, 'data.block_id') === data_get($block, 'data.block_id'));
                if ($current !== $block) {
                    $this->validator->block($block, $actor, [], 'revision.blocks.'.$index, 'template', $source->type);
                }
            }
        }
        foreach ($operations as $index => $operation) {
            $blocks = $this->blocks->operation($blocks, $operation, $actor, 'operations.'.$index, $canonicalizations, 'template', $source->type);
        }
        if (count($blocks) > 100 || $tool === 'update_template' && $operations === [] && $restoredFrom === null) {
            throw ValidationException::withMessages(['operations' => 'عملیات مشخص و حداکثر ۱۰۰ بلوک لازم است.']);
        }
        if ($tool === 'validate_template') {
            foreach ($blocks as $index => $block) {
                $this->validator->block($block, $actor, [], 'blocks.'.$index, 'template', $source->type);
            }
        }
        $after = [...$before, 'blocks' => array_values($blocks), 'status' => 'draft'];
        if ($fork) {
            $after['is_default'] = false;
            $after['priority'] = 0;
        }
        $result = ['valid' => true, 'dry_run' => $dryRun, 'forked' => $fork, 'source_template_id' => $fork ? $source->id : null,
            'before' => $before, 'after' => $after, 'changes' => $this->diff($before, $after), 'canonicalizations' => $canonicalizations, 'replayed' => false];
        if ($dryRun) {
            return [...$result, 'template_id' => $source->id, 'fingerprint' => $fingerprint];
        }
        $actor = $this->credentials->fresh($actor, $tool);
        $this->authorize($source, $actor, true);
        $saved = $fork
            ? $this->persistence->createTemplateDraft($source, $blocks, (int) $actor->token->user_id, [
                'source_template_id' => $source->id, 'source_fingerprint' => $fingerprint,
                'installation_id' => config('king-mcp.installation_id'), 'user_id' => $actor->token->user_id,
                'authority' => $this->credentials->authority($actor)])
            : $this->persistence->updateTemplate($source, ['blocks' => $blocks], (int) $actor->token->user_id, $restoredFrom);
        $after = $this->persistence->templateDocument($saved->fresh());

        return [...$result, 'after' => $after, 'changes' => $this->diff($before, $after), 'template_id' => $saved->id,
            'fingerprint' => $this->persistence->templateFingerprint($saved->fresh()),
            'revision_id' => $saved->revisions()->latest('revision_number')->value('id'),
            'preview_url' => route('admin.preview.templates.show', $saved)];
    }

    private function diff(array $before, array $after): array
    {
        return app(PageWritingService::class)->diff($before, $after);
    }
}
