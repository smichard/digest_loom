<?php

namespace App\Monitoring\Health\Checks;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;
use App\Models\Feed;
use App\Models\UserFeed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * When the last feed update run finished (marked by rss:update-outdated-feeds), and how many followed feeds failed
 * their last fetch.
 */
class FeedUpdatesCheck implements HealthCheck
{
    public const string MARKER = 'health:feeds';

    protected const int FAILING_AFTER_MINUTES = 30;

    public static function mark(): void
    {
        Cache::forever(self::MARKER, time());
    }

    public function run(): array
    {
        return ['feed_updates' => $this->lastRun(), 'feed_errors' => $this->errors()];
    }

    protected function lastRun(): CheckResult
    {
        $finished = Cache::get(self::MARKER);
        if ($finished === null) {
            return new CheckResult(CheckResult::FAILING, 'No update run has finished yet');
        }

        $finished = Carbon::createFromTimestamp((int) $finished);
        $status = $finished->lt(now()->subMinutes(self::FAILING_AFTER_MINUTES)) ? CheckResult::FAILING : CheckResult::OK;

        return new CheckResult($status, 'Last run finished ' . $finished->diffForHumans(), $finished->utc()->toIso8601String());
    }

    protected function errors(): CheckResult
    {
        $followed = Feed::query()->whereIn('id', UserFeed::query()->select('feed_id'));
        $total = (clone $followed)->count();
        $failed = $followed->where('last_fetch_error', '!=', '')->count();
        $percent = $total > 0 ? round($failed / $total * 100, 1) : 0;

        return new CheckResult(
            $failed * 2 > $total ? CheckResult::DEGRADED : CheckResult::OK,
            "{$failed} of {$total} followed feeds failed their last fetch",
            $percent,
        );
    }
}
