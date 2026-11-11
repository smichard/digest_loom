<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\ReaderServer;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Tests\TestCase;

class LogProbeTool extends Tool
{
    public function handle(Request $request): Response
    {
        return $request->get('text') === 'fail' ? Response::error('Secret post text') : Response::text('Secret post text');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['text' => $schema->string()->required()];
    }
}

class LogProbeServer extends ReaderServer
{
    protected array $tools = [LogProbeTool::class];
}

class McpToolLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tool_call_logs_one_line_without_content(): void
    {
        Log::spy();
        $user = User::factory()->create();

        LogProbeServer::actingAs($user)->tool(LogProbeTool::class, ['text' => 'My private note'])->assertOk();

        Log::shouldHaveReceived('info')->once()->withArgs(function (string $message, array $context) use ($user) {
            return $message === 'mcp tool call'
                && $context === ['tool' => 'log-probe-tool', 'account' => $user->id, 'outcome' => 'ok']
                && !str_contains(json_encode($context), 'private');
        });
    }

    public function test_a_failed_call_is_logged_as_an_error(): void
    {
        Log::spy();
        $user = User::factory()->create();

        LogProbeServer::actingAs($user)->tool(LogProbeTool::class, ['text' => 'fail']);

        Log::shouldHaveReceived('info')->once()->withArgs(fn (string $message, array $context) => $context['outcome'] === 'error');
    }
}
