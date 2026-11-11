<?php

namespace Tests\Feature\Mcp;

use App\Config\AppSettings;
use App\Mcp\Tools\GetPosts;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GetPostsTest extends TestCase
{
    use InteractsWithReader;
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        // Thursday 12 November 2026, 10:00 UTC
        $this->travelTo(CarbonImmutable::parse('2026-11-12 10:00:00', 'UTC'));
        $this->user = User::factory()->create();
    }

    protected function at(string $time): int
    {
        return CarbonImmutable::parse($time, 'UTC')->getTimestamp();
    }

    public function test_yesterday_is_read_in_the_account_time_zone(): void
    {
        // Half an hour after midnight UTC it is still the 11th in Los Angeles
        $this->travelTo(CarbonImmutable::parse('2026-11-12 00:30:00', 'UTC'));
        (new AppSettings($this->user))->save(['timezone' => 'America/Los_Angeles']);
        $feed = $this->feedFor($this->user, 'News');
        // Los Angeles is UTC-8: the 10th there runs from 08:00 UTC on the 10th to 08:00 UTC on the 11th
        $inside = $this->postIn($feed, ['title' => 'Inside', 'published_at' => $this->at('2026-11-11 07:30:00')]);
        $this->postIn($feed, ['title' => 'Too late', 'published_at' => $this->at('2026-11-11 08:00:00')]);
        $this->postIn($feed, ['title' => 'Too early', 'published_at' => $this->at('2026-11-10 07:59:59')]);

        $this->callTool($this->user, GetPosts::class, ['day' => 'yesterday'])->assertOk()
            ->assertStructuredContentPath('day', '2026-11-10')
            ->assertStructuredContentPath('timezone', 'America/Los_Angeles')
            ->assertStructuredContentCount(1, 'posts')
            ->assertStructuredContentPath('posts.0.id', $inside->id)
            ->assertStructuredContentPath('posts.0.published_at', '2026-11-10T23:30:00-08:00');
    }

    public function test_last_friday_and_an_iso_date(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $friday = $this->postIn($feed, ['published_at' => $this->at('2026-11-06 12:00:00')]);

        $this->callTool($this->user, GetPosts::class, ['day' => 'last friday'])->assertStructuredContentPath('posts.0.id', $friday->id);
        $this->callTool($this->user, GetPosts::class, ['day' => '2026-11-06'])->assertStructuredContentPath('posts.0.id', $friday->id);
        $this->callTool($this->user, GetPosts::class, ['day' => '2026-11-07'])->assertStructuredContentCount(0, 'posts');
    }

    public function test_an_invalid_day_is_refused_with_the_accepted_forms(): void
    {
        $this->callTool($this->user, GetPosts::class, ['day' => 'next tuesday'])->assertHasErrors(['Unknown day "next tuesday"']);
    }

    public function test_the_default_day_is_today_and_a_post_without_a_date_counts_when_first_seen(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $dated = $this->postIn($feed, ['published_at' => $this->at('2026-11-12 08:00:00')]);
        $undated = $this->postIn($feed, ['published_at' => 0]);
        $undated->forceFill(['created_at' => '2026-11-12 09:00:00'])->save();
        $old = $this->postIn($feed, ['published_at' => 0]);
        $old->forceFill(['created_at' => '2026-11-01 09:00:00'])->save();

        $response = $this->callTool($this->user, GetPosts::class);

        $response->assertStructuredContentCount(2, 'posts')->assertSee('"id":' . $dated->id);
        $response->assertSee('"id":' . $undated->id)->assertDontSee('"id":' . $old->id);
    }

    public function test_feed_and_tag_filters(): void
    {
        $news = $this->feedFor($this->user, 'News', ['world']);
        $tech = $this->feedFor($this->user, 'Tech', ['gadgets']);
        $hidden = $this->feedFor($this->user, 'Hidden', ['gadgets'], hidden: true);
        $time = $this->at('2026-11-12 08:00:00');
        $newsPost = $this->postIn($news, ['published_at' => $time]);
        $techPost = $this->postIn($tech, ['published_at' => $time]);
        $hiddenPost = $this->postIn($hidden, ['published_at' => $time]);

        // Home page feeds only without a filter
        $this->callTool($this->user, GetPosts::class)->assertStructuredContentCount(2, 'posts');
        $this->callTool($this->user, GetPosts::class, ['feed' => 'Tech'])->assertStructuredContentCount(1, 'posts')->assertStructuredContentPath('posts.0.id', $techPost->id);
        $this->callTool($this->user, GetPosts::class, ['feed' => (string) $news->id])->assertStructuredContentPath('posts.0.id', $newsPost->id);
        $this->callTool($this->user, GetPosts::class, ['feed' => 'Hidden'])->assertStructuredContentPath('posts.0.id', $hiddenPost->id);
        $this->callTool($this->user, GetPosts::class, ['tag' => 'gadgets'])->assertStructuredContentCount(2, 'posts');
        $this->callTool($this->user, GetPosts::class, ['tag' => '#world'])->assertStructuredContentPath('posts.0.id', $newsPost->id)->assertStructuredContentPath('posts.0.tags', ['world']);
        $this->callTool($this->user, GetPosts::class, ['feed' => 'Nope'])->assertHasErrors(['NOT_FOUND'])->assertSee('list_feeds');
        $this->callTool($this->user, GetPosts::class, ['tag' => 'nothing'])->assertHasErrors(['NOT_FOUND'])->assertSee('list_tags');
    }

    public function test_starred_only(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $time = $this->at('2026-11-12 08:00:00');
        $starred = $this->postIn($feed, ['published_at' => $time]);
        $this->postIn($feed, ['published_at' => $time]);
        $this->star($this->user, $starred);

        $this->callTool($this->user, GetPosts::class, ['starred_only' => true])
            ->assertStructuredContentCount(1, 'posts')
            ->assertStructuredContentPath('posts.0.id', $starred->id)
            ->assertStructuredContentPath('posts.0.starred', true);
        $this->callTool($this->user, GetPosts::class)->assertStructuredContentCount(2, 'posts');
    }

    public function test_paging(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        for ($i = 0; $i < 25; $i++) {
            $this->postIn($feed, ['title' => "Post number {$i} of the day", 'published_at' => $this->at('2026-11-12 08:00:00') + $i]);
        }

        $first = $this->callTool($this->user, GetPosts::class);
        $first->assertStructuredContentCount(20, 'posts')->assertStructuredContentPath('has_more', true)->assertStructuredContentPath('limit', 20);
        $this->callTool($this->user, GetPosts::class, ['page' => 2])->assertStructuredContentCount(5, 'posts')->assertStructuredContentPath('has_more', false);
        $this->callTool($this->user, GetPosts::class, ['limit' => 10, 'page' => 3])->assertStructuredContentCount(5, 'posts');
        $this->callTool($this->user, GetPosts::class, ['limit' => 51])->assertHasErrors();
    }

    public function test_the_excerpt_is_plain_text_of_200_characters(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $this->postIn($feed, ['published_at' => $this->at('2026-11-12 08:00:00'), 'description' => '<p>Fish &amp; <b>chips</b></p><script>alert(1)</script>' . str_repeat(' word', 100)]);

        $response = $this->callTool($this->user, GetPosts::class);

        $response->assertStructuredContentCount(1, 'posts')->assertDontSee('<p>')->assertDontSee('<b>')->assertSee('Fish & chips');
        $response->assertStructuredContent(fn ($json) => $json->where('posts.0.excerpt', fn ($value) => mb_strlen($value) === 200 && str_ends_with($value, '…'))->etc());
    }

    public function test_only_the_users_own_feeds_are_read(): void
    {
        $other = User::factory()->create();
        $this->postIn($this->feedFor($other, 'Other'), ['published_at' => $this->at('2026-11-12 08:00:00')]);
        $this->feedFor($this->user, 'News');

        $this->callTool($this->user, GetPosts::class)->assertStructuredContentCount(0, 'posts');
        $this->callTool($this->user, GetPosts::class, ['feed' => 'Other'])->assertHasErrors(['NOT_FOUND']);
    }
}
