# Design

## Context

- **Identity:** accounts are identified by `users.auth_provider` + `auth_subject`, with a unique index on that pair. There are two providers today: `local`, from the environment, and `oidc`, keyed by `iss|sub`. `users.email` is nullable, nothing records verification, and there is no password column.
- **Sessions:** sessions use the file driver. The `auth.session` middleware and remember cookies check `User::getAuthPassword()`, a fingerprint for local accounts and `''` for OIDC. `LimitOidcRememberedSessions` stops honouring an OIDC remember cookie `OIDC_SESSION_DAYS` after the last OIDC sign-in.
- **User-owned rows:** `user_feeds`, `starred_posts`, `shared_posts` and `settings` reference `users` with `cascadeOnDelete()`, and SQLite enforces foreign keys (`foreign_key_constraints => true`).
- **Thumbnail copies:** each user's copies are files at `starred/{user_id}-{sha1(url)}.ext` and `shared/{user_id}-…`. Their paths are stored in the user's rows.
- **Shared feeds:** feeds are shared rows. When the last follower leaves, `SettingsController::updateFeeds` sets `followers_lost_at` and `rss:prune-unfollowed-feeds` deletes the feed after 7 days.
- **Mail:** `config/mail.php` defaults to the `log` mailer and `hello@example.com`, so the config alone can't tell whether an operator set up mail. The database queue and a supervised `queue:work` already run in the image.
- **Proxies and URLs:** forwarded headers are trusted from private ranges by default (see `rss-b8w`), so the request host is not a safe base for links in email.

## Goals / Non-Goals

**Goals:**
- One token mechanism for sign-in links and email-change confirmations: hashed at rest, single-use, expiring.
- Email sign-in follows the same structure as OIDC: a policy class decides admission, the controller signs in, and remember-cookie expiry is enforced by middleware.
- Deletion relies on the existing foreign-key cascades instead of hand-written per-table deletes.
- No new Composer or npm dependencies.

**Non-Goals:**
- Passwords, passkeys/WebAuthn, two-factor authentication.
- Merging accounts across providers. An email account and an OIDC account with the same address stay separate, as the specs require.
- Admin user management, suspension and quotas by plan. These are later changes on the roadmap.
- Legal pages (imprint, privacy policy, terms). A public launch in Germany needs them, but they are content, not part of this change.
- Delayed or soft deletion with a restore window.

## Decisions

### 1. One `account_tokens` table for all email links
Columns:
- `id`
- `purpose` (`sign_in` | `email_change`)
- `email`: the normalized target address
- `user_id`: nullable, `cascadeOnDelete`; null for a sign-up
- `token_hash`: SHA-256 of the token, unique
- `expires_at`, `used_at`, timestamps

The token is 32 random bytes, base64url-encoded, and sits in the URL path (`/auth/email/{token}`, `/settings/account/email/{token}`). Lookup is by hash. A row is consumed by setting `used_at` in an `UPDATE … WHERE used_at IS NULL AND expires_at > now`, so two concurrent confirmations can't both succeed.

- *Alternative: Laravel signed URLs.* Rejected. They are stateless, so they can't be single-use or revoked when a newer link is requested.
- *Alternative: Laravel's `password_reset_tokens` broker.* Rejected. It is built around passwords and one token per email, and doesn't cover sign-up without a user row.
- *Path rather than query string:* slightly less likely to be logged by intermediaries. Caddy's `Referrer-Policy: strict-origin-when-cross-origin` already keeps the path out of cross-origin referrers.

A new link request deletes the address's unused `sign_in` rows. A daily scheduled command deletes rows that expired or were used more than a day ago.

*Implemented as* `App\Models\AccountToken` with:
- `issue($purpose, $email, ?User $user = null): string`, which returns the plain token. The lifetime comes from the purpose: 15 minutes for `SIGN_IN`, 24 hours for `EMAIL_CHANGE`.
- `findUsable($purpose, $token): ?AccountToken`, for the GET page. It checks without consuming.
- `consume($purpose, $token): ?AccountToken`, the conditional `UPDATE`.

An index on `(purpose, email)` serves the deletion of older links. The daily command is `rss:prune-account-tokens`; it deletes expired rows at once and used rows after a day. Callers normalize the address before `issue()`.

### 2. Email accounts reuse the users table
- `auth_provider = 'email'`, `auth_subject = email = normalized address` (trimmed, lowercased; no provider-specific rules such as Gmail dots).
- A new nullable `users.email_verified_at` column records verification for every provider.
- The unique `(auth_provider, auth_subject)` index enforces "one email account per address", which makes the "address taken" refusal race-free: catch the unique violation.
- An email-change confirmation updates `email`, `email_verified_at` and, for email accounts, `auth_subject` in one transaction.
- `getAuthPassword()` returns `''` for email accounts, as for OIDC.
- The OIDC callback sets `email_verified_at`: it keeps the existing timestamp when the address is unchanged and still verified, sets `now()` when the address is newly verified, and sets `null` otherwise.

### 3. Mail scanners: GET shows, POST signs in
`GET /auth/email/{token}` only checks the token and renders an Inertia page with the address, "Stay signed in" and a "Sign in" button. `POST /auth/email/{token}` consumes the token, re-checks the allowlist, creates the user on first use, calls `Auth::login($user, $remember)` and regenerates the session. The POST is CSRF-protected by the confirmation page's own session, so it works in any browser and on any device.

*Implemented as* `EmailSignInController` (`send`, `show`, `signIn`). The POST is a JSON request like the local login and answers `{redirect}` (the intended URL), or 422 with the expired or not-allowed message. A sign-in token carries the `user_id` of an existing email account, so deleting the account also deletes its pending links. The sign-in itself looks the account up by the token's address with `firstOrCreate`, which also handles the unique violation of a concurrent first sign-in.

- *Alternative: sign in on GET.* Rejected. Link-checking scanners (Microsoft Defender Safe Links, Mimecast and others) would use up the link or even sign themselves in.

### 4. Admission policy
A small `EmailSignInPolicy` parses `AUTH_EMAIL_ALLOWED` (addresses and `@domain` entries) and `AUTH_EMAIL_ALLOW_ALL`, mirroring the OIDC allowlist parsing. Both the request and the confirmation call `admits($email)`. `LoginMethods::emailEnabled()` requires `rss_auth.email.enabled` and `mail.configured`. `LoginMethods::any()` includes it.

### 5. Response hiding and throttling
`POST /auth/email` always returns the same JSON message after validating the address format. Every decision runs before queueing:
- admission
- the per-address limit, a `RateLimiter` key on the SHA-1 of the address: 3 per 15 minutes
- the per-IP limit: 10 per 15 minutes

All outcomes return the same response, and the route keeps `throttle:read`. Mail is always queued and never sent inline, so known and unknown addresses take about the same time to answer.

*Implemented as:* the per-IP limit counts every request with a valid address; the per-address limit counts only emails actually queued. The address is normalized before the format check, because the app has no global `TrimStrings` middleware and `Alice@Example.com ` must be accepted. The sign-in mail states its expiry from `AccountToken::LIFETIME_MINUTES`, which is now public.

- *Alternative: return 429 over the limit.* Rejected. The 429 would show which addresses are being sent mail. The cost is that a real user who hits the limit sees "Check your inbox" and gets no new mail; the earlier links still work.

### 6. Remember-cookie expiry for email accounts
Generalize `LimitOidcRememberedSessions` into `LimitRememberedSessions`. The day limit comes from the account's provider: `OIDC_SESSION_DAYS` for `oidc`, `AUTH_EMAIL_SESSION_DAYS` for `email`, none for `local`. It is measured against `last_login_at`, which is set on each link sign-in.

### 7. "Mail configured" is decided in config
`config/mail.php` gets `'configured' => env('MAIL_MAILER') !== null && env('MAIL_FROM_ADDRESS') !== null`. It is evaluated when config is built, so it survives `config:cache` in the image. Development can set `MAIL_MAILER=log` explicitly to see links in the log.

*Implemented as* `filled(env('MAIL_MAILER')) && filled(env('MAIL_FROM_ADDRESS')) && filled(env('APP_URL'))`. `filled()` treats an empty `MAIL_MAILER=` like an unset one. `APP_URL` is required too, because links in email need it (Decision 8) and the app had no `APP_URL` before: `config/app.php` hard-coded `'url' => ''` for sub-path hosting. It now reads `env('APP_URL', '')`. Laravel uses `app.url` only on the console, so pages keep their request-based URLs and `X-Forwarded-Prefix` still works. `MAIL_FROM_NAME` now defaults to `APP_NAME` instead of Laravel's `Example`.

### 8. Mail content and links
Each message is a queued `Mailable` with its own Blade `html` and `text` views. It does not use Laravel's markdown components, because their default header can load a remote logo. Links are built from `config('app.url')` with a small helper, never from the current request. Links are built in the web request (where the plain token exists), so the helper ignores the request host and forwarded headers. The helper is `App\Mail\MailUrl::to($path)`. It keeps a sub-path in `APP_URL` and throws when `APP_URL` is empty. Mailables extend `App\Mail\AccountMail` (queued, `tries = 3`, backoff 60 s and 300 s, `failed()` logs type, recipient and error only), and their views extend `mail.layout` / `mail.layout-text` with the sections `content` and `reason`. Messages:
- sign-in link
- email-change confirmation
- "your email was changed" (to the old address)
- "your account was deleted"

### 9. Data export
`GET /settings/account/export` is in the authenticated `throttle:read` group. It builds an array and returns it with `Content-Disposition: attachment; filename="<Str::slug(app.name)>-export-<date>.json"`. Data sizes are bounded by the quotas: 300 feeds, 5000 stars, 500 share entries. That fits in memory, so no streaming or background job is needed. Settings are read through `AppSettings`, with `ai_api_key` left out explicitly rather than by allowlist omission, and a test guards this. The format starts with `"format": "rss-export", "version": 1`, so later changes (OPML, an import feature) can recognise and evolve it.

### 10. Account deletion
`DELETE /settings/account` with `confirm` set to the account name, in the authenticated `throttle:write` group:

1. Read the user's feed IDs, thumbnail paths (from `starred_posts` and `shared_posts`), and their verified email.
2. In a transaction:
   - Delete the user row. The cascades remove `user_feeds`, `starred_posts`, `shared_posts`, `settings` and `account_tokens`.
   - Set `followers_lost_at` on feeds that now have no follower. This reuses the logic from `updateFeeds`, extracted into one method both callers use.
3. After commit, delete the collected thumbnail files and queue the deletion notice if there was a verified email.
4. `Auth::logout()`, invalidate the session, and return the login redirect.

*Implemented with* `logoutCurrentDevice()` instead of `Auth::logout()`: `logout()` saves a new remember token on the user, which on the deleted model would insert the row again. For email accounts the transaction also deletes the address's pending `sign_in` links, since a sign-up link has no `user_id` for the cascade to follow. The deletion notice carries only the account name, because the user row no longer exists when the queue sends it.

Other browsers fall out on their next request, because the session guard and the recaller can no longer find the user. SQLite `AUTOINCREMENT` ids are not reused, so cached rate-limiter keys such as `ai-gen:{id}` and any queued share-text job for the deleted user just expire or find nothing.

- *Alternative: soft delete with a grace period.* Rejected for now (see Non-Goals). It complicates every query and conflicts with "deleted means gone".

### 11. Frontend
- `Login.vue` gets an email form. It is shown with or without the other methods; the order is local form, email form, OIDC button.
- A new `EmailLink.vue` page holds the confirmation step and its error states: expired, not allowed, belongs to another account. *Implemented as* props `purpose` (`sign_in` or `email_change`), `email`, `action` (the path the confirmation is posted to) and `error`. Every error state is the server's message, in `error` or in the POST's `message`, with a link back to the login page or the Account menu. "Stay signed in" is only shown for `sign_in`. The email-change confirmation (4.2) can render the same page with `purpose: email_change`.
- The Account section of `Settings.vue` gets:
  - an email row with a change form, or read-only for OIDC
  - a "Download my data" link, a plain anchor so the browser downloads it
  - an inline "Delete account" form with the typed confirmation, avoiding browser `confirm()` dialogs

## Risks / Trade-offs

- **[Risk]** Queued sign-in mails that fail end up in `failed_jobs` with their serialized link. → Links expire after 15 minutes and the database stores only hashes. Mail jobs get `tries = 3` with backoff, and the deletion of expired tokens covers the rows. Document that `failed_jobs` can hold short-lived links.
- **[Risk]** Typos in an address create a second account on first use (e.g. `dana@exmaple.org`). → The account is empty and harmless. An admin cleanup belongs to the later admin change.
- **[Risk]** A stolen session can delete the account, because deletion has no re-authentication step. → Typing the account name prevents accidents but not a thief. The deletion notice tells the owner. Re-authentication before deletion can be added with the admin/security work without changing these specs' flows.
- **[Risk]** An attacker floods an address with sign-in mails. → 3 per address per 15 minutes and 10 per IP per 15 minutes, and no 429 that confirms the target.
- **[Trade-off]** Over-limit requests look like success. → A legitimate user may wait for a mail that doesn't come. The message says links can take a few minutes, and earlier links keep working.
- **[Risk]** Forwarded-header spoofing could put a foreign host into links. → Links are always built from `APP_URL` (Decision 8), and a test covers a forged `Host` header.

## Migration Plan

1. **Additive migrations:** `users.email_verified_at` (nullable) and the `account_tokens` table. Existing users keep working. OIDC users get `email_verified_at` on their next sign-in, and local accounts stay unverified until they add an address.
2. **Deploy:** nothing changes until an operator sets `AUTH_EMAIL_ENABLED`, `AUTH_EMAIL_ALLOWED` or `AUTH_EMAIL_ALLOW_ALL`, and `MAIL_*`. Export and deletion appear for everyone immediately.
3. **Rollback:** the migrations' `down()` drops the column and table. Email accounts created meanwhile remain as `users` rows that can't sign in on the old version; they are harmless and can be deleted by hand.
