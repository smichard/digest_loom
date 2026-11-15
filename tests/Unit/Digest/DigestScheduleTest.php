<?php

namespace Tests\Unit\Digest;

use App\Digest\DigestSchedule;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class DigestScheduleTest extends TestCase
{
    protected const string BERLIN = 'Europe/Berlin';

    protected static function utc(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'UTC');
    }

    protected function assertDue(string $expectedUtc, CarbonImmutable $due): void
    {
        $this->assertSame('UTC', $due->getTimezone()->getName());
        $this->assertSame($expectedUtc, $due->format('Y-m-d H:i'));
    }

    public function test_daily_due_today_once_the_hour_passed(): void
    {
        // 07:00 Berlin is 06:00 UTC in winter
        $this->assertDue('2026-11-09 06:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2026-11-09 06:00')));
        $this->assertDue('2026-11-09 06:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2026-11-09 06:14')));
        $this->assertDue('2026-11-09 06:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2026-11-10 05:59')));
    }

    public function test_not_due_yet_today_gives_yesterday(): void
    {
        $this->assertDue('2026-11-08 06:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2026-11-09 05:59')));
    }

    public function test_spring_forward_keeps_the_local_hour(): void
    {
        // Clocks go from 02:00 CET to 03:00 CEST on 2027-03-28
        $this->assertDue('2027-03-27 06:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2027-03-27 06:00')));
        $this->assertDue('2027-03-28 05:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2027-03-28 05:00')));
        $this->assertDue('2027-03-27 06:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2027-03-28 04:59')));
    }

    public function test_spring_forward_gap_moves_to_the_next_valid_time(): void
    {
        // 02:00 doesn't exist that night; 03:00 CEST is 01:00 UTC
        $due = DigestSchedule::latestDue('daily', 1, 2, self::BERLIN, self::utc('2027-03-28 06:00'));

        $this->assertDue('2027-03-28 01:00', $due);
        $this->assertSame('03:00', $due->setTimezone(self::BERLIN)->format('H:i'));
    }

    public function test_fall_back_keeps_the_local_hour(): void
    {
        // Clocks go from 03:00 CEST back to 02:00 CET on 2026-10-25
        $this->assertDue('2026-10-24 05:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2026-10-24 05:00')));
        $this->assertDue('2026-10-25 06:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2026-10-25 06:00')));
        $this->assertDue('2026-10-24 05:00', DigestSchedule::latestDue('daily', 1, 7, self::BERLIN, self::utc('2026-10-25 05:30')));
    }

    public function test_fall_back_repeated_hour_takes_the_first_occurrence(): void
    {
        // 02:00 happens twice that night: first at 00:00 UTC (CEST), again at 01:00 UTC (CET)
        $this->assertDue('2026-10-25 00:00', DigestSchedule::latestDue('daily', 1, 2, self::BERLIN, self::utc('2026-10-25 00:00')));
        $this->assertDue('2026-10-25 00:00', DigestSchedule::latestDue('daily', 1, 2, self::BERLIN, self::utc('2026-10-25 01:30')));
    }

    public function test_weekly_on_the_weekday(): void
    {
        // 2026-11-09 is a Monday
        $this->assertDue('2026-11-09 06:00', DigestSchedule::latestDue('weekly', 1, 7, self::BERLIN, self::utc('2026-11-09 06:00')));
        $this->assertDue('2026-11-09 06:00', DigestSchedule::latestDue('weekly', 1, 7, self::BERLIN, self::utc('2026-11-11 12:00')));
        $this->assertDue('2026-11-09 06:00', DigestSchedule::latestDue('weekly', 1, 7, self::BERLIN, self::utc('2026-11-16 05:59')));
    }

    public function test_weekly_not_due_yet_gives_last_week(): void
    {
        $this->assertDue('2026-11-02 06:00', DigestSchedule::latestDue('weekly', 1, 7, self::BERLIN, self::utc('2026-11-09 05:59')));
    }

    public function test_weekly_wraps_around_the_week(): void
    {
        // Sunday digest seen on a Monday and on the Saturday before the next one
        $this->assertDue('2026-11-08 06:00', DigestSchedule::latestDue('weekly', 7, 7, self::BERLIN, self::utc('2026-11-09 12:00')));
        $this->assertDue('2026-11-08 06:00', DigestSchedule::latestDue('weekly', 7, 7, self::BERLIN, self::utc('2026-11-14 23:00')));
        // Saturday digest seen on a Friday
        $this->assertDue('2026-11-07 06:00', DigestSchedule::latestDue('weekly', 6, 7, self::BERLIN, self::utc('2026-11-13 12:00')));
    }

    public function test_weekdays_on_a_working_day(): void
    {
        // 2026-11-11 is a Wednesday
        $this->assertDue('2026-11-11 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-11-11 06:14')));
        // Before the hour it is yesterday's, here Tuesday the 10th
        $this->assertDue('2026-11-10 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-11-11 05:59')));
    }

    public function test_weekdays_skip_the_weekend(): void
    {
        // Friday is the 13th, Saturday the 14th and Sunday the 15th
        $this->assertDue('2026-11-13 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-11-13 06:00')));
        $this->assertDue('2026-11-13 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-11-14 12:00')));
        $this->assertDue('2026-11-13 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-11-15 23:00')));
    }

    public function test_weekdays_monday_before_the_hour_give_friday(): void
    {
        // 2026-11-09 is a Monday
        $this->assertDue('2026-11-06 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-11-09 05:59')));
        $this->assertDue('2026-11-09 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-11-09 06:00')));
    }

    public function test_weekdays_across_daylight_saving(): void
    {
        // 2026-10-25 is a Sunday: from that Monday, 07:00 Berlin is 06:00 UTC again
        $this->assertDue('2026-10-23 05:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-10-25 12:00')));
        $this->assertDue('2026-10-26 06:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2026-10-26 06:00')));
        // 2027-03-28 is a Sunday too: 07:00 Berlin is 05:00 UTC the Monday after
        $this->assertDue('2027-03-29 05:00', DigestSchedule::latestDue('weekdays', 1, 7, self::BERLIN, self::utc('2027-03-29 05:00')));
    }

    public function test_weekdays_previous_period_follows_the_working_week(): void
    {
        // Monday's period starts where Friday's ended
        $this->assertDue('2026-11-06 06:00', DigestSchedule::previous('weekdays', 7, self::BERLIN, self::utc('2026-11-09 06:00')));
        $this->assertDue('2026-11-09 06:00', DigestSchedule::previous('weekdays', 7, self::BERLIN, self::utc('2026-11-10 06:00')));
        $this->assertDue('2026-11-10 06:00', DigestSchedule::previous('weekdays', 7, self::BERLIN, self::utc('2026-11-11 06:00')));
    }

    public function test_the_local_date_decides_the_day(): void
    {
        // 23:30 UTC on Sunday is already Monday 08:30 in Tokyo
        $this->assertDue('2026-11-08 23:00', DigestSchedule::latestDue('weekly', 1, 8, 'Asia/Tokyo', self::utc('2026-11-08 23:30')));
        $this->assertDue('2026-11-08 23:00', DigestSchedule::latestDue('daily', 1, 8, 'Asia/Tokyo', self::utc('2026-11-08 23:30')));
    }

    public function test_previous_period(): void
    {
        $this->assertDue('2026-11-08 06:00', DigestSchedule::previous('daily', 7, self::BERLIN, self::utc('2026-11-09 06:00')));
        $this->assertDue('2026-11-02 06:00', DigestSchedule::previous('weekly', 7, self::BERLIN, self::utc('2026-11-09 06:00')));
        // Across the spring-forward night the previous day's 07:00 is an hour later in UTC
        $this->assertDue('2027-03-27 06:00', DigestSchedule::previous('daily', 7, self::BERLIN, self::utc('2027-03-28 05:00')));
    }
}
