<?php

namespace App\Providers;

use App\AI\OAuth\OAuthBoundary;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\CMS\Capabilities\EditorBlockSchemaReader;
use App\CMS\Capabilities\SchemaExpressionReader;
use App\CMS\Capabilities\SourceSchemaReader;
use App\Http\Controllers\KingOAuthController;
use App\Http\Middleware\ResolveRedirects;
use App\Mcp\Security\McpAccess;
use App\Mcp\Security\McpRateLimiter;
use App\Mcp\Security\McpReadOnlyGuard;
use App\Mcp\Security\McpTokenService;
use App\Mcp\Servers\KingPageBuilderServer;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\McpServiceProvider;

final class KingMcpServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(McpReadOnlyGuard::class);
        $this->app->scoped(McpRateLimiter::class);
        $this->app->scoped(McpTokenService::class);
        $this->app->scoped(SourceSchemaReader::class);
        $this->app->scoped(BlockCapabilityCatalog::class);
        $this->app->scoped(EditorBlockSchemaReader::class);
        $this->app->scoped(SchemaExpressionReader::class);
    }

    public function boot(): void
    {
        if (! class_exists(Server::class)) {
            return;
        }
        $this->app->register(McpServiceProvider::class);
        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
            $event->connection->beforeExecuting(fn ($sql) => app(McpReadOnlyGuard::class)->check($sql));
        });
        Route::middleware(McpAccess::class)->group(function (): void {
            // King owns OAuth discovery. C2's package middleware also runs globally and would
            // otherwise overwrite our challenge with one for the package's unrelated OAuth routes.
            Mcp::web('/mcp/page-builder', KingPageBuilderServer::class)
                ->withoutMiddleware(\Laravel\Mcp\Server\Middleware\AddWwwAuthenticateHeader::class)
                ->name('king-mcp.page-builder');
        });
        Route::middleware(OAuthBoundary::class)->group(function (): void {
            $controller = KingOAuthController::class;
            Route::get('/.well-known/oauth-protected-resource', [$controller, 'resource']);
            Route::get('/.well-known/oauth-protected-resource/mcp/page-builder', [$controller, 'resource']);
            Route::get('/.well-known/oauth-authorization-server', [$controller, 'metadata']);
            Route::post('/oauth/king/register', [$controller, 'register']);
            Route::post('/oauth/king/token', [$controller, 'token']);
            Route::post('/oauth/king/revoke', [$controller, 'revoke']);
            Route::middleware('web')->withoutMiddleware(ResolveRedirects::class)->group(function () use ($controller): void {
                Route::get('/oauth/king/authorize', [$controller, 'authorizeClient']);
                Route::post('/oauth/king/consent', [$controller, 'consent']);
            });
        });
    }
}
