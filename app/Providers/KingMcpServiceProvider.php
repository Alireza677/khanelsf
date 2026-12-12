<?php

namespace App\Providers;

use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\CMS\Capabilities\SourceSchemaReader;
use App\Mcp\Security\McpAccess;
use App\Mcp\Security\McpRateLimiter;
use App\Mcp\Security\McpReadOnlyGuard;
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
        $this->app->scoped(SourceSchemaReader::class);
        $this->app->scoped(BlockCapabilityCatalog::class);
    }

    public function boot(): void
    {
        if (! $this->app->environment(['local', 'testing']) || ! class_exists(Server::class)) {
            return;
        }
        $this->app->register(McpServiceProvider::class);
        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event): void {
            $event->connection->beforeExecuting(fn ($sql) => app(McpReadOnlyGuard::class)->check($sql));
        });
        Route::middleware(McpAccess::class)->group(function (): void {
            Mcp::web('/mcp/page-builder', KingPageBuilderServer::class)->name('king-mcp.page-builder');
        });
    }
}
