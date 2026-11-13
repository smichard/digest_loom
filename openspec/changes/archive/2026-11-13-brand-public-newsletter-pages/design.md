## Context

- Edition mail HTML is rendered once at send time (`NewsletterRenderer::render`), stored on the edition, and personalised per recipient by replacing the `[[newsletter-unsubscribe]]` marker. The public edition page reuses that stored HTML: `NewsletterRenderer::public()` strips the unsubscribe paragraph and injects an "All editions" bar at `<!--archive-nav-->`; the controller then extracts the `<body>` content into `newsletter/edition.blade.php`.
- The public layout (`newsletter/layout.blade.php`) shows the header image, or a banner coloured with the template accent, and has no footer. It uses the app stylesheet and no script.
- Account emails already have a brand header and footer (`mail/partials`), with logos embedded via `$message->embed`. `AccountMail::FOOTER_ADDRESS` is a placeholder address until go-live (bead `rss-mx9.2`). Edition mails are sent from `NewsletterEditionMail` with `htmlString`, so they cannot embed anything today.
- `BrandLogo.vue` and the kit SVGs exist for the app; the public pages are Blade and need the same logos without Vue.
- Newsletter public-page settings live on the `newsletters` row and are saved by `NewsletterSettingsController::profile`.

## Goals / Non-Goals

**Goals:**
- One brand frame for the mail, the edition page and the overview page, matching the examples in `openspec_screenshot/newsletter_overview_page/`.
- Date and online link at the top of the mail; brand footer at the bottom.
- List or gallery for editions, chosen in settings.

**Non-Goals:**
- Redesigning the templates (layouts, colours, fonts); later change.
- Per-edition images and their upload; the gallery uses a fallback until then.
- Breadcrumbs, search, likes, author block or share buttons seen in the reference screenshots.
- Changing the stored HTML of already-sent editions.

## Decisions

1. **Markers delimit the template content in the stored HTML.** The mail view wraps the template content in `<!--content-->…<!--/content-->`, next to the existing markers, and puts the date line in `<!--meta-->…<!--/meta-->` and the brand footer in `<!--brand-footer-->…<!--/brand-footer-->`. `public()` removes the meta line and the brand footer and the page frame supplies its own date and footer. Editions sent earlier lack the markers; `public()` already falls back to the whole body for them, and they simply get no duplicate date. *Alternative:* render a separate public document from the snapshot — rejected: the snapshot lacks the `html` of the exact sent mail, and "as sent" is a spec guarantee.
2. **"View online" is decided at send time.** The renderer receives the edition's public URL when the newsletter page is on and the edition is published; otherwise it renders only the date. The link is stored in the HTML. If the owner later hides the edition or switches the page off, the link 404s — accepted, as for any sent mail. The send date is the render date (the edition's `sent_at` is set at the same moment).
3. **Footer logo is embedded at send time, from a marker.** The stored HTML holds `[[brand-symbol]]` as the image `src`; `NewsletterEditionMail` replaces it per message with `$message->embed(resource_path('images/brand/mail/symbol-white.png'))` (a callback on the Mailable, as `AccountMail` does). Preview replaces it with the app's logo URL; the public page removes the whole footer. *Alternative:* data URI — rejected: stripped by Gmail and Outlook.
4. **Footer address.** Reuse `AccountMail::FOOTER_ADDRESS` so there is a single address to replace at go-live. The template's own footer text (the curator's address and notes) and the unsubscribe link stay above the brand footer, unchanged. Assumption to confirm: "the address" in the request means Digest Loom's, as in the account-email footer, not an additional curator address.
5. **Shared Blade partials for the public pages:** `newsletter/partials/header` (logo left, `Get started` right) and `footer` (logo, tagline, rule, copyright), included by `layout.blade.php`. Logos come from the kit SVGs; both variants are rendered and switched with the `dark:`/`data-theme` utilities the app already uses, so no script is needed. The overview shows the header image instead of the header when one is set; editions always show the header. The coloured banner and the `$accent`/luminance code are removed from the layout, since nothing else uses it.
6. **Edition page box.** The existing bordered box gets the date at its top right (`<time>`), above the stored content. Neighbour links and the subscribe teaser remain below it.
7. **Gallery data.** The controller adds `picture` per edition: the first non-null `picture` in `snapshot['items']`, else `null`; the view shows a brand placeholder block for `null`. Images are the already-public item pictures, `loading="lazy"`, with alt text empty (the title is the link text). Grid: one column on a phone, two from `sm` (the page's content column is 3xl wide, so three would be cramped). The list view is untouched.
8. **Setting.** New `archive_layout` string column on `newsletters`, default `list`, validated `in:list,gallery`, saved with the other profile fields and shown in `NewsletterSettings.vue` as a two-option control next to the public-page toggle; added to the account export.

## Risks / Trade-offs

- Stored HTML gains markers and a placeholder; a regex mistake in `public()` could show the mail's date line twice or leak the brand footer. Mitigated by tests on new and old (marker-less) fixtures.
- Gmail clips messages over ~102 KB; the footer adds little, but long editions are already near it. Not addressed.
- Dark-mail clients may invert the white footer logo on the teal band; the band's own background colour is set inline, as in the account footer.
- Gallery without per-edition images will often show placeholders; acceptable until the upload change.
- `FOOTER_ADDRESS` is still a placeholder; real mail must not go out before `rss-mx9.2`.
