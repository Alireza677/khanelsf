<?php

namespace App\CMS\Application\Posts;

use App\CMS\Application\Pages\PageMutationException;
use App\Models\Media;
use App\Models\Post;
use App\Services\Revisions\PostRevisionSnapshot;
use App\Services\Revisions\RevisionService;
use App\Support\RichText;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Shared final boundary for the Filament editor and authorized MCP draft writing. */
final class PostPersistence
{
    public function __construct(private readonly PostRevisionSnapshot $snapshots) {}

    public function fingerprint(Post $post): string
    {
        return $this->snapshots->checksum(['id' => $post->id, 'document' => $this->snapshots->fromPost($post), 'updated_at' => $post->getRawOriginal('updated_at')]);
    }

    public function save(?Post $post, array $data, int $actorId, ?string $expected = null, ?int $restoredFrom = null): Post
    {
        return DB::transaction(function () use ($post, $data, $actorId, $expected, $restoredFrom): Post {
            $locked = $post ? Post::whereKey($post->id)->lockForUpdate()->firstOrFail() : null;
            if ($locked && $expected !== null && ! hash_equals($this->fingerprint($locked), $expected)) {
                throw new PageMutationException('conflict');
            }
            $before = $locked ? $this->snapshots->fromPost($locked) : null;
            $fields = Arr::except($data, ['featured_media_id']);
            if (array_key_exists('content', $fields)) {
                $fields['content'] = RichText::sanitizeArticle((string) $fields['content']);
            }
            if ($locked) {
                $locked->update($fields);
            } else {
                $locked = Post::create($fields);
            }
            if (array_key_exists('featured_media_id', $data) && $data['featured_media_id'] !== '__keep_existing__') {
                $this->featured($locked, $data['featured_media_id']);
            }
            $locked = $locked->fresh();
            $after = $this->snapshots->fromPost($locked);
            app(RevisionService::class)->recordPostSave($locked, $before ?? $after, $after, $actorId, $restoredFrom);

            return $locked;
        }, 3);
    }

    private function featured(Post $post, int|string|null $id): void
    {
        $media = filled($id) ? Media::findOrFail($id) : null;
        if ($media && (! str_starts_with((string) $media->mime_type, 'image/')
            || ! $media->isReusableImage() && ! ($media->model_type === $post->getMorphClass() && (int) $media->model_id === (int) $post->id && in_array($media->collection_name, ['featured_image', 'retired_featured_image'], true)))) {
            throw new PageMutationException('invalid_media');
        }
        // Retain legacy files for history and transactional rollback; never delete files on save.
        $post->media()->where('collection_name', 'featured_image')->update(['collection_name' => 'retired_featured_image']);
        $post->mediaUsages()->where('collection_name', 'featured_image')->delete();
        if ($media?->collection_name === 'media_library') {
            $post->mediaUsages()->create(['media_id' => $media->id, 'collection_name' => 'featured_image', 'order_column' => 0]);
        } elseif ($media) {
            $media->update(['collection_name' => 'featured_image']);
        }
    }
}
