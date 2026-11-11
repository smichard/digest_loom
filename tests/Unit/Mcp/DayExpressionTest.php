<?php

namespace Tests\Unit\Mcp;

use App\Mcp\DayExpression;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DayExpressionTest extends TestCase
{
    // Thursday 12 November 2026, half an hour after midnight UTC: still the 11th in Los Angeles
    protected function now(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-12 00:30:00', 'UTC');
    }

    protected function day(string $text, string $timezone = 'UTC'): string
    {
        return DayExpression::parse($text, $timezone, $this->now())->format('Y-m-d H:i T');
    }

    public function test_today_and_yesterday_follow_the_time_zone(): void
    {
        $this->assertSame('2026-11-12 00:00 UTC', $this->day('today'));
        $this->assertSame('2026-11-11 00:00 UTC', $this->day('yesterday'));
        $this->assertSame('2026-11-11 00:00 PST', $this->day('today', 'America/Los_Angeles'));
        $this->assertSame('2026-11-10 00:00 PST', $this->day('yesterday', 'America/Los_Angeles'));
        $this->assertSame('2026-11-12 00:00 CET', $this->day('today', 'Europe/Berlin'));
    }

    public function test_days_ago(): void
    {
        $this->assertSame('2026-11-09 00:00 UTC', $this->day('3 days ago'));
        $this->assertSame('2026-11-11 00:00 UTC', $this->day('1 day ago'));
        $this->assertSame('2026-11-12 00:00 UTC', $this->day('0 days ago'));
    }

    public function test_last_weekday_is_the_most_recent_one_before_today(): void
    {
        $this->assertSame('2026-11-06 00:00 UTC', $this->day('last friday'));
        $this->assertSame('2026-11-05 00:00 UTC', $this->day('Last Thursday'));
        $this->assertSame('2026-11-09 00:00 UTC', $this->day('last monday'));
        // On Wednesday the 11th in Los Angeles, "last wednesday" is a week back
        $this->assertSame('2026-11-04 00:00 PST', $this->day('last wednesday', 'America/Los_Angeles'));
    }

    public function test_an_iso_date_and_whitespace(): void
    {
        $this->assertSame('2026-02-28 00:00 UTC', $this->day('  2026-02-28 '));
        $this->assertSame('2026-02-28 00:00 CET', $this->day('2026-02-28', 'Europe/Berlin'));
    }

    public function test_an_invalid_day_names_the_accepted_forms(): void
    {
        foreach (['', 'tomorrow', 'last week', 'last funday', '2026-02-30', '12/11/2026', '-3 days ago'] as $text) {
            try {
                $this->day($text);
                $this->fail("{$text} was accepted");
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('"yesterday"', $exception->getMessage());
                $this->assertStringContainsString('last <weekday>', $exception->getMessage());
            }
        }
    }

    public function test_since_takes_hours_ago_and_iso_date_times(): void
    {
        $since = fn (string $text, string $timezone = 'UTC') => DayExpression::since($text, $timezone, $this->now())->utc()->format('Y-m-d H:i');

        $this->assertSame('2026-11-11 22:30', $since('2 hours ago'));
        $this->assertSame('2026-11-11 23:30', $since('1 hour ago'));
        $this->assertSame('2026-11-09 13:30', $since('2026-11-09T14:30:00+01:00'));
        $this->assertSame('2026-11-09 14:30', $since('2026-11-09T14:30:00Z'));
        $this->assertSame('2026-11-09 13:30', $since('2026-11-09 14:30', 'Europe/Berlin'));
        // The day forms still work and mean the start of the day
        $this->assertSame('2026-11-11 00:00', $since('yesterday'));
        $this->assertSame('2026-11-10 23:00', $since('yesterday', 'Europe/Berlin'));
    }

    public function test_since_refuses_other_text(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"N hours ago"');

        DayExpression::since('soon', 'UTC', $this->now());
    }
}
