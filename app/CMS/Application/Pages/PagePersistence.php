<?php

namespace App\CMS\Application\Pages;

use App\Models\Page;
use App\Models\Template;
use App\Services\Revisions\PageRevisionSnapshot;
use App\Services\Revisions\RevisionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

    public function templateDocument(Template $template): array
    {
        return $template->only($template->getFillable());
    }

    public function templateFingerprint(Template $template): string
    {
        return hash('sha256', json_encode([$template->id, $this->templateDocument($template), $template->getRawOriginal('updated_at')], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function createTemplateDraft(Template $source, array $blocks, int $actorId, array $owner): Template
    {
        return DB::transaction(function () use ($source, $blocks, $actorId, $owner): Template {
            $draft = Template::create([
                ...$this->templateDocument($source), 'status' => 'draft', 'is_default' => false, 'priority' => 0,
                'slug' => Str::limit($source->slug, 210, '').'-ai-'.strtolower((string) Str::ulid()), 'blocks' => $blocks,
            ]);
            $snapshot = $this->templateDocument($draft);
            app(RevisionService::class)->recordTemplateSave($draft, $snapshot, $snapshot, $actorId, draftOwner: $owner);

            return $draft;
        });
    }

    public function updateTemplate(Template $template, array $data, ?int $actorId, ?int $restoredFrom = null): Template
    {
        return DB::transaction(function () use ($template, $data, $actorId, $restoredFrom): Template {
            $locked = Template::whereKey($template->id)->lockForUpdate()->firstOrFail();
            $before = $this->templateDocument($locked);
            $locked->update($data);
            app(RevisionService::class)->recordTemplateSave($locked, $before, $this->templateDocument($locked->fresh()), $actorId, $restoredFrom);

            return $locked;
        }, 3);
    }
}
