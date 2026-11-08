<?php

namespace Tests\Feature\Commands;

use App\Jobs\RefreshFeedJob;
use App\Models\Feed;
use App\Models\User;
use App\Models\UserFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class UpdateFeedsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_followed_feeds_are_refreshed(): void
    {
        $followed = Feed::factory()->create(['last_fetched_at' => 0]);
        $unfollowed = Feed::factory()->create(['last_fetched_at' => 0]);
        UserFeed::factory()->for(User::factory())->for($followed)->create();
        Queue::fake();

        $this->artisan('rss:update-outdated-feeds')->assertSuccessful();

        Queue::assertPushed(RefreshFeedJob::class, 1);
        Queue::assertPushed(RefreshFeedJob::class, fn (RefreshFeedJob $job) => $job->uniqueId() === (string) $followed->id);
        Queue::assertNotPushed(RefreshFeedJob::class, fn (RefreshFeedJob $job) => $job->uniqueId() === (string) $unfollowed->id);
    }
}
