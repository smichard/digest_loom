# Proposal

## Why

A digest is either daily or weekly. Users who read their feeds for work do not want an email on Saturday and Sunday, but today they have to give up a digest for the other five days or accept two they will not read.

## What Changes

- Add a frequency "Weekdays" to the Digest menu, shown just below "Daily" in the frequency dropdown (order: Daily, Weekdays, Weekly).
- A weekdays digest is sent at its hour on Monday to Friday and not on Saturday or Sunday. Its Monday digest covers everything since the Friday digest.
- The MCP tools `create_digest` and `list_digests` accept and return the frequency `weekdays`, so the Digest menu and the MCP tools stay in step.
- No data migration: the frequency is stored as text and existing digests keep "daily" or "weekly".

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `email-digest`: the Digest menu offers "weekdays" as a frequency, and a weekdays digest is delivered on Monday to Friday only.
- `mcp-server`: `create_digest` and `list_digests` handle the frequency `weekdays`.

## Impact

- `app/Config/AppSettings.php`: `DIGEST_FREQUENCIES` gains `weekdays`, which feeds the validation of the Digest menu and of `create_digest`.
- `app/Digest/DigestSchedule.php`: due time and previous due time skip Saturday and Sunday for `weekdays`.
- `resources/js/Pages/Settings.vue`: one more option in the frequency dropdown.
- `app/Mcp/Tools/CreateDigest.php`: description of the `frequency` field.
- Docblocks that say "daily or weekly" (`Digest`, `DigestMail`).
- Tests: `DigestScheduleTest`, `DigestSettingsTest`, `SendDigestsCommandTest`, `DigestToolsTest`.
