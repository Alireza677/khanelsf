<?php

namespace App\Mcp\Security;

use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Cache;

/** Security counters must not write through the CMS's default database cache. */
final class McpRateLimiter extends RateLimiter
{
    public function __construct()
    {
        parent::__construct(Cache::build(['driver' => app()->environment('testing') && config('king-mcp.limiter_driver') === 'array' ? 'array' : 'file',
            'path' => storage_path('framework/cache/king-mcp'), 'lock_path' => storage_path('framework/cache/king-mcp')]));
    }
}
