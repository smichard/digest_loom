# Design

## Context

Today a `newsletters` row has one `newsletter_handles` row per name it ever had. The handle derives from the name, is unique across the installation (a unique index, including retired handles held for 90 days) and is the archive path `/n/<handle>` and the sender's local part. `NewsletterProfile::save` claims the handle inside a transaction. The public archive runs in a sessionless route group. Signed-in routes and recipient links already occupy `/newsletter/...`: `/newsletter`, `/newsletter/preview`, `/newsletter/items`, `/newsletter/send`, `/newsletter/editions/{number}`, `/newsletter/confirm/{token}` and `/newsletter/unsubscribe/{recipient}`. The sent editions' stored HTML carries no archive URL; the archive adds its back link per request. See proposal.md for the motivation and the chosen breaking migration.

## Goals / Non-Goals

**Goals:**
- Identity by a random ID, names free text and repeatable.
- Archive at `/newsletter/<id>/<name>[/<number>]`, found by ID only.
- No collision with the existing `/newsletter/...` routes.

**Non-Goals:**
- Several newsletters per user, vanity addresses, aliases for old handles.
- Changing how the archive is cached, gated or rendered.

## Decisions

**ID: a new `public_id` column, not the primary key.** The integer key stays for relations; `public_id` is a 12-character `[a-z0-9]` string, unique, not null, set when the newsletter is created and never updated. Alternative: expose the integer key. Rejected because it leaks how many newsletters exist and is guessable. Alternative: ULID/UUID. Rejected as too long for a path and a mail local part; 36^12 values make a collision practically impossible, and the unique index plus a retry on conflict covers the rest. Lower-case digits and letters keep it valid as an e-mail local part and case-insensitive safe.

**Route shape and collision.** The archive routes are `newsletter/{id}/{name?}/{number?}` with `id` constrained to `[a-z0-9]{12}`. The reserved first segments of signed-in and recipient routes (`editions` has 8 characters, `confirm` 7, `unsubscribe` 11, `preview`, `items`, `send`, `enhance` all shorter) can never match 12 characters, and `/newsletter/confirm/<64 hex>` has a different first segment. The group stays sessionless (`withoutMiddleware('web')`) and keeps `throttle:read` and `newsletter.available`; Laravel matches by pattern, so the signed-in GET `/newsletter` group is unaffected. A test pins that no existing route is shadowed.

**Name segment is decorative, enforced by redirect.** The controller loads the newsletter by ID, computes the canonical name segment (the former `NewsletterHandle::from` rules with `-` instead of `_`, falling back to `newsletter`) and answers 301 to the canonical URL when the request differs, only after the 404 checks (public, not suspended, plan) so a hidden archive reveals nothing. This reuses the former redirect code path. Alternative: ignore a wrong name and serve the page. Rejected: duplicate URLs hurt caching and sharing. `resources/js/newsletter.js` mirrors the rules for the menu preview, as it does today.

**Sender local part is the ID.** `Newsletters::sender` builds `<public_id>@<domain>`. The newsletter name stays the display name. Alternative: name slug plus ID. Rejected: the local part would change on rename, which hurts mail filters and reputation. Mail without a newsletter domain is unchanged.

**Drop handles entirely.** The `newsletter_handles` table, the `NewsletterHandle` model, the reserved-names list, the `TAKEN`/`UNUSABLE`/`TOO_SHORT` messages and the transactional claim in `NewsletterProfile::save` are removed; saving becomes a plain create-or-update of name, introduction and toggle. The sender's local part can no longer clash with the installation's own address (`MAIL_FROM_ADDRESS`'s local part), because a 12-character random ID is not a mailbox name an operator uses; this clash check is dropped with the rest. Alternative: keep the table as legacy aliases. Rejected by the product owner (old links may break).

**Migration.** One migration adds `public_id` nullable, fills every existing row with a fresh random ID in a loop that retries on conflict, then makes it not null and unique, and drops `newsletter_handles` (the partial unique index goes with it). `down()` recreates the table and gives each newsletter a handle derived from its name, without guarantees of uniqueness being restored beyond a numeric suffix; it exists for development rollbacks, not for production. No other table references handles.

**Menu data.** `SettingsController` gives the menu the ID, the archive base (`<APP_URL>/newsletter`) and the sender domain; the menu composes `<base>/<id>/<name>` and `<id>@<domain>`. Before the first save there is no ID, so the menu shows no addresses and says they appear after saving; the first save creates the newsletter with its ID.

## Risks / Trade-offs

- [Published archive links break on deploy] → Chosen deliberately; the proposal and README call it out, and the Newsletter menu shows the new link right away so curators can re-share it.
- [Sender address changes for existing newsletters with `NEWSLETTER_FROM_DOMAIN`; subscribers' filters and sender reputation per address reset] → Accepted with the breaking choice; operators already accept any local part at the domain, so no provider change is needed. Noted in the README.
- [Two newsletters with one name are indistinguishable to a reader in the inbox] → Their sender addresses differ; the name is the curator's choice.
- [Random ID collision] → Unique index plus retry on conflict when creating.
- [A 12-character ID in a mailbox name looks unfriendly] → Accepted; a friendly address would reintroduce uniqueness.
