## 1. Setting and data

- [x] 1.1 Add the migration for `newsletters.archive_layout` (`list` default), the model's `$fillable` and a constant for the two values; verify `php artisan migrate` and `migrate:rollback` run on SQLite.
- [x] 1.2 Validate and save `archive_layout` in `NewsletterSettingsController::profile` (`in:list,gallery`), return it in the menu data and add it to the account export; verify with feature tests for save, invalid value, other user and export.
- [x] 1.3 Add the `Editions layout` List / Gallery control to `NewsletterSettings.vue`; verify it saves and survives a reload, and that the settings JS tests still pass.

## 2. Edition mail

- [ ] 2.1 Add the `<!--meta-->` line (date, `| View online` only with a public URL), the `<!--content-->` wrap and the brand footer with the `[[brand-symbol]]` logo and `https://digestloom.app` link to `mail/newsletter.blade.php`; pass the date and the optional online URL from `NewsletterRenderer::render` (public only while the page is on and the edition is published); verify the rendered HTML in the three cases (public page, page off, hidden edition).
- [ ] 2.2 Add the date, online address, address, copyright and link to `mail/newsletter-text.blade.php`; verify the text part order.
- [ ] 2.3 Embed the footer logo per message in `NewsletterEditionMail` (replace `[[brand-symbol]]` with the embedded `cid:`); verify the sent message has an inline part and no remote `http` image except item pictures; the preview shows a working logo.

## 3. Public pages

- [ ] 3.1 Add `newsletter/partials/header` and `footer` using the kit logos in light and dark variants and include them in `newsletter/layout.blade.php`; drop the banner and its accent/luminance code; verify header, footer, keyboard focus and both themes on overview and edition pages.
- [ ] 3.2 Show the header image without the brand header when set, the brand header otherwise (name stays as the `h1`); verify both cases in feature tests.
- [ ] 3.3 Update `NewsletterRenderer::public()` to drop the meta line and brand footer by marker and keep the marker-less fallback; put the send date at the top right of the white box in `newsletter/edition.blade.php`; verify with a new fixture and an old marker-less one that the date and footer appear once.
- [ ] 3.4 Add the gallery to `archive.blade.php` with the `picture` per edition from the controller, a placeholder, lazy loading and a responsive grid; keep the list view unchanged; verify pagination, empty state and both layouts.

## 4. Check

- [ ] 4.1 Update or add feature tests (mail HTML and text, public/hidden link, embedded logo, edition page frame, overview header with and without image, layout setting) and update the `noHardcodedColours` allowance if the mail footer needs hex colours; run `php artisan test` and `npm test` green.
- [ ] 4.2 Look at the overview (list and gallery, with and without header image) and an edition page at desktop, 390px and 320px, light and dark, and a mail with images on and off; fix any overflow.
- [ ] 4.3 Update the comments on the layout and renderer that describe the banner and the markers; confirm `openspec validate brand-public-newsletter-pages` passes.
