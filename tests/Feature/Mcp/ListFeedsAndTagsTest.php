<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\ListFeeds;
use App\Mcp\Tools\ListTags;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ListFeedsAndTagsTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    public function test_list_feeds_shows_hidden_and_tagged_feeds_in_order(): void
    {
        $user = User::factory()->create();
        $news = $this->feedFor($user, 'News', ['world', 'daily']);
        $quiet = $this->feedFor($user, 'Quiet', [], hidden: true);

        $this->callTool($user, ListFeeds::class)->assertOk()
            ->assertStructuredContentPath('count', 2)
            ->assertStructuredContentPath('feeds.0', ['id' => $news->id, 'name' => 'News', 'url' => $news->url, 'tags' => ['world', 'daily'], 'hidden' => false])
            ->assertStructuredContentPath('feeds.1', ['id' => $quiet->id, 'name' => 'Quiet', 'url' => $quiet->url, 'tags' => [], 'hidden' => true]);
    }

    public function test_list_tags_counts_feeds_per_tag(): void
    {
        $user = User::factory()->create();
        $this->feedFor($user, 'News', ['world', 'daily']);
        $this->feedFor($user, 'Tech', ['daily']);
        $this->feedFor($user, 'Hidden', ['Daily', 'zebra'], hidden: true);

        $this->callTool($user, ListTags::class)->assertOk()
            ->assertStructuredContentPath('tags', [
                ['tag' => 'daily', 'feeds' => 2],
                ['tag' => 'Daily', 'feeds' => 1],
                ['tag' => 'world', 'feeds' => 1],
                ['tag' => 'zebra', 'feeds' => 1],
            ]);
    }

    public function test_nothing_followed_gives_empty_lists(): void
    {
        $user = User::factory()->create();

        $this->callTool($user, ListFeeds::class)->assertStructuredContentPath('feeds', []);
        $this->callTool($user, ListTags::class)->assertStructuredContentPath('tags', []);
    }

    public function test_another_users_feeds_and_tags_are_not_listed(): void
    {
        $user = User::factory()->create();
        $this->feedFor(User::factory()->create(), 'Theirs', ['secret']);

        $this->callTool($user, ListFeeds::class)->assertStructuredContentPath('count', 0)->assertDontSee('Theirs');
        $this->callTool($user, ListTags::class)->assertStructuredContentPath('count', 0)->assertDontSee('secret');
    }
}
