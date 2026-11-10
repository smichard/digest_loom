<?php

namespace App\Monitoring\Health\Checks;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * When the scheduler last ran, from the marker it writes every minute (routes/console.php).
 */
class SchedulerCheck implements HealthCheck
{
    public const string MARKER = 'health:scheduler';

    protected const int FAILING_AFTER_MINUTES = 5;

    public static function mark(): void
    {
        Cache::forever(self::MARKER, time());
    }

    public function run(): array
    {
        $lastRun = Cache::get(self::MARKER);
        if ($lastRun === null) {
            return ['scheduler' => new CheckResult(CheckResult::FAILING, 'Has not run yet')];
        }

        $lastRun = Carbon::createFromTimestamp((int) $lastRun);
        $status = $lastRun->lt(now()->subMinutes(self::FAILING_AFTER_MINUTES)) ? CheckResult::FAILING : CheckResult::OK;

        return ['scheduler' => new CheckResult($status, 'Last ran ' . $lastRun->diffForHumans(), $lastRun->utc()->toIso8601String())];
    }
}
