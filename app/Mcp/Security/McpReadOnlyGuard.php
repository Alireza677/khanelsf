<?php

namespace App\Mcp\Security;

use RuntimeException;

final class McpReadOnlyGuard
{
    public bool $active = false;

    public function check(string $sql): void
    {
        if ($this->active && ! preg_match('/\A\s*select\b/i', $sql)) {
            throw new RuntimeException('MCP database writes are prohibited.');
        }
    }
}
