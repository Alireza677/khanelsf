<?php

namespace App\AI\OAuth;

use App\AI\Providers\AiProviderRegistry;
use App\Mcp\Security\McpAccessPolicy;
use App\Mcp\Security\McpSecurityAudit;
use App\Mcp\Security\McpTokenService;
use App\Models\KingAiConnection;
use App\Models\KingMcpToken;
use App\Models\KingOAuthArtifact;
use App\Models\KingOAuthClient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OAuthConnectionService
{
    public function __construct(private OAuthPolicy $policy, private McpTokenService $tokens) {}

    private function atomic(callable $operation): mixed
    {
        return $this->tokens->manage(fn () => DB::transaction($operation));
    }

    public function connections(User $user)
    {
        return KingAiConnection::where('installation_id', config('king-mcp.installation_id'))->where('user_id', $user->id);
    }

    public function latest(User $user, string $provider = 'openai_codex'): ?KingAiConnection
    {
        return $this->connections($user)->where('provider', $provider)->latest('id')->first();
    }

    /** Selecting permissions creates a short-lived invitation, never an authenticated connection. */
    public function prepare(User $user, string $provider, array $scopes, array $tools): KingAiConnection
    {
        $user = $this->policy->administrator($user);
        app(AiProviderRegistry::class)->get($provider);
        if (! $this->policy->ready() || $scopes === [] || $tools === [] || array_diff($scopes, $this->policy->scopes())
            || array_diff($tools, $this->policy->tools($scopes))) {
            throw ValidationException::withMessages(['scopes' => 'مجوزهای انتخاب‌شده با سیاست دسترسی این نصب سازگار نیستند.']);
        }

        return $this->atomic(function () use ($user, $provider, $scopes, $tools): KingAiConnection {
            foreach ($this->connections($user)->where('provider', $provider)->whereNull('revoked_at')->get() as $connection) {
                $this->revokeFamily($connection);
            }
            $connection = KingAiConnection::create(['user_id' => $user->id, 'installation_id' => config('king-mcp.installation_id'),
                'provider' => $provider, 'resource' => $this->policy->resource(), 'scopes' => array_values(array_unique($scopes)),
                'allowed_tools' => array_values(array_unique($tools)), 'record_grants' => config('king-mcp.oauth.record_grants'),
                'pending_until' => now()->addMinutes(20), 'expires_at' => config('king-mcp.oauth.connection_days') === null
                    ? null : now()->addDays(max(1, min(90, (int) config('king-mcp.oauth.connection_days'))))]);
            app(McpSecurityAudit::class)->record('oauth_permissions_prepared', $user->id);

            return $connection;
        });
    }

    public function disconnect(User $user, string $provider): void
    {
        $user = $this->policy->administrator($user);
        app(AiProviderRegistry::class)->get($provider);
        $this->atomic(function () use ($user, $provider): void {
            foreach ($this->connections($user)->where('provider', $provider)->whereNull('revoked_at')->get() as $connection) {
                $this->revokeFamily($connection);
            }
            app(McpSecurityAudit::class)->record('oauth_disconnected', $user->id);
        });
    }

    public function revokeCredential(User $user, int $id): void
    {
        $user = $this->policy->administrator($user);
        $this->atomic(function () use ($user, $id): void {
            $token = KingMcpToken::whereKey($id)->where('user_id', $user->id)
                ->where('installation_id', config('king-mcp.installation_id'))->firstOrFail();
            if ($token->oauth_connection_id !== null) {
                $connection = $this->connections($user)->findOrFail($token->oauth_connection_id);
                $this->revokeFamily($connection);
                app(McpSecurityAudit::class)->record('oauth_credential_revoked', $user->id, $token->id);
            } else {
                $this->tokens->revoke($token->id, $user);
            }
        });
    }

    private function revokeFamily(KingAiConnection $connection): void
    {
        $connection->update(['revoked_at' => now()]);
        KingMcpToken::where('oauth_connection_id', $connection->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    public function register(array $input): array
    {
        $uris = $input['redirect_uris'] ?? null;
        $name = $input['client_name'] ?? 'MCP client';
        $this->policy->demand(is_array($uris) && count($uris) >= 1 && count($uris) <= 5 && array_is_list($uris)
            && count(array_filter($uris, $this->policy->redirectAllowed(...))) === count($uris), 'invalid_redirect_uri');
        $this->policy->demand(is_string($name) && mb_strlen($name) > 0 && mb_strlen($name) <= 100 && ! preg_match('/[\x00-\x1f\x7f]/u', $name));
        $grantTypes = $input['grant_types'] ?? ['authorization_code', 'refresh_token'];
        $this->policy->demand(($input['token_endpoint_auth_method'] ?? 'none') === 'none'
            && is_array($grantTypes) && array_is_list($grantTypes) && in_array('authorization_code', $grantTypes, true)
            && ! array_diff($grantTypes, ['authorization_code', 'refresh_token'])
            && ($input['response_types'] ?? ['code']) === ['code']);
        $client = KingOAuthClient::create(['id' => bin2hex(random_bytes(24)), 'installation_id' => config('king-mcp.installation_id'),
            'name' => $name, 'redirect_uris' => array_values(array_unique($uris))]);

        return ['client_id' => $client->id, 'client_name' => $client->name, 'redirect_uris' => $client->redirect_uris,
            'token_endpoint_auth_method' => 'none', 'grant_types' => ['authorization_code', 'refresh_token'], 'response_types' => ['code']];
    }

    /** Validate before displaying consent or issuing ANY redirect to the supplied client. */
    public function authorization(array $input): array
    {
        $clientId = $input['client_id'] ?? null;
        $this->policy->demand(is_string($clientId) && strlen($clientId) <= 64);
        $client = KingOAuthClient::whereKey($clientId)->where('installation_id', config('king-mcp.installation_id'))->first();
        $this->policy->demand($client !== null, 'invalid_client');
        $redirect = $input['redirect_uri'] ?? null;
        $this->policy->demand($this->policy->redirectAllowed($redirect) && in_array($redirect, $client->redirect_uris, true));
        $this->policy->demand(($input['response_type'] ?? null) === 'code' && ($input['code_challenge_method'] ?? null) === 'S256'
            && is_string($input['code_challenge'] ?? null) && preg_match('/\A[A-Za-z0-9_-]{43}\z/D', $input['code_challenge']) === 1
            && ($input['resource'] ?? null) === $this->policy->resource());
        $state = $input['state'] ?? '';
        $this->policy->demand(is_string($state) && strlen($state) <= 1024 && ! preg_match('/[\x00-\x1f\x7f]/', $state));
        $scope = $input['scope'] ?? implode(' ', $this->policy->scopes());
        $this->policy->demand(is_string($scope) && strlen($scope) <= 1024);
        $scopes = array_values(array_unique(explode(' ', trim($scope))));
        $this->policy->demand($scopes !== [] && ! array_diff($scopes, $this->policy->scopes()), 'invalid_scope');

        return ['client' => $client, 'redirect_uri' => $redirect, 'state' => $state, 'scopes' => $scopes,
            'resource' => $this->policy->resource(), 'challenge' => $input['code_challenge']];
    }

    public function consent(User $user, array $input, bool $approved, int $connectionId): string
    {
        $user = $this->policy->administrator($user);
        $auth = $this->authorization($input);
        $query = ['state' => $auth['state'], 'iss' => $this->policy->issuer()];
        if (! $approved) {
            $query['error'] = 'access_denied';
        } else {
            $query['code'] = $this->atomic(function () use ($user, $auth, $connectionId): string {
                $connection = $this->connections($user)->whereKey($connectionId)->whereNull('revoked_at')->whereNull('authorized_at')
                    ->where('pending_until', '>', now())->latest('id')->first();
                $this->policy->demand($connection !== null && $this->eligible($connection) && $connection->resource === $auth['resource'], 'access_denied');
                $granted = array_values(array_intersect($auth['scopes'], $connection->scopes));
                $tools = array_values(array_intersect($connection->allowed_tools, $this->policy->tools($granted)));
                $this->policy->demand($granted !== [] && $tools !== [], 'invalid_scope');
                $connection->update(['client_id' => $auth['client']->id, 'scopes' => $granted, 'authorized_at' => now(), 'allowed_tools' => $tools]);

                return $this->artifact($connection, 'code', now()->addMinutes(3), $auth['redirect_uri'], $auth['challenge']);
            });
        }

        return $auth['redirect_uri'].(str_contains($auth['redirect_uri'], '?') ? '&' : '?').http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function artifact(KingAiConnection $connection, string $kind, $expiry, ?string $redirect = null, ?string $challenge = null): string
    {
        $secret = bin2hex(random_bytes(32));
        KingOAuthArtifact::create(['secret_hash' => hash('sha256', $secret), 'kind' => $kind, 'connection_id' => $connection->id,
            'client_id' => $connection->client_id, 'resource' => $connection->resource, 'scopes' => $connection->scopes,
            'redirect_uri' => $redirect, 'challenge' => $challenge, 'expires_at' => $expiry]);

        return $secret;
    }

    public function exchange(array $input): array
    {
        $kind = match ($input['grant_type'] ?? null) {
            'authorization_code' => 'code', 'refresh_token' => 'refresh', default => null
        };
        $this->policy->demand($kind !== null, 'unsupported_grant_type');
        $secret = $input[$kind === 'code' ? 'code' : 'refresh_token'] ?? null;
        $this->policy->demand(is_string($secret) && preg_match('/\A[a-f0-9]{64}\z/D', $secret) === 1, 'invalid_grant');
        // All lifecycle operations share the existing cross-process management lock.
        $result = $this->atomic(function () use ($input, $secret, $kind): array {
            $artifact = KingOAuthArtifact::where('secret_hash', hash('sha256', $secret))->where('kind', $kind)->lockForUpdate()->first();
            // A refresh may omit resource: its opaque artifact already binds the exact audience.
            // Explicit mismatches and missing resource on code exchange are always rejected.
            $resource = array_key_exists('resource', $input) ? $input['resource'] : ($kind === 'refresh' ? $artifact?->resource : null);
            $this->policy->demand($artifact !== null && $artifact->client_id === ($input['client_id'] ?? null)
                && $artifact->resource === $resource && $artifact->resource === $this->policy->resource(), 'invalid_grant');
            $connection = KingAiConnection::with('user')->find($artifact->connection_id);
            $this->policy->demand($connection !== null && $this->eligible($connection), 'invalid_grant');
            if ($kind === 'code') {
                $verifier = $input['code_verifier'] ?? null;
                $this->policy->demand(is_string($verifier) && preg_match('/\A[A-Za-z0-9._~-]{43,128}\z/D', $verifier) === 1
                    && hash_equals($artifact->challenge, rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='))
                    && $artifact->redirect_uri === ($input['redirect_uri'] ?? null), 'invalid_grant');
            }
            if ($artifact->used_at !== null) {
                // Return the error AFTER committing revocation; throwing here would undo it.
                $this->revokeFamily($connection);
                app(McpSecurityAudit::class)->record('oauth_replay_revoked', $connection->user_id);

                return ['error' => 'invalid_grant'];
            }
            $this->policy->demand($artifact->expires_at?->isFuture() ?? ($kind === 'refresh' && $connection->expires_at === null), 'invalid_grant');
            if (isset($input['scope'])) {
                $this->policy->demand(is_string($input['scope']) && strlen($input['scope']) <= 1024, 'invalid_scope');
                $scopes = explode(' ', trim($input['scope']));
                $this->policy->demand($scopes !== [] && ! array_diff($scopes, $artifact->scopes), 'invalid_scope');
                $connection->scopes = array_values(array_unique($scopes));
                $connection->allowed_tools = array_values(array_intersect($connection->allowed_tools, $this->policy->tools($scopes)));
                $this->policy->demand($connection->allowed_tools !== [], 'invalid_scope');
                $connection->save();
            }
            $artifact->update(['used_at' => now()]);
            // Only one current access token per family. Rotation preserves record/tool limits.
            KingMcpToken::where('oauth_connection_id', $connection->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $minutes = max(1, min(60, (int) config('king-mcp.oauth.access_minutes', 15)));
            [$token, $access] = $this->tokens->issue($connection->user, 'AI: '.$connection->provider, $connection->scopes,
                $connection->allowed_tools, $minutes, $connection->record_grants, $connection->user,
                app(McpAccessPolicy::class)->remoteEnabled() ? 'remote' : 'local');
            $expiry = $connection->expires_at === null ? $token->expires_at : $token->expires_at->min($connection->expires_at);
            $token->update(['oauth_connection_id' => $connection->id, 'oauth_resource' => $connection->resource, 'expires_at' => $expiry]);
            $refresh = $this->artifact($connection, 'refresh', $connection->expires_at);
            app(McpSecurityAudit::class)->record('oauth_exchanged', $connection->user_id, $token->id);

            return ['access_token' => $access, 'token_type' => 'Bearer', 'expires_in' => max(0, (int) now()->diffInSeconds($expiry)),
                'refresh_token' => $refresh, 'scope' => implode(' ', $connection->scopes)];
        });
        if (isset($result['error'])) {
            throw new OAuthProtocolException($result['error']);
        }

        return $result;
    }

    public function eligible(KingAiConnection $connection): bool
    {
        return $this->policy->ready() && $connection->installation_id === config('king-mcp.installation_id')
            && $connection->resource === $this->policy->resource() && ! $connection->revoked_at && ($connection->expires_at === null || $connection->expires_at->isFuture())
            && $connection->user?->isAdmin() && $connection->user?->isActive()
            && ! array_diff($connection->scopes, $this->policy->scopes())
            && ! array_diff($connection->allowed_tools, $this->policy->tools($connection->scopes))
            && $connection->record_grants === config('king-mcp.oauth.record_grants');
    }

    public function accepts(KingMcpToken $token): bool
    {
        if ($token->oauth_connection_id === null) {
            return true;
        }
        $connection = KingAiConnection::with('user')->find($token->oauth_connection_id);

        return $connection !== null && $this->eligible($connection) && $connection->authorized_at !== null
            && $connection->user_id === $token->user_id && $connection->user_id === $token->issued_by_user_id
            && $token->oauth_resource === $this->policy->resource() && $token->scopes === $connection->scopes
            && $token->allowed_tools === $connection->allowed_tools && $token->record_grants === $connection->record_grants;
    }

    /** Called only after a successful authenticated MCP response and successful security audit. */
    public function observe(KingMcpToken $token): void
    {
        if ($token->oauth_connection_id === null) {
            return;
        }
        $this->atomic(function () use ($token): void {
            $token = $token->fresh();
            if ($token === null || $token->revoked_at || ! $this->accepts($token)) {
                return;
            }
            $connection = KingAiConnection::findOrFail($token->oauth_connection_id);
            $connection->update(['connected_at' => $connection->connected_at ?? now(), 'last_activity_at' => now()]);
        });
    }

    public function revoke(array $input): void
    {
        $secret = $input['token'] ?? null;
        if (! is_string($secret) || ! preg_match('/\A[a-f0-9]{64}\z/D', $secret) || ! is_string($input['client_id'] ?? null)) {
            return;
        }
        $this->atomic(function () use ($input, $secret): void {
            $hash = hash('sha256', $secret);
            $artifact = KingOAuthArtifact::where('secret_hash', $hash)->where('kind', 'refresh')->first();
            $token = $artifact ? null : KingMcpToken::where('token_hash', $hash)->whereNotNull('oauth_connection_id')->first();
            $connection = KingAiConnection::find($artifact?->connection_id ?? $token?->oauth_connection_id);
            if ($connection && $connection->installation_id === config('king-mcp.installation_id') && $connection->client_id === $input['client_id']) {
                $this->revokeFamily($connection);
                app(McpSecurityAudit::class)->record('oauth_revoked', $connection->user_id);
            }
        });
    }

    public function state(?KingAiConnection $connection): string
    {
        if (! $this->policy->ready()) {
            return 'disabled';
        }
        if (! $connection || $connection->revoked_at) {
            return 'disconnected';
        }
        if ($connection->expires_at?->isPast() || ! $connection->authorized_at && $connection->pending_until->isPast()) {
            return 'expired';
        }
        if (! $this->eligible($connection)) {
            return 'disabled';
        }
        if (! $connection->connected_at) {
            return 'pending';
        }
        $live = KingMcpToken::where('oauth_connection_id', $connection->id)->whereNull('revoked_at')->where('expires_at', '>', now())->exists();
        // An idle client renews on its next request; access expiry alone does not end its grant.
        $refreshable = KingOAuthArtifact::where('connection_id', $connection->id)->where('kind', 'refresh')
            ->where('client_id', $connection->client_id)->where('resource', $connection->resource)->whereNull('used_at')
            ->where(function ($query) use ($connection): void {
                $query->where('expires_at', '>', now());
                if ($connection->expires_at === null) {
                    $query->orWhereNull('expires_at');
                }
            })->exists();

        return $live || $refreshable ? 'connected' : 'reauthorize';
    }
}
