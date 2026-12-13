<?php

namespace App\Mcp\Security;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class McpSecurityAudit
{
    public function record(string $event, int $issuerId, ?int $tokenId = null): void
    {
        try {
            Log::build(['driver' => 'single', 'path' => storage_path('logs/king-mcp-audit.log'), 'locking' => true])->info('king_mcp_credential', [
                'event' => $event, 'issuer_id' => $issuerId, 'token_id' => $tokenId,
                // A file sink cannot atomically commit with a DB transaction.
                'phase' => 'transaction_attempt',
                'installation' => hash('sha256', (string) config('king-mcp.installation_id')),
            ]);
        } catch (Throwable) {
            throw new RuntimeException('MCP security audit unavailable.');
        }
    }
}
