<?php

namespace App\Mcp;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * A day named the way a person says it, read in the account's time zone: an ISO date, "today", "yesterday",
 * "N days ago" or "last <weekday>" (the most recent one before today).
 */
class DayExpression
{
    public const string FORMS = 'an ISO date such as 2026-11-09, "today", "yesterday", "N days ago" or "last <weekday>" such as "last friday"';

    protected const array WEEKDAYS = ['monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7];

    /**
     * The start of the named day in the time zone.
     * @throws InvalidArgumentException With the accepted forms when the text is none of them
     */
    public static function parse(string $text, string $timezone, ?CarbonInterface $now = null): CarbonImmutable
    {
        $today = CarbonImmutable::instance($now ?? now())->setTimezone($timezone)->startOfDay();
        $text = strtolower(trim($text));

        if ($text === 'today') {
            return $today;
        }
        if ($text === 'yesterday') {
            return $today->subDays(1);
        }
        if (preg_match('/^(\d{1,4}) days? ago$/', $text, $match)) {
            return $today->subDays((int) $match[1]);
        }
        if (preg_match('/^last (\w+)$/', $text, $match) && isset(self::WEEKDAYS[$match[1]])) {
            $back = ($today->isoWeekday() - self::WEEKDAYS[$match[1]] + 7) % 7;

            return $today->subDays($back === 0 ? 7 : $back);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $match) && checkdate((int) $match[2], (int) $match[3], (int) $match[1])) {
            return CarbonImmutable::createFromDate((int) $match[1], (int) $match[2], (int) $match[3], $timezone)->startOfDay();
        }

        throw new InvalidArgumentException("Unknown day \"{$text}\". Use " . self::FORMS . '.');
    }

    /**
     * A point in time: any day form (its start), "N hours ago" or an ISO date-time such as 2026-11-09T14:30:00+01:00,
     * which is read in the time zone when it has no offset.
     * @throws InvalidArgumentException With the accepted forms when the text is none of them
     */
    public static function since(string $text, string $timezone, ?CarbonInterface $now = null): CarbonImmutable
    {
        $clean = strtolower(trim($text));
        if (preg_match('/^(\d{1,5}) hours? ago$/', $clean, $match)) {
            return CarbonImmutable::instance($now ?? now())->subHours((int) $match[1]);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}[t ]\d{2}:\d{2}(:\d{2})?(z|[+-]\d{2}:?\d{2})?$/', $clean)) {
            try {
                return CarbonImmutable::parse($clean, $timezone);
            } catch (\Throwable) {
                // Falls through to the message
            }
        }

        try {
            return self::parse($text, $timezone, $now);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException("Unknown time \"{$clean}\". Use " . self::FORMS . ', "N hours ago" or an ISO date-time such as 2026-11-09T14:30:00+01:00.');
        }
    }
}
