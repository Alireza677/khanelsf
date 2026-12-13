<?php

return [
    'enabled' => (bool) env('KING_MCP_ENABLED', false),
    'installation_id' => env('KING_MCP_INSTALLATION_ID'),
    'tools' => null, // null = all implemented read tools; [] = deny all.
    'requests_per_minute' => 60,
    'ip_requests_per_minute' => 180,
    'max_input_bytes' => 32768,
    'max_output_bytes' => 1048576,
    'limiter_driver' => 'file',
    'public_media_disks' => ['public'],
    // A deployment operator must explicitly opt in. No client input selects a site.
    'remote' => [
        'enabled' => (bool) env('KING_MCP_REMOTE_ENABLED', false),
        'origin' => env('KING_MCP_REMOTE_ORIGIN'),
        // Explicit IPs/CIDRs only; never trust every proxy or a client-supplied chain.
        'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_TRUSTED_PROXIES', ''))))),
        'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_ALLOWED_ORIGINS', ''))))),
    ],
];
