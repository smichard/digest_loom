## 1. Settings: General

- [x] 1.1 In `resources/js/Pages/Settings.vue`, remove "A `?autoplay` URL parameter still overrides it." from the auto-advance description. Verify: `/settings` shows only "Turns the pages of the flip view automatically, on every device."

## 2. Sidebar without account details

- [x] 2.1 In `resources/js/Pages/Posts.vue`, remove the "Signed in as" line, the "Sign out" button, the `user` prop and the now unused `signOut` import and method. Verify: `npm run build` succeeds and `/` (list) and the flip drawer show "Settings" but neither "Signed in as" nor "Sign out".
- [x] 2.2 Remove `userProps()` and the `user` prop from `PostViewController`, and change `tests/Feature/Auth/AccountTest.php` to assert that the posts pages no longer carry `user` while `/settings/account` still shows the name. Verify: `php artisan test --filter=AccountTest` passes.
- [x] 2.3 Check the README for mentions of signing out from the sidebar or flip menu and point them to Settings → Account. Verify: `grep -n -i "sign out" README.md` shows only Account-menu wording.

## 3. Login page

- [x] 3.1 In `resources/js/Pages/Login.vue`, move "Stay signed in" into the local form between the password field and the "Sign in" button; when only OIDC is configured, show it directly above the OIDC button. Verify in a browser: local-only, local + OIDC and OIDC-only logins show the order from the spec, and "Stay signed in" still sets the remember cookie for both a local and an OIDC sign-in.

## 4. Gates

- [x] 4.1 Run `php artisan test`, `npm test`, `vendor/bin/phpstan analyse --memory-limit=1G` and `vendor/bin/php-cs-fixer fix --dry-run --diff app tests`. Verify: all pass.
