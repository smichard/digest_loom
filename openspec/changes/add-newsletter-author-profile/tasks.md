# Tasks

## 1. Settings labels and archive line

- [x] 1.1 In `NewsletterSettings.vue`, relabel "Name" to "Newsletter Title", reword the intro paragraph and the `Choose a newsletter name first.` line to say title, and remove the `Archive:` line (keep `Sender:`). Verify in the browser and update `openspec`-covered component or feature tests that assert the old label.

## 2. Author name and LinkedIn

- [x] 2.1 Add a migration with `author_name`, `author_linkedin`, `author_picture`, `author_picture_ext` on `newsletters`, add them to `Newsletter::$fillable` and docblock, and verify `php artisan migrate` and rollback run.
- [x] 2.2 Extend `saveProfile`, `NewsletterProfile::save` and `NewsletterProfile::props` with name (max 60, message "The name can have at most 60 characters.") and LinkedIn (https, linkedin.com host, `/in/` path, max 200, specified message), empty becoming null. Add tests in `NewsletterProfileTest` for save, clear, too long, other host, `javascript:` and unchanged behaviour of title and description.
- [x] 2.3 Add the "Your name" field below `Description` and the LinkedIn field below the picture in `NewsletterSettings.vue`, in the specified order, with errors shown inline. Verify in the browser.

## 3. Profile picture

- [x] 3.1 Create `NewsletterAuthorPicture` (type by content, 2 MB, 200 px minimum, metadata stripped, square crop, 96 and 256 px versions under `newsletter-authors/<id>/`, random names, old files removed on replace) and verify with unit/feature tests for valid JPEG, PNG, WebP, GIF, fake `.jpg`, oversize and too small.
- [x] 3.2 Add `POST` and `DELETE /settings/newsletter/author-picture` routes and controller actions, 404 before the newsletter exists, inside the same middleware group as the header image routes. Add tests for owner only, upload, replace, remove and the 404.
- [x] 3.3 Add the picture block to `NewsletterSettings.vue` below the name field (preview, `Replace`, `Remove`, status text, "Save a title first" note). Verify upload and removal in the browser.

## 4. Showing the author

- [x] 4.1 Add a byline partial and use it on the public archive page and the public edition page; verify with tests for full, name only and nothing set, and for the `rel="noopener"` new-tab link.
- [x] 4.2 Use the byline in the edition mail (HTML and text) with absolute picture URLs while the From name stays the title; verify with `NewsletterRenderingTest` cases for full byline and none.
- [x] 4.3 Delete author picture files with the newsletter on account deletion and include author fields in the data export, mirroring the header image; verify with extensions to `NewsletterAccountDataTest`.

## 5. Specs and docs

- [x] 5.1 Run `openspec validate add-newsletter-author-profile` and the full test suite; update any README or user-facing help text that mentions the newsletter "Name" or the archive line.
