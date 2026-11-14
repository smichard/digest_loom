# Tasks

## 1. Move the details to the account

- [x] 1.1 Add a migration that adds the four author columns to `users`, copies them from each user's newsletter and drops them from `newsletters`, with a working `down()`; verify with a migration test that values and picture paths survive both directions and `php artisan migrate` runs on SQLite and the other supported databases
- [x] 1.2 Read the byline from the user in `NewsletterProfile::author()`, the profile props, `NewsletterRenderer`, `NewsletterArchiveController`, the data export and `AccountDeleter`; verify the existing byline tests (mail, edition page, public page, export, deletion) pass with the details set on the user

## 2. Account endpoints

- [x] 2.1 Add `PUT /settings/account/author` for name and LinkedIn with the current validation and messages, answering 404 when the user has no newsletters; verify tests for save, clear, too long, wrong LinkedIn address and the 404
- [x] 2.2 Move picture upload and removal to `POST` and `DELETE /settings/account/author-picture` on the user, with no saved newsletter needed and new files under `author-pictures/<user id>/`; verify the picture tests (type, size, minimum side, replace, remove, other user) pass, including an upload before any newsletter title exists
- [x] 2.3 Remove the author fields from the newsletter profile save, its props and the old newsletter picture routes; verify the newsletter profile tests no longer mention the author and the old routes answer 404

## 3. Account menu

- [x] 3.1 Add "Your name", "Profile picture" and "LinkedIn profile" to the Account menu in `Settings.vue` between the change-email form and the time zone, shown only when the user has newsletters; verify with a browser check on the menu order and a JS or feature test that the section is absent without newsletters
- [x] 3.2 Remove the three fields and the picture hint from `NewsletterSettings.vue`; verify the Newsletter menu shows the title, description, archive options and header image only, and the front-end build and JS tests pass

## 4. Documentation and wrap-up

- [x] 4.1 Move the README's Newsletter "Author" bullet to the Account description and note the two picture folders; verify the README matches the menu and routes
- [x] 4.2 Send a newsletter edition to a test address on an account whose details were set before the migration and one set afterwards; verify both mails show the same byline, the Newsletter menu has no author fields and the full PHP and JS suites plus `openspec validate move-author-profile-to-account-settings --strict` pass

## Workflow follow-up

- Archive `add-newsletter-author-profile` before applying this change, because the deltas here modify requirements that change adds.
- Archive this change after the project's review requirements are satisfied.
