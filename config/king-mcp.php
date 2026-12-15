<?php

return [
    'enabled' => (bool) env('KING_MCP_ENABLED', false),
    'installation_id' => env('KING_MCP_INSTALLATION_ID'),
    'tools' => null, // null = all enabled tools, still requiring explicit credential scopes/tools.
    'page_writing' => ['enabled' => (bool) env('KING_MCP_PAGE_WRITING_ENABLED', false)],
    'requests_per_minute' => 60,
    'ip_requests_per_minute' => 180,
    'max_input_bytes' => 32768,
    'max_output_bytes' => 1048576,
    'limiter_driver' => 'file',
    'public_media_disks' => ['public'],
    // Deployment configuration only. The admin page never edits environment files.
    'oauth' => [
        'enabled' => (bool) env('KING_MCP_OAUTH_ENABLED', false),
        'scopes' => [...['site:read', 'catalog:read', 'pages:read', 'templates:read', 'media:read', 'actions:read', 'links:read'], ...array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_PAGE_WRITING_SCOPES', '')))))],
        'record_grants' => null, // Same contract as existing MCP credentials; [] denies all records.
        'redirect_uris' => array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_OAUTH_REDIRECT_URIS', ''))))),
        'access_minutes' => 15,
        'connection_days' => 30, // Absolute family lifetime; refresh never extends this deadline.
    ],
    // A deployment operator must explicitly opt in. No client input selects a site.
    'remote' => [
        'enabled' => (bool) env('KING_MCP_REMOTE_ENABLED', false),
        'origin' => env('KING_MCP_REMOTE_ORIGIN'),
        // Explicit IPs/CIDRs only; never trust every proxy or a client-supplied chain.
        'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_TRUSTED_PROXIES', ''))))),
        // Explicit allowlist: deployment includes this installation's canonical origin for OAuth consent.
        'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_ALLOWED_ORIGINS', ''))))),
    ],
];
