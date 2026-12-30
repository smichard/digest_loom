<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tokens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = app(Tokens::class)->createFor($this->user);
    }

    protected function initialize(?string $token): TestResponse
    {
        $headers = ['Accept' => 'application/json, text/event-stream'];
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        return $this->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
            'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1']],
        ], $headers);
    }

    public function test_a_valid_token_reaches_the_server(): void
    {
        $this->initialize($this->token)->assertOk()->assertJsonPath('result.serverInfo.name', 'Digest Loom');
    }

    public function test_the_session_is_not_used(): void
    {
        $response = $this->initialize($this->token)->assertOk();

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_no_token_is_refused_with_the_mcp_challenge(): void
    {
        $this->initialize(null)->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", error="invalid_token"')
            ->assertJsonPath('error.message', 'Missing or invalid MCP token. Copy it from Settings → AI.');
    }

    public function test_malformed_and_unknown_tokens_are_refused(): void
    {
        $this->initialize('nonsense')->assertUnauthorized();
        $this->initialize(substr($this->token, strlen(Tokens::PREFIX)))->assertUnauthorized();
        $this->initialize(Tokens::PREFIX . str_repeat('A', 43))->assertUnauthorized();
    }

    public function test_a_regenerated_token_replaces_the_old_one(): void
    {
        $new = app(Tokens::class)->regenerate($this->user);

        $this->initialize($this->token)->assertUnauthorized();
        $this->initialize($new)->assertOk();
    }

    public function test_last_used_is_recorded_at_most_once_a_minute(): void
    {
        $this->assertNull($this->user->mcpToken()->first()->last_used_at);

        $this->initialize($this->token)->assertOk();
        $first = $this->user->mcpToken()->first()->last_used_at;
        $this->assertNotNull($first);

        $this->travel(30)->seconds();
        $this->initialize($this->token)->assertOk();
        $this->assertEquals($first, $this->user->mcpToken()->first()->last_used_at);

        $this->travel(61)->seconds();
        $this->initialize($this->token)->assertOk();
        $this->assertTrue($this->user->mcpToken()->first()->last_used_at->gt($first));
    }

    public function test_the_users_switch_off_gives_403_and_keeps_the_token(): void
    {
        $this->user->mcpToken()->update(['enabled' => false]);

        $this->initialize($this->token)->assertForbidden()->assertJsonPath('error.message', 'MCP access is switched off for this account. Switch it on in Settings → AI.');
        $this->assertNull($this->user->mcpToken()->first()->last_used_at);

        $this->user->mcpToken()->update(['enabled' => true]);
        $this->initialize($this->token)->assertOk();
    }

    public function test_the_operators_switch_off_gives_404_even_with_a_valid_token(): void
    {
        config(['mcp.enabled' => false]);

        $this->initialize($this->token)->assertNotFound();
        $this->initialize(null)->assertNotFound();
        $this->get('/mcp')->assertNotFound();
        $this->assertNull($this->user->mcpToken()->first()->last_used_at);

        config(['mcp.enabled' => true]);
        $this->initialize($this->token)->assertOk();
    }

    public function test_a_suspended_account_is_refused(): void
    {
        $this->user->forceFill(['suspended_at' => now()])->save();

        $this->initialize($this->token)->assertForbidden()->assertJsonPath('error.message', User::SUSPENDED_MESSAGE);
    }

    public function test_the_rate_limit_is_per_token(): void
    {
        $other = User::factory()->create();
        $otherToken = app(Tokens::class)->createFor($other);

        for ($i = 0; $i < 60; $i++) {
            $this->initialize($this->token)->assertOk();
        }
        $limited = $this->initialize($this->token)->assertStatus(429)->assertHeader('Retry-After');
        $this->assertStringContainsString('Slow down', $limited->json('error.message'));
        $this->assertStringContainsString($limited->headers->get('Retry-After'), $limited->json('error.message'));

        $this->initialize($otherToken)->assertOk();
    }

    public function test_the_rate_limit_follows_the_setting(): void
    {
        config(['limits.rate.mcp' => 2]);

        $this->initialize($this->token)->assertOk();
        $this->initialize($this->token)->assertOk();
        $this->initialize($this->token)->assertStatus(429);
    }

    public function test_failed_attempts_are_limited_per_ip_and_valid_tokens_are_not_affected(): void
    {
        config(['limits.rate.mcp' => 3]);

        for ($i = 0; $i < 3; $i++) {
            $this->initialize('mcp_dl_' . str_repeat('A', 43))->assertUnauthorized();
        }
        $limited = $this->initialize('mcp_dl_' . str_repeat('B', 43))->assertStatus(429)->assertHeader('Retry-After');
        $this->assertStringContainsString('too many failed attempts', $limited->json('error.message'));
        // A valid token from that IP is not held back by the failures
        $this->initialize($this->token)->assertOk();

        $this->travel(61)->seconds();
        $this->initialize('mcp_dl_' . str_repeat('C', 43))->assertUnauthorized();
    }

    public function test_valid_requests_do_not_count_as_failures(): void
    {
        config(['limits.rate.mcp' => 100]);

        for ($i = 0; $i < 5; $i++) {
            $this->initialize($this->token)->assertOk();
        }
        $this->initialize('nonsense')->assertUnauthorized();
        $this->initialize($this->token)->assertOk();
    }
}
