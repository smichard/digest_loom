<?php

namespace App\Digest;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Due times of a digest. They are built on the calendar of the user's time zone, so a digest at 07:00 stays at
 * 07:00 local time across daylight saving changes. An hour that doesn't exist that day (spring forward) moves to
 * the next valid time; an hour that occurs twice (fall back) is its first occurrence.
 */
final class DigestSchedule
{
    /**
     * The most recent due time at or before now, in UTC. It is never more than one period back, so a digest
     * missed for longer than a period is not sent late.
     * @param int $weekday ISO weekday of a weekly digest, 1 (Monday) to 7 (Sunday)
     */
    public static function latestDue(string $frequency, int $weekday, int $hour, string $timezone, CarbonInterface $now): CarbonImmutable
    {
        $local = CarbonImmutable::instance($now)->setTimezone($timezone);
        $daysBack = $frequency === 'weekly' ? ($local->dayOfWeekIso - $weekday + 7) % 7 : 0;

        $due = self::at($local->subDays($daysBack), $hour, $timezone);
        if ($due->greaterThan($now)) {
            $due = self::at($local->subDays($daysBack + self::periodDays($frequency)), $hour, $timezone);
        }

        return $due->utc();
    }

    /**
     * The due time one period before the given one, in UTC.
     */
    public static function previous(string $frequency, int $hour, string $timezone, CarbonInterface $due): CarbonImmutable
    {
        $local = CarbonImmutable::instance($due)->setTimezone($timezone);

        return self::at($local->subDays(self::periodDays($frequency)), $hour, $timezone)->utc();
    }

    protected static function periodDays(string $frequency): int
    {
        return $frequency === 'weekly' ? 7 : 1;
    }

    protected static function at(CarbonImmutable $day, int $hour, string $timezone): CarbonImmutable
    {
        $time = CarbonImmutable::create($day->year, $day->month, $day->day, $hour, 0, 0, $timezone);

        // PHP resolves a repeated hour to its second occurrence; an hour earlier shows the same local time then
        $earlier = $time->utc()->subHour()->setTimezone($timezone);

        return $earlier->format('Y-m-d H:i') === $time->format('Y-m-d H:i') ? $earlier : $time;
    }
}
