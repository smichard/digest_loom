<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tokens;
use App\Models\McpToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class McpSettingsTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
    }

    public function test_the_first_visit_creates_the_token_and_shows_it_in_full(): void
    {
        $this->assertNull($this->user->mcpToken()->first());

        $response = $this->get('/settings/ai')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('mcp.url', url('mcp'))
            ->where('mcp.enabled', true)
            ->where('mcp.last_used_at', null)
            ->where('mcp.rate_per_minute', 60)
            ->where('mcp.token', fn (string $token) => preg_match('/^mcp_dl_[A-Za-z0-9_-]{43}$/', $token) === 1)
            ->has('mcp.issued_at'));

        $token = $response->viewData('page')['props']['mcp']['token'];
        $this->assertSame(substr($token, -4), $this->user->mcpToken()->first()->hint);
        $this->assertSame($this->user->id, app(Tokens::class)->find($token)->user_id);
    }

    public function test_the_second_visit_only_shows_the_hint(): void
    {
        $this->get('/settings/ai');
        $hint = $this->user->mcpToken()->first()->hint;

        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('mcp.token', null)->where('mcp.hint', $hint));
        $this->assertSame(1, McpToken::query()->count());
    }

    public function test_the_last_used_time_is_shown(): void
    {
        $this->get('/settings/ai');
        $this->user->mcpToken()->update(['last_used_at' => '2026-11-12 09:30:00']);

        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('mcp.last_used_at', '2026-11-12T09:30:00+00:00'));
    }

    public function test_regenerating_returns_the_new_token_once_and_stops_the_old_one(): void
    {
        $old = $this->get('/settings/ai')->viewData('page')['props']['mcp']['token'];

        $new = $this->postJson('/settings/ai/mcp-token')->assertOk()->json('token');

        $this->assertNotSame($old, $new);
        $this->assertNull(app(Tokens::class)->find($old));
        $this->assertSame($this->user->id, app(Tokens::class)->find($new)->user_id);
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('mcp.token', null)->where('mcp.hint', substr($new, -4)));
    }

    public function test_the_users_switch(): void
    {
        $this->get('/settings/ai');

        $this->postJson('/settings/ai/mcp-enabled', ['enabled' => false])->assertNoContent();
        $this->assertFalse($this->user->mcpToken()->first()->enabled);
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('mcp.enabled', false));

        $token = $this->postJson('/settings/ai/mcp-token')->json('token');
        $this->assertFalse($this->user->mcpToken()->first()->enabled);
        $this->assertNotNull(app(Tokens::class)->find($token));

        $this->postJson('/settings/ai/mcp-enabled', ['enabled' => true])->assertNoContent();
        $this->assertTrue($this->user->mcpToken()->first()->enabled);
        $this->postJson('/settings/ai/mcp-enabled', ['enabled' => 'maybe'])->assertUnprocessable();
    }

    public function test_the_plan_flags_follow_the_plan(): void
    {
        $this->enableBilling();
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('mcp.plan', ['sharing' => false, 'digest' => false]));

        $this->subscribe($this->user);
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('mcp.plan', ['sharing' => true, 'digest' => true]));
    }

    public function test_other_menus_have_no_mcp_props(): void
    {
        $this->get('/settings')->assertInertia(fn (Assert $page) => $page->where('mcp', null));
        $this->get('/settings/social')->assertInertia(fn (Assert $page) => $page->where('mcp', null));
        $this->assertNull($this->user->mcpToken()->first());
    }

    public function test_each_user_has_their_own_token(): void
    {
        $this->get('/settings/ai');
        $mine = $this->user->mcpToken()->first();

        $this->actingAsUser();
        $this->get('/settings/ai');
        $this->postJson('/settings/ai/mcp-token')->assertOk();

        $this->assertSame($mine->token_hash, $mine->fresh()->token_hash);
        $this->assertSame(2, McpToken::query()->count());
    }

    public function test_with_mcp_switched_off_by_the_operator_there_are_no_props_and_no_token(): void
    {
        config(['mcp.enabled' => false]);

        $this->get('/settings/ai')->assertOk()->assertInertia(fn (Assert $page) => $page->where('mcp', null));
        $this->postJson('/settings/ai/mcp-token')->assertNotFound();
        $this->postJson('/settings/ai/mcp-enabled', ['enabled' => false])->assertNotFound();
        $this->assertSame(0, McpToken::query()->count());

        config(['mcp.enabled' => true]);
        $this->get('/settings/ai')->assertInertia(fn (Assert $page) => $page->where('mcp.enabled', true));
    }

    public function test_signing_in_is_required(): void
    {
        auth()->logout();

        $this->postJson('/settings/ai/mcp-token')->assertUnauthorized();
        $this->postJson('/settings/ai/mcp-enabled', ['enabled' => true])->assertUnauthorized();
    }
}
