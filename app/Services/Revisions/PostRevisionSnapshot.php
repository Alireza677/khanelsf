<?php

namespace App\Services\Revisions;

use App\Models\Post;

final class PostRevisionSnapshot
{
    public const FIELDS = ['title', 'slug', 'excerpt', 'content', 'category_id', 'seo_title', 'seo_description', 'seo_image', 'seo_keywords', 'robots_index', 'robots_follow'];

    public function fromPost(Post $post): array
    {
        return [...$post->only(self::FIELDS), 'featured_media_id' => $post->featuredImage()?->id,
            'status' => $post->status, 'published_at' => $post->published_at?->toISOString()];
    }

    public function checksum(array $snapshot): string
    {
        ksort($snapshot);

        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
