# Proposal

## Why

The login page can show an email field that sends a sign-in link ("magic link"). The product decision is that users sign in with the local account or OIDC only, so this third path is dead weight: UI, endpoints, a mail, config and an extra authentication surface to maintain. Decision confirmed with the product owner: remove it fully, not just hide it.

## What Changes

- **BREAKING** Remove email sign-in end to end:
  - Routes `POST /auth/email`, `GET|POST /auth/email/{token}` and `EmailSignInController`, `EmailSignInPolicy`, `SignInLinkMail` with its two mail views, the `EmailLink` page and the email form in `Login.vue`.
  - `LoginMethods::emailEnabled()`, the `email` login prop, and the config block `rss_auth.email` with `AUTH_EMAIL_ENABLED`, `AUTH_EMAIL_ALLOWED`, `AUTH_EMAIL_ALLOW_ALL`, `AUTH_EMAIL_SESSION_DAYS` (README, `.env.example`).
  - The sign-in token purpose: outstanding unused sign-in links are deleted by a migration so none can be redeemed, and the issuing code is gone. The `account_tokens` table stays because address-change confirmation still uses it.
  - Email-account-only branches that become unreachable: address-as-sign-in-subject on email change, the sign-in-token cleanup on account deletion, the email session limit in `LimitRememberedSessions`.
  - Tests of the removed behaviour; other tests that signed in through email accounts are adjusted.
- Remove the `email-sign-in` capability; adjust `authentication` (public routes, "Stay signed in", fail closed) and `account-email`, and the sample wording in `transactional-email`.
- Local login and OIDC stay as they are.
- Existing accounts with sign-in method `email` are not deleted. Their data (feeds, stars, subscription) stays, but they can no longer sign in. See design: this is the story's open question and may need a follow-up (map to OIDC or set a local login).
- README and the changelog-style upgrade note for self-hosters and the hosted instance.

Out of scope: the digest and newsletter email features, address confirmation mails, and any migration of email-only users.

## Capabilities

### New Capabilities

None.

### Modified Capabilities
- `email-sign-in`: all requirements removed.
- `authentication`: no email link route among the public pages; "Stay signed in" and "Fail closed" no longer mention email sign-in.
- `account-email`: the requirement that an email account's address change moves its sign-in address is removed.
- `transactional-email`: examples no longer use sign-in links.

## Impact

- Backend: `routes/web.php`, `app/Auth/*`, `app/Mail/SignInLinkMail.php`, `app/Http/Controllers/{EmailSignIn,Login,AccountEmail,Settings}Controller.php`, `app/Auth/AccountDeleter.php`, `LimitRememberedSessions`, `config/rss_auth.php`, a new migration.
- Frontend: `Login.vue`, `EmailLink.vue`, `resources/js` tests.
- Docs/ops: `README.md` (email sign-in section, kiosk note), `.env.example`, upgrade note.
- Hosted instances that rely on email sign-up lose that path entirely; hosted signup would need OIDC. Check billing/signup assumptions before release.
