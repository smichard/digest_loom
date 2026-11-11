<?php

namespace Tests\Feature\Mcp;

use App\Config\AppSettings;
use App\Mcp\Tools\SearchPosts;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SearchPostsTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-12 10:00:00', 'UTC'));
        $this->user = User::factory()->create();
    }

    protected function at(string $time): int
    {
        return CarbonImmutable::parse($time, 'UTC')->getTimestamp();
    }

    /**
     * @return int[]
     */
    protected function ids(array $arguments, ?User $user = null): array
    {
        $response = $this->callTool($user ?? $this->user, SearchPosts::class, $arguments)->assertOk();
        $posts = [];
        $response->assertStructuredContent(function ($json) use (&$posts) {
            $posts = $json->toArray()['posts'];

            return $json->etc();
        });

        return array_column($posts, 'id');
    }

    public function test_two_words_must_both_appear_in_any_case(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $both = $this->postIn($feed, ['title' => 'Quantum Computing arrives', 'description' => 'A breakthrough']);
        $split = $this->postIn($feed, ['title' => 'Quantum news', 'description' => 'About computing at home']);
        $this->postIn($feed, ['title' => 'Quantum only', 'description' => 'Nothing else']);

        $this->assertEqualsCanonicalizing([$both->id, $split->id], $this->ids(['query' => 'quantum COMPUTING']));
    }

    public function test_the_date_range_is_read_in_the_account_time_zone(): void
    {
        (new AppSettings($this->user))->save(['timezone' => 'Europe/Berlin']);
        $feed = $this->feedFor($this->user, 'News');
        // Berlin is UTC+1 in November: 9 November there is 8 November 23:00 UTC to 9 November 23:00 UTC
        $in = $this->postIn($feed, ['title' => 'Match one', 'published_at' => $this->at('2026-11-08 23:30:00')]);
        $last = $this->postIn($feed, ['title' => 'Match two', 'published_at' => $this->at('2026-11-09 22:59:00')]);
        $this->postIn($feed, ['title' => 'Match three', 'published_at' => $this->at('2026-11-09 23:00:00')]);
        $this->postIn($feed, ['title' => 'Match four', 'published_at' => $this->at('2026-11-08 22:59:00')]);

        $this->assertEqualsCanonicalizing([$in->id, $last->id], $this->ids(['query' => 'match', 'from' => '2026-11-09', 'to' => '2026-11-09']));
        $this->assertCount(3, $this->ids(['query' => 'match', 'from' => '2026-11-09']));
        $this->assertCount(3, $this->ids(['query' => 'match', 'to' => '2026-11-09']));
    }

    public function test_percent_and_underscore_match_literally(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $literal = $this->postIn($feed, ['title' => 'Up 100%_ today', 'description' => '']);
        $this->postIn($feed, ['title' => 'Up 1000 today', 'description' => '']);
        $slash = $this->postIn($feed, ['title' => 'Path a\\b here', 'description' => '']);

        $this->assertSame([$literal->id], $this->ids(['query' => '100%_']));
        $this->assertSame([$slash->id], $this->ids(['query' => 'a\\b']));
        $this->assertSame([], $this->ids(['query' => '%%']));
    }

    public function test_the_words_are_limited(): void
    {
        $this->feedFor($this->user, 'News');

        $this->callTool($this->user, SearchPosts::class, ['query' => 'a news'])->assertHasErrors(['"a" is too short']);
        $this->callTool($this->user, SearchPosts::class, ['query' => 'one two three four five six'])->assertHasErrors(['Search for one to 5 words']);
        $this->callTool($this->user, SearchPosts::class, ['query' => '   '])->assertHasErrors();
        $this->callTool($this->user, SearchPosts::class, ['query' => 'one two three four five'])->assertOk();
    }

    public function test_an_invalid_or_reversed_range_is_refused(): void
    {
        $this->callTool($this->user, SearchPosts::class, ['query' => 'news', 'from' => 'someday'])->assertHasErrors(['Unknown day "someday"']);
        $this->callTool($this->user, SearchPosts::class, ['query' => 'news', 'from' => 'today', 'to' => 'yesterday'])->assertHasErrors(['must not be after']);
    }

    public function test_feed_tag_and_starred_filters(): void
    {
        $news = $this->feedFor($this->user, 'News', ['world']);
        $tech = $this->feedFor($this->user, 'Tech', ['gadgets']);
        $newsPost = $this->postIn($news, ['title' => 'Robots rising']);
        $techPost = $this->postIn($tech, ['title' => 'Robots for sale']);
        $this->star($this->user, $techPost);

        $this->assertEqualsCanonicalizing([$newsPost->id, $techPost->id], $this->ids(['query' => 'robots']));
        $this->assertSame([$newsPost->id], $this->ids(['query' => 'robots', 'feed' => 'News']));
        $this->assertSame([$techPost->id], $this->ids(['query' => 'robots', 'tag' => 'gadgets']));
        $this->assertSame([$techPost->id], $this->ids(['query' => 'robots', 'starred_only' => true]));
        $this->callTool($this->user, SearchPosts::class, ['query' => 'robots', 'feed' => 'Nope'])->assertHasErrors(['NOT_FOUND']);
    }

    public function test_hidden_feeds_are_searched_and_paging_works(): void
    {
        $hidden = $this->feedFor($this->user, 'Hidden', [], hidden: true);
        for ($i = 0; $i < 25; $i++) {
            $this->postIn($hidden, ['title' => "Match number {$i} in a hidden feed", 'published_at' => $this->at('2026-11-01 00:00:00') + $i]);
        }

        $this->assertCount(20, $this->ids(['query' => 'match']));
        $this->assertCount(5, $this->ids(['query' => 'match', 'page' => 2]));
        $this->assertCount(10, $this->ids(['query' => 'match', 'limit' => 10, 'page' => 2]));
    }

    public function test_another_users_posts_are_never_returned(): void
    {
        $this->feedFor($this->user, 'Mine');
        $this->postIn($this->feedFor(User::factory()->create(), 'Theirs'), ['title' => 'Secret match']);

        $this->assertSame([], $this->ids(['query' => 'secret']));
    }
}
