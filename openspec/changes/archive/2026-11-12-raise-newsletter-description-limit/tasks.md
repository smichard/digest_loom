# Tasks

## 1. Raise the limit

- [x] 1.1 Set `Newsletter::MAX_INTRODUCTION` to 1000 in `app/Models/Newsletter.php` and update `tests/Feature/Newsletter/NewsletterProfileTest.php` (1001 characters refused with the "at most 1000 characters" message; 1000 accepted and stored; rename the 280 test); verify: `php artisan test --filter=NewsletterProfileTest` passes
- [x] 1.2 Set `MAX_DESCRIPTION` to 1000 in `resources/js/newsletter.js` (and its doc comment), set `maxlength="1000"` on the textarea in `resources/js/Parts/NewsletterSettings.vue`, and update `tests/js/newsletter.test.js` (`0 / 1000`, `1000 / 1000`, `1001 / 1000` over, the emoji case, and the earlier-long-text case above 1000); verify: `npm test` passes
- [x] 1.3 Change "up to 280 characters" to "up to 1000 characters" in the public-page paragraph of `README.md`; verify: `grep -rIn "280" app resources tests/Feature/Newsletter tests/js README.md` finds no description-limit reference left

## 2. Check

- [x] 2.1 Run `php artisan test` and `npm run build`; verify: only the two known local-env failures (CheckoutTest, MailConfiguredTest) remain
- [x] 2.2 Open Settings → Newsletter in the dev server, type past 280 characters, then past 1000; verify: the counter reads `n / 1000`, turns over-limit only above 1000, and a 1000-character description saves and shows on the public page
