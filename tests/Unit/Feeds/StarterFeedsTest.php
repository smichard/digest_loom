<?php

namespace Tests\Unit\Feeds;

use App\Feeds\StarterFeeds;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

final class StarterFeedsTest extends TestCase
{
    public function test_the_defaults_in_order_with_the_recommended_tag(): void
    {
        config(['starter_feeds.feeds' => StarterFeeds::DEFAULTS]);

        $feeds = StarterFeeds::list();

        $this->assertSame(
            ['Ars Technica', 'TechCrunch Artificial Intelligence', 'MIT News Computers'],
            array_column($feeds, 'title'),
        );
        $this->assertSame([['recommended'], ['recommended'], ['recommended']], array_column($feeds, 'tags'));
        $this->assertSame('https://feeds.arstechnica.com/arstechnica/index', $feeds[0]['url']);
    }

    public function test_an_empty_value_or_empty_list_means_none(): void
    {
        config(['starter_feeds.feeds' => '']);
        $this->assertSame([], StarterFeeds::list());

        config(['starter_feeds.feeds' => '[]']);
        $this->assertSame([], StarterFeeds::list());
    }

    public function test_a_replaced_list_with_tags_and_default_tags(): void
    {
        config(['starter_feeds.feeds' => json_encode([
            ['title' => 'One', 'url' => 'https://one.example/feed', 'tags' => ['news', 'tech']],
            ['title' => 'Two', 'url' => 'http://two.example/rss'],
        ])]);

        $this->assertSame([
            ['title' => 'One', 'url' => 'https://one.example/feed', 'tags' => ['news', 'tech']],
            ['title' => 'Two', 'url' => 'http://two.example/rss', 'tags' => ['recommended']],
        ], StarterFeeds::list());
    }

    public function test_invalid_json_gives_none_with_a_log_line(): void
    {
        Log::shouldReceive('warning')->once()->withArgs(fn (string $message) => str_contains($message, 'STARTER_FEEDS'));
        config(['starter_feeds.feeds' => '{not json']);

        $this->assertSame([], StarterFeeds::list());
    }

    public function test_bad_entries_are_skipped_with_a_log_line(): void
    {
        Log::shouldReceive('warning')->times(4);
        config(['starter_feeds.feeds' => json_encode([
            ['title' => 'Bad', 'url' => 'javascript:alert(1)'],
            ['title' => '', 'url' => 'https://empty.example/feed'],
            ['title' => 'Spaces', 'url' => 'https://a.example/f', 'tags' => ['two words']],
            'not an object',
            ['title' => 'Good', 'url' => 'https://good.example/feed'],
        ])]);

        $this->assertSame(['Good'], array_column(StarterFeeds::list(), 'title'));
    }

    public function test_the_readme_example_parses(): void
    {
        $readme = file_get_contents(base_path('README.md'));
        preg_match("/^STARTER_FEEDS='(.+)'$/m", $readme, $match);
        config(['starter_feeds.feeds' => $match[1]]);

        $this->assertSame(['Hacker News', 'LWN'], array_column(StarterFeeds::list(), 'title'));
    }
}
