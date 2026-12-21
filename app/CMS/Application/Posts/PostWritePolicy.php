<?php

namespace App\CMS\Application\Posts;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Application\Pages\PageMutationException;
use App\CMS\Application\Pages\PageWritePolicy;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class PostWritePolicy
{
    public function __construct(private readonly PageWritePolicy $credentials) {}

    public function owned(Post $post, McpActor $actor): bool
    {
        return DB::table('king_mcp_post_drafts')->where('post_id', $post->id)
            ->where('installation_id', config('king-mcp.installation_id'))->where('user_id', $actor->token->user_id)
            ->where('authority', $this->credentials->authority($actor))->exists();
    }

    public function readable(Builder $query, McpActor $actor): Builder
    {
        if (! $actor->has('posts:read')) {
            throw new PageMutationException('forbidden');
        }
        if (! $actor->has('posts:drafts:read')) {
            $query->published();
        }
        // A managed draft is private to its installation, user and credential family.
        $query->where(function ($q) use ($actor): void {
            $q->where('posts.status', '!=', 'draft')
                ->orWhereNotIn('posts.id', DB::table('king_mcp_post_drafts')->select('post_id'))
                ->orWhereIn('posts.id', $this->ownedIds($actor));
        });
        if (($ids = $actor->recordIds('posts')) !== null) {
            $query->where(function ($q) use ($ids, $actor): void {
                $q->whereIn('posts.id', $ids);
                if ($actor->has('posts:create')) {
                    $q->orWhereIn('posts.id', $this->ownedIds($actor));
                }
            });
        }

        return $query;
    }

    private function ownedIds(McpActor $actor): \Illuminate\Database\Query\Builder
    {
        return DB::table('king_mcp_post_drafts')->select('post_id')->where('installation_id', config('king-mcp.installation_id'))
            ->where('user_id', $actor->token->user_id)->where('authority', $this->credentials->authority($actor));
    }

    public function authorize(Post $post, McpActor $actor, bool $write = false): void
    {
        if (! $this->readable(Post::query(), $actor)->whereKey($post->id)->exists()) {
            throw new PageMutationException('forbidden');
        }
        if ($write && ($post->status !== 'draft' || $post->published_at !== null)) {
            throw new PageMutationException('draft_required');
        }
        if ($write && ! ($this->owned($post, $actor) && $actor->has('posts:create')) && ! $actor->mayRead('post_writes', (int) $post->id)) {
            throw new PageMutationException('forbidden');
        }
    }

    public function creation(McpActor $actor): void
    {
        if (! $actor->has('posts:read') || ! $actor->has('posts:drafts:read')) {
            throw new PageMutationException('forbidden');
        }
    }
}
