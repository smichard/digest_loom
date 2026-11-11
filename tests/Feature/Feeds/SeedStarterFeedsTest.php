<?php

namespace Tests\Feature\Feeds;

use App\Feeds\StarterFeeds;
use App\Feeds\UserFeeds;
use App\Jobs\RefreshFeedJob;
use App\Jobs\SeedStarterFeedsJob;
use App\Models\Feed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class SeedStarterFeedsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config([
            'starter_feeds.feeds' => StarterFeeds::DEFAULTS,
            'limits.feeds' => 3,
            'rss_auth.username' => 'admin',
            'rss_auth.password' => 'secret',
            'rss_auth.password_hash' => '',
        ]);
    }

    protected function runSeeding(User $user): void
    {
        (new SeedStarterFeedsJob($user))->handle(new UserFeeds());
    }

    /** @return string[] */
    protected function names(User $user): array
    {
        return $user->feeds()->pluck('name')->all();
    }

    public function test_first_local_sign_in_queues_the_seeding_and_is_not_delayed(): void
    {
        $this->postJson('/login', ['username' => 'admin', 'password' => 'secret'])->assertOk();

        Queue::assertPushed(SeedStarterFeedsJob::class, 1);
        $this->assertNull(User::query()->sole()->feeds_seeded_at);
    }

    public function test_the_job_adds_the_default_feeds_marks_the_account_and_queues_fetches(): void
    {
        $user = User::factory()->create();

        $this->runSeeding($user);

        $this->assertSame(['Ars Technica', 'TechCrunch Artificial Intelligence', 'MIT News Computers'], $this->names($user));
        $this->assertSame([['recommended'], ['recommended'], ['recommended']], $user->feeds()->pluck('tags')->all());
        $this->assertSame([0, 1, 2], $user->feeds()->pluck('position')->all());
        $this->assertNotNull($user->fresh()->feeds_seeded_at);
        Queue::assertPushed(RefreshFeedJob::class, 3);
    }

    public function test_an_empty_list_queues_no_job(): void
    {
        config(['starter_feeds.feeds' => '']);

        User::factory()->create();

        Queue::assertNothingPushed();
    }

    public function test_deleted_feeds_do_not_come_back(): void
    {
        $user = User::factory()->create();
        $this->runSeeding($user);
        $user->feeds()->delete();

        $this->runSeeding($user);

        $this->assertSame([], $this->names($user));
    }

    public function test_the_job_run_twice_leaves_each_feed_once(): void
    {
        $user = User::factory()->create();

        $this->runSeeding($user);
        $this->runSeeding($user->fresh());
        // A stale copy of the user, as a second concurrent job holds it
        $this->runSeeding($user);

        $this->assertCount(3, $this->names($user));
    }

    public function test_a_followed_url_is_skipped_and_the_others_are_added(): void
    {
        config(['limits.feeds' => 0]);
        $user = User::factory()->create();
        (new UserFeeds())->follow($user, 'My Ars', 'https://feeds.arstechnica.com/arstechnica/index', ['mine']);

        $this->runSeeding($user);

        $this->assertSame(['My Ars', 'TechCrunch Artificial Intelligence', 'MIT News Computers'], $this->names($user));
    }

    public function test_the_plan_limit_counts_existing_feeds_and_keeps_the_configured_order(): void
    {
        config(['limits.feeds' => 2]);
        $user = User::factory()->create();

        $this->runSeeding($user);

        $this->assertSame(['Ars Technica', 'TechCrunch Artificial Intelligence'], $this->names($user));
    }

    public function test_no_limit_adds_every_starter_feed(): void
    {
        config(['limits.feeds' => 0, 'starter_feeds.feeds' => json_encode(array_map(
            fn (int $i) => ['title' => "Feed {$i}", 'url' => "https://f{$i}.example/rss"],
            range(1, 5),
        ))]);
        $user = User::factory()->create();

        $this->runSeeding($user);

        $this->assertCount(5, $this->names($user));
    }

    public function test_an_account_that_existed_before_is_untouched(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['feeds_seeded_at' => now()])->save();

        $this->runSeeding($user);

        $this->assertSame([], $this->names($user));
    }

    public function test_another_users_feed_row_is_shared_and_not_fetched_again(): void
    {
        $other = User::factory()->create();
        $this->runSeeding($other);
        DB::table('feeds')->update(['last_fetched_at' => time()]);
        Queue::fake();

        $user = User::factory()->create();
        $this->runSeeding($user);

        $this->assertSame(3, Feed::query()->count());
        Queue::assertNotPushed(RefreshFeedJob::class);
    }

    public function test_follow_skips_a_followed_url_appends_and_clears_followers_lost(): void
    {
        $user = User::factory()->create();
        $service = new UserFeeds();
        $feed = UserFeeds::findOrCreateFeed('https://a.example/rss');
        $feed->forceFill(['followers_lost_at' => now()])->save();

        $first = $service->follow($user, 'A', 'https://a.example/rss', ['x']);
        $second = $service->follow($user, 'B', 'https://b.example/rss', ['x']);
        $again = $service->follow($user, 'A2', 'https://a.example/rss', ['x']);

        $this->assertNotNull($first);
        $this->assertNull($again);
        $this->assertSame([0, 1], [$first->position, $second->position]);
        $this->assertNull($feed->fresh()->followers_lost_at);
    }
}
