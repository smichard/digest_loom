# Tasks

## 1. Add the link

- [x] 1.1 Pass `public_url` from `NewsletterController::index` (`NewsletterArchiveController::url()` while `archive_public` is on and the newsletter has a public ID, else `null`) and test it in `tests/Feature/Newsletter/PublishEditionTest.php` for both cases; verify: `php artisan test --filter=PublishEditionTest` passes
- [x] 1.2 In `resources/js/Pages/Newsletter.vue` add the `public_url` prop and, above the "Past editions" heading, a `View Newsletter Online` link (new tab, `rel="noopener"`, `v-if="public_url"`, styled like the sidebar's other links); verify: `npm run build` passes and the built JS contains "View Newsletter Online"
- [x] 1.3 Mention the link in the README's public-page paragraph; verify: the sentence is in the diff

## 2. Check

- [x] 2.1 Run `php artisan test`; verify: only the two known local-env failures remain
- [x] 2.2 Open the newsletter page at desktop and mobile widths with the public page on and off; verify: the link shows only when on, sits above "Past editions", opens the public page in a new tab and prints no address
