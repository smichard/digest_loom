# Proposal

## Why

Every user gets one digest with one schedule, scope and summary choice. Reading habits differ: a weekday morning briefing with everything, a weekend roundup of a few tags, a short one without the AI summary. Up to ten digests per user, each configured in a table, let the feature match those routines. The time zone is a property of the person, not of one digest, so it moves to the Account menu.

## What Changes

- **Account time zone.** The time zone selector leaves the Digest menu and sits in the Account menu directly below the email. The stored value moves with it, so nobody re-selects it. Every digest time is read in this zone, and the Digest menu says so ("All times shown in Europe/Berlin.").
- **Digest table.** The Digest menu becomes an editable table of up to ten digests: name, frequency (daily or weekly), weekday for weekly, hour, tags (multi-select with chips, none = all home page feeds), AI summary (off by default), On (on by default) and a delete action, plus "Add digest". One Save stores all rows or none, with per-row errors. The ten-row limit and the name rules are also enforced on the server. Zero rows are allowed.
- **Per-digest delivery.** Each digest has its own due time, tag filter, summary choice and delivery history, and is sent at most once per period. The subject and heading carry the digest's name.
- **Unsubscribe per digest.** The link in an email switches off that digest only. Links from emails sent before this change switch off all of the user's digests.
- **Migration.** Each user with saved digest settings gets one digest named "Digest" with the same schedule, tags, summary choice and on/off state. Their digest time zone becomes the account time zone and the delivery history stays attached, so there is no double or missed send on the deploy day. The old per-user digest settings are removed.
- **Tag cleanup.** When a tag vanishes from all of a user's feeds it is removed from their digests; a digest left without tags is switched off rather than turning into "all feeds".
- Data export lists the digests and the account time zone. README documents the menus.

Assumptions taken from the epic, recorded rather than asked: weekly digests have a weekday next to the hour; a digest may have no tag (all home page feeds); a user may delete every row. The epic's follow-up candidate, a pause toggle, is included in minimal form as the **On** checkbox, because migrated "off" digests and the unsubscribe link need an off state (confirmed with the product owner).

Out of scope: per-digest delivery channels, minutes other than the full hour, reordering rows, sharing digests.

## Capabilities

### New Capabilities

None.

### Modified Capabilities
- `email-digest`: the Digest menu becomes a table; per-digest schedule, content, summary, unsubscribe and history; new requirements for the ten-digest limit, names, atomic save, subject, account time zone, migration and tag cleanup.
- `authentication`: the Account menu gains the time zone selector below the email.
- `data-export`: the export lists the digests and the account time zone.

## Impact

- Data: new `digests` table; `digest_deliveries` gets a `digest_id` and its unique key changes from (user, period) to (digest, period); the `timezone` account setting replaces `digest_timezone`; the seven `digest_*` settings keys are removed by a migration. This runs against production data.
- Backend: `AppSettings`, `SettingsController` (digest menu, new account time zone action), `SendDigestsCommand`, `SendDigestJob`, `DigestMail` and its two views, `DigestUnsubscribeController`, `AccountController` (export), feed save (tag cleanup), a `Digest` model and `User` relation, tests across `tests/Feature/Digest`.
- Frontend: `Settings.vue` (Digest table, Account time zone), `resources/js/digest.js`, a tag multi-select part, tests in `tests/js/digest.test.js`.
- Docs: README digest section; no new environment variables.
