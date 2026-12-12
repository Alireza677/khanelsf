<?php

return [
    // The pinned 0.x transport is deliberately restricted to local/testing.
    'enabled' => (bool) env('KING_MCP_ENABLED', false),
    'installation_id' => env('KING_MCP_INSTALLATION_ID'),
    'tools' => null, // null = all implemented read tools; [] = deny all.
    'requests_per_minute' => 60,
    'max_input_bytes' => 32768,
    'max_output_bytes' => 1048576,
    'limiter_driver' => 'file',
    'public_media_disks' => ['public'],
];
