<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\EmailSignInController;
use App\Mail\SignInLinkMail;
use App\Models\AccountToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class EmailSignInTest extends TestCase
{
    use RefreshDatabase;

    protected const string APP_URL = 'https://rss.example';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'mail.configured' => true,
            'app.url' => self::APP_URL,
            'rss_auth.email.enabled' => true,
            'rss_auth.email.allowed' => '',
            'rss_auth.email.allow_all' => true,
        ]);
        Mail::fake();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function emailUser(string $email, array $attributes = []): User
    {
        return User::factory()->email()->create(['email' => $email, 'auth_subject' => $email, ...$attributes]);
    }

    protected function requestLink(string $email): TestResponse
    {
        return $this->postJson('/auth/email', ['email' => $email]);
    }

    /**
     * The tokens of the queued sign-in links, oldest first.
     * @return string[]
     */
    protected function sentTokens(?string $to = null): array
    {
        return Mail::queued(SignInLinkMail::class)
            ->filter(fn (SignInLinkMail $mail) => $to === null || $mail->hasTo($to))
            ->map(fn (SignInLinkMail $mail) => Str::after($mail->url, self::APP_URL . '/auth/email/'))
            ->values()
            ->all();
    }

    protected function linkFor(string $email): string
    {
        $this->requestLink($email)->assertOk();
        $tokens = $this->sentTokens($email);
        $this->assertNotEmpty($tokens, "No link sent to {$email}");

        return end($tokens);
    }

    protected function useLink(string $token, bool $remember = false): TestResponse
    {
        return $this->postJson('/auth/email/' . $token, ['remember' => $remember]);
    }

    /**
     * Continue as a new browser session, as on another device.
     */
    protected function newBrowser(): void
    {
        $this->flushSession();
        Auth::forgetGuards();
    }

    public function test_known_address_gets_one_link_after_normalizing(): void
    {
        $this->emailUser('alice@example.com');

        $this->requestLink('Alice@Example.com ')->assertOk()->assertExactJson(['message' => 'Check your inbox. If this address may sign in, a link is on its way.']);

        Mail::assertQueuedCount(1);
        $this->assertCount(1, $this->sentTokens('alice@example.com'));
        Mail::assertNothingSent();
    }

    public function test_address_not_allowed_gets_the_same_answer_and_no_mail(): void
    {
        config(['rss_auth.email.allow_all' => false, 'rss_auth.email.allowed' => '@example.com']);

        $this->requestLink('mallory@other.example')->assertOk()->assertExactJson(['message' => EmailSignInController::SENT]);

        Mail::assertNothingQueued();
    }

    public function test_domain_entry_admits_its_addresses(): void
    {
        config(['rss_auth.email.allow_all' => false, 'rss_auth.email.allowed' => '@example.com']);

        $this->requestLink('bob@example.com')->assertOk()->assertExactJson(['message' => EmailSignInController::SENT]);

        $this->assertCount(1, $this->sentTokens('bob@example.com'));
    }

    public function test_closed_by_default_sends_nothing_and_logs_why(): void
    {
        Log::spy();
        config(['rss_auth.email.allow_all' => false, 'rss_auth.email.allowed' => '']);

        $this->requestLink('alice@example.com')->assertOk()->assertExactJson(['message' => EmailSignInController::SENT]);

        Mail::assertNothingQueued();
        Log::shouldHaveReceived('warning')->with('Email sign-in admits nobody yet. Set AUTH_EMAIL_ALLOWED or AUTH_EMAIL_ALLOW_ALL=true.');
    }

    public function test_invalid_address_is_refused(): void
    {
        $this->requestLink('not-an-address')->assertUnprocessable()->assertJsonValidationErrors(['email' => 'Enter a valid email address.']);
        $this->requestLink('')->assertUnprocessable()->assertJsonValidationErrors(['email' => 'Enter a valid email address.']);

        Mail::assertNothingQueued();
    }

    public function test_fourth_request_for_one_address_sends_no_mail(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->requestLink('alice@example.com')->assertOk()->assertExactJson(['message' => EmailSignInController::SENT]);
        }

        $this->assertCount(3, $this->sentTokens('alice@example.com'));

        $this->travel(16)->minutes();
        $this->requestLink('alice@example.com')->assertOk();
        $this->assertCount(4, $this->sentTokens('alice@example.com'));
    }

    public function test_eleventh_request_from_one_ip_sends_no_mail(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->requestLink("user{$i}@example.com")->assertOk()->assertExactJson(['message' => EmailSignInController::SENT]);
        }

        $this->assertCount(10, $this->sentTokens());
        $this->assertCount(0, $this->sentTokens('user11@example.com'));
    }

    public function test_link_is_on_app_url_despite_forged_host_headers(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.2'])
            ->withHeaders(['Host' => 'evil.example', 'X-Forwarded-Host' => 'evil.example'])
            ->postJson('/auth/email', ['email' => 'alice@example.com'])
            ->assertOk();

        $mail = Mail::queued(SignInLinkMail::class)->sole();
        $this->assertStringStartsWith(self::APP_URL . '/auth/email/', $mail->url);
        $mail->assertSeeInHtml('href="' . $mail->url . '"', false);
        $mail->assertDontSeeInHtml('evil.example');
    }

    public function test_only_the_hash_of_the_token_is_stored(): void
    {
        $token = $this->linkFor('alice@example.com');

        $row = AccountToken::query()->sole();
        $this->assertEquals('alice@example.com', $row->email);
        $this->assertEquals(hash('sha256', $token), $row->token_hash);
        $this->assertStringNotContainsString($token, json_encode(AccountToken::query()->get()->makeVisible('token_hash')->toArray()));
    }

    public function test_opening_a_link_shows_the_confirmation_without_signing_in(): void
    {
        $token = $this->linkFor('alice@example.com');

        // A mail scanner opens it first, twice
        $this->get('/auth/email/' . $token)->assertOk();
        $this->get('/auth/email/' . $token)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('purpose', 'sign_in')
            ->where('email', 'alice@example.com')
            ->where('action', 'auth/email/' . $token)
            ->where('error', null));
        $this->assertGuest();
        $this->assertNull(AccountToken::query()->sole()->used_at);

        // The recipient can still use it
        $this->newBrowser();
        $this->useLink($token)->assertOk()->assertJson(['redirect' => url('/')]);
        $this->assertAuthenticated();
    }

    public function test_link_works_in_another_browser(): void
    {
        $token = $this->linkFor('alice@example.com');

        $this->newBrowser();
        $this->get('/auth/email/' . $token)->assertOk();
        $this->useLink($token)->assertOk();

        $this->assertEquals('alice@example.com', Auth::user()?->email);
    }

    public function test_first_sign_in_creates_a_verified_email_account(): void
    {
        $token = $this->linkFor('dana@example.org');
        $this->assertEquals(0, User::query()->count());

        $this->useLink($token)->assertOk()->assertJson(['redirect' => url('/')]);

        $user = User::query()->sole();
        $this->assertEquals([User::EMAIL, 'dana@example.org', 'dana@example.org', 'dana'], [$user->auth_provider, $user->auth_subject, $user->email, $user->name]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->last_login_at);
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Posts')->has('feeds', 0));
    }

    public function test_known_address_signs_into_its_account(): void
    {
        $user = $this->emailUser('alice@example.com', ['name' => 'Alice', 'last_login_at' => now()->subWeek()]);
        $token = $this->linkFor('alice@example.com');
        $this->assertEquals($user->id, AccountToken::query()->sole()->user_id);

        $this->useLink($token)->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertEquals(1, User::query()->count());
        $this->assertEquals('Alice', $user->refresh()->name);
        $this->assertTrue($user->last_login_at->isToday());
    }

    public function test_same_address_as_an_oidc_user_gets_a_separate_account(): void
    {
        $oidc = User::factory()->oidc()->create(['email' => 'erin@example.com', 'email_verified_at' => now()]);
        $oidc->starredPosts()->create([
            'url' => 'https://example.com/a',
            'title' => 'OIDC star',
            'description' => '',
            'published_at' => 10,
            'feed' => ['name' => 'Tech News', 'color' => '#F00', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'starred_at' => 10,
        ]);

        $this->useLink($this->linkFor('erin@example.com'))->assertOk();

        $user = Auth::user();
        $this->assertInstanceOf(User::class, $user);
        $this->assertNotEquals($oidc->id, $user->id);
        $this->assertEquals(User::EMAIL, $user->auth_provider);
        $this->assertEquals(0, $user->starredPosts()->count());
    }

    public function test_redirects_to_the_page_that_asked_for_a_login(): void
    {
        $this->get('/t/News')->assertRedirect(url('login'));

        $this->useLink($this->linkFor('alice@example.com'))->assertOk()->assertJson(['redirect' => url('/t/News')]);
    }

    public function test_link_signs_in_only_once(): void
    {
        $token = $this->linkFor('alice@example.com');
        $this->useLink($token)->assertOk();

        $this->newBrowser();
        $this->get('/auth/email/' . $token)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('EmailLink')
            ->where('email', null)
            ->where('error', 'This sign-in link has expired. Request a new one.'));
        $this->useLink($token)->assertUnprocessable()->assertExactJson(['message' => EmailSignInController::EXPIRED]);
        $this->assertGuest();
    }

    public function test_expired_link_is_refused(): void
    {
        $token = $this->linkFor('alice@example.com');

        $this->travel(16)->minutes();

        $this->get('/auth/email/' . $token)->assertInertia(fn (Assert $page) => $page->where('error', EmailSignInController::EXPIRED));
        $this->useLink($token)->assertUnprocessable()->assertExactJson(['message' => EmailSignInController::EXPIRED]);
        $this->assertGuest();
        $this->assertEquals(0, User::query()->count());
    }

    public function test_newer_link_replaces_the_earlier_one(): void
    {
        $first = $this->linkFor('alice@example.com');
        $second = $this->linkFor('alice@example.com');

        $this->useLink($first)->assertUnprocessable()->assertExactJson(['message' => EmailSignInController::EXPIRED]);
        $this->assertGuest();
        $this->useLink($second)->assertOk();
        $this->assertAuthenticated();
    }

    public function test_address_removed_from_the_allowlist_cannot_use_an_earlier_link(): void
    {
        config(['rss_auth.email.allow_all' => false, 'rss_auth.email.allowed' => 'carol@example.com']);
        $this->emailUser('carol@example.com');
        $token = $this->linkFor('carol@example.com');

        config(['rss_auth.email.allowed' => 'dave@example.com']);

        $this->useLink($token)->assertUnprocessable()->assertExactJson(['message' => 'This address is not allowed to use this site.']);
        $this->assertGuest();
    }

    public function test_remember_cookie_of_an_email_user_expires_after_the_session_days(): void
    {
        $response = $this->useLink($this->linkFor('alice@example.com'), remember: true)->assertOk();
        $name = Auth::guard()->getRecallerName();
        $value = $response->getCookie($name)->getValue();

        // Within AUTH_EMAIL_SESSION_DAYS a new browser session is signed in by the cookie alone
        $this->newBrowser();
        $this->withCookie($name, $value)->get('/settings')->assertOk();

        // After it, the user has to request a new link
        $this->travel(31)->days();
        $this->newBrowser();
        $this->withCookie($name, $value)->get('/settings')->assertRedirect(url('login'));
        $this->assertGuest();
    }

    public function test_without_stay_signed_in_no_remember_cookie_is_set(): void
    {
        $response = $this->useLink($this->linkFor('alice@example.com'))->assertOk();

        $this->assertNull($response->getCookie(Auth::guard()->getRecallerName()));
    }

    public function test_login_page_offers_the_email_form_when_enabled(): void
    {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->where('email', true));
    }

    public function test_enabled_without_a_mailer_shows_no_form_and_no_endpoints(): void
    {
        config(['mail.configured' => false]);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('email', false));
        $this->requestLink('alice@example.com')->assertNotFound();
    }

    public function test_not_enabled_shows_no_form_and_no_endpoints(): void
    {
        $token = AccountToken::issue(AccountToken::SIGN_IN, 'alice@example.com');
        config(['rss_auth.email.enabled' => false]);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('email', false));
        $this->requestLink('alice@example.com')->assertNotFound();
        $this->get('/auth/email/' . $token)->assertNotFound();
        $this->useLink($token)->assertNotFound();
        Mail::assertNothingQueued();
        $this->assertGuest();
    }
}
