# Proposal

## Why

The owner can only find the newsletter's public page in Settings → Newsletter. On the newsletter page, where they curate editions, there is no way to open it.

## What Changes

- Add a link **View Newsletter Online** to the sidebar of the newsletter page (`resources/js/Pages/Newsletter.vue`), directly above the "Past editions" heading. It opens the public page in a new tab (`target="_blank"`, `rel="noopener"`) and shows only this text, not the address.
- `NewsletterController::index` passes the page's address as a new prop `public_url` (built with `NewsletterArchiveController::url()`), or `null` while the public page is off or the newsletter has no public ID.
- Assumptions:
  - "The newsletter overview" is the public page at `/newsletter/<id>/<name>`, not the editions list.
  - The link is hidden while the public page is off, because the page answers 404 then. The address is the same one the settings menu shows.
  - The existing `archive_public` prop stays as is.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `newsletter-public-page`: adds a requirement that the newsletter page links to the public page.

## Impact

`app/Http/Controllers/NewsletterController.php`, `resources/js/Pages/Newsletter.vue`, `tests/Feature/Newsletter/PublishEditionTest.php` (prop checks), `README.md` (one sentence). No route, dependency or data change.
