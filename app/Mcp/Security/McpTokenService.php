<?php

namespace App\Mcp\Security;

use App\Mcp\Tools\ToolCatalog;
use App\Models\KingAiConnection;
use App\Models\KingMcpToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class McpTokenService
{
    private int $managementLockDepth = 0;

    public const SCOPES = ['site:read', 'catalog:read', 'pages:read', 'pages:drafts:read', 'templates:read', 'templates:drafts:read', 'media:read', 'actions:read', 'links:read', 'pages:create', 'pages:write', 'pages:validate', 'pages:preview', 'references:read', 'templates:write', 'templates:validate', 'templates:preview', 'posts:read', 'posts:drafts:read', 'posts:create', 'posts:write', 'posts:validate', 'posts:preview', 'posts:categories:read', 'posts:revisions:read'];

    /** Returns the secret once to the operator; never logs or persists it. */
    public function issue(User $user, string $name, array $scopes, array $tools, int $minutes = 60, ?array $grants = null, ?User $issuer = null, string $mode = 'local'): array
    {
        if ($this->managementLockDepth === 0) {
            return $this->manage(fn () => $this->issue($user, $name, $scopes, $tools, $minutes, $grants, $issuer, $mode));
        }
        $policy = app(McpAccessPolicy::class);
        $installation = config('king-mcp.installation_id');
        $issuer = $this->authorize($issuer ?? (app()->environment(['local', 'testing']) ? $user : null));
        $user = $user->fresh();
        if (! $policy->installationValid() || ! config('king-mcp.enabled') || ! $user?->isAdmin() || ! $user?->isActive()
            || ! in_array($mode, ['local', 'remote'], true)
            || $mode === 'local' && ! app()->environment(['local', 'testing'])
            || $mode === 'remote' && ! $policy->remoteEnabled()
            || $scopes === [] || $tools === [] || array_diff($scopes, self::SCOPES) || array_diff($tools, ToolCatalog::names())
            || $minutes < 1 || $minutes > 1440 || $name === '' || strlen($name) > 100) {
            throw ValidationException::withMessages(['token' => 'Invalid MCP credential request.']);
        }
        foreach ($tools as $tool) {
            if (! in_array(ToolCatalog::contracts()[$tool][0], $scopes, true) || ! ToolCatalog::enabled($tool)) {
                throw ValidationException::withMessages(['token' => 'Tool exceeds requested or installation permissions.']);
            }
        }
        if ($grants !== null) {
            foreach ($grants as $kind => $ids) {
                if (! in_array($kind, ['pages', 'templates', 'media', 'page', 'project', 'product', 'service', 'form', 'page_writes', 'template_writes', 'video', 'video_category', 'post', 'project_category', 'product_category', 'posts', 'post_writes', 'post_categories'], true)
                    || ! is_array($ids) || count(array_filter($ids, fn ($id) => is_int($id) && $id > 0)) !== count($ids)) {
                    throw ValidationException::withMessages(['record_grants' => 'Invalid record grants.']);
                }
            }
        }
        $secret = bin2hex(random_bytes(32));
        $token = DB::transaction(function () use ($user, $issuer, $installation, $name, $secret, $scopes, $tools, $grants, $minutes, $mode, $policy): KingMcpToken {
            $token = KingMcpToken::create(['user_id' => $user->id, 'issued_by_user_id' => $issuer->id,
                'audience' => $mode === 'remote' ? $policy->remoteOrigin() : null, 'installation_id' => $installation, 'name' => $name,
                'token_hash' => hash('sha256', $secret), 'scopes' => array_values(array_unique($scopes)),
                'allowed_tools' => array_values(array_unique($tools)), 'record_grants' => $grants, 'expires_at' => now()->addMinutes($minutes)]);
            app(McpSecurityAudit::class)->record('issued', $issuer->id, $token->id);

            return $token;
        });

        return [$token, $secret];
    }

    public function revoke(int $id, ?User $issuer = null): bool
    {
        if ($this->managementLockDepth === 0) {
            return $this->manage(fn () => $this->revoke($id, $issuer));
        }
        $issuer = $this->authorize($issuer);

        return DB::transaction(function () use ($id, $issuer): bool {
            $changed = KingMcpToken::whereKey($id)->where('installation_id', config('king-mcp.installation_id'))
                ->whereNull('revoked_at')->update(['revoked_at' => now()]) > 0;
            app(McpSecurityAudit::class)->record($changed ? 'revoked' : 'revoke_no_match', $issuer->id, $id);

            return $changed;
        });
    }

    public function rotate(int $id, User $issuer, int $minutes = 60): array
    {
        if ($this->managementLockDepth === 0) {
            return $this->manage(fn () => $this->rotate($id, $issuer, $minutes));
        }
        $issuer = $this->authorize($issuer);

        return DB::transaction(function () use ($id, $issuer, $minutes): array {
            $old = KingMcpToken::whereKey($id)->where('installation_id', config('king-mcp.installation_id'))->lockForUpdate()->first();
            if (! $old || $old->revoked_at || ! $old->expires_at || $old->expires_at->isPast()
                || $old->getAttribute('oauth_connection_id') !== null
                || $old->audience !== null && $old->audience !== app(McpAccessPolicy::class)->remoteOrigin()) {
                throw ValidationException::withMessages(['token' => 'Credential cannot be rotated.']);
            }
            [$new, $secret] = $this->issue($old->user, $old->name, $old->scopes, $old->allowed_tools, $minutes, $old->record_grants,
                $issuer, $old->audience === null ? 'local' : 'remote');
            $old->update(['revoked_at' => now(), 'replaced_by_token_id' => $new->id]);
            app(McpSecurityAudit::class)->record('rotated', $issuer->id, $old->id);

            return [$new, $secret];
        });
    }

    public function disableRemote(User $issuer): int
    {
        $issuer = $this->authorize($issuer);
        $file = app(McpAccessPolicy::class)->emergencyFile();
        if (file_put_contents($file, "disabled\n", LOCK_EX) === false) {
            throw new \RuntimeException('Unable to persist emergency disable.');
        }
        @chmod($file, 0600);

        return $this->manage(fn () => DB::transaction(function () use ($issuer): int {
            $count = KingMcpToken::where('installation_id', config('king-mcp.installation_id'))->whereNotNull('audience')
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $this->revokeRemoteOAuthConnections();
            app(McpSecurityAudit::class)->record('remote_disabled_and_revoked', $issuer->id);

            return $count;
        }));
    }

    public function resumeRemote(User $issuer): void
    {
        if ($this->managementLockDepth === 0) {
            $this->manage(fn () => $this->resumeRemote($issuer));

            return;
        }
        $issuer = $this->authorize($issuer);
        $policy = app(McpAccessPolicy::class);
        if (! config('king-mcp.enabled') || ! config('king-mcp.remote.enabled') || $policy->remoteOrigin() === null) {
            throw ValidationException::withMessages(['remote' => 'Remote deployment is not configured.']);
        }
        // A failed earlier disable may have left a marker before revocation completed.
        // Complete revocation again before any worker can accept traffic.
        DB::transaction(function () use ($issuer): void {
            KingMcpToken::where('installation_id', config('king-mcp.installation_id'))->whereNotNull('audience')
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $this->revokeRemoteOAuthConnections();
            app(McpSecurityAudit::class)->record('remote_resumed', $issuer->id);
        });
        if (is_file($policy->emergencyFile()) && ! unlink($policy->emergencyFile())) {
            throw new \RuntimeException('Unable to remove emergency disable.');
        }
    }

    private function revokeRemoteOAuthConnections(): void
    {
        // Keep pre-OAuth installations and legacy token management operational before the additive migration.
        if (Schema::hasTable('king_ai_connections')) {
            KingAiConnection::where('installation_id', config('king-mcp.installation_id'))
                ->where('resource', app(McpAccessPolicy::class)->remoteOrigin().'/mcp/page-builder')
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }
    }

    private function authorize(?User $issuer): User
    {
        $issuer = $issuer?->fresh();
        if (! app(McpAccessPolicy::class)->installationValid() || ! $issuer?->isAdmin() || ! $issuer?->isActive()) {
            throw ValidationException::withMessages(['issuer' => 'An active installation administrator is required.']);
        }

        return $issuer;
    }

    /** Serialize lifecycle operations, including a caller's outer delivery transaction. */
    public function manage(callable $operation): mixed
    {
        if ($this->managementLockDepth > 0) {
            return $operation();
        }
        $handle = @fopen(storage_path('framework/king-mcp-management.lock'), 'c');
        if ($handle === false) {
            throw new \RuntimeException('MCP management lock unavailable.');
        }
        try {
            if (! flock($handle, LOCK_EX)) {
                throw new \RuntimeException('MCP management lock unavailable.');
            }
            $this->managementLockDepth++;
            try {
                return $operation();
            } finally {
                $this->managementLockDepth--;
                flock($handle, LOCK_UN);
            }
        } finally {
            fclose($handle);
        }
    }
}
