# Proposal

## Why

A newsletter's content lives in the app and in inboxes; a prospective subscriber has nowhere to go. The public archive already lists past editions, but it has no header image, no real description, no sign-up and no search-engine metadata, so an owner cannot share one link that explains the newsletter and wins subscribers. Turning the archive into a public overview page with a sign-up form is the main lever for subscriber growth.

## What Changes

- **Overview page.** The archive page at `/newsletter/<id>/<name>` (address from the change `assign-newsletter-ids`) becomes the newsletter's landing page: header image or a coloured title banner, name, description, sign-up form, then the past editions, newest first, 50 per page.
- **Opt-in toggle.** The existing `Publish past editions online` toggle becomes `Publish public page` and gates the overview, the edition pages and the sign-up. It stays off by default.
- **Edition pages.** An edition moves to `/newsletter/<id>/<name>/edition_<n>` and gains the send date, previous and next edition links, a link back to the overview, a "Subscribe" teaser and its own metadata. It still renders the stored edition HTML through the existing archive renderer, without the personal unsubscribe link.
- **Description.** The existing introduction field is the description. New saves are limited to 280 characters (was 2000); longer text saved earlier is kept and shown until it is edited.
- **Header image.** Owners upload a JPG, PNG or WebP (up to 2 MB) in the Newsletter menu, with preview, replace and remove. It is stored with the other public images, re-encoded without metadata and served at 400, 800 and 1200 px widths.
- **Sign-up.** Visitors subscribe with an email address. The existing double opt-in applies: a confirmation mail, a confirmation page with a button, and only then an active subscription. Feedback is shown on the page for every state; the answer never reveals whether an address is already subscribed. Abuse protection is a honeypot field, a minimum fill time and rate limits per IP and per newsletter, plus the existing invitations-per-day cap. Consent is stored with time and source page. A short privacy notice links to `NEWSLETTER_PRIVACY_URL` when the operator sets it.
- **Metadata and theming.** Overview and edition pages carry title, description, canonical URL and Open Graph and Twitter tags (header image as `og:image`). They load the application's stylesheet, including `custom.css`, so self-hosters can restyle them.
- **Menu.** The Newsletter menu shows the public address with a copy button and the description with a live character count.
- Data export lists the description, header image and consent records. Deleting an account removes the header image.

Assumptions, recorded rather than asked (the epic's open questions follow the product owner's stated preference unless noted):
- The page is opt-in per newsletter, off by default (epic preference).
- Description is plain text; line breaks are kept, no Markdown.
- Editions use sequential `edition_<n>` numbers, as the epic specifies. A user cannot delete a sent edition; an unknown, hidden or unsent edition returns 404, and numbers are never reused because each edition's number is stored and the next is one above the last sent edition.
- Public edition pages never contain tracking. The newsletter has none today, so nothing needs stripping, and a requirement pins it.
- A self-requested sign-up from an address that unsubscribed earlier is allowed: the suppression stops owner-added invitations as before, and is lifted only when the address confirms through its own sign-up (the recipients spec had left this out of scope).
- The sign-up counts against the owner's recipient and daily-invitation limits; when a limit is reached the visitor sees a neutral "can't accept sign-ups right now" message.
- No CAPTCHA (decided with the product owner): it would need an external script, which the Content Security Policy forbids.
- The app has no translation files; the confirmation mail and page strings go through `__()` like the error pages, English only for now.
- No sitemap exists in the app, so none is added. The follow-up index of all public newsletters is out of scope.
- This change builds on `assign-newsletter-ids`, which must be applied and archived first; its edition address `/newsletter/<id>/<name>/<n>` is replaced here by `.../edition_<n>`.

Out of scope: CAPTCHA, an instance-wide newsletter index, Markdown in the description, translations, a sitemap, per-edition images.

## Capabilities

### New Capabilities
- `newsletter-public-page`: the owner-managed header image and description, the public address with copy button, page metadata and theming.
- `newsletter-signup`: public self-sign-up with double opt-in, feedback states, abuse protection and consent records.

### Modified Capabilities
- `newsletter-archive`: the archive page becomes the overview page; the toggle is renamed and gates the whole public page; editions get `edition_<n>` addresses, dates and navigation; long archives are paged.
- `newsletter-recipients`: recipients can also come from self-sign-up, and an unsubscribed address can come back through its own confirmation.

## Impact

- Data: `newsletters` gets header image columns; `newsletter_recipients` gets `consent_source` and `consented_at` (and a `source` of owner or self-sign-up).
- Backend: `NewsletterArchiveController` and view (overview, edition, paging, metadata), a new sign-up controller and route with rate limiters in `AppServiceProvider`, `NewsletterRecipients` (self-sign-up path), `NewsletterLinkController` (confirmation of self-sign-ups), `NewsletterProfile` and `NewsletterSettingsController` (description limit, image upload, remove), a header image service using the public storage disk, `AccountController` (export), `AccountDeleter`, `config/newsletter.php` (`NEWSLETTER_PRIVACY_URL`), tests in `tests/Feature/Newsletter`.
- Frontend: `NewsletterSettings.vue` (toggle label, image, description counter, address with copy), `resources/js/newsletter.js`, a public Blade layout that loads the built stylesheet but no script, tests in `tests/js`.
- Build: the container needs PHP's GD extension with JPEG, PNG and WebP to resize images (the local PHP has GD; the Dockerfile does not install it yet).
- Docs: README newsletter section, including `NEWSLETTER_PRIVACY_URL`.
