<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tokens;
use App\Models\McpToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class McpTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_token_has_the_prefix_and_256_bits(): void
    {
        $token = app(Tokens::class)->createFor(User::factory()->create());

        $this->assertMatchesRegularExpression('/^mcp_dl_[A-Za-z0-9_-]{43}$/', $token);
    }

    public function test_only_a_hash_and_the_last_four_characters_are_stored(): void
    {
        $user = User::factory()->create();
        $token = app(Tokens::class)->createFor($user);

        $row = $user->mcpToken()->first();
        $this->assertSame(hash('sha256', $token), $row->token_hash);
        $this->assertSame(substr($token, -4), $row->hint);
        $this->assertTrue($row->enabled);
        $this->assertNull($row->last_used_at);
        $this->assertStringNotContainsString($token, json_encode(McpToken::query()->get()->makeVisible('token_hash')->toArray()));
        $this->assertArrayNotHasKey('token_hash', $row->toArray());
    }

    public function test_there_is_one_token_per_user(): void
    {
        $user = User::factory()->create();
        $tokens = app(Tokens::class);

        $this->assertNotNull($tokens->createFor($user));
        $this->assertNull($tokens->createFor($user));
        $tokens->regenerate($user);

        $this->assertSame(1, McpToken::query()->where('user_id', $user->id)->count());
    }

    public function test_regenerating_stops_the_old_token_and_keeps_the_switch(): void
    {
        $user = User::factory()->create();
        $tokens = app(Tokens::class);
        $old = $tokens->createFor($user);
        $user->mcpToken()->update(['enabled' => false]);

        $new = $tokens->regenerate($user->refresh());

        $this->assertNotSame($old, $new);
        $this->assertNull($tokens->find($old));
        $this->assertSame($user->id, $tokens->find($new)->user_id);
        $this->assertFalse($user->mcpToken()->first()->enabled);
    }

    public function test_find_refuses_a_token_without_the_prefix(): void
    {
        $user = User::factory()->create();
        $token = app(Tokens::class)->createFor($user);

        $this->assertNull(app(Tokens::class)->find(substr($token, strlen(Tokens::PREFIX))));
        $this->assertNull(app(Tokens::class)->find(''));
    }

    public function test_deleting_the_user_deletes_the_token(): void
    {
        $user = User::factory()->create();
        app(Tokens::class)->createFor($user);

        $user->delete();

        $this->assertSame(0, McpToken::query()->count());
    }
}
