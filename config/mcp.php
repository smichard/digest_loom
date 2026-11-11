<?php

/*
 * The package's own settings (config/mcp.php of laravel/mcp) are merged in; only what this application sets is here.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | MCP server
    |--------------------------------------------------------------------------
    |
    | MCP_ENABLED switches the MCP server off for the whole installation: /mcp
    | answers 404 and the AI menu has no MCP block. Each user also has a switch
    | of their own in the AI menu.
    |
    */

    'enabled' => (bool) env('MCP_ENABLED', true),

];
