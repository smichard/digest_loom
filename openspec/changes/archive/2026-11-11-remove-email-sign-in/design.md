# Design

## Context

Email sign-in is a complete capability: `EmailSignInController` (send, show, sign in), `EmailSignInPolicy` (allowlist), `SignInLinkMail`, `AccountToken` purpose `SIGN_IN` (shared table with address-change tokens), `LoginMethods::emailEnabled()` used by the login page and by "any login method", `User::EMAIL` accounts keyed by `auth_subject = address`, per-provider remember limits in `LimitRememberedSessions`, and branches for email accounts in `AccountDeleter`, `AccountEmailController` and `SettingsController` (method label). It is off by default (`AUTH_EMAIL_ENABLED`) but specified, tested and documented. The "tier-plan-features" and billing work let email-signed-up users hold a subscription, so those accounts may be paying.

## Goals / Non-Goals

**Goals:** no reachable route can issue or redeem a sign-in link; the code, config, mail and docs are deleted, not flagged; local and OIDC unchanged.

**Non-Goals:** migrating email-only users; touching digest/newsletter mails or the address-change flow.

## Decisions

1. **Delete, no flag.** All listed code is removed; `/auth/email*` URLs become plain 404s (routes gone). Alternative: keep behind the existing flag. Rejected by the product owner.
2. **Invalidate links by migration.** A new migration deletes `account_tokens` rows with purpose `sign_in`, so a link emailed before the upgrade cannot work even if a route came back. The table, the `AccountToken` model and its other purposes stay. The `SIGN_IN` constant is removed once nothing references it.
3. **Keep email-provider users and `User::EMAIL`.** Rows with `auth_provider = 'email'` remain (data retention, billing, newsletters). The constant stays so the rows still load and the Account menu and admin listing can label them ("Email link" stays as a label for legacy accounts, they just can't sign in any more). Dead branches that only matter for signing in are removed: the sign-in token cleanup in `AccountDeleter` and the `auth_subject` move (and its unique-violation handling) in `AccountEmailController`. `LimitRememberedSessions` keeps a fixed 30-day limit for email accounts (the former default of `AUTH_EMAIL_SESSION_DAYS`), so their remember cookies stop working within 30 days of their last sign-in and they cannot renew them. Alternative considered: sign email accounts out on their next request; rejected because many tests and admin flows act as email accounts and the 30-day limit reaches the same end state without a special case.
4. **`LoginMethods::any()` loses email.** An installation that only enabled email sign-in now shows the setup notice (fail-closed scenario), which is why the spec keeps that scenario with new wording.
5. **Redactor keeps `/auth/email/`.** Removing it from `TOKEN_PATHS` gains nothing; old links hitting 404 don't throw. No `error-reporting` spec change.
6. **Docs.** README: delete the Email sign-in section and its env lines, adjust the kiosk "Stay signed in" note and the transactional-mail intro; add an upgrade note: remove `AUTH_EMAIL_*`, email-only accounts can't sign in, use OIDC or the local account.

## Risks / Trade-offs

- [Email-only users are locked out, some possibly paying] → Not deleted; flagged as a follow-up (map their email to an OIDC login or a local account) before shipping to hosted users. Open question for the product owner, deferrable because no spec or task here depends on the answer.
- [Hosted self-service signup disappears] → Release note and check that signup/billing docs don't promise email sign-up.
- [Deleting shared auth code breaks other tests that use `UserFactory`'s email provider] → The factory keeps `User::EMAIL`; adjust only tests that go through `/auth/email`.

## Migration Plan

Deploy normally. The migration deletes unused sign-in tokens. Operators remove `AUTH_EMAIL_*` from their environment (harmless if left). Rollback is a revert, which brings the feature back; deleted tokens stay deleted.
