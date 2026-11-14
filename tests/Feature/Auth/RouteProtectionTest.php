<?php

namespace Tests\Feature\Auth;

use App\Auth\LoginMethods;
use App\Http\Controllers\DigestUnsubscribeController;
use App\Http\Controllers\NewsletterLinkController;
use App\Models\AccountToken;
use App\Models\NewsletterRecipient;
use App\Models\Setting;
use App\Models\User;
use App\Newsletter\NewsletterProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class RouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Routes that work without a session. /favorites checks its own token, the email links and the newsletter
     * confirmation theirs, the unsubscribe links and Paddle's webhook their signature. A newsletter's archive is
     * public once its owner published it.
     */
    protected const array PUBLIC_ROUTES = ['newsletter/confirm/{token}', 'newsletter/unsubscribe/{recipient}', 'newsletter/{id}/{name?}', 'newsletter/{id}/{name}/{edition}', '{id}/favorites', '{id}/favorites.xml', 'login', 'favorites', 'up', 'health', 'auth/oidc/redirect', 'auth/oidc/callback', 'auth/email', 'auth/email/{token}', 'digest/unsubscribe/{user}/{digest?}', 'billing/paddle/webhook', 'mcp'];

    public static function protectedRoutes(): array
    {
        return [
            'home' => ['GET', '/'],
            'tag' => ['GET', '/t/News'],
            'feed view' => ['GET', '/f/' . rawurlencode(rawurlencode('https://example.com/feed.xml'))],
            'starred view' => ['GET', '/starred'],
            'star' => ['POST', '/starred'],
            'unstar' => ['DELETE', '/starred'],
            'import stars' => ['POST', '/starred/import'],
            'share view' => ['GET', '/share'],
            'share' => ['POST', '/share'],
            'edit share text' => ['PUT', '/share'],
            'remove share' => ['DELETE', '/share'],
            'retry share' => ['POST', '/share/retry'],
            'settings' => ['GET', '/settings'],
            'settings section' => ['GET', '/settings/feeds'],
            'save general' => ['PUT', '/settings'],
            'save feeds' => ['PUT', '/settings/feeds'],
            'save ai' => ['PUT', '/settings/ai'],
            'save social' => ['PUT', '/settings/social'],
            'regenerate mcp token' => ['POST', '/settings/ai/mcp-token'],
            'switch mcp' => ['POST', '/settings/ai/mcp-enabled'],
            'digest menu' => ['GET', '/settings/digest'],
            'save digest' => ['PUT', '/settings/digest'],
            'account menu' => ['GET', '/settings/account'],
            'regenerate feed token' => ['POST', '/settings/account/feed-token'],
            'change email' => ['PUT', '/settings/account/email'],
            'email confirmation page' => ['GET', '/settings/account/email/some-token'],
            'confirm email' => ['POST', '/settings/account/email/some-token'],
            'export data' => ['GET', '/settings/account/export'],
            'delete account' => ['DELETE', '/settings/account'],
            'feed reload' => ['GET', '/feed'],
            'checkout' => ['GET', '/billing/checkout'],
            'checkout page' => ['GET', '/billing/pay'],
            'customer portal' => ['GET', '/billing/portal'],
            'change plan' => ['POST', '/billing/change'],
            'plan menu' => ['GET', '/settings/plan'],
            'newsletter' => ['GET', '/newsletter'],
            'save newsletter' => ['PUT', '/newsletter'],
            'newsletter preview' => ['GET', '/newsletter/preview'],
            'newsletter enhance' => ['POST', '/newsletter/enhance'],
            'newsletter add link' => ['POST', '/newsletter/items'],
            'newsletter remove link' => ['DELETE', '/newsletter/items'],
            'newsletter send' => ['POST', '/newsletter/send'],
            'newsletter edition' => ['GET', '/newsletter/editions/1'],
            'newsletter edition view' => ['GET', '/newsletter/editions/1/view'],
            'newsletter publish edition' => ['PUT', '/newsletter/editions/1/published'],
            'newsletter save profile' => ['PUT', '/settings/newsletter/profile'],
            'newsletter menu' => ['GET', '/settings/newsletter'],
            'newsletter save design' => ['PUT', '/settings/newsletter/design'],
            'favorites settings save' => ['PUT', '/settings/favorites'],
            'newsletter upload edition image' => ['POST', '/newsletter/image'],
            'newsletter remove edition image' => ['DELETE', '/newsletter/image'],
            'newsletter add recipients' => ['POST', '/settings/newsletter/recipients'],
            'newsletter resend' => ['POST', '/settings/newsletter/recipients/1/resend'],
            'newsletter remove recipient' => ['DELETE', '/settings/newsletter/recipients/1'],
            'logout' => ['POST', '/logout'],
            'admin console' => ['GET', '/admin'],
            'admin audit log' => ['GET', '/admin/audit'],
            'admin backups' => ['GET', '/admin/backups'],
            'admin stored backups' => ['GET', '/admin/backups/stored'],
            'admin back up now' => ['POST', '/admin/backups'],
            'admin suspend' => ['POST', '/admin/users/1/suspend'],
            'admin unsuspend' => ['POST', '/admin/users/1/unsuspend'],
            'admin grant comp' => ['PUT', '/admin/users/1/comp'],
            'admin remove comp' => ['DELETE', '/admin/users/1/comp'],
            'admin set limit' => ['PUT', '/admin/users/1/limits/feeds'],
            'admin clear limit' => ['DELETE', '/admin/users/1/limits/feeds'],
            'admin delete account' => ['DELETE', '/admin/users/1'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_route_requires_a_session(string $method, string $uri): void
    {
        $this->call($method, $uri)->assertRedirect(url('login'));
        $this->json($method, $uri)->assertUnauthorized();
    }

    public function test_every_other_registered_route_is_behind_the_auth_middleware(): void
    {
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            // storage/ is served by Caddy in production, _ignition/ only exists with the debug error page
            if (in_array($uri, self::PUBLIC_ROUTES, true) || str_starts_with($uri, 'storage/') || str_starts_with($uri, '_ignition/')) {
                continue;
            }
            $this->assertContains('auth', $route->gatherMiddleware(), "Route {$uri} is not behind the auth middleware");
        }
    }

    public function test_the_archive_does_not_shadow_the_newsletter_routes(): void
    {
        config(['newsletter.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://news.example']);

        // Signed-in pages and recipient links keep working next to the archive's /newsletter/<id>/<name>
        foreach (['/newsletter', '/newsletter/preview', '/newsletter/editions/1', '/newsletter/editions/1/view'] as $path) {
            $this->get($path)->assertRedirect(url('login'));
        }
        foreach (['newsletter', 'newsletter/preview', 'newsletter/editions/{number}'] as $uri) {
            $this->assertSame($uri, Route::getRoutes()->match(request()->create('/' . str_replace('{number}', '1', $uri)))->uri());
        }
        foreach (['newsletter/confirm/{token}', 'newsletter/unsubscribe/{recipient}'] as $uri) {
            $this->assertSame($uri, Route::getRoutes()->match(request()->create('/' . str_replace(['{token}', '{recipient}'], [str_repeat('a', 64), '1'], $uri)))->uri());
        }

        // Only an ID of 12 lowercase letters and digits reaches the archive
        $this->assertSame('newsletter/{id}/{name?}', Route::getRoutes()->match(request()->create('/newsletter/k3x9m2q7wz4a'))->uri());
        $this->get('/newsletter/k3x9m2q7wz4a/anything')->assertNotFound();
        $this->get('/newsletter/short/anything')->assertNotFound();
        $this->get('/newsletter/K3X9M2Q7WZ4A/anything')->assertNotFound();
    }

    public function test_page_request_returns_to_the_requested_url_after_login(): void
    {
        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret']);

        $this->get('/t/customer?autoplay=30')->assertRedirect(url('login'));
        $this->postJson('/login', ['username' => 'admin', 'password' => 'secret'])
            ->assertOk()
            ->assertJson(['redirect' => url('/t/customer?autoplay=30')]);
    }

    public function test_json_request_without_session_changes_nothing(): void
    {
        $this->putJson('/settings', ['theme' => 'dark', 'autoplay_enabled' => false, 'autoplay_seconds' => 30])->assertUnauthorized();

        $this->assertEquals(0, Setting::query()->count());
    }

    public function test_health_check_needs_no_session(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_nothing_configured_shows_the_setup_notice(): void
    {
        config(['rss_auth.username' => '', 'rss_auth.password' => '', 'rss_auth.password_hash' => '', 'rss_auth.oidc.issuer' => '']);

        $this->get('/')->assertRedirect(url('login'));
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->where('local', false)
            ->where('oidc', null)
            ->missing('posts'));
    }

    public function test_email_sign_in_alone_is_not_a_login_method(): void
    {
        config(['rss_auth.username' => '', 'rss_auth.oidc.issuer' => '', 'rss_auth.email.enabled' => true, 'mail.configured' => true]);

        $this->assertFalse(LoginMethods::any());
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('local', false)
            ->where('oidc', null)
            ->missing('email'));
    }

    public function test_former_email_sign_in_routes_are_gone(): void
    {
        config(['rss_auth.email.enabled' => true, 'mail.configured' => true]);

        $this->postJson('/auth/email', ['email' => 'alice@example.com'])->assertNotFound();
        $this->get('/auth/email/some-token')->assertNotFound();
        $this->postJson('/auth/email/some-token')->assertNotFound();
        $this->assertGuest();
    }

    public function test_newsletter_links(): void
    {
        config(['newsletter.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://news.example']);
        $user = User::factory()->create();
        $token = str_repeat('ab', 32);
        $recipient = $user->newsletterRecipients()->create(['email' => 'a@example.com', 'status' => NewsletterRecipient::PENDING, 'token_hash' => hash('sha256', $token), 'token_expires_at' => now()->addDay()]);

        $this->get('/newsletter/confirm/' . $token)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('EmailLink')->where('purpose', 'newsletter_confirm')->where('error', null));
        $this->get(substr(NewsletterLinkController::unsubscribeUrl($recipient), strlen('https://news.example')))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('EmailLink')->where('purpose', 'newsletter_unsubscribe')->where('error', null));
        $this->get('/newsletter')->assertRedirect(url('login'));
        $this->assertGuest();
    }

    public function test_newsletter_archive(): void
    {
        config(['newsletter.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://news.example']);
        $user = User::factory()->create();
        NewsletterProfile::save($user, 'Running On Clouds', '', true);
        $user->newsletterEditions()->create(['number' => 1, 'status' => 'sent', 'subject' => 'First', 'free_text' => '', 'html' => '<body><!--archive-nav-->First edition</body>', 'text' => '', 'sent_at' => now()]);

        $id = $user->newsletter()->sole()->public_id;
        $this->get("/newsletter/{$id}/running-on-clouds")->assertOk()->assertSee('Running On Clouds');
        $this->get("/newsletter/{$id}/running-on-clouds/edition_1")->assertOk()->assertSee('First edition');
        $this->get('/newsletter/editions/1')->assertRedirect(url('login'));
        $this->assertGuest();
    }

    public function test_digest_unsubscribe_page_needs_no_session(): void
    {
        config(['app.url' => 'https://digest.example']);
        $user = User::factory()->create();

        $this->get(substr(DigestUnsubscribeController::url($user), strlen('https://digest.example')))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('EmailLink')->where('purpose', 'digest_unsubscribe')->where('error', null));
    }

    public function test_login_page_uses_environment_theme_without_user_settings(): void
    {
        config(['app.theme' => 'dark', 'app.dark_background' => '#123456']);

        $this->get('/login')->assertOk()
            ->assertSee('data-theme="dark"', false)
            ->assertSee('--app-dark-bg: #123456', false);
    }
}
