<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Browsers signed in as the local account are signed out when that account is removed, renamed or gets a new password.
 */
final class StaleLocalSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret', 'rss_auth.password_hash' => '']);
    }

    protected function signIn(bool $remember = false): TestResponse
    {
        $response = $this->postJson('/login', ['username' => 'admin', 'password' => 'secret', 'remember' => $remember])->assertOk();
        // The first checked request records the account's fingerprint in the session
        $this->nextRequest()->get('/')->assertOk();

        return $response;
    }

    /**
     * A fresh guard per request, as in production, so the user is read from the session or remember cookie again.
     */
    protected function nextRequest(): static
    {
        Auth::forgetGuards();

        return $this;
    }

    /**
     * A new browser session that only has the remember cookie.
     */
    protected function onlyRememberCookie(TestResponse $login): static
    {
        $name = Auth::guard()->getRecallerName();
        $value = $login->getCookie($name)->getValue();
        $this->flushSession();
        $this->nextRequest()->withCookie($name, $value)->get('/')->assertOk();

        return $this;
    }

    public function test_unchanged_account_stays_signed_in(): void
    {
        $this->signIn();

        $this->nextRequest()->get('/')->assertOk();
        $this->nextRequest()->getJson('/settings/account')->assertOk();
    }

    public function test_removed_account_signs_out_an_open_session(): void
    {
        $this->signIn();
        $admin = User::query()->sole();
        $admin->starredPosts()->create(['url' => 'https://example.com/a', 'title' => 'A', 'description' => '', 'published_at' => 1, 'starred_at' => 1, 'feed' => [], 'feeds' => []]);

        config(['rss_auth.username' => '', 'rss_auth.password' => '']);

        $this->nextRequest()->get('/')->assertRedirect(url('login'));
        $this->assertGuest();
        $this->assertEquals(1, $admin->starredPosts()->count());
    }

    public function test_removed_account_answers_json_with_401(): void
    {
        $this->signIn();

        config(['rss_auth.username' => '', 'rss_auth.password' => '']);

        $this->nextRequest()->getJson('/settings/account')->assertUnauthorized();
    }

    public function test_removed_username_signs_out_a_remembered_browser(): void
    {
        $this->onlyRememberCookie($this->signIn(remember: true));

        config(['rss_auth.username' => '']);

        $this->nextRequest()->get('/')->assertRedirect(url('login'));
    }

    public function test_renamed_username_signs_out_the_old_account(): void
    {
        $this->signIn();

        config(['rss_auth.username' => 'barry']);

        $this->nextRequest()->get('/')->assertRedirect(url('login'));
    }

    public function test_changed_password_signs_out_an_open_session(): void
    {
        $this->signIn();

        config(['rss_auth.password' => 'changed']);

        $this->nextRequest()->get('/')->assertRedirect(url('login'));
    }

    public function test_oidc_users_stay_signed_in_when_the_local_account_is_removed(): void
    {
        $this->actingAsUser(User::factory()->oidc()->create());
        $this->get('/')->assertOk();

        config(['rss_auth.username' => '', 'rss_auth.password' => '']);

        $this->get('/')->assertOk();
    }
}
