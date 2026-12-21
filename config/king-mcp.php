<?php

return [
    'enabled' => (bool) env('KING_MCP_ENABLED', false),
    'installation_id' => env('KING_MCP_INSTALLATION_ID'),
    'tools' => null, // null = all enabled tools, still requiring explicit credential scopes/tools.
    'template_writing' => ['enabled' => (bool) env('KING_MCP_TEMPLATE_WRITING_ENABLED', false)],
    'page_writing' => ['enabled' => (bool) env('KING_MCP_PAGE_WRITING_ENABLED', false)],
    'blog_writing' => [
        'enabled' => (bool) env('KING_MCP_BLOG_WRITING_ENABLED', false),
        // Only authorized article-content tools may exceed the ordinary 32 KiB envelope.
        'max_request_bytes' => 1048576,
        'max_content_bytes' => 262144,
    ],
    'requests_per_minute' => 60,
    'ip_requests_per_minute' => 180,
    'max_input_bytes' => 32768,
    'max_output_bytes' => 1048576,
    'limiter_driver' => 'file',
    'public_media_disks' => ['public'],
    // Deployment configuration only. The admin page never edits environment files.
    'oauth' => [
        'enabled' => (bool) env('KING_MCP_OAUTH_ENABLED', false),
        'scopes' => [...['site:read', 'catalog:read', 'pages:read', 'templates:read', 'media:read', 'actions:read', 'links:read'], ...array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_PAGE_WRITING_SCOPES', '').','.env('KING_MCP_TEMPLATE_WRITING_SCOPES', '').','.env('KING_MCP_BLOG_WRITING_SCOPES', '')))))],
        'record_grants' => null, // Same contract as existing MCP credentials; [] denies all records.
        'redirect_uris' => array_values(array_filter(array_map('trim', explode(',', (string) env('KING_MCP_OAUTH_REDIRECT_URIS', ''))))),
        'access_minutes' => 15,
        // null = new grants last until revocation/policy change; access tokens still expire and rotate.
        // A numeric deployment limit remains absolute, including on refresh. Existing deadlines are preserved.
        'connection_days' => env('KING_MCP_OAUTH_CONNECTION_DAYS'),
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
