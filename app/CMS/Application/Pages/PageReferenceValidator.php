<?php

namespace App\CMS\Application\Pages;

use App\CMS\Actions\Data\ActionDestination;
use App\CMS\Actions\Filament\ActionPickerService;
use App\CMS\Application\DTOs\McpActor;
use App\CMS\Application\Queries\PageBuilderDiscovery;
use App\Models\Media;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PageReferenceValidator
{
    public function media(int $id, McpActor $actor, string $path, string $kind = 'image'): array
    {
        try {
            if (! $actor->has('media:read')) {
                throw new \RuntimeException;
            }
            if (DB::transactionLevel() > 0) {
                Media::whereKey($id)->lockForUpdate()->firstOrFail();
            }
            $media = app(PageBuilderDiscovery::class)->execute('get_media', ['media_id' => $id], $actor);
            if (! str_starts_with($media['mime_type'], $kind.'/')) {
                throw new \RuntimeException;
            }

            return $media;
        } catch (\Throwable) {
            throw ValidationException::withMessages([$path => 'رسانه موجود، عمومی و مجاز با نوع مناسب انتخاب کنید.']);
        }
    }

    public function url(string $url, McpActor $actor, string $path, string $kind = 'image', mixed $pairedId = null): void
    {
        if ($pairedId !== null) {
            $media = $this->media((int) $pairedId, $actor, $path, $kind);
            if ($media['url'] !== $url) {
                throw ValidationException::withMessages([$path => 'URL و شناسه رسانه باید به همان فایل مجاز اشاره کنند.']);
            }

            return;
        }
        $file = rawurldecode(basename((string) parse_url($url, PHP_URL_PATH)));
        $query = Media::where('collection_name', 'media_library')->whereIn('disk', config('king-mcp.public_media_disks'))->where('file_name', $file);
        if (($ids = $actor->recordIds('media')) !== null) {
            $query->whereIn('id', $ids);
        }
        foreach ($query->limit(51)->get() as $candidate) {
            if ($candidate->getUrl() === $url) {
                $this->media((int) $candidate->id, $actor, $path, $kind);

                return;
            }
        }
        throw ValidationException::withMessages([$path => 'URL را از search_media/get_media انتخاب کنید؛ URL دلخواه یا رسانه خصوصی پذیرفته نیست.']);
    }

    public function action(array $value, array $field, McpActor $actor, string $path): void
    {
        if (! $actor->has('actions:read')) {
            throw ValidationException::withMessages([$path => 'مجوز خواندن مقصدها لازم است.']);
        }
        $destination = ActionDestination::fromArray($value);
        if (isset($value['schema_version']) && $value['schema_version'] !== ActionDestination::SCHEMA_VERSION) {
            throw ValidationException::withMessages([$path.'.schema_version' => 'نسخه مقصد پشتیبانی نمی‌شود.']);
        }
        if (($value['open_in_new_tab'] ?? false) === true && (! $destination->coreType()?->allowsNewTab() || ($field['allow_new_tab'] ?? true) === false)
            || filled($value['display'] ?? null) && $destination->type !== 'form'
            || filled($value['reference_id'] ?? null) && ! $destination->coreType()?->usesReference()
            || filled($value['value'] ?? null) && ! $destination->coreType()?->usesValue()) {
            throw ValidationException::withMessages([$path => 'فیلدهای مقصد با نوع انتخاب‌شده سازگار نیستند؛ مقادیر نامعتبر خودکار حذف نمی‌شوند.']);
        }
        if ($destination->coreType()?->usesReference() && (! $actor->mayRead((string) $destination->type, (int) $destination->referenceId)
            || $destination->type === 'page' && ! $actor->mayRead('pages', (int) $destination->referenceId))) {
            throw ValidationException::withMessages([$path => 'مقصد در محدوده مجاز اعتبارنامه نیست.']);
        }
        if ($message = app(ActionPickerService::class)->validationMessage($value, $field['required'] === true, $field['allowed_values'] ?? [])) {
            throw ValidationException::withMessages([$path => $message]);
        }
    }
}
