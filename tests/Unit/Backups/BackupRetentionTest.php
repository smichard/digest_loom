<?php

namespace Tests\Unit\Backups;

use App\Backups\BackupRetention;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

final class BackupRetentionTest extends TestCase
{
    /**
     * Daily backup names at 03:30 UTC from $first, for $days days.
     * @return string[]
     */
    protected function dailyNames(string $first, int $days): array
    {
        $names = [];
        for ($day = 0; $day < $days; $day++) {
            $names[] = BackupRetention::nameFor(Carbon::parse($first . ' 03:30:00', 'UTC')->addDays($day));
        }

        return $names;
    }

    public function test_name_format(): void
    {
        $name = BackupRetention::nameFor(Carbon::parse('2026-11-09 04:30:15', 'Europe/Berlin'));

        $this->assertEquals('rss-backup-20261109-033015.tar.gz.enc', $name);
        $this->assertEquals('2026-11-09 03:30:15', BackupRetention::timeOf($name)->format('Y-m-d H:i:s'));
        $this->assertNull(BackupRetention::timeOf('rss-backup-20261109-033015.tar.gz.enc.partial'));
        $this->assertNull(BackupRetention::timeOf('notes.txt'));
    }

    public function test_after_10_days(): void
    {
        // Monday 2026-11-02 to Wednesday 2026-11-11: ISO weeks 45 and 46, all in November
        $names = $this->dailyNames('2026-11-02', 10);

        $deleted = BackupRetention::toDelete($names, 7, 8, 6);

        // Kept: the 7 newest (Nov 5-11), plus the newest of week 45 (Sun Nov 8, already kept) and of
        // November (Nov 11, already kept). Nov 2-4 are covered by nothing else
        $this->assertEqualsCanonicalizing(array_slice($names, 0, 3), $deleted);
    }

    public function test_weekly_and_monthly_backups_outlive_the_dailies(): void
    {
        // Daily from Monday 2026-09-28 to Wednesday 2026-11-11
        $names = $this->dailyNames('2026-09-28', 45);

        $kept = array_values(array_diff($names, BackupRetention::toDelete($names, 7, 8, 6)));

        $this->assertEquals([
            // Newest of September and of ISO week 40 (Sep 28 - Oct 4) is Oct 4 for the week, Sep 30 for the month
            'rss-backup-20260930-033000.tar.gz.enc',
            // Sundays: the newest of each ISO week 40 to 44
            'rss-backup-20261004-033000.tar.gz.enc',
            'rss-backup-20261011-033000.tar.gz.enc',
            'rss-backup-20261018-033000.tar.gz.enc',
            'rss-backup-20261025-033000.tar.gz.enc',
            // Newest of October
            'rss-backup-20261031-033000.tar.gz.enc',
            'rss-backup-20261101-033000.tar.gz.enc',
            // The 7 newest, which also cover weeks 45 and 46 and November
            'rss-backup-20261105-033000.tar.gz.enc',
            'rss-backup-20261106-033000.tar.gz.enc',
            'rss-backup-20261107-033000.tar.gz.enc',
            'rss-backup-20261108-033000.tar.gz.enc',
            'rss-backup-20261109-033000.tar.gz.enc',
            'rss-backup-20261110-033000.tar.gz.enc',
            'rss-backup-20261111-033000.tar.gz.enc',
        ], $kept);
    }

    public function test_foreign_objects_are_never_deleted(): void
    {
        $names = [...$this->dailyNames('2026-01-01', 400), 'notes.txt', 'rss-backup-latest.tar.gz.enc', 'rss-backup-20260101-033000.tar.gz.enc.partial', 'other/rss-backup-20200101-000000.tar.gz.enc'];

        $deleted = BackupRetention::toDelete($names, 1, 1, 1);

        $this->assertCount(399, $deleted);
        foreach ($deleted as $name) {
            $this->assertNotNull(BackupRetention::timeOf($name));
        }
    }

    public function test_zero_keeps_nothing_of_that_kind(): void
    {
        $names = $this->dailyNames('2026-11-01', 3);

        $this->assertEquals([], BackupRetention::toDelete($names, 3, 0, 0));
        $this->assertEqualsCanonicalizing(array_slice($names, 0, 2), BackupRetention::toDelete($names, 1, 0, 0));
    }
}
