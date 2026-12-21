<?php

namespace App\Mcp\Tools;

use App\CMS\Application\DTOs\McpActor;

/** Shared permission inventory; adding a tool never grants an existing credential access. */
final class ToolCatalog
{
    public static function contracts(): array
    {
        return [...ReadTool::CONTRACTS, ...PageTool::CONTRACTS, ...PostTool::CONTRACTS];
    }

    public static function names(): array
    {
        return array_keys(self::contracts());
    }

    public static function enabled(string $name): bool
    {
        return isset(self::contracts()[$name]) && (! isset(PostTool::CONTRACTS[$name]) || config('king-mcp.blog_writing.enabled'))
            && (! isset(PageTool::CONTRACTS[$name]) || (str_ends_with($name, '_template') ? config('king-mcp.template_writing.enabled') : config('king-mcp.page_writing.enabled')))
            && (config('king-mcp.tools') === null || in_array($name, config('king-mcp.tools'), true));
    }

    public static function allowed(string $name, McpActor $actor): bool
    {
        return self::enabled($name) && $actor->has(self::contracts()[$name][0]) && in_array($name, $actor->token->allowed_tools ?? [], true);
    }
}
