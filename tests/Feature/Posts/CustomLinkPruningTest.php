<?php

namespace Tests\Feature\Posts;

use App\Models\Feed;
use App\Models\Post;
use App\Models\SharedPost;
use App\Models\StarredPost;
use App\Models\User;
use App\Posts\CustomLinks;
use App\Rss\PostPruner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CustomLinkPruningTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_a_pruned_post_that_is_neither_starred_nor_shared_loses_its_links(): void
    {
        $feed = Feed::factory()->create();
        $post = $this->oldPost($feed, 'https://example.com/gone');
        $this->link($post->url);
        $keep = $this->oldPost($feed, 'https://example.com/recent', publishedAt: time());
        $this->link($keep->url);

        $this->assertSame(1, app(PostPruner::class)->prune(7));

        $this->assertSame([$keep->url], $this->user->customLinks()->pluck('post_url')->all());
    }

    public function test_a_pruned_starred_post_keeps_its_links(): void
    {
        $feed = Feed::factory()->create();
        $post = $this->oldPost($feed, 'https://example.com/starred');
        $this->star($post->url);
        $this->link($post->url);

        app(PostPruner::class)->prune(7);

        $this->assertFalse(Post::query()->where('url', $post->url)->exists());
        $this->assertSame([$post->url], $this->user->customLinks()->pluck('post_url')->all());
    }

    public function test_a_pruned_shared_post_keeps_its_links(): void
    {
        $feed = Feed::factory()->create();
        $post = $this->oldPost($feed, 'https://example.com/shared');
        $this->share($post->url);
        $this->link($post->url);

        app(PostPruner::class)->prune(7);

        $this->assertSame([$post->url], $this->user->customLinks()->pluck('post_url')->all());
    }

    public function test_unstarring_after_pruning_removes_the_links_on_the_next_run(): void
    {
        $feed = Feed::factory()->create();
        $post = $this->oldPost($feed, 'https://example.com/starred');
        $star = $this->star($post->url);
        $this->link($post->url);

        $pruner = app(PostPruner::class);
        $pruner->prune(7);
        $this->assertSame(1, $this->user->customLinks()->count());

        $star->delete();
        $pruner->prune(7);

        $this->assertSame(0, $this->user->customLinks()->count());
    }

    public function test_pruning_a_feed_removes_its_posts_links_but_keeps_a_starred_copy(): void
    {
        $feed = Feed::factory()->create();
        $gone = $this->oldPost($feed, 'https://example.com/gone', publishedAt: time());
        $starred = $this->oldPost($feed, 'https://example.com/starred', publishedAt: time());
        $this->star($starred->url);
        $this->link($gone->url);
        $this->link($starred->url);

        $this->assertSame(2, app(PostPruner::class)->pruneFeed($feed));

        $this->assertSame([$starred->url], $this->user->customLinks()->pluck('post_url')->all());
    }

    private function oldPost(Feed $feed, string $url, ?int $publishedAt = null): Post
    {
        return Post::factory()->create([
            'feed_id' => $feed->id,
            'url' => $url,
            'published_at' => $publishedAt ?? time() - (10 * 86400),
        ]);
    }

    private function link(string $postUrl): void
    {
        $this->user->customLinks()->create([
            'post_url' => $postUrl,
            'post_hash' => CustomLinks::hash($postUrl),
            'url' => 'https://example.com/archive',
            'label' => 'Archive',
            'position' => 1,
        ]);
    }

    private function star(string $url): StarredPost
    {
        return $this->user->starredPosts()->create([
            'url' => $url,
            'title' => 'Title',
            'description' => '',
            'published_at' => 0,
            'feed' => ['name' => 'Feed', 'color' => '#000', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'starred_at' => time(),
        ]);
    }

    private function share(string $url): SharedPost
    {
        return $this->user->sharedPosts()->create([
            'url' => $url,
            'title' => 'Title',
            'description' => '',
            'published_at' => 0,
            'feed' => ['name' => 'Feed', 'color' => '#000', 'url' => 'https://example.com/feed.xml', 'tags' => [], 'favicon' => ''],
            'feeds' => [],
            'shared_at' => time(),
        ]);
    }
}
