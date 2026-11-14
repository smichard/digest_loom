# Proposal

## Why

"Your name", the profile picture and the LinkedIn profile describe the person, not the newsletter, yet they sit in the Newsletter settings menu below the title and description. They belong with the other personal details in the Account menu, and they should not need a saved newsletter title before a picture can be added.

## What Changes

- The Account menu gets the three fields, in this order, directly below the email and above the time zone: "Your name", "Profile picture" and "LinkedIn profile". They look and validate as they do today (name up to 60 characters, JPEG/PNG/WebP picture of at least 200 pixels, LinkedIn address on `linkedin.com` under `/in/`).
- The three fields leave the Newsletter settings menu, which keeps the title, description, archive options and header image.
- The details are stored on the account instead of on the newsletter. Existing values move over with their picture files, so nobody has to enter them again.
- Sending is unchanged for the reader: the edition mail, the edition's public page and the newsletter's public page show the same byline, now read from the account. An edition keeps the byline it was sent with.
- The picture can be added without having saved a newsletter title.
- The fields are shown only to accounts that have newsletters (the installation offers them and the plan includes them), since they have no other use.
- **Not changed:** the byline layout, the sender name and address, the archive links, the data export keys.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `authentication`: the Account menu shows the author details between the email and the time zone.
- `newsletter-public-page`: the owner sets name, picture and LinkedIn profile in the Account menu, not the Newsletter menu, and the picture no longer needs a saved title.
- `newsletter`: editions take the byline from the account's author details.

## Impact

- Database: three nullable author columns and picture metadata move from `newsletters` to `users` (migration copies, then drops them).
- Code: `Settings.vue` and `NewsletterSettings.vue`, `AccountController` (props, save, picture upload and removal), `NewsletterSettingsController`, `NewsletterProfile`, `NewsletterAuthorPicture`, `NewsletterRenderer`, `NewsletterArchiveController`, `AccountDeleter`, the data export, `routes/web.php`, and the tests for each.
- Routes: the author picture routes and the author fields of the newsletter profile save move under `/settings/account`.
- README: the Newsletter section's "Author" bullet moves to the Account description.
- Sequencing: this builds on `add-newsletter-author-profile`, which is complete but not archived. Archive it first, because the deltas here modify the requirements that change adds.
