<?php

namespace App\Monitoring\Health\Checks;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;
use Illuminate\Support\Facades\DB;

/**
 * How long the oldest job that is due has been waiting for a worker. Delayed jobs and retries count from when they
 * are due.
 */
class QueueCheck implements HealthCheck
{
    public function run(): array
    {
        $oldest = DB::table('jobs')->whereNull('reserved_at')->where('available_at', '<=', time())->min('available_at');
        $minutes = $oldest === null ? 0 : intdiv(time() - (int) $oldest, 60);

        $maxAge = (int) config('health.queue_max_age_minutes');
        $status = match (true) {
            $minutes > 3 * $maxAge => CheckResult::FAILING,
            $minutes > $maxAge => CheckResult::DEGRADED,
            default => CheckResult::OK,
        };
        $message = $oldest === null ? 'No job waiting' : "Oldest job waiting for {$minutes} minutes";

        return ['queue' => new CheckResult($status, $message, $minutes)];
    }
}
