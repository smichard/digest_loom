<?php

namespace App\Monitoring\Health\Checks;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;
use Illuminate\Support\Facades\DB;

/**
 * Jobs that failed for good in the last 24 hours.
 */
class FailedJobsCheck implements HealthCheck
{
    public function run(): array
    {
        $count = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

        return ['failed_jobs' => $count > 0
            ? new CheckResult(CheckResult::DEGRADED, "{$count} failed in the last 24 hours", $count)
            : new CheckResult(CheckResult::OK, 'None in the last 24 hours', 0)];
    }
}
