<?php

namespace App\Http\Controllers;

use App\Mcp\Tokens;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The actions of the AI menu's MCP block. Both are 404 when the operator switched MCP off.
 */
class McpSettingsController extends Controller
{
    public function __construct(
        protected Tokens $tokens,
    ) {
    }

    /**
     * Replace the token; the old one stops working at once. The full new token is in this response only.
     */
    public function regenerate(): JsonResponse
    {
        abort_unless(config('mcp.enabled'), 404);

        return response()->json(['token' => $this->tokens->regenerate($this->currentUser())]);
    }

    /**
     * The user's own switch for MCP access. A switched-off token is refused but kept.
     */
    public function setEnabled(Request $request): Response
    {
        abort_unless(config('mcp.enabled'), 404);
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        $user = $this->currentUser();
        $this->tokens->createFor($user);
        $user->mcpToken()->update(['enabled' => $enabled]);

        return response()->noContent();
    }
}
