<?php

namespace Tests\Feature\Mcp;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Tests\TestCase;

#[Description('Echoes the text back.')]
class ProbeEchoTool extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::text('echo: ' . $request->get('text'));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['text' => $schema->string()->required()];
    }
}

class ProbeServer extends Server
{
    protected array $tools = [ProbeEchoTool::class];
}

/**
 * Confirms laravel/mcp serves the Streamable HTTP transport on this Laravel and PHP version (design decision 1).
 */
class McpPackageTest extends TestCase
{
    public function test_a_scripted_client_session_works(): void
    {
        Mcp::web('/mcp-probe', ProbeServer::class);

        $init = $this->rpc(1, 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1']]);
        $init->assertOk()->assertJsonPath('result.serverInfo.name', 'Laravel MCP Server');
        $this->assertArrayHasKey('tools', $init->json('result.capabilities'));

        $this->rpc(2, 'tools/list')->assertOk()->assertJsonPath('result.tools.0.name', 'probe-echo-tool');

        $this->rpc(3, 'tools/call', ['name' => 'probe-echo-tool', 'arguments' => ['text' => 'hi']])
            ->assertOk()->assertJsonPath('result.content.0.text', 'echo: hi');
    }

    protected function rpc(int $id, string $method, array $params = [])
    {
        return $this->postJson('/mcp-probe', ['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => (object) $params], ['Accept' => 'application/json, text/event-stream']);
    }
}
