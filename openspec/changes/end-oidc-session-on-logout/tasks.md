# Tasks

## 1. Keep the ID token and build the end-session URL

- [ ] 1.1 Return the ID token from `OidcClient::claimsFromCallback` and store it in the session in `OidcController::callback` after the session is regenerated; verify: a test signs in through the faked provider and finds the token in the session
- [ ] 1.2 Add `OidcClient::endSessionUrl()` using `end_session_endpoint` from the cached discovery document, with `id_token_hint` (when known), `client_id` and `post_logout_redirect_uri`, returning null when the endpoint is absent; verify: unit/feature tests for the three query shapes and the null case

## 2. Sign out through the provider

- [ ] 2.1 In `LoginController::logout`, for users whose `auth_provider` is `oidc`, build the end-session URL before the session is invalidated and return it as the JSON `redirect` (or redirect to it), falling back to `login` when it is null or discovery fails (logging the reason); verify: tests for OIDC with end-session, without end-session endpoint, with discovery failing (session and remember cookie still cleared, `login` redirect) and with no stored token (`client_id` only)
- [ ] 2.2 Verify local-account and email sign-in sign-out is unchanged and makes no HTTP request to the provider; verify: `Http::assertNothingSent()` in a local logout test with OIDC configured

## 3. Documentation

- [ ] 3.1 Update the README Single sign-on section: register `<app url>/login` as post-logout redirect URI (Zitadel steps), providers without end-session sign out locally only, a shared provider session ends for all its apps; verify: README renders the new notes next to the existing OIDC bullets

## 4. Verification

- [ ] 4.1 Run `php artisan test` (expect only the two known local-env failures), `./vendor/bin/phpstan analyse --memory-limit=1G`; verify: no new failures
- [ ] 4.2 Against a real Zitadel instance: sign in via OIDC, sign out, sign in again and confirm credentials are required, once with a fresh browser profile and once with an existing Zitadel session; also check a "Stay signed in" session and local-mode login/logout; verify: login screen shown each time, no leftover app cookies in dev tools, no console errors
