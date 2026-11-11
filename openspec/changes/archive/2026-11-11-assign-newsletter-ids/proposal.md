# Proposal

## Why

A newsletter's name doubles as its identity: the name is turned into a handle that must be unique across the installation, and that handle is the archive path and the sender's local part. Two people who both want to call their newsletter "Weekly Links" cannot, and the loser is told to change a title that is only a title. The name should be free text; identity should come from an ID.

## What Changes

- **Random ID.** Every newsletter gets a unique, random, permanent ID when it is created. It never changes, not even on rename.
- **Names no longer unique.** Any two newsletters may share a name. The "name already taken", reserved-name and too-short-handle refusals go away; the name stays 3 to 60 characters. The Newsletter menu no longer shows a handle.
- **Archive address.** The public archive moves from `/n/<handle>` to `/newsletter/<id>/<name>`, and an edition to `/newsletter/<id>/<name>/<number>`. `<name>` is the newsletter's name in URL form and only decorative: the newsletter is found by `<id>`, and a request with an outdated or wrong name is redirected permanently to the current one.
- **Sender address.** With `NEWSLETTER_FROM_DOMAIN` set, a newsletter sends from `<id>@<domain>` instead of `<handle>@<domain>`. The newsletter name stays the sender name.
- **Renames.** The 90-day handle reservation and the redirect from a previous handle are removed. Renaming only changes the name; the ID, archive address and sender address stay as they are apart from the name part of the URL.
- **BREAKING** Existing newsletters get an ID in a migration. Their `/n/<handle>` archive links stop working (404) and the sender address of later editions changes from `<handle>@<domain>` to `<id>@<domain>`. This was chosen deliberately; no redirect or alias is kept. Mails already sent and stored editions are unaffected.
- Data export lists the newsletter's ID instead of its handle. Deleting an account no longer has handles to free.

Assumptions, recorded rather than asked: the ID is lower-case letters and digits, 12 characters, so it can never match the fixed `/newsletter/...` paths used by signed-in users and recipient links; the sender local part is the ID because it must stay unique per newsletter; a user still has one newsletter; the name in the URL falls back to `newsletter` when the name has no ASCII letters or digits.

Out of scope: several newsletters per user, a user-chosen custom address, aliases for old handles.

## Capabilities

### New Capabilities

None.

### Modified Capabilities
- `newsletter`: names are free text, each newsletter has an ID; the unique-name and renamed-handle requirements are replaced; the sender address uses the ID; the account export lists the ID and deletion frees no handles.
- `newsletter-archive`: the archive lives at `/newsletter/<id>/<name>`; the name part redirects when outdated; the rename redirect requirement is replaced.

## Impact

- Data: `newsletters` gets a unique `public_id` filled for existing rows; `newsletter_handles` is dropped. Runs against production data.
- Backend: `Newsletter` model (ID generation, URL name), `NewsletterHandle` (removed), `NewsletterProfile` (no claim), `NewsletterArchiveController` and its routes, `Newsletters` (sender), `NewsletterSettingsController`, `SettingsController` (menu data), `AccountController` (export), `config/newsletter.php` comment, tests in `tests/Feature/Newsletter` and `tests/Unit/NewsletterHandleTest.php`.
- Frontend: `NewsletterSettings.vue` and `resources/js/newsletter.js` (live preview of handle, sender and archive link), `tests/js/newsletter.test.js`.
- Docs: README newsletter section (name, sender, archive); no new environment variables.
