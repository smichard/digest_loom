<?php

namespace App\Mcp;

use Generator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Methods\CallTool;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Transport\JsonRpcRequest;
use Laravel\Mcp\Transport\JsonRpcResponse;
use Throwable;

/**
 * The tools/call method with one log line per call: tool name, account ID and outcome. Never the token, the arguments
 * or the result, which hold the user's posts.
 */
class LoggedCallTool extends CallTool
{
    public function handle(JsonRpcRequest $request, ServerContext $context): Generator|JsonRpcResponse
    {
        $name = Str::limit((string) ($request->params['name'] ?? ''), 100, '');

        try {
            $response = parent::handle($request, $context);
        } catch (Throwable $exception) {
            $this->log($name, 'error');
            throw $exception;
        }

        $failed = $response instanceof JsonRpcResponse && ($response->toArray()['result']['isError'] ?? false);
        $this->log($name, $failed ? 'error' : 'ok');

        return $response;
    }

    protected function log(string $tool, string $outcome): void
    {
        Log::info('mcp tool call', ['tool' => $tool, 'account' => Auth::id(), 'outcome' => $outcome]);
    }
}
