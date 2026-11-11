# Tasks

## 1. Backend removal

- [x] 1.1 Remove the three `/auth/email` routes, `EmailSignInController`, `EmailSignInPolicy`, `SignInLinkMail` and its two mail views; verify: `php artisan route:list` has no `auth/email` route and `grep -rn "EmailSignIn\|SignInLinkMail" app routes resources` finds nothing
- [x] 1.2 Remove `LoginMethods::emailEnabled()`, the `email` prop in `LoginController::show`, the `rss_auth.email` config block and its use in `LoginMethods::any()`; verify: `grep -rn "rss_auth.email\|emailEnabled" app config resources` finds nothing
- [x] 1.3 Add a migration deleting `account_tokens` rows with purpose `sign_in` and remove `AccountToken::SIGN_IN` and its issuing code; verify: a test creates a sign-in token row, runs the migration and finds it gone, and address-change tokens still work
- [x] 1.4 Remove the email-only branches in `AccountDeleter` and `AccountEmailController` and the email limit in `LimitRememberedSessions` (design.md decision 3), keeping `User::EMAIL` for existing rows; verify: tests for account deletion, address change and the chosen remember-cookie behaviour for an `email` user pass

## 2. Frontend removal

- [x] 2.1 Remove the email form, its script and strings from `resources/js/Pages/Login.vue` and delete `resources/js/Pages/EmailLink.vue`; verify: the login page shows only the local form and the OIDC button (and the setup notice when neither is configured), no leftover spacing or "or sign in with a link" text, in light and dark themes and on mobile
- [x] 2.2 Update the setup notice text in `Login.vue` if it mentions email sign-in; verify: it names only `AUTH_*` and `OIDC_*` variables

## 3. Tests

- [x] 3.1 Delete `EmailSignInTest`, `EmailSignInPolicyTest`, `SignInLinkMailTest` and the email parts of `RouteProtectionTest`, `SuspensionTest`, `HealthEndpointTest`, `ErrorReportingTest`/`MailUrlTest` samples that go through the removed route; add tests that `/auth/email`, `/auth/email/{token}` return 404 and that `AUTH_EMAIL_ENABLED=true` alone shows the setup notice; verify: `php artisan test` passes except the two known local-env failures, and `./vendor/bin/phpstan analyse --memory-limit=1G` is clean
- [x] 3.2 Run `npm test` and `npm run build`; verify: both pass

## 4. Docs

- [x] 4.1 Delete the README "Email sign-in" section, its two `AUTH_EMAIL_*` snippets and `.env.example` lines, fix the kiosk and email-intro mentions, add an upgrade note about removed variables and email-only accounts; verify: `grep -rniE "AUTH_EMAIL|email sign-in|sign-in link|magic" README.md .env.example` finds nothing except the upgrade note
- [x] 4.2 Update the `transactional-email` Purpose line and any screenshots that show the email form; verify: no mention of sign-in links remains in `openspec/specs/transactional-email/spec.md` after archive

## 5. Verification

- [x] 5.1 Full login check for local and OIDC in the dev server, including wrong password and an unreachable OIDC provider, plus logout and session expiry; verify: unchanged behaviour, no console or log errors
- [x] 5.2 Security check: request `/auth/email`, `/auth/email/<old token>` and POST variants; verify: all return 404 and no mail is queued

## Workflow follow-up

- After archive, delete the now-empty `openspec/specs/email-sign-in/` directory if the archive leaves it.
- Product follow-up (not tracked here): how email-only accounts regain access.
