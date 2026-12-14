<?php

namespace App\AI\OAuth;

use App\Mcp\Security\McpAccessPolicy;
use App\Mcp\Security\McpRateLimiter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class OAuthBoundary
{
    public function handle(Request $request, Closure $next)
    {
        $originalHttps = $request->server->get('HTTPS');
        try {
            $policy = app(OAuthPolicy::class);
            $network = app(McpAccessPolicy::class);
            $mode = $network->mode($request);
            if (! $policy->ready() || $mode === null || ! $network->originAllowed($request, $mode)) {
                throw new OAuthProtocolException('not_found', 404);
            }
            if ($mode === 'local' && $request->getSchemeAndHttpHost() !== $policy->issuer()) {
                throw new OAuthProtocolException('not_found', 404);
            }
            if (strlen($request->getContent()) > 16384 || strlen($request->server('QUERY_STRING', '')) > 8192) {
                throw new OAuthProtocolException;
            }
            $limiter = app(McpRateLimiter::class);
            $ip = $request->attributes->get('king_mcp_client_ip');
            $key = 'king-oauth:'.hash('sha256', (string) $ip);
            // Use the existing MCP source-IP budget as well as an OAuth-specific budget.
            $sharedKey = 'king-mcp:ip:'.hash('sha256', (string) $ip);
            if ($limiter->tooManyAttempts($key, 60) || $limiter->tooManyAttempts($sharedKey, config('king-mcp.ip_requests_per_minute'))) {
                throw new OAuthProtocolException('rate_limited', 429);
            }
            $limiter->hit($key, 60);
            $limiter->hit($sharedKey, 60);
            if ($mode === 'remote') {
                $request->server->set('HTTPS', 'on');
                app('url')->setRequest($request);
            }
            $response = $next($request);
        } catch (OAuthProtocolException $e) {
            $response = response()->json(['error' => $e->error], $e->status);
        } catch (HttpExceptionInterface $e) {
            $response = response()->json(['error' => 'access_denied'], $e->getStatusCode());
        } catch (Throwable) {
            // Never hand token request arguments/bindings to the application's debug renderer/logger.
            $response = response()->json(['error' => 'server_error'], 503);
        } finally {
            $originalHttps === null ? $request->server->remove('HTTPS') : $request->server->set('HTTPS', $originalHttps);
            app('url')->setRequest($request);
        }
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');
        // Keep the consent form's canonical Origin available without forwarding query parameters.
        $authorizePage = $request->isMethod('GET') && $request->path() === 'oauth/king/authorize';
        $response->headers->set('Referrer-Policy', $authorizePage ? 'strict-origin' : 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $callbackOrigin = $request->attributes->get('king_oauth_callback_origin', '');
        $callbackOrigin = is_string($callbackOrigin) && preg_match('~\Ahttps?://(?:[a-zA-Z0-9.-]+|\[[0-9a-fA-F:]+\])(?::[0-9]+)?\z~D', $callbackOrigin) ? ' '.$callbackOrigin : '';
        $response->headers->set('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; form-action 'self'".$callbackOrigin."; frame-ancestors 'none'; base-uri 'none'");
        if ($response->getStatusCode() === 429) {
            $response->headers->set('Retry-After', '60');
        }

        return $response;
    }
}
