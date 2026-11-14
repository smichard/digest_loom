# Design

## Context

The settings form lives in `resources/js/Parts/NewsletterSettings.vue` and saves `name`, `introduction` and `archive_public` through `NewsletterSettingsController::saveProfile` and `NewsletterProfile::save`. The header image is a separate upload (`NewsletterHeaderImage`, own routes, stored under `newsletter-headers/<id>/`, deleted with the newsletter) and needs a saved newsletter first. The "Name" field also shows `Sender:` and `Archive:` address lines. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- Add author name, picture and LinkedIn link with the same safety and lifecycle as the header image.
- Show the byline on the public page, public edition pages and the edition mail.

**Non-Goals:**
- Changing the From name, sender address, archive link or the `name` column.
- Fetching a picture from LinkedIn, or verifying the profile exists.

## Decisions

- **Columns on `newsletters`**: `author_name` (string 60, nullable), `author_linkedin` (string 200, nullable), and `author_picture`, `author_picture_ext` (nullable). Alternative: a separate table, rejected as there is one author per newsletter.
- **Name and LinkedIn go through `saveProfile`**, as they are plain text saved with the Save button. `NewsletterProfile::save` takes them as extra values; the empty string becomes null. Alternative: separate endpoints, rejected as extra round trips for two text fields.
- **Picture is its own upload**, like the header image: `POST` and `DELETE /settings/newsletter/author-picture`, handled by a new `NewsletterAuthorPicture` class beside `NewsletterHeaderImage`, reusing its checks (type by content, 2 MB, decode and re-encode to drop metadata, random file name so caches never serve an old picture). It centre-crops to a square and stores 96 and 256 pixel versions under `newsletter-authors/<id>/`; the small one is used in mail, the larger on pages. Alternative: bundle into the save request, rejected because the header image already established the separate-upload pattern and file validation errors read better per field.
- **LinkedIn validation** in the controller with a single pattern: `https` scheme, host `linkedin.com` or `*.linkedin.com`, path starts `/in/`. It is rendered only as an `href` after this check, with `rel="noopener"`, which closes `javascript:` and look-alike hosts.
- **Settings layout**: the field is relabelled "Newsletter Title" and the `Archive:` line is dropped (the `Sender:` line and the public address block stay). The intro paragraph is reworded to say the title is the sender name and the archive heading. New fields follow `Description` in the order name, picture, LinkedIn. The picture block sits inside the same `<section>` as the header image, so the Save button covers the text fields only; the picture uploads immediately like the header image.
- **Byline rendering**: the author is part of the edition's snapshot (so a sent edition's stored page shows the byline it was sent with) and is rendered in the HTML and text mail; the overview page shows an author block from the current values. Both show only what is set. Mail uses an absolute picture URL (as the header image does through `MailUrl`) and the text mail prints the name and the LinkedIn address.
- **Lifecycle**: account deletion, newsletter removal and data export handle the author picture wherever they handle the header image.

## Risks / Trade-offs

- [Editions sent before this change have no byline] → Acceptable: their stored pages stay as sent.
- [Square crop may cut a face in a very wide photo] → Centre crop and a 200 pixel minimum; owners can pre-crop.
- [Public pages are cached] → Random picture file names change the URL on every upload, and the page cache is cleared the same way a header change clears it.
