<?php

namespace App\CMS\Application\DTOs;

use App\Models\KingMcpToken;

final readonly class McpActor
{
    public function __construct(public KingMcpToken $token) {}

    public function has(string $scope): bool
    {
        return in_array($scope, $this->token->scopes ?? [], true);
    }

    public function recordIds(string $kind): ?array
    {
        $grants = $this->token->record_grants;

        return $grants === null ? null : array_values(array_filter($grants[$kind] ?? [], 'is_int'));
    }

    public function mayRead(string $kind, int $id): bool
    {
        $ids = $this->recordIds($kind);

        return $ids === null || in_array($id, $ids, true);
    }
}
