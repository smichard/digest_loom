<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret', 'rss_auth.password_hash' => '']);
    }

    protected function signIn(string $password, bool $remember = false): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/login', ['username' => 'admin', 'password' => $password, 'remember' => $remember]);
    }

    public function test_login_page_offers_the_local_form(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->where('local', true)
            ->where('oidc', null));
    }

    public function test_correct_credentials_sign_in_and_create_the_local_account(): void
    {
        $this->signIn('secret')->assertOk()->assertJson(['redirect' => url('/')]);

        $this->assertAuthenticated();
        $user = User::query()->sole();
        $this->assertEquals([User::LOCAL, 'admin', 'admin'], [$user->auth_provider, $user->auth_subject, $user->name]);
        $this->assertNotNull($user->last_login_at);
        $this->assertFalse(Schema::hasColumn('users', 'password'));
    }

    public function test_wrong_credentials_are_refused(): void
    {
        $this->signIn('nope')->assertUnprocessable()->assertJsonValidationErrors(['username' => 'Wrong username or password.']);
        $this->postJson('/login', ['username' => 'someone', 'password' => 'secret'])->assertUnprocessable();

        $this->assertGuest();
        $this->assertEquals(0, User::query()->count());
    }

    public function test_hash_wins_over_the_plain_password(): void
    {
        config(['rss_auth.password' => 'old', 'rss_auth.password_hash' => Hash::make('new')]);

        $this->signIn('old')->assertUnprocessable();
        $this->signIn('new')->assertOk();
        $this->assertAuthenticated();
    }

    public function test_sixth_attempt_within_a_minute_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->signIn('wrong')->assertUnprocessable();
        }

        $this->signIn('secret')->assertStatus(429)->assertJsonFragment(['message' => 'Too many attempts. Try again in 60 seconds.']);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->signIn('secret')->assertOk();
    }

    public function test_rotating_forwarded_for_from_a_trusted_proxy_still_hits_the_account_limit(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->withHeader('X-Forwarded-For', "192.168.1.{$i}");
            $this->signIn('wrong')->assertUnprocessable();
        }

        $this->withHeader('X-Forwarded-For', '192.168.1.100');
        $this->signIn('secret')->assertStatus(429)->assertJsonFragment(['message' => 'Too many attempts. Try again in 900 seconds.']);
        $this->assertGuest();

        $this->travel(901)->seconds();
        $this->signIn('secret')->assertOk();
    }

    /**
     * The decrypted remember cookie a response set, as name and value.
     * @return array{string, string}
     */
    protected function rememberCookie(\Illuminate\Testing\TestResponse $response): array
    {
        $name = Auth::guard()->getRecallerName();
        $cookie = $response->getCookie($name);
        $this->assertNotNull($cookie, 'No remember cookie set');

        return [$name, $cookie->getValue()];
    }

    public function test_sign_out_ends_the_session_and_removes_the_remember_cookie(): void
    {
        [$name, $value] = $this->rememberCookie($this->signIn('secret', remember: true)->assertOk());

        // A fresh guard per request, as in production, so the logout request sees the remember cookie
        Auth::forgetGuards();
        $response = $this->withCredentials()->withCookie($name, $value)->postJson('/logout')->assertOk()->assertJson(['redirect' => url('login')]);

        $this->assertGuest();
        $this->assertTrue($response->getCookie($name, false)->isCleared());
    }

    public function test_changed_password_invalidates_remember_cookies(): void
    {
        [$name, $value] = $this->rememberCookie($this->signIn('secret', remember: true)->assertOk());

        // A new browser session that only has the remember cookie
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($name, $value)->get('/login')->assertRedirect(url('/'));

        $this->flushSession();
        Auth::forgetGuards();
        config(['rss_auth.password' => 'changed']);
        $this->withCookie($name, $value)->get('/login')->assertOk();
    }

    public function test_hash_password_command_prints_a_usable_hash(): void
    {
        Artisan::call('rss:hash-password', ['password' => 'correct horse']);

        $this->assertTrue(Hash::check('correct horse', trim(Artisan::output())));
    }
}
