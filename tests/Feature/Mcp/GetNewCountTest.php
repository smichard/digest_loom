<?php

namespace Tests\Feature\Mcp;

use App\Config\AppSettings;
use App\Mcp\Tools\GetNewCount;
use App\Models\Feed;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GetNewCountTest extends TestCase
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

    protected function arrived(Feed $feed, string $time, int $count = 1): void
    {
        for ($i = 0; $i < $count; $i++) {
            Post::factory()->create(['feed_id' => $feed->id])->forceFill(['created_at' => $time])->save();
        }
    }

    public function test_the_default_is_the_last_24_hours(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $this->arrived($feed, '2026-11-12 09:00:00', 2);
        $this->arrived($feed, '2026-11-11 10:30:00');
        $this->arrived($feed, '2026-11-11 09:30:00');

        $this->callTool($this->user, GetNewCount::class)->assertOk()
            ->assertStructuredContentPath('total', 3)
            ->assertStructuredContentPath('since', '2026-11-11T10:00:00+00:00')
            ->assertStructuredContentPath('tag', null);
    }

    public function test_yesterday_starts_at_midnight_in_the_account_time_zone(): void
    {
        (new AppSettings($this->user))->save(['timezone' => 'Europe/Berlin']);
        $feed = $this->feedFor($this->user, 'News');
        // Midnight on 11 November in Berlin is 10 November 23:00 UTC
        $this->arrived($feed, '2026-11-10 23:30:00', 2);
        $this->arrived($feed, '2026-11-10 22:30:00');

        $this->callTool($this->user, GetNewCount::class, ['since' => 'yesterday'])
            ->assertStructuredContentPath('total', 2)
            ->assertStructuredContentPath('since', '2026-11-11T00:00:00+01:00');
    }

    public function test_hours_ago_and_iso_date_times(): void
    {
        $feed = $this->feedFor($this->user, 'News');
        $this->arrived($feed, '2026-11-12 08:30:00');
        $this->arrived($feed, '2026-11-12 06:30:00');

        $this->callTool($this->user, GetNewCount::class, ['since' => '2 hours ago'])->assertStructuredContentPath('total', 1);
        $this->callTool($this->user, GetNewCount::class, ['since' => '2026-11-12T07:00:00Z'])->assertStructuredContentPath('total', 1);
        $this->callTool($this->user, GetNewCount::class, ['since' => '2026-11-12T08:00:00+02:00'])->assertStructuredContentPath('total', 2);
        $this->callTool($this->user, GetNewCount::class, ['since' => 'sometime'])->assertHasErrors(['Unknown time "sometime"']);
    }

    public function test_counts_per_feed_top_ten_and_hidden_feeds_left_out(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->arrived($this->feedFor($this->user, "Feed {$i}"), '2026-11-12 09:00:00', $i);
        }
        $this->arrived($this->feedFor($this->user, 'Hidden', [], hidden: true), '2026-11-12 09:00:00', 50);

        $response = $this->callTool($this->user, GetNewCount::class)->assertStructuredContentPath('total', 78)->assertStructuredContentCount(10, 'feeds');
        $response->assertStructuredContentPath('feeds.0.name', 'Feed 12')->assertStructuredContentPath('feeds.0.count', 12)->assertStructuredContentPath('feeds.9.count', 3);
    }

    public function test_a_tag_filter(): void
    {
        $this->arrived($this->feedFor($this->user, 'News', ['world']), '2026-11-12 09:00:00', 2);
        $this->arrived($this->feedFor($this->user, 'Tech', ['gadgets']), '2026-11-12 09:00:00', 5);

        $this->callTool($this->user, GetNewCount::class, ['tag' => '#world'])
            ->assertStructuredContentPath('total', 2)->assertStructuredContentPath('tag', 'world')
            ->assertStructuredContentPath('feeds', [['id' => Feed::query()->where('url', 'like', '%news.example%')->value('id'), 'name' => 'News', 'count' => 2]]);
        $this->callTool($this->user, GetNewCount::class, ['tag' => 'nothing'])->assertHasErrors(['NOT_FOUND']);
    }

    public function test_only_the_users_own_feeds_count(): void
    {
        $this->arrived($this->feedFor(User::factory()->create(), 'Theirs'), '2026-11-12 09:00:00', 4);

        $this->callTool($this->user, GetNewCount::class)->assertStructuredContentPath('total', 0);
    }

    public function test_the_description_says_why_there_is_no_unread_count(): void
    {
        $this->assertStringContainsString('no read or unread state', (new GetNewCount())->description());
        $this->assertStringContainsString('not an unread count', (new GetNewCount())->description());
    }
}
