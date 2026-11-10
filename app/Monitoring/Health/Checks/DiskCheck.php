<?php

namespace App\Monitoring\Health\Checks;

use App\Monitoring\Health\CheckResult;
use App\Monitoring\Health\HealthCheck;

/**
 * Free space on the storage volume, which holds the database, thumbnails and backups in progress.
 */
class DiskCheck implements HealthCheck
{
    protected const float FAILING_BELOW_PERCENT = 2;

    public function run(): array
    {
        $total = $this->totalSpace();
        $free = $this->freeSpace();
        if ($total === null || $free === null || $total <= 0) {
            return ['disk' => new CheckResult(CheckResult::DEGRADED, 'Free space could not be read')];
        }

        $percent = round($free / $total * 100, 1);
        $status = match (true) {
            $percent < self::FAILING_BELOW_PERCENT => CheckResult::FAILING,
            $percent < (float) config('health.disk_min_free_percent') => CheckResult::DEGRADED,
            default => CheckResult::OK,
        };

        return ['disk' => new CheckResult($status, "{$percent} % free", $percent)];
    }

    protected function totalSpace(): ?float
    {
        return @disk_total_space(storage_path()) ?: null;
    }

    protected function freeSpace(): ?float
    {
        $free = @disk_free_space(storage_path());
        return $free === false ? null : $free;
    }
}
