<?php

use App\Mcp\Servers\ReaderServer;
use Laravel\Mcp\Facades\Mcp;

// Outside the web group on purpose: no session and no CSRF, the bearer token authenticates each request. The token
// middleware answers 404 when MCP_ENABLED is off, then the per-token rate limit applies.
Route::middleware(['mcp.token', 'throttle:mcp'])->group(function () {
    Mcp::web('/mcp', ReaderServer::class);
});
