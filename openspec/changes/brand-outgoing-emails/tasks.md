# Tasks

## 1. Logo assets

- [x] 1.1 Render PNGs (2x) of the kit symbol in teal-on-light and white from `digest-loom-symbol-*.svg` into `resources/images/brand/mail/`, and verify the files exist and open at the expected size.

## 2. Layout and parts

- [x] 2.1 Add `mail.partials.header` (logo + text wordmark left, "Get started" button to `https://digestloom.app` right) and `mail.partials.footer` (white logo, dummy address "Example Street 1, 12345 Example City, Country", copyright with the current year) and include them in `mail.layout`; verify by rendering a mail to the log mailer and viewing the HTML.
- [x] 2.2 Embed the logo files in `AccountMail` so the layout references them by `cid:` with alt text; verify the sent message has inline parts and no `http` image sources.
- [x] 2.3 Add the address and copyright line to `mail.layout-text`; verify the text part of each account mail ends with them.
- [x] 2.4 Add feature tests in `tests/Feature/Mail` for header link, footer content, embedded images and no remote resources across the account mails and the digest, and confirm the newsletter edition HTML has neither; run `php artisan test` and `npm test` green.

## 3. Check and docs

- [x] 3.1 Preview each mail kind (confirm email change, email changed, account deleted, newsletter confirmation, digest, and a sign-in notice) with images on and off at desktop and phone width (320px and 390px); verify nothing overflows and the button stays reachable. The sign-up page link of the newsletter confirmation wraps at any character, so its long URL no longer widens the card at 320px.
- [x] 3.2 Update the `AccountMail` and layout comments (they say "no images") and confirm `openspec validate brand-outgoing-emails` passes.
