<?php

namespace App\Services\Revisions;

use App\Models\Page;
use App\Models\Post;
use App\Models\Revision;
use App\Models\Template;
use Illuminate\Database\Eloquent\Collection;

final class RevisionService
{
    public function __construct(private readonly PageRevisionSnapshot $snapshots) {}

    public function recordPageSave(
        Page $page,
        array $before,
        array $after,
        ?int $actorId,
        ?int $restoredFromRevisionId = null,
    ): ?Revision {
        $before = $this->snapshots->fromEditorData($before);
        $after = $this->snapshots->fromEditorData($after);

        $latest = $page->revisions()->latest('revision_number')->first();

        if (! $latest) {
            $latest = $this->create(
                $page,
                $before,
                $actorId,
                'baseline',
            );
        }

        $afterChecksum = $this->snapshots->checksum($after);

        if (hash_equals($latest->checksum, $afterChecksum)) {
            return null;
        }

        return $this->create(
            $page,
            $after,
            $actorId,
            $restoredFromRevisionId ? 'restore' : 'save',
            $restoredFromRevisionId,
        );
    }

    public function latestForPage(Page $page, int $limit = 30): Collection
    {
        return $page->revisions()
            ->with(['creator:id,name', 'restoredFrom:id,revision_number'])
            ->select([
                'id', 'revisionable_type', 'revisionable_id', 'revision_number',
                'created_by', 'checksum', 'event', 'restored_from_revision_id', 'created_at',
            ])
            ->latest('revision_number')
            ->limit($limit)
            ->get();
    }

    public function recordTemplateSave(Template $template, array $before, array $after, ?int $actorId, ?int $restoredFromRevisionId = null, ?array $draftOwner = null): ?Revision
    {
        $latest = $template->revisions()->latest('revision_number')->first();
        if (! $latest) {
            // Ownership is server-generated, append-only metadata on the baseline revision.
            $baseline = $draftOwner === null ? $before : [...$before, '_mcp_draft' => $draftOwner];
            $latest = $this->create($template, $baseline, $actorId, 'baseline');
        }
        if (hash_equals($this->templateChecksum($after), $this->templateChecksum(array_diff_key($latest->snapshot, ['_mcp_draft' => true])))) {
            return null;
        }

        return $this->create($template, $after, $actorId, $restoredFromRevisionId ? 'restore' : 'save', $restoredFromRevisionId);
    }

    private function templateChecksum(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function recordPostSave(Post $post, array $before, array $after, ?int $actorId, ?int $restoredFromRevisionId = null): ?Revision
    {
        $latest = $post->revisions()->latest('revision_number')->first();
        if (! $latest) {
            $latest = $this->create($post, $before, $actorId, 'baseline');
        }
        if (hash_equals($latest->checksum, app(PostRevisionSnapshot::class)->checksum($after))) {
            return null;
        }

        return $this->create($post, $after, $actorId, $restoredFromRevisionId ? 'restore' : 'save', $restoredFromRevisionId);
    }

    private function create(
        Page|Template|Post $page,
        array $snapshot,
        ?int $actorId,
        string $event,
        ?int $restoredFromRevisionId = null,
    ): Revision {
        $number = ((int) $page->revisions()->max('revision_number')) + 1;

        return $page->revisions()->create([
            'revision_number' => $number,
            'created_by' => $actorId,
            'snapshot' => $snapshot,
            'checksum' => $page instanceof Post ? app(PostRevisionSnapshot::class)->checksum($snapshot) : ($page instanceof Template ? $this->templateChecksum($snapshot) : $this->snapshots->checksum($snapshot)),
            'event' => $event,
            'restored_from_revision_id' => $restoredFromRevisionId,
        ]);
    }
}
