# Design

## Context

`LoginController::logout` calls `Auth::logout()`, invalidates the session and returns `{redirect: url('login')}` for JSON or redirects. `resources/js/account.js` `signOut()` posts to `/logout` and sets `window.location` to the returned `redirect`, so the browser can be sent anywhere by that field. `OidcClient` caches the discovery document for an hour (`discovery()` insists on four keys; `end_session_endpoint` is optional per spec and absent from Authelia's document). `claimsFromCallback` returns claims only, so the raw ID token is dropped. The user row has `auth_provider` (`oidc`/`local`/email) which says how they signed in. The "Stay signed in" cookie restores a session without a new callback.

## Goals / Non-Goals

**Goals:**
- A complete sign-out for OIDC users with no change for other methods.
- Sign-out that always works locally.

**Non-Goals:**
- `prompt=login` on authorize, a new signed-out page, back-channel or front-channel logout, token revocation.

## Decisions

1. **Keep the ID token in the session at the callback.** `claimsFromCallback` returns the token alongside the claims (or a small result object), and `OidcController::callback` stores it after `session->regenerate()` under a session key (for example `oidc_id_token`). Alternative: a users-table column. Rejected: it would persist a bearer-ish token in the database and survive logouts. Trade-off: after a restore from the remember cookie the token is gone; handled by decision 3.
2. **Choose the path by `auth_provider`, not by config.** `logout` reads the user before `Auth::logout()`; only `oidc` users build an end-session URL. A deployment with both local and OIDC enabled therefore signs each user out correctly. The URL is built before the session is invalidated (the token lives in it), and the local sign-out runs first in effect: the response carries the provider URL as `redirect`.
3. **`OidcClient::endSessionUrl(?string $idToken, string $returnUri): ?string`.** Reads `end_session_endpoint` from the existing discovery cache; returns null when absent. Query: `id_token_hint` (when known), `client_id`, `post_logout_redirect_uri`. Sending `client_id` always is allowed by RP-Initiated Logout 1.0 and is what makes the no-token case work on Zitadel. Any `OidcException` is caught in the controller, logged with the existing exception reason, and the user gets the plain `login` redirect.
4. **Return URI is `url('login')`, exact, no query string.** Providers match registered URIs exactly, so the simplest stable URI is the one operators register. Reuses the `OIDC_REDIRECT_URI`-style forged-host concern: the redirect URI is derived from `url('login')`, which follows `APP_URL`. Alternative: dedicated "signed out" page (product preference, left open). It would need a new public route, a spec exception under "Every page requires a login", and a registered URI; easy to add later by changing this one URI.
5. **No `state` on the end-session request.** The landing page is the public login page and the session is already destroyed, so there is nothing to validate or protect; `POST /logout` is CSRF-protected already. Recorded so it is not mistaken for an omission.
6. **Docs.** README Single sign-on section: register `https://<host>/login` as post-logout redirect URI (Zitadel: application → Redirect Settings → Post Logout URIs), note that Authelia-style providers without end-session just sign out locally, and that a shared provider session ends for all apps (accepted single-logout effect).

## Risks / Trade-offs

- [Post-logout URI not registered → provider shows its error page after ending the session] → documented as an upgrade note; the user is still signed out at both ends.
- [Stale or oversized ID token in session / expired token as hint] → providers accept expired ID tokens as hints per spec; Zitadel does too. Verify against the real instance.
- [Open redirect] → the destination is the provider URL from the cached discovery document of the configured issuer, never user input.
- [Shared provider session ends other apps' sessions] → accepted single-logout effect, documented.

## Migration Plan

Deploy normally. Existing sessions have no stored ID token, so their first sign-out after the upgrade uses the `client_id` fallback. Operators register the post-logout URI in the provider. Rollback is a revert; nothing is persisted.
