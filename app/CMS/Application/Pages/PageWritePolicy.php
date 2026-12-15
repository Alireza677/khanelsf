<?php

namespace App\CMS\Application\Pages;

use App\AI\OAuth\OAuthConnectionService;
use App\CMS\Application\DTOs\McpActor;
use App\Mcp\Security\McpAccessPolicy;
use App\Mcp\Tools\ToolCatalog;
use App\Models\KingMcpToken;
use App\Models\Page;
use Illuminate\Support\Facades\DB;

final class PageWritePolicy
{
    public function fresh(McpActor $actor, string $tool): McpActor
    {
        $token = KingMcpToken::with(['user', 'issuer'])->find($actor->token->id);
        $policy = app(McpAccessPolicy::class);
        clearstatcache(true, $policy->emergencyFile());
        if (! $token || ! config('king-mcp.enabled') || ! $policy->installationValid()
            || $token->installation_id !== config('king-mcp.installation_id') || $token->revoked_at || $token->expires_at->isPast()
            || ! $token->user?->isAdmin() || ! $token->user?->isActive() || is_file($policy->emergencyFile())
            || $token->audience !== null && (! $policy->remoteEnabled() || $token->audience !== $policy->remoteOrigin() || ! $token->issuer?->isAdmin() || ! $token->issuer?->isActive())
            || ! app(OAuthConnectionService::class)->accepts($token) || ! ToolCatalog::allowed($tool, new McpActor($token))) {
            throw new PageMutationException('forbidden');
        }

        return new McpActor($token);
    }

    public function authority(McpActor $actor): string
    {
        return hash('sha256', $actor->token->getAttribute('oauth_connection_id') !== null
            ? 'oauth:'.$actor->token->oauth_connection_id : 'token:'.$actor->token->id);
    }

    public function ownedCreation(Page $page, McpActor $actor): bool
    {
        return $actor->has('pages:create') && DB::table('king_mcp_page_drafts')->where('page_id', $page->id)
            ->where('installation_id', config('king-mcp.installation_id'))->where('user_id', $actor->token->user_id)
            ->where('authority', $this->authority($actor))->whereNull('source_page_id')->whereNull('source_fingerprint')->exists();
    }

    public function page(Page $page, McpActor $actor, bool $write): void
    {
        // Creation authority covers only that family's own new draft, never another existing record.
        if ($page->status === 'draft' && $this->ownedCreation($page, $actor)) {
            return;
        }
        $draft = DB::table('king_mcp_page_drafts')->where('page_id', $page->id)->whereNotNull('source_page_id')
            ->where('installation_id', config('king-mcp.installation_id'))->where('user_id', $actor->token->user_id)
            ->where('authority', $this->authority($actor))->first();
        if ($page->status === 'draft' && $draft && $source = Page::find($draft->source_page_id)) {
            $this->page($source, $actor, $write);

            return;
        }
        if (! $actor->has('pages:read') || ! $actor->mayRead('pages', (int) $page->id)
            || ! $page->newQuery()->published()->whereKey($page->id)->exists() && ! $actor->has('pages:drafts:read')
            || $write && ! $actor->mayRead('page_writes', (int) $page->id)) {
            throw new PageMutationException('forbidden');
        }
    }
}
