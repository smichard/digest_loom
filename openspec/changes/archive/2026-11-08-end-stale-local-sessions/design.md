## Context

`User::getAuthPassword()` returns a fingerprint of the configured local password (empty for OIDC users). Laravel stores a hash of it in the remember cookie, so changing the password already invalidates remember cookies. Live sessions are not checked, and the username is not part of the fingerprint.

## Goals / Non-Goals

**Goals:** removing, renaming or changing the local account signs out its open sessions and remembered browsers on the next request.

**Non-Goals:** signing out OIDC users when OIDC is switched off (their remembered logins already expire after `OIDC_SESSION_DAYS`, and new OIDC logins fail). Deleting the user's data.

## Decisions

- **Fingerprint covers username and password.** `getAuthPassword()` hashes the configured username together with the password. Removing the account (both empty), renaming it or changing the password all change the fingerprint. Alternative: a new middleware comparing `auth_subject` with `AUTH_USERNAME`; rejected because test users from the factory have random usernames and no configured account, so every test would need changing, and it duplicates what Laravel already offers.
- **Use Laravel's `auth.session` middleware** on the signed-in route group. It stores the fingerprint hash in the session and signs the user out when it no longer matches, both for open sessions and remember cookies, and it skips users with an empty fingerprint (OIDC). The sign-out goes through Laravel's authentication exception, so pages redirect to `/login` and JSON gets a 401 like any other unauthenticated request.
- **The sign-out route stays outside the check**, so signing out works in any case.

## Risks / Trade-offs

- [The fingerprint changes once with this update, so remembered local browsers sign in once more] → Mention in the README upgrade notes.
- [A configuration change between a login and that browser's next request is not caught, because the hash is stored on the first checked request] → Window is one request; acceptable.
