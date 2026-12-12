<?php

namespace App\Mcp\Security;

use App\Mcp\Tools\ReadTool;
use App\Models\KingMcpToken;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class McpTokenService
{
    public const SCOPES = ['site:read', 'catalog:read', 'pages:read', 'pages:drafts:read', 'templates:read', 'templates:drafts:read', 'media:read', 'actions:read', 'links:read'];

    /** Returns the secret once to the operator; never logs or persists it. */
    public function issue(User $user, string $name, array $scopes, array $tools, int $minutes = 60, ?array $grants = null): array
    {
        $installation = config('king-mcp.installation_id');
        if (! app()->environment(['local', 'testing']) || ! $user->isAdmin() || ! $user->isActive()
            || ! is_string($installation) || strlen($installation) < 16 || strlen($installation) > 100
            || array_diff($scopes, self::SCOPES) || array_diff($tools, ReadTool::names())
            || $minutes < 1 || $minutes > 1440 || $name === '' || strlen($name) > 100) {
            throw ValidationException::withMessages(['token' => 'Invalid local MCP credential request.']);
        }
        if ($grants !== null) {
            foreach ($grants as $kind => $ids) {
                if (! in_array($kind, ['pages', 'templates', 'media', 'page', 'project', 'product', 'service', 'form'], true)
                    || ! is_array($ids) || count(array_filter($ids, fn ($id) => is_int($id) && $id > 0)) !== count($ids)) {
                    throw ValidationException::withMessages(['record_grants' => 'Invalid record grants.']);
                }
            }
        }
        $secret = bin2hex(random_bytes(32));
        $token = KingMcpToken::create(['user_id' => $user->id, 'installation_id' => $installation, 'name' => $name,
            'token_hash' => hash('sha256', $secret), 'scopes' => array_values(array_unique($scopes)),
            'allowed_tools' => array_values(array_unique($tools)), 'record_grants' => $grants, 'expires_at' => now()->addMinutes($minutes)]);

        return [$token, $secret];
    }

    public function revoke(int $id): bool
    {
        return KingMcpToken::whereKey($id)->where('installation_id', config('king-mcp.installation_id'))
            ->whereNull('revoked_at')->update(['revoked_at' => now()]) > 0;
    }
}
