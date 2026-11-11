# Proposal

## Why

"Sign out" only ends the app's own session. The identity provider (Zitadel) keeps its session cookie, and the authorize request has no `prompt`, so the next "Sign in with …" click is answered by the provider's still-active session and lands straight back in the account. On a shared computer the next person is signed in as the previous one, which is a security problem and looks like a broken logout.

## What Changes

- At OIDC sign-in, keep the provider's ID token in the server-side session, next to the existing `oidc` state.
- "Sign out" for a user who signed in with OIDC ends the app session as before, then sends the browser to the provider's `end_session_endpoint` (RP-initiated logout) with `id_token_hint`, `client_id` and `post_logout_redirect_uri` (the app's login page). The endpoint comes from the discovery document.
- Local-account and email sign-in users keep the current sign-out, with no OIDC calls.
- When the provider has no `end_session_endpoint`, the discovery fetch fails, or the ID token is no longer in the session (for example a session restored from the "Stay signed in" cookie), the user is still signed out locally and lands on the login page; the reason is logged. Sending `client_id` instead of `id_token_hint` is used when only the token is missing.
- README: document that `post_logout_redirect_uri` (the app's `/login` URL) must be registered in the provider's application, and that signing out ends the provider session for every app that shares it.
- Not changed: the authorize request keeps no `prompt` (forced re-authentication on every login is a separate, optional hardening); no new "signed out" page.

## Capabilities

### New Capabilities

None.

### Modified Capabilities
- `authentication`: signing out an OIDC user also ends their session at the identity provider; local and email sign-in unaffected; sign-out never gets stuck on provider errors.

## Impact

- `app/Auth/OidcClient.php` (return the ID token from the callback, build the end-session URL), `app/Http/Controllers/OidcController.php` and `LoginController.php` (store the token, choose the sign-out path), `resources/js/account.js` already follows the `redirect` the logout response returns, so the frontend needs no change.
- Tests in `tests/Feature/Auth/OidcLoginTest.php` and `LoginTest.php`; `README.md` (Single sign-on section).
- Deployment: Zitadel (and other providers) need the post-logout URI registered, otherwise the provider shows its own error page after ending the session. This is why it is documented as an upgrade note.
