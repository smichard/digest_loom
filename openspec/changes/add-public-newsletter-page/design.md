# Design

## Context

Observed today: `NewsletterArchiveController` serves the archive from a sessionless route group (`throttle:read`, `newsletter.available`, no cookie) as a Blade view that uses inline style attributes only, with an ETag and `Cache-Control: public, no-cache`. Edition HTML is stored per edition and passed through `NewsletterRenderer::public`. `newsletters.introduction` (max 2000) holds the archive text. Recipients are owner-added through `NewsletterRecipients::add`, which already enforces the recipient limit, the invitation limit, the suppression list and the confirmation mail; confirmation is a two-step page in `NewsletterLinkController` (token hash, 7-day expiry, single use). Stored images go through `PublicStorage` (local volume or S3), the CSP allows only same-site scripts and styles, the app has no translation files, no privacy page, no sitemap, and `custom.css` is compiled into the Vite app stylesheet. The local PHP has GD; `docker/Dockerfile` does not install it. Address and ID come from `assign-newsletter-ids`, which this change assumes is applied first. See proposal.md for scope and recorded assumptions.

## Goals / Non-Goals

**Goals:**
- One public overview and edition pages built on the existing archive code and renderer.
- A sign-up that reuses the existing double opt-in rather than a second subscription path.
- Header images stored safely and served in three sizes.

**Non-Goals:**
- CAPTCHA, instance-wide index, sitemap, translations, Markdown, rich text.

## Decisions

**Evolve the archive, don't add a parallel page.** The overview is the archive route with a richer view; the toggle `archive_public` keeps its column and becomes `Publish public page` in the UI and specs. No data migration for the toggle. Alternative: a new `public_page` flag. Rejected: two switches for one page, and existing curators who published keep their page.

**Public layout loads the app stylesheet, no script.** A Blade layout includes the built Vite CSS entry (which imports `custom.css`) with a normal `<link>`; the CSP already allows same-site styles. Page markup uses CSS classes instead of inline styles. The edition body keeps its inline-styled stored HTML inside the layout. Alternative: keep inline styles and inject `custom.css` separately. Rejected: it would split theming in two places. Risk: the app CSS is larger than the old inline page; accepted, it is cached.

**Edition path `edition_<n>`.** The route segment is constrained to `edition_[1-9][0-9]*`; anything else under that position is 404 from the route, including the bare number of the earlier change. Previous/next are the nearest published sent editions below and above, found by a query on `number`, so hidden ones are skipped. Pagination of the list is `paginate(50)` with `?page=`, a page past the end is 404, and `Newer`/`Older` are plain links.

**Edition view reuses the renderer.** The edition page calls `NewsletterRenderer::public` as today and wraps the result in the layout's chrome (name link, date, neighbours, teaser). The owner's online view and the public page therefore cannot drift. No tracking exists in editions; a test asserts stored edition HTML has no remote resources except link pictures, as the mail spec already requires.

**Sign-up reuses `NewsletterRecipients`.** A new method `signUp(Newsletter, email, source)` shares validation, limits, suppression and mail with `add` and returns only an outcome code. It differs in four ways: it never reveals existing state (the controller maps listed, pending, confirmed, suppressed to the success message), it sends no second mail inside 24 hours (the existing resend window), it stores `consent_source` and `consented_at`, and a suppressed address gets a confirmation mail anyway but stays suppressed until it confirms; confirmation clears the `NewsletterSuppression` row and sets the recipient `Confirmed`. Alternative: a separate subscriber table. Rejected: the owner's list, limits, sending and unsubscribe all key off recipients.

**Sessionless form without CSRF cookie.** The page has no session, so the sign-up POST is registered like the unsubscribe POST (without `PreventRequestForgery`) and protects itself with a hidden field holding an HMAC-signed timestamp of when the form was served: it gives the minimum-fill-time check (3 s), expires after a day, and is bound to the newsletter ID. A visitor-visible honeypot-named field (`website`, visually hidden, `autocomplete=off`, `tabindex=-1`) catches simple bots. The POST renders the page itself (200, 422 or 429) with `Cache-Control: no-store`, so the typed address can be kept; there is no redirect. A cross-site forged post can at worst request a confirmation mail for an address, which the per-newsletter, per-address 24 h rule and rate limits bound; the double opt-in is the actual consent check. Alternative: session and CSRF token. Rejected: it would break the cacheable, cookie-free pages.

**Rate limits.** Two new limiters in `AppServiceProvider`: `newsletter-signup-ip` (5/min per IP) and `newsletter-signup` (60/hour per newsletter ID), both applied as `throttle` middleware; the 429 response is the page with the message, not a bare error. Operators' proxies are covered by the existing `TRUSTED_PROXIES` handling.

**Header image: GD, three widths, same disk.** Validation uses size, `finfo` MIME and `getimagesizefromstring`, never the file name; minimum 400 px wide, 2 MB, max 6000 px per side to bound memory. The image is decoded with GD, scaled to 1200, 800 and 400 px (never enlarged; the smaller sets are skipped when the source is narrower), and re-encoded as JPEG or WebP (PNG stays PNG with alpha) without metadata, which strips EXIF as a side effect of re-encoding. Files go to `newsletter-headers/<newsletter id>/<random>-<width>.<ext>` on the public storage disk; the random part changes on every upload so caches never serve a stale image, and replace/remove/account deletion delete all three files. Columns `header_image` (base path without width) and `header_image_ext` on `newsletters`. The page emits `srcset`/`sizes` and `loading="lazy"` with explicit width and height to avoid layout shift. The Dockerfile gains GD with JPEG, PNG and WebP. Alternative: store the original and resize on the fly. Rejected: needs an image endpoint and cache for the highest-traffic page. Alternative: Intervention Image. Rejected: a dependency for three resizes.

**Metadata.** The layout takes a small array (title, description, canonical, image, type) and renders `<meta>` and `<link rel=canonical>` with Blade escaping. Edition excerpt comes from the edition's stored free text (first 160 characters), falling back to the first item title. The `og:image` is the 1200 px header image's absolute URL via `PublicStorage`.

**Description limit.** `Newsletter::MAX_INTRODUCTION` becomes 280 for validation only; reads are unchanged, so earlier text over the limit shows and survives saves that don't touch it (the controller validates the field only when it differs from the stored value).

**Privacy notice.** `NEWSLETTER_PRIVACY_URL` (config `newsletter.privacy_url`) is optional and must be an http(s) URL, else ignored with a warning like `NEWSLETTER_FROM_DOMAIN`. The app has no privacy page of its own to link.

**Migration.** One migration adds `newsletters.header_image`, `header_image_ext` and `newsletter_recipients.source` (`owner`, default, or `signup`), `consent_source`, `consented_at`. Existing rows keep `owner`.

## Risks / Trade-offs

- [The public page is the app's highest-traffic route and now renders more] → The query set is small (newsletter, 50 editions, neighbours), the response is ETag-revalidated, and a test with 600 editions pins the query count and page size.
- [Sign-up becomes a mail-bombing vector against third-party addresses] → One mail per address and newsletter per 24 h, per-IP and per-newsletter limits, double opt-in, daily invitation cap per owner; the rate-limited page tells nothing about subscription state.
- [Non-enumerating wording hides a typo from visitors who already subscribed] → Accepted; the success text tells them to check their inbox.
- [Image decoding of hostile files] → Content sniffing, size and dimension caps, re-encoding rather than passing bytes through; GD only, no external converter.
- [Lowering the description limit surprises users with long texts] → Existing text stays; only new edits are checked.
- [`assign-newsletter-ids` not applied first] → This change's deltas and tasks assume its routes and ID; apply and archive it first, or rebase the archive deltas.
- [Container image grows with GD] → Small; required for resizing.

## Migration Plan

Deploy the migration (nullable columns only), then the code; both are backward compatible with data written before. The Dockerfile change must be in the image before the first upload. Rollback: drop the columns and revert; uploaded files are orphaned but harmless.

## Open Questions

- Whether the owner's `Add to newsletter`/newsletter page should link each sent edition to its public address when the page is on (an `Open public page` link). It doesn't change specs or the other tasks and can follow later.
