<?php

namespace App\CMS\Application\Pages;

use App\Models\Page;
use App\Services\Revisions\PageRevisionSnapshot;
use App\Services\Revisions\RevisionService;
use Illuminate\Support\Facades\DB;

/** Shared final boundary for already prepared/validated editor and MCP data. */
final class PagePersistence
{
    public function create(array $data, ?int $actorId): Page
    {
        return DB::transaction(function () use ($data, $actorId): Page {
            $page = Page::create($data);
            $snapshot = app(PageRevisionSnapshot::class)->fromPage($page);
            app(RevisionService::class)->recordPageSave($page, $snapshot, $snapshot, $actorId);

            return $page;
        });
    }

    public function update(Page $page, array $data, ?int $actorId, ?int $restoredFrom = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actorId, $restoredFrom): Page {
            $locked = Page::whereKey($page->id)->lockForUpdate()->firstOrFail();
            $snapshots = app(PageRevisionSnapshot::class);
            $before = $snapshots->fromPage($locked);
            $locked->update($data);
            app(RevisionService::class)->recordPageSave($locked, $before, $snapshots->fromPage($locked->fresh()), $actorId, $restoredFrom);

            return $locked;
        }, 3);
    }

    public function fingerprint(Page $page): string
    {
        return hash('sha256', json_encode([$page->id, $page->only($page->getFillable()), $page->getRawOriginal('updated_at')], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
