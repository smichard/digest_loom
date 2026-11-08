<?php

namespace Tests\Feature\Commands;

use App\Models\Feed;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class PruneUnfollowedFeedsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected const string URL = 'https://example.com/feed.xml';
    protected const string OTHER_URL = 'https://example.com/other.xml';

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('public');
        Carbon::setTestNow('2026-11-01 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @param string[] $urls
     */
    protected function follow(User $user, array $urls): void
    {
        $rows = array_map(fn (string $url) => ['title' => 'Feed', 'tags' => 'news', 'url' => $url, 'site' => '', 'color' => '', 'hidden' => false], $urls);
        $this->actingAs($user)->putJson('/settings/feeds', ['rows' => $rows])->assertNoContent();
    }

    /**
     * A post with a thumbnail, and a favicon, as fetching the feed would leave them.
     */
    protected function withFiles(Feed $feed): Post
    {
        $post = $feed->posts()->forceCreate(['url' => 'https://example.com/1', 'title' => 'Post', 'description' => '', 'published_at' => time(), 'guid' => "{$feed->id}-1"]);
        $post->thumbnail = "thumbs/{$feed->id}/{$post->id}.jpeg";
        $post->save();
        Storage::disk('public')->put($post->thumbnail, 'img');
        Storage::disk('public')->put("favicons/{$feed->id}.png", 'icon');
        $feed->favicon = "favicons/{$feed->id}.png";
        $feed->save();

        return $post;
    }

    public function test_feed_removed_by_its_last_follower_is_deleted_after_seven_days(): void
    {
        $user = User::factory()->create();
        $this->follow($user, [self::URL, self::OTHER_URL]);
        $feed = Feed::query()->where('url', self::URL)->sole();
        $other = Feed::query()->where('url', self::OTHER_URL)->sole();
        $this->withFiles($feed);
        $this->withFiles($other);

        $this->follow($user, [self::OTHER_URL]);
        $this->assertNotNull($feed->fresh()->followers_lost_at);

        Carbon::setTestNow(now()->addDays(6));
        $this->artisan('rss:prune-unfollowed-feeds')->expectsOutput('Deleted 0 unfollowed feed(s).');
        $this->assertTrue(Feed::query()->whereKey($feed->id)->exists());

        Carbon::setTestNow(now()->addDays(2));
        $this->artisan('rss:prune-unfollowed-feeds')->expectsOutput('Deleted 1 unfollowed feed(s).')->assertExitCode(0);

        $this->assertFalse(Feed::query()->whereKey($feed->id)->exists());
        $this->assertEquals(0, Post::query()->where('feed_id', $feed->id)->count());
        $this->assertEmpty(Storage::disk('public')->allFiles("thumbs/{$feed->id}"));
        Storage::disk('public')->assertMissing("favicons/{$feed->id}.png");

        $this->assertNull($other->fresh()->followers_lost_at);
        $this->assertEquals(1, Post::query()->where('feed_id', $other->id)->count());
        Storage::disk('public')->assertExists("favicons/{$other->id}.png");
    }

    public function test_feed_added_again_within_the_grace_period_is_kept(): void
    {
        $user = User::factory()->create();
        $this->follow($user, [self::URL]);
        $feed = Feed::query()->where('url', self::URL)->sole();
        $post = $this->withFiles($feed);

        $this->follow($user, []);
        Carbon::setTestNow(now()->addDays(2));
        $this->follow($user, [self::URL]);
        Carbon::setTestNow(now()->addDays(8));
        $this->artisan('rss:prune-unfollowed-feeds')->expectsOutput('Deleted 0 unfollowed feed(s).');

        $this->assertNull($feed->fresh()->followers_lost_at);
        $this->assertTrue(Post::query()->whereKey($post->id)->exists());
        Storage::disk('public')->assertExists($post->thumbnail);
    }

    public function test_feed_still_followed_by_another_user_is_not_marked(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->follow($alice, [self::URL]);
        $this->follow($bob, [self::URL]);

        $this->follow($alice, []);
        Carbon::setTestNow(now()->addDays(8));
        $this->artisan('rss:prune-unfollowed-feeds')->expectsOutput('Deleted 0 unfollowed feed(s).');

        $this->assertNull(Feed::query()->where('url', self::URL)->sole()->followers_lost_at);
    }
}
