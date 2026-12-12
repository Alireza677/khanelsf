<?php

namespace App\CMS\Application\Queries;

use App\CMS\Application\DTOs\McpActor;
use Illuminate\Database\Eloquent\Builder;

/** Record visibility is enforced in queries and repeated for direct-ID reads. */
final class McpReadPolicy
{
    public function constrain(Builder $query, McpActor $actor, string $kind): Builder
    {
        $ids = $actor->recordIds($kind);

        return $ids === null ? $query : $query->whereIn($query->getModel()->qualifyColumn('id'), $ids);
    }

    public function pages(Builder $query, McpActor $actor): Builder
    {
        $this->constrain($query, $actor, 'pages');

        return $actor->has('pages:drafts:read') ? $query : $query->published();
    }

    public function templates(Builder $query, McpActor $actor): Builder
    {
        $this->constrain($query, $actor, 'templates');

        return $actor->has('templates:drafts:read') ? $query : $query->published();
    }
}
