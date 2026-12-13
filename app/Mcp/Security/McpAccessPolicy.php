<?php

namespace App\Mcp\Security;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/** Deployment-owned policy. Deliberately independent of global forwarded-header trust. */
final class McpAccessPolicy
{
    public function installationValid(): bool
    {
        $id = config('king-mcp.installation_id');

        return is_string($id) && strlen($id) >= 16 && strlen($id) <= 100;
    }

    public function emergencyFile(): string
    {
        return storage_path('framework/king-mcp-remote.disabled');
    }

    public function remoteOrigin(): ?string
    {
        $origin = config('king-mcp.remote.origin');
        if (! is_string($origin) || ! preg_match('~\Ahttps://[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?(?::[0-9]{1,5})?\z~D', $origin)) {
            return null;
        }
        $parts = parse_url($origin);
        if (! $parts || ! isset($parts['host']) || ! filter_var($parts['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || in_array($parts['host'], ['localhost', '127.0.0.1'], true)
            || isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535)) {
            return null;
        }

        // Public DTOs and action links must identify this same canonical installation.
        return rtrim((string) config('app.url'), '/') === $origin ? $origin : null;
    }

    public function remoteEnabled(): bool
    {
        clearstatcache(true, $this->emergencyFile());

        return config('king-mcp.enabled') && config('king-mcp.remote.enabled')
            && $this->installationValid() && $this->remoteOrigin() !== null
            && ! is_file($this->emergencyFile());
    }

    /** null = deny. Set only validated, non-secret network facts on the request. */
    public function mode(Request $request): ?string
    {
        if (! config('king-mcp.enabled') || ! $this->installationValid()) {
            return null;
        }
        $peer = (string) $request->server('REMOTE_ADDR');
        $host = strtolower((string) $request->headers->get('Host'));
        $forwarded = false;
        foreach (['Forwarded', 'X-Forwarded-For', 'X-Forwarded-Host', 'X-Forwarded-Proto', 'X-Forwarded-Port', 'X-Forwarded-Prefix'] as $header) {
            $forwarded = $forwarded || $request->headers->has($header);
        }
        if (app()->environment(['local', 'testing']) && in_array($peer, ['127.0.0.1', '::1'], true)
            && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/D', $host) && ! $forwarded) {
            $request->attributes->set('king_mcp_client_ip', $peer);

            return 'local';
        }
        if (! $this->remoteEnabled()) {
            return null;
        }
        $origin = $this->remoteOrigin();
        $parts = parse_url($origin);
        $authority = $parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
        if ($host !== $authority || $request->headers->has('Forwarded') || $request->headers->has('X-Forwarded-Prefix')) {
            return null;
        }
        $trusted = false;
        foreach (config('king-mcp.remote.trusted_proxies', []) as $proxy) {
            if (is_string($proxy) && $proxy !== '*' && ! preg_match('~/0+\z~D', $proxy) && IpUtils::checkIp($peer, $proxy)) {
                $trusted = true;
            }
        }
        if ($forwarded && ! $trusted) {
            return null;
        }
        if ($trusted) {
            // The final trusted proxy overwrites, rather than appends, these headers.
            $client = (string) $request->headers->get('X-Forwarded-For');
            if ($request->headers->get('X-Forwarded-Proto') !== 'https' || ! filter_var($client, FILTER_VALIDATE_IP)
                || $request->headers->has('X-Forwarded-Host') && $request->headers->get('X-Forwarded-Host') !== $authority
                || $request->headers->has('X-Forwarded-Port') && $request->headers->get('X-Forwarded-Port') !== (string) ($parts['port'] ?? 443)) {
                return null;
            }
        } else {
            // Do not use isSecure()/getHost()/ip(): global proxy trust must not widen MCP.
            $https = strtolower((string) $request->server('HTTPS'));
            if (! in_array($https, ['on', '1'], true)) {
                return null;
            }
            $client = $peer;
        }
        if (! filter_var($client, FILTER_VALIDATE_IP)) {
            return null;
        }
        $request->attributes->set('king_mcp_client_ip', $client);

        return 'remote';
    }

    public function originAllowed(Request $request, string $mode): bool
    {
        if (! $request->headers->has('Origin')) {
            return true;
        }

        return $mode === 'remote' && $request->headers->get('Origin') === $this->remoteOrigin()
            && in_array($request->headers->get('Origin'), config('king-mcp.remote.allowed_origins', []), true);
    }
}
