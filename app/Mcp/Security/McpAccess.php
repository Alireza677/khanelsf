<?php

namespace App\Mcp\Security;

use App\AI\OAuth\OAuthConnectionService;
use App\AI\OAuth\OAuthPolicy;
use App\CMS\Application\DTOs\McpActor;
use App\Mcp\Tools\ToolCatalog;
use App\Mcp\Tools\PostTool;
use App\Models\KingMcpToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class McpAccess
{
    public function handle(Request $request, Closure $next)
    {
        $requestId = (string) Str::uuid();
        $request->attributes->set('king_mcp_request_id', $requestId);
        $status = 500;
        $actor = null;
        $method = null;
        $tool = null;
        $toolOutcome = null;
        $payload = null;
        // Only classifications are audited; never retain header values or secrets.
        $authorizationPresent = $request->hasHeader('Authorization');
        $bearerFormatValid = preg_match('/\A(?i:Bearer) [a-f0-9]{64}\z/D', (string) $request->header('Authorization')) === 1;
        $authFailure = null;
        $restoreHttps = false;
        $originalHttps = $request->server->get('HTTPS');
        $guard = app(McpReadOnlyGuard::class);
        $limiter = app(McpRateLimiter::class);
        $guard->active = true;
        try {
            $policy = app(McpAccessPolicy::class);
            $mode = $policy->mode($request);
            if ($mode === null) {
                return $this->failure($request, $status = 404, 'not_found');
            }
            $request->attributes->set('king_mcp_mode', $mode);
            if ($mode === 'remote') {
                // TLS offload was validated against our own explicit proxy policy.
                // Keep generated action/media URLs HTTPS without changing global proxy trust.
                $request->server->set('HTTPS', 'on');
                app('url')->setRequest($request);
                $restoreHttps = true;
            }
            $inputBytes = strlen($request->getContent());
            $absoluteLimit = config('king-mcp.blog_writing.enabled') ? max(config('king-mcp.max_input_bytes'), PostTool::requestLimit()) : config('king-mcp.max_input_bytes');
            if (! $policy->originAllowed($request, $mode) || $inputBytes > $absoluteLimit) {
                return $this->failure($request, $status = 400, 'invalid_request');
            }
            $session = $request->header('MCP-Session-Id');
            if ($session !== null && (! is_string($session) || ! preg_match('/\A[\x21-\x7e]{1,128}\z/D', $session))) {
                return $this->failure($request, $status = 400, 'invalid_request');
            }
            $ipKey = 'king-mcp:ip:'.hash('sha256', $request->attributes->get('king_mcp_client_ip'));
            if ($limiter->tooManyAttempts($ipKey, config('king-mcp.ip_requests_per_minute'))) {
                return $this->failure($request, $status = 429, 'rate_limited');
            }
            $limiter->hit($ipKey, 60);
            $secret = $request->bearerToken();
            if (! is_string($secret) || ! preg_match('/\A[a-f0-9]{64}\z/D', $secret)) {
                $authFailure = $authorizationPresent ? 'invalid_bearer' : 'missing_authorization';

                return $this->failure($request, $status = 401, 'unauthenticated');
            }
            $token = KingMcpToken::with(['user', 'issuer'])->where('token_hash', hash('sha256', $secret))
                ->where('installation_id', config('king-mcp.installation_id'))->first();
            if (! $token || $token->revoked_at || $token->expires_at->isPast()
                || ! $token->user?->isAdmin() || ! $token->user?->isActive()
                || $mode === 'remote' && ($token->audience !== $policy->remoteOrigin() || ! $token->issuer?->isAdmin() || ! $token->issuer?->isActive())
                || $mode === 'local' && $token->audience !== null) {
                $authFailure = ! $token ? 'unknown_or_wrong_installation'
                    : ($token->revoked_at ? 'revoked' : ($token->expires_at->isPast() ? 'expired' : 'actor_ineligible'));

                return $this->failure($request, $status = 401, 'unauthenticated');
            }
            if (! app(OAuthConnectionService::class)->accepts($token)) {
                return $this->failure($request, $status = 401, 'unauthenticated');
            }
            $actor = new McpActor($token);
            $request->attributes->set('king_mcp_actor', $actor);
            $key = 'king-mcp:token:'.$token->id;
            if ($limiter->tooManyAttempts($key, config('king-mcp.requests_per_minute'))) {
                return $this->failure($request, $status = 429, 'rate_limited');
            }
            $limiter->hit($key, 60);
            if ($request->isMethod('POST')) {
                if (! $request->isJson()) {
                    return $this->failure($request, $status = 415, 'invalid_content_type');
                }
                $rpc = json_decode($request->getContent(), true, 32);
                if (! is_array($rpc) || array_is_list($rpc) || ($rpc['jsonrpc'] ?? null) !== '2.0'
                    || ! is_string($rpc['method'] ?? null)
                    || isset($rpc['id']) && ! is_int($rpc['id']) && ! is_string($rpc['id'])
                    || isset($rpc['params']) && (! is_array($rpc['params']) || $rpc['params'] !== [] && array_is_list($rpc['params']))) {
                    return $this->failure($request, $status = 400, 'invalid_request');
                }
                $method = in_array($rpc['method'], ['initialize', 'notifications/initialized', 'ping', 'tools/list', 'tools/call'], true) ? $rpc['method'] : null;
                if ($method === null) {
                    return $this->failure($request, $status = 400, 'method_not_allowed');
                }
                if ($method === 'tools/call') {
                    $name = $rpc['params']['name'] ?? null;
                    if (! is_string($name) || ! ToolCatalog::allowed($name, $actor)) {
                        return $this->failure($request, $status = 403, 'forbidden');
                    }
                    $tool = $name;
                }
            }
            // Larger envelopes are available only after authentication and tool authorization.
            if ($inputBytes > config('king-mcp.max_input_bytes') && ! (config('king-mcp.blog_writing.enabled')
                && $method === 'tools/call' && in_array($tool, PostTool::LARGE_INPUT_TOOLS, true) && $inputBytes <= PostTool::requestLimit())) {
                return $this->failure($request, $status = 413, 'request_too_large');
            }
            $response = $next($request);
            $status = $response->getStatusCode();
            if (method_exists($response, 'getContent')) {
                $payload = json_decode($response->getContent() ?: '{}', true);
                if ($tool !== null) {
                    $toolOutcome = ! empty($payload['result']['isError']) || isset($payload['error']) ? 'error' : 'success';
                }
            }
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('X-Request-Id', $requestId);

            return $response;
        } catch (Throwable) {
            // Never report exception messages/bindings/arguments from this boundary.
            return $this->failure($request, $status = 500, 'internal_error');
        } finally {
            $guard->active = false;
            if ($restoreHttps) {
                $originalHttps === null ? $request->server->remove('HTTPS') : $request->server->set('HTTPS', $originalHttps);
                app('url')->setRequest($request);
            }
            try {
                Log::build(['driver' => 'single', 'path' => storage_path('logs/king-mcp-audit.log'), 'locking' => true])->info('king_mcp_request', [
                    'request_id' => $requestId, 'actor_id' => $actor?->token->user_id, 'token_id' => $actor?->token->id,
                    'method' => $method, 'tool' => $tool, 'status' => $status,
                    'outcome' => $toolOutcome, 'installation' => hash('sha256', (string) config('king-mcp.installation_id')),
                    'authorization_present' => $authorizationPresent, 'bearer_format_valid' => $bearerFormatValid,
                    'auth_failure' => $authFailure,
                ]);
                if ($status === 200 && $actor && in_array($method, ['initialize', 'tools/list', 'tools/call'], true)
                    && isset($payload['result']) && ! isset($payload['error']) && empty($payload['result']['isError'])) {
                    app(OAuthConnectionService::class)->observe($actor->token);
                }
            } catch (Throwable) {
                // Fail closed without passing logger exceptions to the debug renderer.
                return $this->failure($request, 503, 'audit_unavailable');
            }
        }
    }

    private function failure(Request $request, int $status, string $code)
    {
        $response = response()->json(['error' => ['code' => $code, 'message' => $code, 'retryable' => $status === 429],
            'request_id' => $request->attributes->get('king_mcp_request_id')], $status)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Content-Type-Options', 'nosniff');
        if ($status === 401) {
            $oauth = app(OAuthPolicy::class);
            $response->header('WWW-Authenticate', $oauth->ready()
                ? 'Bearer realm="King MCP", resource_metadata="'.$oauth->issuer().'/.well-known/oauth-protected-resource/mcp/page-builder"'.($request->hasHeader('Authorization') ? ', error="invalid_token"' : '')
                : 'Bearer realm="King MCP"');
        }
        if ($status === 429) {
            $response->header('Retry-After', '60');
        }

        return $response;
    }
}
