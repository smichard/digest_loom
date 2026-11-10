<?php

namespace App\Monitoring\Health;

use App\Monitoring\Health\Checks\BackupCheck;
use App\Monitoring\Health\Checks\DatabaseCheck;
use App\Monitoring\Health\Checks\DiskCheck;
use App\Monitoring\Health\Checks\FailedJobsCheck;
use App\Monitoring\Health\Checks\FeedUpdatesCheck;
use App\Monitoring\Health\Checks\MailCheck;
use App\Monitoring\Health\Checks\QueueCheck;
use App\Monitoring\Health\Checks\SchedulerCheck;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * The installation's state for /health and the heartbeat: every check's result and the worst of them.
 */
class HealthReport
{
    protected const string CACHE_KEY = 'health:report';

    // A burst of monitor polls costs one evaluation
    protected const int CACHE_SECONDS = 30;

    /** @var class-string<HealthCheck>[] */
    protected const array CHECKS = [
        DatabaseCheck::class,
        DiskCheck::class,
        QueueCheck::class,
        FailedJobsCheck::class,
        SchedulerCheck::class,
        FeedUpdatesCheck::class,
        MailCheck::class,
        BackupCheck::class,
    ];

    /**
     * The report of the last 30 seconds, or a new one. Without a working cache it is evaluated every time.
     * @return array{status: string, checks: array<string, array{status: string, message: string, value: int|float|string|null}>}
     */
    public static function cached(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => self::evaluate());
        } catch (Throwable $exception) {
            Log::warning('Health report not cached', ['error' => $exception->getMessage()]);
            return self::evaluate();
        }
    }

    /**
     * @return array{status: string, checks: array<string, array{status: string, message: string, value: int|float|string|null}>}
     */
    public static function evaluate(): array
    {
        $checks = [];
        foreach (self::CHECKS as $class) {
            try {
                $results = app($class)->run();
            } catch (Throwable $exception) {
                // E.g. a check that reads the database while it is down; the database check names the cause
                Log::warning('Health check could not run', ['check' => class_basename($class), 'error' => $exception->getMessage()]);
                $results = [Str::snake(Str::beforeLast(class_basename($class), 'Check')) => new CheckResult(CheckResult::FAILING, 'Could not be checked')];
            }
            foreach ($results as $name => $result) {
                $checks[$name] = $result->toArray();
            }
        }

        $worst = max(array_map(fn (array $check) => array_search($check['status'], CheckResult::STATUSES, true), $checks) ?: [0]);

        return ['status' => CheckResult::STATUSES[$worst], 'checks' => $checks];
    }
}
