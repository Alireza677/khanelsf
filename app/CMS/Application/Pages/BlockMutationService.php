<?php

namespace App\CMS\Application\Pages;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Blocks\BlockEditorHydrator;
use App\CMS\Blocks\BlockIdentityManager;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/** Shared stable-ID operations for Page and Template drafts. */
final class BlockMutationService
{
    public function __construct(private readonly PageInputValidator $validator) {}

    public function newBlock(array $block, McpActor $actor, string $path, string $context = 'page', ?string $target = null): array
    {
        $this->validator->keys($block, ['type', 'data'], $path);
        if (! is_array($block['data'] ?? null) || filled($block['data']['block_id'] ?? null)) {
            throw ValidationException::withMessages([$path.'.data' => 'داده بلوک لازم است؛ شناسه جدید را سرور تولید می‌کند.']);
        }
        $input = Arr::except($block['data'], ['block_id']);
        $block = app(BlockIdentityManager::class)->regenerateBlockId($block);
        $prepared = $this->validator->block($block, $actor, $input, $path, $context, $target);
        foreach (Arr::dot($input) as $key => $value) {
            if ($value !== null && $value !== '' && $value !== [] && ! Arr::has($prepared, $key)) {
                throw ValidationException::withMessages([$path.'.data.'.$key => 'این مقدار در حالت انتخاب‌شده ذخیره نمی‌شود؛ حالت یا ورودی را اصلاح کنید.']);
            }
        }

        return ['type' => $block['type'], 'data' => $prepared];
    }

    public function operation(array $blocks, array $operation, McpActor $actor, string $path, array &$canonicalizations, string $context = 'page', ?string $target = null): array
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
            $new = $this->newBlock($operation['block'], $actor, $path.'.block', $context, $target);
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
        $prepared = $this->validator->block($candidate, $actor, $patch, $path, $context, $target);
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
}
