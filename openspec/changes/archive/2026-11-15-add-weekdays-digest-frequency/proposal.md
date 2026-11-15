# Proposal

## Why

The Digest menu offers only `daily` and `weekly`. A reader who wants the news on working days gets either a mail on Saturday and Sunday that they don't read, or one mail a week that is too long. A `weekdays` frequency fits that habit: a digest every Monday to Friday, at the chosen hour in the account time zone, with Monday's digest covering the posts of the weekend.

## What Changes

- Add `weekdays` to the accepted digest frequencies, listed between `daily` and `weekly` in the Digest menu (Daily, Weekdays, Weekly).
- A weekdays digest is due Monday to Friday at the chosen hour in the account time zone. Saturday and Sunday have no due time, so nothing is sent then.
- The previous period of a weekdays digest follows the working week: Monday's digest starts where Friday's ended, so it covers the weekend. Tuesday to Friday cover the day before.
- `create_digest` and `list_digests` accept and return `weekdays`; `CreateDigest`'s schema text names all three frequencies.
- No database migration: the frequency is a string column, and a weekdays digest keeps the unused weekday at its default of 1.

## Capabilities

### New Capabilities

### Modified Capabilities
- `email-digest`: the Digest menu offers a "Weekdays" frequency, and the delivery schedule and the content period include the weekdays rhythm (Monday covers since Friday).
- `mcp-server`: `create_digest` accepts `weekdays`, and `list_digests` returns it.

## Impact

- `app/Config/AppSettings.php`: `DIGEST_FREQUENCIES` gains `weekdays`.
- `app/Digest/DigestSchedule.php`: `latestDue` and `previous` learn the weekdays rhythm; `periodDays` is no longer a single-day fallback.
- `resources/js/Pages/Settings.vue`: the frequency select lists Daily, Weekdays, Weekly; the weekday select still shows for weekly only.
- `app/Mcp/Tools/CreateDigest.php`, `app/Mcp/Tools/ListDigests.php`: descriptions and schema text name the new frequency.
- `app/Mail/DigestMail.php`, `app/Models/Digest.php`: docblocks.
- Tests: `DigestScheduleTest`, `SendDigestsCommandTest`, `SendDigestJobTest`, `DigestSettingsTest`, `Mcp/DigestToolsTest`.
- No schema, API shape, dependency or configuration change.
