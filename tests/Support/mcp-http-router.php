<?php

use Illuminate\Http\Request;

// Test fixture router: never reads deployment credentials or uses the site's DB.
$app = require __DIR__.'/mcp-client-bootstrap.php';
$app->handleRequest(Request::capture());
