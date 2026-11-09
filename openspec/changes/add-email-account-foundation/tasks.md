# Tasks

## 1. Transactional email foundation

- [x] 1.1 Add `'configured' => env('MAIL_MAILER') !== null && env('MAIL_FROM_ADDRESS') !== null` to `config/mail.php` (design §7) and verify with a test that it is false without `MAIL_*` and true with both set, also after `php artisan config:cache` (deviation: it also requires `APP_URL`, which `config/app.php` now reads; see design §7)
- [x] 1.2 Add a helper that builds absolute links from `config('app.url')` and ignores the request host and forwarded headers (design §8). Verify with a test that a request with a forged `Host`/`X-Forwarded-Host` still yields `APP_URL` links
- [x] 1.3 Create a shared Blade mail layout (HTML with inline styles plus a plain-text counterpart) that names `APP_NAME`, states why the mail was sent and loads no remote resources. Verify with a test that rendered HTML contains no `src="http` and no `<img`
- [x] 1.4 Give mailables a common base: queued, `tries = 3` with backoff, and logging of failures without the body or link. Verify with a test that a mailer exception during the job logs the recipient and mail type but not the token
- [x] 1.5 Document `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` and the queue requirement in README and `.env.example`. Verify the README example with `MAIL_MAILER=log` writes a mail to the log

## 2. Account data model

- [x] 2.1 Add a migration for nullable `users.email_verified_at` and verify `php artisan migrate` and `migrate:rollback` both succeed on a copy of a current database
- [x] 2.2 Add the `account_tokens` table (purpose, email, nullable `user_id` with cascade, unique `token_hash`, `expires_at`, `used_at`, timestamps; design §1) and verify the migration round-trips
- [x] 2.3 Add an `AccountToken` model with `issue()` (random 32 bytes, base64url, stores SHA-256) and an atomic `consume()` (conditional UPDATE on unused and unexpired). Verify unit tests cover expiry, reuse and two concurrent consumes where only one succeeds (they need the database, so they are in `tests/Feature/Auth/AccountTokenTest.php`; `findUsable()` was added for the GET pages, see design §1)
- [x] 2.4 Add the `email` provider constant to `User`, cast `email_verified_at`, and keep `getAuthPassword()` returning `''` for email accounts. Verify the existing `AuthenticationTest`/`LoginTest` suites still pass
- [x] 2.5 In the OIDC callback, store `email_verified_at` per design §2 (kept, set, or cleared). Verify the `account-email` "Provider verified" and "Provider changes the address" scenarios with feature tests in `OidcLoginTest`
- [x] 2.6 Add a daily scheduled command that deletes expired tokens and tokens used more than a day ago. Verify with a test, and that `php artisan schedule:list` shows it

## 3. Email sign-in

- [x] 3.1 Add the `email` section to `config/rss_auth.php` (`AUTH_EMAIL_ENABLED`, `AUTH_EMAIL_ALLOWED`, `AUTH_EMAIL_ALLOW_ALL`, `AUTH_EMAIL_SESSION_DAYS`) and an `EmailSignInPolicy::admits()` for addresses and `@domain` entries (design §4). Verify unit tests for exact address, domain, case and whitespace, allow-all, and closed by default with a logged warning (they read the config and log through the application, so they are in `tests/Feature/Auth/EmailSignInPolicyTest.php`)
- [x] 3.2 Add `LoginMethods::emailEnabled()` (enabled and mail configured) and include it in `any()`. Verify the `authentication` "Fail closed" scenarios, including "Email sign-in only"
- [x] 3.3 Add `POST /auth/email` (public, `throttle:read`). It validates the address, normalizes it, runs admission and the per-address (3/15 min) and per-IP (10/15 min) limits, deletes older unused sign-in tokens, and queues the sign-in mail. Every outcome returns the same response (design §5). Verify feature tests for every `email-sign-in` request, allowlist and throttling scenario using `Mail::fake()`, and that `POST /auth/email` returns 404 when disabled
- [x] 3.4 Add the sign-in link mail (HTML + text, link to `/auth/email/{token}` on `APP_URL`, 15-minute expiry stated). Verify a test that renders it and checks the link host and expiry text
- [x] 3.5 Add `GET /auth/email/{token}`, which renders the confirmation page without consuming the token, and `POST /auth/email/{token}`, which consumes it, re-checks admission, creates the account on first use (name from the local part, verified email), honours "Stay signed in" and regenerates the session (design §3). Verify feature tests for the "single-use", "Opening a link does not sign in", "First sign-in creates the account" and "Removed from the allowlist" scenarios
- [x] 3.6 Generalize `LimitOidcRememberedSessions` into `LimitRememberedSessions` with per-provider day limits (design §6). Verify the existing OIDC remember test and a new 31-day email remember-cookie test
- [x] 3.7 Add the email form to `Login.vue` (order: local form, email form, OIDC button) and a new `EmailLink.vue` page for confirmation, expired, not-allowed and other-account states, with "Stay signed in" above "Sign in". Verify Inertia page assertions in feature tests and `npm test`/`npm run build` (the error states are one `error` message from the server; a `purpose` prop, `sign_in` or `email_change`, prepares the page for the email-change confirmation of 4.2, where the other-account state occurs; see design §11)
- [x] 3.8 Document email sign-in (variables, closed by default, mail scanners, throttling behaviour, separate accounts per provider) in README next to the OIDC section, and update the `/up` and public routes note. Verify the documented variables match `config/rss_auth.php`

## 4. Verified contact email

- [x] 4.1 Add `PUT /settings/account/email` (authenticated, `throttle:write`) for local and email accounts. It is refused for OIDC accounts and when mail is not configured, and issues a 24-hour `email_change` token and queues the confirmation mail. Verify feature tests for local, email and OIDC accounts and the not-configured case (OIDC gets 403, no mailer 404; a new request deletes the account's earlier unused `email_change` links, so only the newest address can be confirmed)
- [x] 4.2 Add `GET`/`POST /settings/account/email/{token}` (authenticated). It confirms only for the token's own user, updates `email`, `email_verified_at` and, for email accounts, `auth_subject` in one transaction, refuses a taken address via the unique index, and queues the old-address notice. Verify the `account-email` "change", "Address taken", "Confirmed by another account" and "Notice" scenarios (the GET renders the shared `EmailLink.vue` page with `purpose: email_change` and a "Confirm" button, like the sign-in link's GET/POST split; the POST answers 410 for an expired or used link, 403 for another account's link and 409 for a taken address, and a refused change leaves the link usable)
- [x] 4.3 Add the confirmation and "email changed" mails (HTML + text) and verify render tests check the links and that the change notice contains no undo link
- [x] 4.4 Show the contact email, its verified state and the change form in the Account section of `Settings.vue` (read-only with "Managed by <label>" for OIDC). Expose `email`, `email_verified` and the sign-in method "Email link" from `SettingsController::account()`. Verify feature tests on the Inertia props and `npm test` (also `email_editable` and `email_managed_by`)
- [x] 4.5 Document the contact email in README's Account section and verify the text matches the UI labels (README had no Account section; it is now an **Account** entry in the Settings menu list)

## 5. Data export

- [x] 5.1 Add `GET /settings/account/export` (authenticated, `throttle:read`) that returns the JSON from design §9 as an attachment named `<slug(app.name)>-export-<date>.json`. Verify feature tests for the "Download", "Only own data", "Not signed in", "Feeds and stars" and "Share text" scenarios (times are ISO 8601 in UTC; `account.sign_in_method` is the provider value `local`, `oidc` or `email`; settings are the saved rows by key, through `AppSettings::exportable()`, which drops `ENCRYPTED_KEYS`; posts carry their feed's name but no thumbnail path, since the path names a stored image)
- [x] 5.2 Add a test that saves an AI API key and a feed token and asserts that neither appears anywhere in the export body, and that no image data is included
- [x] 5.3 Add "Download my data" to the Account section of `Settings.vue` as a plain download link, and document the export and its format version in README. Verify with `npm test` and a feature test of the Account props

## 6. Account deletion

- [x] 6.1 Extract the "mark feeds without followers" logic from `SettingsController::updateFeeds` into one method and use it there. Verify the existing feed and prune tests still pass unchanged
- [x] 6.2 Add `DELETE /settings/account` (authenticated, `throttle:write`) with the typed name confirmation, implementing design §10: collect, delete in a transaction, mark orphaned feeds, delete thumbnail copies after commit, queue the notice, log out. Verify feature tests for "Confirmed", "Wrong confirmation", "Shared feed kept", "Last follower", "Thumbnail copies" and "Deleting the local account starts it empty" (it signs out with `logoutCurrentDevice()`, not `Auth::logout()`, and also deletes the address's pending sign-in links; see design §10)
- [x] 6.3 Verify with feature tests that a second session and a remember cookie of the deleted account are signed out on their next request, and that its `/favorites?token=…` returns 404
- [x] 6.4 Add the "account deleted" mail and send it only for a verified email with mail configured. Verify tests for verified, unverified and mail-not-configured accounts with `Mail::fake()`
- [x] 6.5 Add the inline "Delete account" form to the Account section of `Settings.vue` (permanent-deletion warning, suggestion to download data first, typed name, no browser `confirm()`), and document deletion in README. Verify with `npm test` and a feature test (the request is `deleteAccount()` in `resources/js/account.js`, covered by `tests/js/account.test.js`)

## 7. Spec and integration checks

- [ ] 7.1 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-email-account-foundation --strict`, and verify all pass
- [ ] 7.2 Browser check against a scratch server with `MAIL_MAILER=log` and `AUTH_EMAIL_ALLOW_ALL=true`. Request a link, open it from the log in a second browser context, sign in, change the email, download the export, delete the account. Verify each step lands on the expected page and that a self-hosted configuration without `AUTH_EMAIL_*`/`MAIL_*` shows the unchanged login page
- [ ] 7.3 Container check: build the image and run it with SMTP settings pointing at a local mail catcher. Verify that a sign-in mail is delivered by the queue worker and that its link uses `APP_URL`

## Workflow follow-up

- Track the implementation work in beads (`bd`) per the project's rules, one bead per task group, and close each with its commit.
- Archive the change with `/opsx:archive` after review, then verify the new main specs (`email-sign-in`, `account-email`, `transactional-email`, `data-export`, `account-deletion`) and the updated `authentication` spec.
- Next changes on the roadmap (proposal.md): OPML import/export, email digest, billing via a merchant of record, admin controls, backups, monitoring.
