## Why

Removing or renaming the local account (`AUTH_USERNAME`) does not sign out browsers that are already signed in as it. An open session keeps working, and a "Stay signed in" cookie keeps working for years as long as the password stays the same. Switching an installation to OIDC only therefore does not lock out a browser that is still signed in as the local admin (bead rss-uqo).

## What Changes

- A signed-in local user is signed out on their next request when the local account is no longer configured, its username changed, or its password changed. This applies to open sessions and to "Stay signed in" cookies. Pages redirect to the login page, JSON requests get a 401.
- Today only a password change signs out remembered browsers; open sessions are not checked at all.
- The user's data (feeds, stars, share list, settings) is kept. Configuring the same username again reconnects to it.
- OIDC users are not affected by changes to the local account.
- One-time effect of the update: browsers that used "Stay signed in" with the local account are asked to sign in once more.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `authentication`: the local login requirement gains the rule that changing or removing the local account's username or password signs out that account's sessions and remembered browsers.

## Impact

- `app/Models/User.php` (`getAuthPassword()` fingerprint), `routes/web.php` (session check on the signed-in routes).
- Tests in `tests/Feature/Auth/`.
- README Authentication section.
