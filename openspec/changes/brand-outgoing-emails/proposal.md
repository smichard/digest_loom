# Proposal

## Why

Account emails (sign-in notices, confirmations, the email digest) go out under a plain grey layout with the app name in bold text. They are often the first thing a new user or subscriber sees from Digest Loom, and they should look like the product: logo, brand colours, a way into the site, and a proper footer.

## What Changes

- One shared HTML layout, `mail.layout`, gets a brand header: the Digest Loom logo at top left and a "Get started" button at top right that links to `https://digestloom.app`.
- The same layout gets a brand footer: the logo, a postal address and a copyright line. The address is a dummy for now; a go-live bead (`rss-mx9.2`) tracks replacing it.
- Colours, type and button style follow the brand kit and the two screenshots in `openspec_screenshot/mail_branding/`, which are visual examples only.
- The logo is embedded in the message, not linked, so the "no remote content" rule still holds. SVG is not reliable in mail clients, so PNG renders of the kit's symbol are embedded and the wordmark is live text.
- Every mail that uses `mail.layout` is covered: sign-in/account notices, email-change confirmation, account-deleted, email-changed, newsletter subscription confirmation and the email digest.
- The plain-text part gets a matching footer (address and copyright), with no button.
- **Not changed:** the outgoing newsletter edition (`mail.newsletter`, `mail.newsletter-plain`, `NewsletterEditionMail`). It is branded separately.

## Capabilities

### New Capabilities
<!-- none -->

### Modified Capabilities
- `transactional-email`: account email content gains the brand header and footer; the "no remote content" rule allows images embedded in the message; the link rule allows the brand link to digestloom.app.

## Impact

- `resources/views/mail/layout.blade.php`, `layout-text.blade.php`, a new partial or two for header and footer, and the `AccountMail` base class (embeds the logo files).
- `resources/views/mail/newsletter-confirmation.blade.php`: the sign-up page link wraps at any character, so a long URL no longer widens the card on a 320px phone.
- New PNG logo renders under `resources/images/brand/` derived from the kit SVGs.
- `tests/js/noHardcodedColours.test.js` (mail views already allow hex), mail feature tests, `tests/Fakes` views.
- Issue tracker: bead `rss-mx9.2` under the Go-Live epic, already created.
- No database, route or dependency changes.
