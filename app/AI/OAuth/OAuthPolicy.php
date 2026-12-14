<?php

namespace App\AI\OAuth;

use App\Mcp\Security\McpAccessPolicy;
use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ReadTool;
use App\Models\User;

final class OAuthPolicy
{
    public function issuer(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public function resource(): string
    {
        return $this->issuer().'/mcp/page-builder';
    }

    public function ready(): bool
    {
        $policy = app(McpAccessPolicy::class);
        // Emergency disable applies to OAuth too, including local development.
        clearstatcache(true, $policy->emergencyFile());
        if (! config('king-mcp.oauth.enabled') || ! config('king-mcp.enabled') || ! $policy->installationValid()
            || is_file($policy->emergencyFile())) {
            return false;
        }

        return $policy->remoteEnabled() || app()->environment(['local', 'testing'])
            && preg_match('~\Ahttp://(?:localhost|127\.0\.0\.1)(?::[0-9]{1,5})?\z~D', $this->issuer()) === 1;
    }

    public function administrator(?User $user): User
    {
        $user = $user?->fresh();
        abort_unless($user?->isAdmin() && $user->isActive(), 403);

        return $user;
    }

    public function scopes(): array
    {
        return array_values(array_intersect(McpTokenService::SCOPES, config('king-mcp.oauth.scopes', [])));
    }

    public function tools(array $scopes): array
    {
        return array_values(array_filter(ReadTool::names(), fn ($name) => in_array(ReadTool::CONTRACTS[$name][0], $scopes, true)
            && (config('king-mcp.tools') === null || in_array($name, config('king-mcp.tools'), true))));
    }

    public function redirectAllowed(mixed $uri): bool
    {
        if (! is_string($uri) || strlen($uri) > 2048 || preg_match('/[\x00-\x20\x7f]/', $uri)) {
            return false;
        }
        $parts = parse_url($uri);
        if (! $parts || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            return false;
        }
        // Native Codex uses a loopback callback. Exact URI matching still applies after registration.
        if (($parts['scheme'] ?? '') === 'http' && in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true)
            && isset($parts['port']) && $parts['port'] >= 1 && $parts['port'] <= 65535) {
            return true;
        }

        // Hosted callbacks must be explicitly supplied by the deployment operator, never inferred from client names.
        return ($parts['scheme'] ?? '') === 'https' && isset($parts['host'])
            && in_array($uri, config('king-mcp.oauth.redirect_uris', []), true);
    }

    public function demand(bool $condition, string $error = 'invalid_request'): void
    {
        if (! $condition) {
            throw new OAuthProtocolException($error);
        }
    }
}
