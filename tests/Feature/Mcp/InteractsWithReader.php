<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\ReaderServer;
use App\Models\Feed;
use App\Models\Post;
use App\Models\SharedPost;
use App\Models\ShareText;
use App\Models\User;
use App\Models\UserFeed;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\InteractsWithBilling;

/**
 * Builds a reader's feeds and posts and calls tools as a user. A user is on Starter until subscribed; without
 * enableBilling() everything is included.
 */
trait InteractsWithReader
{
    use InteractsWithBilling;

    protected function pro(?User $user = null): User
    {
        $this->enableBilling();
        $user ??= User::factory()->create();
        $this->subscribe($user);

        return $user;
    }

    /**
     * @param string[] $tags
     */
    protected function feedFor(User $user, string $name, array $tags = [], bool $hidden = false): Feed
    {
        $feed = Feed::factory()->create(['url' => 'https://' . strtolower(str_replace(' ', '-', $name)) . '.example/feed.xml']);
        UserFeed::factory()->for($user)->for($feed)->create(['name' => $name, 'tags' => $tags, 'hidden' => $hidden]);

        return $feed;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    protected function postIn(Feed $feed, array $attributes = []): Post
    {
        return Post::factory()->create(['feed_id' => $feed->id, ...$attributes]);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    protected function callTool(User $user, string $tool, array $arguments = []): TestResponse
    {
        return ReaderServer::actingAs($user)->tool($tool, $arguments);
    }

    protected function star(User $user, Post $post): void
    {
        $user->starredPosts()->create(['url' => $post->url, 'title' => $post->title, 'description' => '', 'published_at' => (int) $post->published_at, 'thumbnail' => '', 'source' => '', 'feed' => ['name' => 'F'], 'feeds' => [], 'starred_at' => time()]);
    }

    /**
     * An entry in the user's share list for the post, with a ready text for each network given.
     * @param array<string, string> $texts Text by network
     */
    protected function share(User $user, Post $post, array $texts = []): SharedPost
    {
        $entry = $user->sharedPosts()->create(['url' => $post->url, 'title' => $post->title, 'description' => '', 'published_at' => (int) $post->published_at, 'thumbnail' => '', 'source' => 'Source', 'feed' => ['name' => 'F'], 'feeds' => [], 'shared_at' => now()->getTimestamp()]);
        foreach ($texts as $network => $text) {
            $entry->texts()->create(['network' => $network, 'status' => ShareText::READY, 'text' => $text]);
        }

        return $entry;
    }
}
