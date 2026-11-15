# Design

## Context

`DigestSchedule` turns a digest's frequency, weekday and hour into due times on the calendar of the account time zone. It has two entry points:

- `latestDue($frequency, $weekday, $hour, $timezone, $now)`: the most recent due time at or before now, never more than one period back.
- `previous($frequency, $hour, $timezone, $due)`: the due time one period before a given one, used for the first digest's content window.

Both currently branch on `weekly` versus everything else, with `periodDays()` returning 7 or 1. `SendDigestsCommand` queues the latest due period, and `SendDigestJob` reads the content from the previous sent period (or `previous()` for the first one).

## Goals / Non-Goals

**Goals:**
- A `weekdays` digest is due Monday to Friday at the chosen local hour, and never on Saturday or Sunday.
- Monday's digest covers Friday's end to Monday's due time, so the weekend is not lost.
- The existing daily and weekly behaviour, including the daylight-saving handling, is unchanged.

**Non-Goals:**
- No per-day-of-week selection (for example "Mondays and Thursdays only").
- No holiday calendar.
- No change to the 15-minute scheduler cadence or the once-per-period guarantee.

## Decisions

- **A due time is a working day at the hour.** `latestDue` for `weekdays` walks back from the local date, skipping Saturday and Sunday, until it finds a working day whose `at($day, $hour)` is not after now. The walk is bounded by a week, so it always terminates. Alternative: compute the offset arithmetically from `dayOfWeekIso`; rejected, because the walk reuses `at()` and therefore keeps the spring-forward and fall-back handling in one place.
- **`previous` follows the working week.** For `weekdays`, a Monday due time steps back three days to Friday; Tuesday to Friday step back one day. Alternative: always step back one day and let the scheduler skip the weekend; rejected, because the first digest of a weekdays schedule would then start on Sunday and miss Friday's posts.
- **`periodDays` stays for daily and weekly.** The weekdays rhythm is not a fixed number of days, so `latestDue` and `previous` branch on the frequency instead of forcing it into `periodDays`.
- **The weekday column stays unused.** A weekdays digest stores `weekday = 1`, like a daily one, so no migration is needed and the existing validation (`between:1,7`) still holds.
- **The menu order is Daily, Weekdays, Weekly.** The list is the order of `DIGEST_FREQUENCIES`, which the settings validation and the MCP enum share, so the menu and the tools cannot drift.

## Risks / Trade-offs

- [A weekdays digest saved on a Saturday] → the latest due time is Friday's, which is before `schedule_saved_at`, so nothing is sent late; the first digest is the next Monday. Covered by a command test.
- [A long downtime over a weekend] → only the latest due period is queued, as for daily and weekly; the missed Friday digest is not sent late, and Monday's digest covers everything since the last sent one.
- [The mail copy says "the weekdays digest"] → reads naturally in the existing sentence ("because you turned on the weekdays digest …"); no template change needed.
