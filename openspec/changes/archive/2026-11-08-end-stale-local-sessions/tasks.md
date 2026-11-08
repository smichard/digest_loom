## 1. Tests

- [x] 1.1 Add feature tests in `tests/Feature/Auth/` for the new scenarios: open session after the local account is removed (page redirect, JSON 401, data kept), remember cookie after only `AUTH_USERNAME` is removed, renamed username, password changed with an open session, OIDC user unaffected, unchanged configuration stays signed in. Verify: the new tests fail before the change.

## 2. Implementation

- [x] 2.1 Make `User::getAuthPassword()` fingerprint the configured username together with the password, and update `UserTest`. Verify: `php artisan test --filter=UserTest` passes.
- [x] 2.2 Add `auth.session` to the signed-in route group in `routes/web.php`. Verify: the tests from 1.1 pass.
- [x] 2.3 README: say that removing or renaming the local account or changing its password signs out its browsers, and add an upgrade note that remembered local browsers sign in once more. Verify: text present in the Authentication section and the upgrade notes.

## 3. Gates

- [x] 3.1 Run `php artisan test`, `npm test`, `vendor/bin/phpstan analyse --memory-limit=1G`, and `vendor/bin/php-cs-fixer fix --dry-run` on `app` and `tests`. Verify: all pass.
- [x] 3.2 Manual check on the local dev server: sign in as admin, remove `AUTH_USERNAME` from `.env`, reload, and confirm the login page appears; restore `.env`. Verify: observed in the browser.
