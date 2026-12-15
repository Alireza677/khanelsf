<?php

namespace App\Mcp\Security;

use RuntimeException;

final class McpReadOnlyGuard
{
    public bool $active = false;

    /** Only the authorized page application service opens this bounded persistence section. */
    public function pageMutation(callable $operation): mixed
    {
        $previous = $this->active;
        $this->active = false;
        try {
            return $operation();
        } finally {
            $this->active = $previous;
        }
    }

    public function check(string $sql): void
    {
        if ($this->active && ! preg_match('/\A\s*select\b/i', $sql)) {
            throw new RuntimeException('MCP database writes are prohibited.');
        }
    }
}
