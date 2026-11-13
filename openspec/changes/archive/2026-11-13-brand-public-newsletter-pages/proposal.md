## Why

The newsletter's three outward-facing surfaces — the edition mail, the public edition page and the public overview page — still look generic, while the account emails and the app already carry the Digest Loom brand. Making them consistent gives every reader a recognisable frame and a way to find Digest Loom, and the overview page needs a gallery option for editions.

## What Changes

- **Edition mail:** a line at the top right with the send date followed by `View online` (e.g. `November 13, 2026 | View online`), shown only when the edition has a public page; then the template-formatted content as today; then the brand footer (logo, postal address, copyright, link to digestloom.app) below the template footer and the unsubscribe link. The footer logo is embedded in the message.
- **Public edition page:** brand header (logo left, `Get started` link to `https://digestloom.app` right), the send date at the top right inside the white content box, the edition content as sent, then the public-page footer. The existing "all editions" bar, neighbour links and subscribe teaser stay.
- **Public overview page:** the header image from the settings is shown at the top as today. Without one, the coloured name banner is replaced by the brand header (logo left, `Get started` right). A footer (brand, tagline, copyright), different from the mail footer, follows the editions section.
- **Editions section:** new Newsletter setting `Editions layout` — `List` (default, today's look) or `Gallery` (card with image and title per edition). Until editions can carry their own image, a gallery card uses the edition's first link picture, else a neutral brand placeholder.
- Templates are not changed; their redesign is a later change.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `newsletter`: edition mails get the date / `View online` line and the brand footer; the "no remote resources" rule allows the embedded logo.
- `newsletter-archive`: the edition page gets the brand frame and date box; the editions list can be a list or a gallery, chosen in the settings.
- `newsletter-public-page`: brand header replaces the fallback banner; a public-page footer is added; the public-page styling requirement covers the new chrome.

## Impact

- Views: `resources/views/mail/newsletter.blade.php`, `newsletter/layout`, `archive`, `edition`, a new shared header/footer partial, `NewsletterRenderer` (markers, `public()`).
- `NewsletterEditionMail` / `SendNewsletterMessageJob` (embedding the footer logo), `NewsletterArchiveController` (gallery data, edition date).
- Settings: new `archive_layout` column on `newsletters` (migration, model, `NewsletterSettingsController`, `NewsletterSettings.vue`), account export.
- Interaction with `brand-outgoing-emails`: that change keeps edition mails free of the account-mail header; this change adds only its own date line and footer, so they do not conflict.
- Already-sent editions keep their stored HTML; they are shown in the new page frame without the new date line.
