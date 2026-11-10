<?php

namespace App\Monitoring\Health\Checks;

use App\Jobs\SendDigestJob;
use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;

/**
 * Mail deliveries that failed for good in the last 24 hours: queued account mails and digests, by class.
 */
class MailCheck implements HealthCheck
{
    public function run(): array
    {
        $counts = [];
        $payloads = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->pluck('payload');
        foreach ($payloads as $payload) {
            // A queued mailable's display name is its class; the encrypted part of the payload isn't read
            $class = json_decode((string) $payload, true)['displayName'] ?? '';
            if (is_string($class) && ($class === SendDigestJob::class || is_subclass_of($class, Mailable::class))) {
                $counts[class_basename($class)] = ($counts[class_basename($class)] ?? 0) + 1;
            }
        }

        $total = array_sum($counts);
        if ($total === 0) {
            return ['mail' => new CheckResult(CheckResult::OK, 'No failed deliveries in the last 24 hours', 0)];
        }

        ksort($counts);
        $byClass = implode(', ', array_map(fn (string $class, int $count) => "{$class} ({$count})", array_keys($counts), $counts));

        return ['mail' => new CheckResult(CheckResult::DEGRADED, "{$total} failed in the last 24 hours: {$byClass}", $total)];
    }
}
