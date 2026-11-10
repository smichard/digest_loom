<?php

namespace App\Monitoring\Health\Checks;

use App\Backups\Backups;
use App\Models\BackupRun;
use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;

/**
 * The last successful backup and the last verification, only when backups are configured.
 */
class BackupCheck implements HealthCheck
{
    protected const int BACKUP_FAILING_AFTER_HOURS = 26;
    protected const int VERIFY_DEGRADED_AFTER_DAYS = 8;

    public function run(): array
    {
        if (!Backups::configured()) {
            return [];
        }

        return ['backup' => $this->freshness(), 'backup_verification' => $this->verification()];
    }

    protected function freshness(): CheckResult
    {
        $last = $this->lastRun(BackupRun::BACKUP, BackupRun::SUCCEEDED);
        if ($last === null) {
            return new CheckResult(CheckResult::FAILING, 'No successful backup yet');
        }

        $status = $last->finished_at->lt(now()->subHours(self::BACKUP_FAILING_AFTER_HOURS)) ? CheckResult::FAILING : CheckResult::OK;

        return new CheckResult($status, 'Last successful backup ' . $last->finished_at->diffForHumans(), $last->finished_at->utc()->toIso8601String());
    }

    protected function verification(): CheckResult
    {
        $last = $this->lastRun(BackupRun::VERIFY);
        $tooOld = now()->subDays(self::VERIFY_DEGRADED_AFTER_DAYS);
        if ($last === null) {
            // The weekly verification hasn't had its first chance yet while every backup is younger than that
            $oldBackup = BackupRun::query()->where('kind', BackupRun::BACKUP)->where('status', BackupRun::SUCCEEDED)->where('finished_at', '<', $tooOld)->exists();
            return new CheckResult($oldBackup ? CheckResult::DEGRADED : CheckResult::OK, 'Not verified yet');
        }

        $when = $last->finished_at->diffForHumans();
        $value = $last->finished_at->utc()->toIso8601String();
        if ($last->status === BackupRun::FAILED) {
            return new CheckResult(CheckResult::DEGRADED, "Last verification failed {$when}", $value);
        }

        return new CheckResult($last->finished_at->lt($tooOld) ? CheckResult::DEGRADED : CheckResult::OK, "Last verified {$when}", $value);
    }

    /**
     * The newest finished run of the kind, or the newest with the given status.
     */
    protected function lastRun(string $kind, ?string $status = null): ?BackupRun
    {
        $query = BackupRun::query()->where('kind', $kind);
        $query = $status !== null ? $query->where('status', $status) : $query->whereNot('status', BackupRun::RUNNING);

        // Runs are pruned after 90 days, so there are only a few hundred
        return $query->get()->sortByDesc('finished_at')->first();
    }
}
