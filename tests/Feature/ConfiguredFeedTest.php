<?php

namespace Tests\Feature;

use App\Config\ConfiguredFeed;
use App\Config\ConfiguredFeedProvider;
use App\Jobs\FetchFeedFaviconJob;
use App\Jobs\RefreshFeedJob;
use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class ConfiguredFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_outdated_can_be_controlled_by_config(): void
    {
        $now = time();
        $feed = new Feed();
        $feed->last_fetched_at = $now - (59 * 60);

        $configuredFeed = new ConfiguredFeed(
            $feed,
            'My great feed',
            'https://example.com',
            '#fff',
            ['#a'],
            false,
        );

        config()->set('app.feed_update_frequency', 60);
        $this->assertFalse($configuredFeed->isOutdated());

        $feed->last_fetched_at = $now - (61 * 60);
        $this->assertTrue($configuredFeed->isOutdated());

        config()->set('app.feed_update_frequency', 5);
        $feed->last_fetched_at = $now - (4 * 60);
        $this->assertFalse($configuredFeed->isOutdated());

        $feed->last_fetched_at = $now - (6 * 60);
        $this->assertTrue($configuredFeed->isOutdated());
    }

    public function test_start_reloading_dispatched_refresh_job(): void
    {
        $configuredFeed = new ConfiguredFeed(
            new Feed(),
            'My great feed',
            'https://example.com',
            '#fff',
            ['#a'],
            false,
        );
        Queue::fake();

        $configuredFeed->startReloading();
        Queue::assertPushed(RefreshFeedJob::class);
    }

    public function test_user_feed_values_are_loaded_from_the_database(): void
    {
        $user = User::factory()->create();
        $feed = Feed::factory()->create(['url' => 'https://news.google.com/rss/search?q=Initech']);
        UserFeed::factory()->for($user)->for($feed)->create([
            'name' => 'Initech News',
            'color' => '#123456',
            'tags' => ['initech', 'news'],
            'site' => 'https://www.example.org',
        ]);

        $feeds = iterator_to_array(ConfiguredFeedProvider::forUser($user)->getAll());
        $this->assertCount(1, $feeds);
        $this->assertEquals('Initech News', $feeds[0]->name);
        $this->assertEquals('#123456', $feeds[0]->color);
        $this->assertEquals(['#initech', '#news'], $feeds[0]->tags);
        $this->assertEquals('https://www.example.org', $feeds[0]->site);
        $this->assertArrayNotHasKey('site', $feeds[0]->jsonSerialize());
    }

    public function test_two_users_share_one_feed_but_keep_their_own_display_values(): void
    {
        $feed = Feed::factory()->create(['url' => 'https://example.com/feed.xml']);
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        UserFeed::factory()->for($userA)->for($feed)->create([
            'name' => 'Example',
            'color' => '#111111',
            'tags' => ['news'],
        ]);
        UserFeed::factory()->for($userB)->for($feed)->create([
            'name' => 'Ex',
            'color' => '#222222',
            'tags' => ['tech'],
        ]);

        $feedA = iterator_to_array(ConfiguredFeedProvider::forUser($userA)->getAll())[0];
        $feedB = iterator_to_array(ConfiguredFeedProvider::forUser($userB)->getAll())[0];

        $this->assertSame(1, Feed::query()->count());
        $this->assertSame($feed->id, $feedA->feed->id);
        $this->assertSame($feed->id, $feedB->feed->id);
        $this->assertEquals(['Example', '#111111', ['#news']], [$feedA->name, $feedA->color, $feedA->tags]);
        $this->assertEquals(['Ex', '#222222', ['#tech']], [$feedB->name, $feedB->color, $feedB->tags]);
    }

    public function test_all_followed_uses_the_oldest_non_empty_site_once_per_feed(): void
    {
        $feed = Feed::factory()->create();
        $users = User::factory()->count(3)->create();
        UserFeed::factory()->for($users[0])->for($feed)->create(['site' => '', 'created_at' => now()->subDays(3)]);
        UserFeed::factory()->for($users[1])->for($feed)->create(['site' => 'https://oldest.example', 'created_at' => now()->subDays(2)]);
        UserFeed::factory()->for($users[2])->for($feed)->create(['site' => 'https://newer.example', 'created_at' => now()->subDay()]);

        $feeds = iterator_to_array(ConfiguredFeedProvider::allFollowed()->getAll());

        $this->assertCount(1, $feeds);
        $this->assertSame('https://oldest.example', $feeds[0]->site);
    }

    public function test_for_user_uses_the_same_site_as_all_followed(): void
    {
        $feed = Feed::factory()->create();
        $users = User::factory()->count(3)->create();
        UserFeed::factory()->for($users[0])->for($feed)->create(['site' => '', 'created_at' => now()->subDays(3)]);
        UserFeed::factory()->for($users[1])->for($feed)->create(['site' => 'https://oldest.example', 'created_at' => now()->subDays(2)]);
        UserFeed::factory()->for($users[2])->for($feed)->create(['site' => 'https://newer.example', 'created_at' => now()->subDay()]);

        foreach ($users as $user) {
            $feeds = iterator_to_array(ConfiguredFeedProvider::forUser($user)->getAll());
            $this->assertSame('https://oldest.example', $feeds[0]->site);
        }
    }

    public function test_newer_follower_does_not_trigger_a_new_favicon_lookup(): void
    {
        $feed = Feed::factory()->create([
            'url' => 'https://example.com/feed.xml',
            'favicon_site' => 'https://oldest.example',
            'favicon_checked_at' => time() - 86400,
        ]);
        $older = User::factory()->create();
        $newer = User::factory()->create();
        UserFeed::factory()->for($older)->for($feed)->create(['site' => 'https://oldest.example', 'created_at' => now()->subDays(2)]);
        UserFeed::factory()->for($newer)->for($feed)->create(['site' => 'https://attacker.example', 'created_at' => now()->subDay()]);
        Http::fake(['example.com/*' => Http::response('<rss version="2.0"><channel></channel></rss>')]);
        Queue::fake([FetchFeedFaviconJob::class]);

        $sites = [
            iterator_to_array(ConfiguredFeedProvider::forUser($newer)->getAll())[0]->site,
            iterator_to_array(ConfiguredFeedProvider::forUser($older)->getAll())[0]->site,
            iterator_to_array(ConfiguredFeedProvider::allFollowed()->getAll())[0]->site,
        ];
        foreach ($sites as $site) {
            dispatch_sync(new RefreshFeedJob($feed->fresh(), $site));
        }

        Queue::assertNotPushed(FetchFeedFaviconJob::class);
        $this->assertSame('https://oldest.example', $feed->fresh()->favicon_site);
    }
}
