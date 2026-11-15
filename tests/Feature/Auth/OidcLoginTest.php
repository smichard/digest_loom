<?php

namespace Tests\Feature\Auth;

use App\Models\SignInCleanup;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class OidcLoginTest extends TestCase
{
    use RefreshDatabase;

    protected const string ISSUER = 'https://idp.example/realms/rss';

    protected static ?string $privateKey = null;
    protected static array $jwk = [];

    /** @var array<string, mixed> Claims the fake provider puts into the next ID token */
    protected array $tokenClaims = [];

    /** @var array<string, mixed> What the fake provider's userinfo endpoint returns */
    protected array $userinfo = ['sub' => 'user-1'];

    /** The nonce of the current sign-in, as the provider received it in the authorization request */
    protected ?string $nonce = null;

    /** The end_session_endpoint the fake provider advertises, or null for a provider without one */
    protected ?string $endSessionEndpoint = self::ISSUER . '/logout';

    /** The HTTP status of the fake provider's discovery document */
    protected int $discoveryStatus = 200;

    /** Signs the ID tokens; replaced to simulate a key the provider's JWKS doesn't publish */
    protected ?string $signingKey = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (self::$privateKey === null) {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, self::$privateKey);
            $details = openssl_pkey_get_details($key)['rsa'];
            $b64 = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
            self::$jwk = ['kty' => 'RSA', 'kid' => 'test-key', 'use' => 'sig', 'alg' => 'RS256', 'n' => $b64($details['n']), 'e' => $b64($details['e'])];
        }

        config([
            'rss_auth.oidc.issuer' => self::ISSUER,
            'rss_auth.oidc.client_id' => 'rss',
            'rss_auth.oidc.client_secret' => 'client-secret',
            'rss_auth.oidc.allowed_groups' => 'rss',
            'rss_auth.oidc.allowed_emails' => '',
            'rss_auth.oidc.allow_all' => false,
            'rss_auth.oidc.redirect_uri' => '',
        ]);

        Http::fake([
            self::ISSUER . '/.well-known/openid-configuration' => fn () => Http::response(array_filter([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER . '/auth',
                'token_endpoint' => self::ISSUER . '/token',
                'jwks_uri' => self::ISSUER . '/certs',
                'userinfo_endpoint' => self::ISSUER . '/userinfo',
                'end_session_endpoint' => $this->endSessionEndpoint,
            ]), $this->discoveryStatus),
            self::ISSUER . '/certs' => fn () => Http::response(['keys' => [self::$jwk]]),
            self::ISSUER . '/token' => fn () => Http::response(['access_token' => 'access', 'id_token' => $this->idToken(), 'token_type' => 'Bearer']),
            self::ISSUER . '/userinfo' => fn () => Http::response($this->userinfo),
        ]);
    }

    protected function idToken(): string
    {
        $claims = array_merge([
            'iss' => self::ISSUER,
            'aud' => 'rss',
            'sub' => 'user-1',
            'iat' => time(),
            'exp' => time() + 300,
            'nonce' => $this->nonce,
            'email' => 'alice@example.com',
            'name' => 'Alice Reader',
            'groups' => ['rss'],
        ], $this->tokenClaims);

        return JWT::encode(array_filter($claims, fn ($value) => $value !== null), $this->signingKey ?? self::$privateKey, 'RS256', 'test-key');
    }

    /**
     * Run the browser part of the flow: start at the app, "sign in" at the provider, come back with a code.
     * @param array<string, mixed> $claims
     */
    protected function signInThroughProvider(array $claims = [], bool $remember = false): TestResponse
    {
        $this->tokenClaims = $claims;
        $start = $this->get('/auth/oidc/redirect' . ($remember ? '?remember=1' : ''));
        $start->assertRedirect();
        parse_str(parse_url($start->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->nonce = $query['nonce'];

        return $this->get('/auth/oidc/callback?' . http_build_query(['state' => $query['state'], 'code' => 'the-code']));
    }

    public function test_sso_button_is_shown(): void
    {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('oidc.label', 'Sign in with SSO'));
    }

    public function test_redirect_uses_pkce_state_and_nonce(): void
    {
        $location = $this->get('/auth/oidc/redirect')->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith(self::ISSUER . '/auth?', $location);
        $this->assertEquals(['code', 'rss', 'S256'], [$query['response_type'], $query['client_id'], $query['code_challenge_method']]);
        $this->assertEquals(url('auth/oidc/callback'), $query['redirect_uri']);
        $this->assertEquals(session('oidc.state'), $query['state']);
        $this->assertEquals(session('oidc.nonce'), $query['nonce']);
        $expectedChallenge = rtrim(strtr(base64_encode(hash('sha256', session('oidc.verifier'), true)), '+/', '-_'), '=');
        $this->assertEquals($expectedChallenge, $query['code_challenge']);
    }

    public function test_allowed_by_group(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));

        $this->assertAuthenticated();
        $user = User::query()->sole();
        $this->assertEquals([User::OIDC, self::ISSUER . '|user-1', 'Alice Reader', 'alice@example.com'], [$user->auth_provider, $user->auth_subject, $user->name, $user->email]);
        Http::assertSent(fn (Request $request) => $request->url() === self::ISSUER . '/token' && $request['code_verifier'] !== null && $request['code'] === 'the-code');
    }

    public function test_a_returning_sign_in_clears_the_cleanup_entry(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));
        $alice = User::query()->sole();
        $this->deleteJson('/settings/account', ['confirm' => $alice->name])->assertOk();
        $this->assertSame(1, SignInCleanup::query()->count());

        Auth::forgetGuards();
        $this->flushSession();
        $this->signInThroughProvider()->assertRedirect(url('/'));

        $this->assertSame(0, SignInCleanup::query()->count());
        $this->assertSame(1, User::query()->count());
    }

    public function test_a_refused_sign_in_keeps_the_cleanup_entry(): void
    {
        SignInCleanup::query()->create([
            'auth_subject' => self::ISSUER . '|user-1',
            'provider_user_id' => 'user-1',
        ]);

        $this->signInThroughProvider(['groups' => ['other']])
            ->assertRedirect(url('login'))
            ->assertSessionHas('login_error');

        $this->assertSame(1, SignInCleanup::query()->count());
    }

    public function test_email_verified_by_the_provider_is_stored_as_verified(): void
    {
        $this->signInThroughProvider(['email' => 'frank@example.com', 'email_verified' => true])->assertRedirect(url('/'));

        $user = User::query()->sole();
        $this->assertEquals('frank@example.com', $user->email);
        $this->assertEquals(now()->getTimestamp(), $user->email_verified_at?->getTimestamp());
    }

    public function test_email_follows_the_provider_and_keeps_its_verification_time(): void
    {
        $this->signInThroughProvider(['email' => 'frank@example.com', 'email_verified' => true]);
        $verifiedAt = User::query()->sole()->email_verified_at;
        $this->post('/logout');
        Auth::forgetGuards();

        // The same verified address on a later sign-in keeps the time it was first verified
        $this->travel(2)->days();
        $this->signInThroughProvider(['email' => 'frank@example.com', 'email_verified' => 'true'])->assertRedirect(url('/'));
        $this->assertEquals($verifiedAt, User::query()->sole()->email_verified_at);
        $this->post('/logout');
        Auth::forgetGuards();

        // A new address without email_verified is stored, but not verified
        $this->signInThroughProvider(['email' => 'frank@new.example'])->assertRedirect(url('/'));
        $user = User::query()->sole();
        $this->assertEquals('frank@new.example', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->post('/logout');
        Auth::forgetGuards();

        // Verified later, it counts from that sign-in
        $this->travel(1)->days();
        $this->signInThroughProvider(['email' => 'frank@new.example', 'email_verified' => true])->assertRedirect(url('/'));
        $this->assertEquals(now()->getTimestamp(), User::query()->sole()->email_verified_at?->getTimestamp());
        $this->post('/logout');
        Auth::forgetGuards();

        // Without any email from the provider, nothing is verified
        $this->signInThroughProvider(['email' => null, 'email_verified' => true])->assertRedirect(url('/'));
        $user = User::query()->sole();
        $this->assertEquals([null, null], [$user->email, $user->email_verified_at]);
    }

    public function test_token_request_sends_the_client_credentials_unchanged(): void
    {
        config(['rss_auth.oidc.client_id' => 'rss+app@1', 'rss_auth.oidc.client_secret' => 'a+b/c%d=e f:g']);

        $this->signInThroughProvider(['aud' => 'rss+app@1'])->assertRedirect(url('/'));

        Http::assertSent(fn (Request $request) => $request->url() === self::ISSUER . '/token'
            && $request->header('Authorization') === ['Basic ' . base64_encode('rss+app@1:a+b/c%d=e f:g')]);
    }

    public function test_allowed_by_email(): void
    {
        config(['rss_auth.oidc.allowed_groups' => '', 'rss_auth.oidc.allowed_emails' => 'Alice@Example.com']);

        $this->signInThroughProvider(['groups' => [], 'email_verified' => true])->assertRedirect(url('/'));
        $this->assertAuthenticated();
    }

    public function test_allowed_by_email_verified_in_the_userinfo_response(): void
    {
        config(['rss_auth.oidc.allowed_groups' => '', 'rss_auth.oidc.allowed_emails' => 'alice@example.com']);
        $this->userinfo = ['sub' => 'user-1', 'email' => 'alice@example.com', 'email_verified' => 'true'];

        $this->signInThroughProvider(['groups' => null, 'email' => null])->assertRedirect(url('/'));
        $this->assertAuthenticated();
    }

    public function test_userinfo_is_asked_when_only_the_email_verification_is_missing(): void
    {
        config(['rss_auth.oidc.allowed_groups' => '', 'rss_auth.oidc.allowed_emails' => 'alice@example.com']);
        $this->userinfo = ['sub' => 'user-1', 'email_verified' => true];

        $this->signInThroughProvider(['groups' => []])->assertRedirect(url('/'));
        $this->assertAuthenticated();
    }

    public function test_unverified_email_is_not_allowed_by_email(): void
    {
        config(['rss_auth.oidc.allowed_groups' => '', 'rss_auth.oidc.allowed_emails' => 'alice@example.com']);

        foreach ([[], ['email_verified' => false], ['email_verified' => 'false'], ['email_verified' => 1]] as $claims) {
            $this->signInThroughProvider(['groups' => []] + $claims)
                ->assertRedirect(url('login'))
                ->assertSessionHas('login_error', 'Your account is not allowed to use this site.');
            $this->assertGuest();
        }
        $this->assertEquals(0, User::query()->count());
    }

    public function test_not_in_the_allowlist(): void
    {
        $this->signInThroughProvider(['groups' => ['other'], 'email' => 'bob@example.com'])
            ->assertRedirect(url('login'))
            ->assertSessionHas('login_error', 'Your account is not allowed to use this site.');

        $this->assertGuest();
        $this->assertEquals(0, User::query()->count());
    }

    public function test_no_allowlist_configured_refuses_everyone(): void
    {
        config(['rss_auth.oidc.allowed_groups' => '']);

        $response = $this->signInThroughProvider()->assertRedirect(url('login'));

        $this->assertStringContainsString('OIDC_ALLOWED_GROUPS, OIDC_ALLOWED_EMAILS or OIDC_ALLOW_ALL', $response->getSession()->get('login_error'));
        $this->assertGuest();
        $this->assertEquals(0, User::query()->count());
    }

    public function test_allow_all_admits_anyone(): void
    {
        config(['rss_auth.oidc.allowed_groups' => '', 'rss_auth.oidc.allow_all' => true]);

        $this->signInThroughProvider(['groups' => []])->assertRedirect(url('/'));
        $this->assertAuthenticated();
    }

    public function test_first_sign_in_seeds_the_starter_feeds_in_the_background(): void
    {
        Queue::fake();
        config(['starter_feeds.feeds' => \App\Feeds\StarterFeeds::DEFAULTS]);

        $this->signInThroughProvider()->assertRedirect(url('/'));

        Queue::assertPushed(\App\Jobs\SeedStarterFeedsJob::class, 1);
    }

    public function test_removed_from_the_group_is_refused_on_the_next_login(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));
        $this->post('/logout');
        Auth::forgetGuards();

        $this->signInThroughProvider(['groups' => ['other']])->assertRedirect(url('login'));
        $this->assertGuest();
        $this->assertEquals(1, User::query()->count());
    }

    public function test_admin_group_makes_the_account_an_admin(): void
    {
        config(['rss_auth.oidc.admin_groups' => 'rss-admins, ops']);

        $this->signInThroughProvider(['groups' => ['rss', 'ops']])->assertRedirect(url('/'));

        $user = User::query()->sole();
        $this->assertTrue($user->oidc_admin);
        $this->assertTrue(Gate::forUser($user)->allows('admin'));
    }

    public function test_no_admin_group_is_not_an_admin(): void
    {
        config(['rss_auth.oidc.admin_groups' => 'rss-admins']);

        $this->signInThroughProvider()->assertRedirect(url('/'));

        $user = User::query()->sole();
        $this->assertFalse($user->oidc_admin);
        $this->assertFalse(Gate::forUser($user)->allows('admin'));
    }

    public function test_losing_the_admin_group_ends_admin_rights_at_the_next_sign_in(): void
    {
        config(['rss_auth.oidc.admin_groups' => 'rss-admins']);
        $this->signInThroughProvider(['groups' => ['rss', 'rss-admins']])->assertRedirect(url('/'));
        $this->assertTrue(User::query()->sole()->oidc_admin);
        $this->post('/logout');
        Auth::forgetGuards();

        $this->signInThroughProvider(['groups' => ['rss']])->assertRedirect(url('/'));

        $this->assertFalse(User::query()->sole()->oidc_admin);
    }

    public function test_suspended_account_is_refused(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));
        $this->post('/logout');
        Auth::forgetGuards();
        User::query()->sole()->forceFill(['suspended_at' => now()])->save();

        $this->signInThroughProvider()->assertRedirect(url('login'))->assertSessionHas('login_error', 'This account is suspended.');

        $this->assertGuest();
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('error', 'This account is suspended.'));
    }

    public function test_invalid_state_is_refused(): void
    {
        $this->get('/auth/oidc/redirect');

        $this->get('/auth/oidc/callback?state=forged&code=the-code')
            ->assertRedirect(url('login'))
            ->assertSessionHas('login_error');
        $this->assertGuest();
        Http::assertNotSent(fn (Request $request) => $request->url() === self::ISSUER . '/token');
    }

    public function test_wrong_nonce_audience_or_issuer_is_refused(): void
    {
        foreach ([['nonce' => 'other'], ['aud' => 'someone-else'], ['iss' => 'https://evil.example']] as $claims) {
            $this->signInThroughProvider($claims)->assertRedirect(url('login'))->assertSessionHas('login_error');
            $this->assertGuest();
        }
    }

    public function test_token_signed_with_an_unknown_key_is_refused(): void
    {
        $otherKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($otherKey, $this->signingKey);

        $this->signInThroughProvider()->assertRedirect(url('login'));
        $this->assertGuest();
    }

    public function test_remember_cookie_of_an_oidc_user_expires_after_the_session_days(): void
    {
        $response = $this->signInThroughProvider(remember: true)->assertRedirect(url('/'));
        $name = Auth::guard()->getRecallerName();
        $value = $response->getCookie($name)->getValue();

        // Within OIDC_SESSION_DAYS a new browser session is signed in by the cookie alone
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($name, $value)->get('/settings')->assertOk();

        // After it, the user has to go through the provider again
        $this->travel(31)->days();
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($name, $value)->get('/settings')->assertRedirect(url('login'));
        $this->assertGuest();
    }

    public function test_configured_redirect_uri_wins_over_forwarded_headers(): void
    {
        config(['rss_auth.oidc.redirect_uri' => 'https://rss.example.com/auth/oidc/callback']);

        $location = $this->withHeaders(['X-Forwarded-Host' => 'evil.example', 'X-Forwarded-Proto' => 'https'])
            ->get('/auth/oidc/redirect')->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        $this->assertEquals('https://rss.example.com/auth/oidc/callback', $query['redirect_uri']);
    }

    public function test_the_id_token_is_kept_in_the_session(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));

        $this->assertCount(3, explode('.', session('oidc_id_token')));
    }

    public function test_sign_out_sends_the_browser_to_the_provider(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));
        $idToken = session('oidc_id_token');

        $response = $this->postJson('/logout')->assertOk();

        $this->assertGuest();
        $target = parse_url($response->json('redirect'));
        parse_str($target['query'], $query);
        $this->assertSame('https://idp.example/realms/rss/logout', $target['scheme'] . '://' . $target['host'] . $target['path']);
        $this->assertSame(['id_token_hint' => $idToken, 'client_id' => 'rss', 'post_logout_redirect_uri' => url('login')], $query);
    }

    public function test_sign_out_without_an_id_token_sends_the_client_id_only(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));

        $response = $this->withSession(['oidc_id_token' => null])->postJson('/logout')->assertOk();

        parse_str(parse_url($response->json('redirect'), PHP_URL_QUERY), $query);
        $this->assertSame(['client_id' => 'rss', 'post_logout_redirect_uri' => url('login')], $query);
        $this->assertGuest();
    }

    public function test_sign_out_without_end_session_endpoint_signs_out_locally(): void
    {
        $this->endSessionEndpoint = null;
        $this->signInThroughProvider()->assertRedirect(url('/'));

        $this->postJson('/logout')->assertOk()->assertJson(['redirect' => url('login')]);

        $this->assertGuest();
    }

    public function test_sign_out_with_an_unreachable_provider_signs_out_locally(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));
        Cache::flush();
        $this->discoveryStatus = 503;

        $this->postJson('/logout')->assertOk()->assertJson(['redirect' => url('login')]);

        $this->assertGuest();
    }

    public function test_sign_out_without_javascript_redirects_to_the_provider(): void
    {
        $this->signInThroughProvider()->assertRedirect(url('/'));

        $this->post('/logout')->assertRedirectContains('https://idp.example/realms/rss/logout?');

        $this->assertGuest();
    }

    public function test_the_local_account_signs_out_without_contacting_the_provider(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake();

        $this->postJson('/logout')->assertOk()->assertJson(['redirect' => url('login')]);

        Http::assertNothingSent();
        $this->assertGuest();
    }
}
