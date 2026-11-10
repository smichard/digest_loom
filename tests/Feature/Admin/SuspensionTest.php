<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\EmailSignInController;
use App\Mail\AccountDeleted;
use App\Models\AccountToken;
use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\TestAccountMail;
use Tests\TestCase;

final class SuspensionTest extends TestCase
{
    use RefreshDatabase;

    protected function suspend(User $user): void
    {
        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Bulk sign-ups'])->save();
    }

    public function test_migration_round_trips(): void
    {
        $user = User::factory()->create();
        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_11_12_000001_add_suspension_to_users_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumns('users', ['suspended_at', 'suspension_reason']));
        $migration->up();
        $this->assertTrue(Schema::hasColumns('users', ['suspended_at', 'suspension_reason']));
        $this->assertFalse($user->fresh()->isSuspended());
    }

    public function test_local_login_is_refused(): void
    {
        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret']);
        $this->suspend(User::factory()->create(['auth_subject' => 'admin', 'name' => 'admin']));

        $this->postJson('/login', ['username' => 'admin', 'password' => 'secret'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.username.0', 'This account is suspended.');
        $this->assertGuest();
    }

    public function test_email_link_request_gets_the_usual_answer_and_no_link(): void
    {
        config(['mail.configured' => true, 'rss_auth.email.enabled' => true, 'rss_auth.email.allow_all' => true]);
        Mail::fake();
        $this->suspend(User::factory()->email()->create(['email' => 'spam@example.net', 'auth_subject' => 'spam@example.net']));

        $this->postJson('/auth/email', ['email' => 'spam@example.net'])->assertOk()->assertExactJson(['message' => EmailSignInController::SENT]);

        Mail::assertNothingQueued();
        $this->assertSame(0, AccountToken::query()->count());
    }

    public function test_email_link_from_before_the_suspension_is_refused_on_the_confirmation_page(): void
    {
        config(['mail.configured' => true, 'rss_auth.email.enabled' => true, 'rss_auth.email.allow_all' => true]);
        $user = User::factory()->email()->create(['email' => 'spam@example.net', 'auth_subject' => 'spam@example.net']);
        $token = AccountToken::issue(AccountToken::SIGN_IN, 'spam@example.net', $user);
        $this->suspend($user);

        $this->get('/auth/email/' . $token)->assertInertia(fn (Assert $page) => $page->where('error', 'This account is suspended.'));
        $this->postJson('/auth/email/' . $token)->assertUnprocessable()->assertJson(['message' => 'This account is suspended.']);
        $this->assertGuest();
    }

    public function test_open_session_lands_on_the_login_page(): void
    {
        $user = User::factory()->email()->create();
        $this->actingAs($user)->get('/settings')->assertOk();

        $this->suspend($user);

        $this->get('/settings')->assertRedirect(url('login'));
        $this->assertGuest();
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('error', 'This account is suspended.'));
    }

    public function test_json_request_gets_401(): void
    {
        $user = User::factory()->email()->create();
        $this->suspend($user);

        $this->actingAs($user)->putJson('/settings', ['theme' => 'dark', 'autoplay_enabled' => false, 'autoplay_seconds' => 30])
            ->assertUnauthorized()
            ->assertJson(['message' => 'This account is suspended.']);
        $this->assertGuest();
    }

    public function test_remember_cookie_stops_working(): void
    {
        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret']);
        $response = $this->postJson('/login', ['username' => 'admin', 'password' => 'secret', 'remember' => true])->assertOk();
        $name = Auth::guard()->getRecallerName();
        $value = $response->getCookie($name)->getValue();
        $this->suspend(User::query()->sole());

        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($name, $value)->get('/settings')->assertRedirect(url('login'));
        $this->assertGuest();
    }

    public function test_starred_feed_returns_404(): void
    {
        $user = User::factory()->create();
        $this->get('/favorites?token=' . $user->feed_token)->assertOk();

        $this->suspend($user);

        $this->get('/favorites?token=' . $user->feed_token)->assertNotFound();
    }

    public function test_account_mail_is_not_sent_to_a_suspended_account(): void
    {
        TestAccountMail::registerViews();
        config(['mail.default' => 'array', 'app.url' => 'https://rss.example']);
        $this->suspend(User::factory()->email()->create(['email' => 'spam@example.net', 'auth_subject' => 'spam@example.net']));

        Mail::to('Spam@Example.net')->send(new TestAccountMail('token'));

        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());
    }

    public function test_deletion_notice_and_mail_of_other_accounts_with_the_address_are_sent(): void
    {
        TestAccountMail::registerViews();
        config(['mail.default' => 'array', 'app.url' => 'https://rss.example']);
        $this->suspend(User::factory()->email()->create(['email' => 'shared@example.net', 'auth_subject' => 'shared@example.net']));

        Mail::to('shared@example.net')->send(new AccountDeleted('spam'));
        $this->assertCount(1, app('mailer')->getSymfonyTransport()->messages());

        // An active account with the same address still gets its mail
        User::factory()->oidc()->create(['email' => 'shared@example.net']);
        Mail::to('shared@example.net')->send(new TestAccountMail('token'));
        $this->assertCount(2, app('mailer')->getSymfonyTransport()->messages());
    }

    public function test_unsuspend_restores_access_with_the_data_unchanged(): void
    {
        $user = User::factory()->email()->create();
        $feeds = Feed::factory()->count(30)->create();
        foreach ($feeds as $feed) {
            UserFeed::factory()->for($user)->for($feed)->create();
        }
        for ($i = 0; $i < 200; $i++) {
            $user->starredPosts()->create(['url' => "https://example.com/{$i}", 'title' => "Post {$i}", 'description' => '', 'published_at' => 1, 'source' => '', 'feed' => [], 'feeds' => [], 'starred_at' => $i]);
        }

        $this->suspend($user);
        $this->artisan('rss:prune-unfollowed-feeds')->assertSuccessful();
        $this->actingAs($user)->get('/settings')->assertRedirect(url('login'));
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

        $this->actingAs($user)->get('/settings/feeds')->assertOk()->assertInertia(fn (Assert $page) => $page->has('rows', 30));
        $this->assertSame(200, $user->starredPosts()->count());
        $this->assertSame(30, Feed::query()->whereNull('followers_lost_at')->count());
    }
}
