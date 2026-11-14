# Design

## Context

The author details are columns on `newsletters` (`author_name`, `author_linkedin`, `author_picture`, `author_picture_ext`). They are saved with the newsletter profile (`NewsletterSettingsController::saveProfile` through `NewsletterProfile::save`), the picture has its own routes and `NewsletterAuthorPicture`, which needs a saved newsletter and stores files under `newsletter-authors/<public id>/`. Readers get the byline from `NewsletterProfile::author()`, which `NewsletterRenderer::snapshot` freezes into each edition and `NewsletterArchiveController` shows on the public page. The Account menu is in `Settings.vue` (email form, then the time zone form) and is served by `AccountController`. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- Edit the three fields in the Account menu, between the email and the time zone, and remove them from the Newsletter menu.
- Keep every reader-facing byline as it is, and keep existing values and pictures.

**Non-Goals:**
- Changing validation, the picture sizes, the byline layout or the sender.
- A separate author per newsletter. There is one newsletter per user.

## Decisions

**Store the details on `users`.** The Account menu exists without a newsletter, and the picture upload currently returns 404 until a title is saved. Keeping the columns on `newsletters` would force the Account save to create a half-empty newsletter row, or to refuse until one exists. Alternative: keep the columns and add Account routes that write to the newsletter. Rejected for exactly that coupling. The migration adds `author_name`, `author_linkedin`, `author_picture` and `author_picture_ext` to `users`, copies each newsletter's values to its owner, then drops them from `newsletters`; `down()` reverses it.

**Picture files stay where they are.** The copied `author_picture` base path keeps pointing at `newsletter-authors/<public id>/…`, so no file moves, sent editions' stored image links keep working and the migration touches no storage. New uploads go to `author-pictures/<user id>/<random>-<size>.<ext>`. `NewsletterAuthorPicture::paths()` already derives file names from the stored base and extension, so it serves both locations. Alternative: move the files during the migration. Rejected: it breaks addresses already frozen into sent editions and adds a failure mode to a schema migration.

**Routes move under `/settings/account`.** `PUT /settings/account/author` saves name and LinkedIn, `POST` and `DELETE /settings/account/author-picture` handle the picture, handled by `AccountController` with the validation rules and messages unchanged. The old newsletter picture routes are removed and the newsletter profile save stops accepting the author fields. They are removed rather than kept as aliases because the only client is the bundled front end. The new routes answer 404 when `Newsletters::availableFor($user)` is false, like the Newsletter menu.

**Visible only with newsletters.** The three fields have no use otherwise, so the Account menu shows them when `Newsletters::availableFor($user)` is true, which is also what lets the 404 above stay consistent. Values entered while a plan was active are kept if it later lapses.

**The byline reads from the user.** `NewsletterProfile::author()` takes the user's columns instead of the newsletter's; its return shape, the snapshot in `NewsletterRenderer` and the archive controller stay as they are, so the mail, the edition page and the public page need no template change. A sent edition keeps its frozen snapshot.

**Export and deletion keep their shape.** The export's `newsletter` object keeps the keys `author_name`, `author_linkedin` and `author_picture`, filled from the user, to avoid a format change. `AccountDeleter` reads the picture paths from the user, so files in both folders are removed.

**Front end.** The author block is lifted out of `NewsletterSettings.vue` into the Account menu, between the change-email form and the time zone form. It saves with its own button so a change to the name does not depend on the time zone form, and the picture uploads immediately as it does today. The newsletter menu loses the three fields and its "Save a title first, then add a picture" hint for the picture.

## Risks / Trade-offs

- [A migration that copies and drops columns] → copy first and verify row counts in a test before the drop, ship a working `down()`, and run it on SQLite and the other supported databases.
- [Two storage folders for pictures] → documented in the code comment on `NewsletterAuthorPicture`; old files disappear when the owner next replaces or removes the picture, or deletes the account.
- [A sent edition's frozen picture URL breaks when the owner replaces the picture and the old files are deleted] → this is how it already behaves; it is not made worse here.
- [Users without a plan see nothing and can't edit the details] → intended; their values stay stored.
- [Old clients posting the author fields to the newsletter profile] → ignored by validation, and the only client is the bundled front end.
