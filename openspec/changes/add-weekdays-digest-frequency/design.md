# Design

## Context

The frequency of a digest is a string column (`digests.frequency`, `string(10)`, default `daily`) that `AppSettings::DIGEST_FREQUENCIES` validates for both the Digest menu (`SettingsController`) and the MCP tool `create_digest`. `DigestSchedule` is the only code that turns a frequency into due times: `latestDue` (used by `SendDigestsCommand`) and `previous` (used by `SendDigestJob` when there is no earlier sent digest). Both go through `periodDays`, which is 7 for weekly and 1 otherwise. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- A `weekdays` frequency that fires Monday to Friday in the account time zone and keeps the once-per-period and DST behaviour of the other frequencies.

**Non-Goals:**
- Custom day selection, or a weekend-only option.
- Changing how existing daily and weekly digests are scheduled.

## Decisions

- **Store `weekdays` as a new value of the existing column.** It is 8 characters, so it fits `string(10)` and needs no migration. Alternative: a day-of-week bitmask column; rejected as speculative for one new option.
- **Weekdays is a frequency, not a weekday setting.** `weekday` stays used only by `weekly`; the weekday dropdown stays hidden for `weekdays` as for `daily`, and the saved `weekday` is the default 1.
- **Skip the weekend inside `DigestSchedule`.**
  - `latestDue`: start from today's local date; if it is Saturday or Sunday, step back to Friday; if the due time that day is still in the future (a weekday before the hour), step back one weekday (Monday goes to Friday).
  - `previous`: the weekday before the given due date, so Monday's previous due time is Friday's.
  - A small helper `previousWeekday(CarbonImmutable $day)` replaces `periodDays` for this case; `periodDays` stays for daily and weekly.
  - Because due times are built from the local calendar date, DST handling in `at()` is unchanged.
- **MCP:** adding the value to `DIGEST_FREQUENCIES` makes the validation rule and the error message ("The accepted frequencies are daily, weekdays and weekly.") follow. The frequency list order in the constant is `daily`, `weekdays`, `weekly`, matching the dropdown. The schema description of `frequency` is updated by hand. `list_digests` returns the stored value and needs no change.
- **Digest period start:** `SendDigestJob` already starts a digest at the last sent period, so Monday covers the weekend by itself; only the fallback for a first digest uses `previous`.

## Risks / Trade-offs

- [A time zone change between Friday and Monday] → the existing rule that no digest is sent for a due time passed before the change still applies, since it uses `latestDue`.
- [Clients that only know "daily or weekly"] → `list_digests` now can return `weekdays`; documented in the tool description.
