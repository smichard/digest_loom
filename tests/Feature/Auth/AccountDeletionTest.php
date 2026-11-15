<?php

namespace Tests\Feature\Auth;

use App\Config\AppSettings;
use App\Mail\AccountDeleted;
use App\Models\AccountToken;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\FavoritesPage;
use App\Models\Feed;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SharedPost;
use App\Models\StarredPost;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Mail::fake();
        config(['mail.configured' => true, 'app.url' => 'https://digest.example']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function deleteAccount(string $confirm): TestResponse
    {
        return $this->deleteJson('/settings/account', ['confirm' => $confirm]);
    }

    /**
     * A star and a share list entry of the post, each with the user's own thumbnail copy.
     */
    protected function starAndShare(User $user, string $url): void
    {
        $post = ['url' => $url, 'title' => 'Post', 'description' => '', 'published_at' => 1, 'source' => '', 'feed' => [], 'feeds' => []];
        $starred = "starred/{$user->id}-" . sha1($url) . '.jpeg';
        $shared = "shared/{$user->id}-" . sha1($url) . '.jpeg';
        $user->starredPosts()->create([...$post, 'thumbnail' => $starred, 'starred_at' => 1]);
        $user->sharedPosts()->create([...$post, 'thumbnail' => $shared, 'shared_at' => 1]);
        Storage::disk('public')->put($starred, 'img');
        Storage::disk('public')->put($shared, 'img');
    }

    protected function follow(User $user, Feed $feed): void
    {
        UserFeed::factory()->for($user)->for($feed)->create();
    }

    public function test_confirmed_deletion_removes_the_account_and_signs_out(): void
    {
        $dana = $this->actingAsUser(User::factory()->create(['name' => 'dana']));

        $this->deleteAccount('dana')->assertOk()->assertJson(['redirect' => url('login')]);

        $this->assertFalse(User::query()->whereKey($dana->id)->exists());
        $this->assertGuest();
        Auth::forgetGuards();
        $this->get('/')->assertRedirect(url('login'));
    }

    public function test_wrong_confirmation_deletes_nothing(): void
    {
        $dana = $this->actingAsUser(User::factory()->create(['name' => 'dana']));
        $this->starAndShare($dana, 'https://example.com/a');

        $this->deleteAccount('Dana')->assertUnprocessable()->assertJsonValidationErrors(['confirm' => 'Type your account name to confirm.']);
        $this->deleteAccount('dana ')->assertUnprocessable();
        $this->deleteJson('/settings/account')->assertUnprocessable()->assertJsonValidationErrors(['confirm' => 'Type your account name to confirm.']);

        $this->assertTrue(User::query()->whereKey($dana->id)->exists());
        $this->assertEquals(1, $dana->starredPosts()->count());
        $this->assertAuthenticatedAs($dana);
        Storage::disk('public')->assertExists("starred/{$dana->id}-" . sha1('https://example.com/a') . '.jpeg');
    }

    public function test_not_signed_in(): void
    {
        $this->deleteAccount('dana')->assertUnauthorized();
    }

    public function test_shared_feed_is_kept_for_its_other_followers(): void
    {
        $feed = Feed::factory()->create();
        $post = $feed->posts()->forceCreate(['url' => 'https://example.com/1', 'title' => 'Post', 'description' => '', 'published_at' => time(), 'guid' => "{$feed->id}-1"]);
        $a = User::factory()->create(['name' => 'alice']);
        $b = User::factory()->create(['name' => 'bob']);
        $this->follow($a, $feed);
        $this->follow($b, $feed);
        $this->starAndShare($a, 'https://example.com/a');
        (new AppSettings($a))->save(['theme' => 'dark']);
        $this->starAndShare($b, 'https://example.com/b');

        $this->actingAsUser($a);
        $this->deleteAccount('alice')->assertOk();

        $this->assertNull($feed->fresh()?->followers_lost_at);
        $this->assertTrue(Post::query()->whereKey($post->id)->exists());
        $this->assertEquals([$feed->id], $b->feeds()->pluck('feed_id')->all());
        $this->assertEquals(0, UserFeed::query()->where('user_id', $a->id)->count());
        $this->assertEquals(0, StarredPost::query()->where('user_id', $a->id)->count());
        $this->assertEquals(0, SharedPost::query()->where('user_id', $a->id)->count());
        $this->assertEquals(0, Setting::query()->where('user_id', $a->id)->count());
        $this->assertEquals(1, $b->starredPosts()->count());

        Auth::forgetGuards();
        $this->actingAs($b)->getJson('/feed?' . http_build_query(['url' => $feed->url]))->assertOk()->assertJsonPath('url', $feed->url);
    }

    public function test_last_follower_leaves_the_feed_to_the_usual_grace_period(): void
    {
        Carbon::setTestNow('2026-11-01 12:00:00');
        $feed = Feed::factory()->create();
        $other = Feed::factory()->create();
        $dana = User::factory()->create(['name' => 'dana']);
        $this->follow($dana, $feed);
        $this->follow(User::factory()->create(), $other);
        $this->follow($dana, $other);

        $this->actingAsUser($dana);
        $this->deleteAccount('dana')->assertOk();

        $this->assertEquals(now(), $feed->fresh()?->followers_lost_at);
        $this->assertNull($other->fresh()?->followers_lost_at);

        Carbon::setTestNow('2026-11-09 12:00:00');
        $this->artisan('rss:prune-unfollowed-feeds')->assertSuccessful();
        $this->assertFalse(Feed::query()->whereKey($feed->id)->exists());
        $this->assertTrue(Feed::query()->whereKey($other->id)->exists());
    }

    public function test_thumbnail_copies_are_deleted_and_other_users_copies_remain(): void
    {
        $url = 'https://example.com/same-post';
        $dana = User::factory()->create(['name' => 'dana']);
        $erin = User::factory()->create(['name' => 'erin']);
        $this->starAndShare($dana, $url);
        $this->starAndShare($erin, $url);
        Storage::disk('public')->put('thumbs/1/1.jpeg', 'img');

        $this->actingAsUser($dana);
        $this->deleteAccount('dana')->assertOk();

        $storage = Storage::disk('public');
        $storage->assertMissing("starred/{$dana->id}-" . sha1($url) . '.jpeg');
        $storage->assertMissing("shared/{$dana->id}-" . sha1($url) . '.jpeg');
        $storage->assertExists("starred/{$erin->id}-" . sha1($url) . '.jpeg');
        $storage->assertExists("shared/{$erin->id}-" . sha1($url) . '.jpeg');
        $storage->assertExists('thumbs/1/1.jpeg');
    }

    public function test_pending_links_are_deleted(): void
    {
        $dana = User::factory()->email()->create(['name' => 'dana', 'email' => 'dana@example.org', 'auth_subject' => 'dana@example.org']);
        AccountToken::issue(AccountToken::EMAIL_CHANGE, 'dana@new.example', $dana);
        $other = AccountToken::issue(AccountToken::EMAIL_CHANGE, 'erin@example.org');

        $this->actingAsUser($dana);
        $this->deleteAccount('dana')->assertOk();

        $this->assertEquals(['erin@example.org'], AccountToken::query()->pluck('email')->all());
        $this->assertNotNull(AccountToken::findUsable(AccountToken::EMAIL_CHANGE, $other));
    }

    public function test_digests_their_deliveries_and_the_time_zone_are_deleted(): void
    {
        $dana = User::factory()->create(['name' => 'dana', 'email_verified_at' => now()]);
        $erin = User::factory()->create(['name' => 'erin']);
        foreach ([$dana, $erin] as $user) {
            (new AppSettings($user))->save(['timezone' => 'Europe/Berlin']);
            foreach (['Morning', 'Evening'] as $name) {
                $user->digests()->create(['name' => $name, 'tags' => []])->deliveries()
                    ->create(['user_id' => $user->id, 'period_start' => now()->startOfHour(), 'status' => DigestDelivery::SENT]);
            }
        }

        $this->actingAsUser($dana);
        $this->deleteAccount('dana')->assertOk();

        $this->assertEquals([$erin->id, $erin->id], DigestDelivery::query()->pluck('user_id')->all());
        $this->assertEquals([$erin->id, $erin->id], Digest::query()->pluck('user_id')->all());
        $this->assertEquals([$erin->id], Setting::query()->pluck('user_id')->all());
    }

    public function test_other_sessions_and_remember_cookies_are_signed_out(): void
    {
        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret', 'rss_auth.password_hash' => '']);
        $login = $this->postJson('/login', ['username' => 'admin', 'password' => 'secret', 'remember' => true])->assertOk();
        $admin = User::query()->sole();
        $recaller = Auth::guard()->getRecallerName();
        $cookie = $login->getCookie($recaller)?->getValue();
        $this->assertIsString($cookie);
        $session = Auth::guard()->getName();

        // Before the deletion, the phone's session is signed in
        Auth::forgetGuards();
        $this->flushSession();
        $this->defaultCookies = [];
        $this->withSession([$session => $admin->id])->get('/')->assertOk();

        // The laptop deletes the account; a browser that only has the remember cookie is signed in
        Auth::forgetGuards();
        $this->flushSession();
        $this->withCredentials()->withCookie($recaller, $cookie)->get('/')->assertOk();
        $this->deleteAccount('admin')->assertOk();
        $this->assertEquals(0, User::query()->count());

        // The phone's open session
        Auth::forgetGuards();
        $this->flushSession();
        $this->defaultCookies = [];
        $this->withSession([$session => $admin->id])->get('/')->assertRedirect(url('login'));

        // A browser that only has the remember cookie
        Auth::forgetGuards();
        $this->flushSession();
        $this->withCookie($recaller, $cookie)->get('/')->assertRedirect(url('login'));
        $this->assertGuest();
        $this->assertEquals(0, User::query()->count());
    }

    public function test_remembered_account_is_not_recreated_by_signing_out(): void
    {
        $dana = User::factory()->create(['name' => 'dana']);
        $dana->forceFill(['remember_token' => Str::random(60)])->save();

        $this->actingAsUser($dana);
        $this->deleteAccount('dana')->assertOk();

        $this->assertEquals(0, User::query()->count());
    }

    public function test_public_favorites_feed_returns_404(): void
    {
        $dana = $this->actingAsUser(User::factory()->create(['name' => 'dana']));
        $page = FavoritesPage::query()->create(['user_id' => $dana->id, 'is_public' => true, 'feed_public' => true, 'layout' => 'list']);
        $page->ensurePublicId();
        $feed = '/' . $page->public_id . '/favorites.xml';
        $this->get($feed)->assertOk();

        $this->deleteAccount('dana')->assertOk();

        Auth::forgetGuards();
        $this->get($feed)->assertNotFound();
    }

    public function test_deleting_the_local_account_starts_it_empty(): void
    {
        config(['rss_auth.username' => 'admin', 'rss_auth.password' => 'secret', 'rss_auth.password_hash' => '']);
        $this->postJson('/login', ['username' => 'admin', 'password' => 'secret'])->assertOk();
        $admin = User::query()->sole();
        $this->follow($admin, Feed::factory()->create());
        $this->starAndShare($admin, 'https://example.com/a');
        (new AppSettings($admin))->save(['theme' => 'dark']);

        $this->deleteAccount('admin')->assertOk();
        Auth::forgetGuards();
        $this->postJson('/login', ['username' => 'admin', 'password' => 'secret'])->assertOk();

        $new = User::query()->sole();
        $this->assertNotEquals($admin->id, $new->id);
        $this->assertEquals('admin', $new->name);
        $this->assertEquals(0, $new->feeds()->count());
        $this->assertEquals(0, $new->starredPosts()->count());
        $this->assertEquals(0, $new->sharedPosts()->count());
        $this->assertEquals(0, $new->settings()->count());
        $this->assertEquals('system', (new AppSettings($new))->theme());
    }

    public function test_verified_email_gets_the_deletion_notice(): void
    {
        $this->actingAsUser(User::factory()->email()->create(['name' => 'dana', 'email' => 'dana@example.org']));

        $this->deleteAccount('dana')->assertOk();

        Mail::assertQueued(AccountDeleted::class, fn (AccountDeleted $mail) => $mail->hasTo('dana@example.org') && $mail->name === 'dana');
    }

    public function test_unverified_email_gets_no_notice(): void
    {
        $this->actingAsUser(User::factory()->create(['name' => 'dana', 'email' => 'dana@example.org', 'email_verified_at' => null]));

        $this->deleteAccount('dana')->assertOk();

        Mail::assertNothingQueued();
    }

    public function test_no_notice_without_mail(): void
    {
        config(['mail.configured' => false]);
        $this->actingAsUser(User::factory()->email()->create(['name' => 'dana', 'email' => 'dana@example.org']));

        $this->deleteAccount('dana')->assertOk();

        Mail::assertNothingQueued();
        $this->assertEquals(0, User::query()->count());
    }
}
