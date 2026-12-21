<?php

namespace App\CMS\InternalLinks\Sources;

use App\CMS\InternalLinks\Contracts\BrowsesInternalLinkTargets;
use App\CMS\InternalLinks\Contracts\InternalLinkSearchSource;
use App\CMS\InternalLinks\Contracts\ResolvesInternalLinkReference;
use App\CMS\InternalLinks\Data\InternalLinkSearchResult;
use App\CMS\InternalLinks\Support\InternalLinkSourceSupport;
use App\Models\Post;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

final class PostInternalLinkSource implements BrowsesInternalLinkTargets, InternalLinkSearchSource, ResolvesInternalLinkReference
{
    use InternalLinkSourceSupport;

    public function key(): string
    {
        return 'post';
    }

    public function label(): string
    {
        return 'مقاله';
    }

    public function isAvailable(): bool
    {
        return Route::has('blog.show');
    }

    public function browse(string $query, int $page = 1, int $perPage = 20, array $filters = []): LengthAwarePaginator
    {
        return $this->paginateTargets(Post::query()->published(), 'title', $query, $page, $perPage)
            ->through(fn (Post $post) => $this->browserRow($post, $post->title, route('blog.show', $post->slug)));
    }

    public function search(string $query, int $limit): array
    {
        if (! $this->isAvailable() || $limit < 1) {
            return [];
        }

        return $this->browse($query, 1, $limit)->getCollection()
            ->map(fn ($row) => $this->find($row['reference_id']))->filter()->values()->all();
    }

    public function find(int $referenceId): ?InternalLinkSearchResult
    {
        if (! $this->isAvailable()) {
            return null;
        }
        $post = Post::query()->published()->find($referenceId);

        return $post ? $this->result($this->key(), $post, $post->title, route('blog.show', $post->slug)) : null;
    }
}
