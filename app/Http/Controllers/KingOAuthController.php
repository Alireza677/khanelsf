<?php

namespace App\Http\Controllers;

use App\AI\OAuth\OAuthConnectionService;
use App\AI\OAuth\OAuthPolicy;
use App\AI\OAuth\OAuthProtocolException;
use App\Models\KingAiConnection;
use App\Support\AdminLoginPath;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class KingOAuthController extends Controller
{
    public function callAction($method, $parameters)
    {
        try {
            return $this->{$method}(...array_values($parameters));
        } catch (OAuthProtocolException $e) {
            return response()->json(['error' => $e->error], $e->status);
        } catch (HttpExceptionInterface $e) {
            return response()->json(['error' => 'access_denied'], $e->getStatusCode());
        } catch (\Throwable) {
            // Catch here, before Routing Pipeline can report token request arguments.
            return response()->json(['error' => 'server_error'], 503);
        }
    }

    public function resource(OAuthPolicy $policy)
    {
        return response()->json(['resource' => $policy->resource(), 'authorization_servers' => [$policy->issuer()],
            'scopes_supported' => $policy->scopes(), 'bearer_methods_supported' => ['header']]);
    }

    public function metadata(OAuthPolicy $policy)
    {
        $issuer = $policy->issuer();

        return response()->json(['issuer' => $issuer, 'authorization_endpoint' => $issuer.'/oauth/king/authorize',
            'token_endpoint' => $issuer.'/oauth/king/token', 'registration_endpoint' => $issuer.'/oauth/king/register',
            'revocation_endpoint' => $issuer.'/oauth/king/revoke', 'scopes_supported' => $policy->scopes(),
            'response_types_supported' => ['code'], 'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'], 'token_endpoint_auth_methods_supported' => ['none'],
            'revocation_endpoint_auth_methods_supported' => ['none'], 'authorization_response_iss_parameter_supported' => true]);
    }

    public function register(Request $request, OAuthConnectionService $service)
    {
        if (! $request->isJson()) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        return response()->json($service->register($request->json()->all()), 201);
    }

    public function authorizeClient(Request $request, OAuthConnectionService $service, OAuthPolicy $policy)
    {
        $auth = $service->authorization($request->query());
        if (! $request->user()) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect(app(AdminLoginPath::class)->url());
        }
        $user = $policy->administrator($request->user());
        $connection = $service->connections($user)->whereNull('revoked_at')->whereNull('authorized_at')
            ->where('pending_until', '>', now())->latest('id')->first();
        $policy->demand($connection instanceof KingAiConnection, 'access_denied');
        $auth['scopes'] = array_values(array_intersect($auth['scopes'], $connection->scopes));
        $policy->demand($auth['scopes'] !== [], 'invalid_scope');
        $parts = parse_url($auth['redirect_uri']);
        // Chrome applies form-action to redirects after a form POST too.
        $request->attributes->set('king_oauth_callback_origin', $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''));
        // Store only the validated authorization request. One-use consent ticket allows parallel tabs safely.
        $ticket = bin2hex(random_bytes(16));
        $request->session()->put('king_oauth.'.$ticket, ['input' => $request->only([
            'client_id', 'redirect_uri', 'response_type', 'code_challenge_method', 'code_challenge', 'resource', 'scope', 'state',
        ]), 'connection_id' => $connection->id, 'expires' => now()->addMinutes(5)->timestamp]);

        return response()->view('ai.oauth-consent', compact('auth', 'connection', 'ticket', 'user'));
    }

    public function consent(Request $request, OAuthConnectionService $service, OAuthPolicy $policy)
    {
        $user = $policy->administrator($request->user());
        $ticket = $request->input('ticket');
        $policy->demand(is_string($ticket) && preg_match('/\A[a-f0-9]{32}\z/D', $ticket) === 1);
        $pending = $request->session()->pull('king_oauth.'.$ticket);
        $policy->demand(is_array($pending) && $pending['expires'] > now()->timestamp);

        return redirect()->away($service->consent($user, $pending['input'], $request->input('decision') === 'approve', $pending['connection_id']));
    }

    public function token(Request $request, OAuthConnectionService $service)
    {
        // Access/refresh credentials are accepted only in a POST body, never in query parameters.
        if ($request->getQueryString() !== null || ! str_starts_with((string) $request->header('Content-Type'), 'application/x-www-form-urlencoded')) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        return response()->json($service->exchange($request->request->all()));
    }

    public function revoke(Request $request, OAuthConnectionService $service)
    {
        if ($request->getQueryString() !== null || ! str_starts_with((string) $request->header('Content-Type'), 'application/x-www-form-urlencoded')) {
            return response()->json(['error' => 'invalid_request'], 400);
        }
        $service->revoke($request->request->all());

        return response('', 200);
    }
}
