# Proposal

## Why

The newsletter settings use one "Name" field for both the newsletter's title and the sender, and readers see no person behind the newsletter. Owners want to present themselves with their own name, a picture and their LinkedIn profile, and the settings show an "Archive:" address line that duplicates the public page address shown further down.

## What Changes

- Rename the settings field "Name" to "Newsletter Title". Behaviour is unchanged: the title is still the newsletter name, the email sender name and the archive heading.
- Remove the `Archive:` line under the title field. The `Sender:` address line stays, and the public address with `Copy` under `Publish public page` stays.
- Add three optional fields below `Description`, in this order: the owner's name ("Your name"), a profile picture upload, and a LinkedIn profile link.
- Show the owner's name, picture and LinkedIn link as an author byline on the public newsletter page, on public edition pages and in the edition mail. The mail's From name stays the Newsletter Title.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `newsletter`: the settings field is called "Newsletter Title" and no longer shows the archive link; sent editions carry the author byline.
- `newsletter-public-page`: the owner can set a name, a profile picture and a LinkedIn profile, which the public page shows as an author block.

## Impact

- Database: three new nullable columns for the author on `newsletters` (name, LinkedIn URL, picture reference), plus picture metadata.
- Code: `NewsletterSettingsController`, `NewsletterProfile`, the `Newsletter` model, a new picture handler beside `NewsletterHeaderImage`, `NewsletterSettings.vue`, the public archive and edition views, the newsletter mail views, account deletion and data export where the header image is already handled.
- Routes: a picture upload and removal route beside the header image routes; the profile save route accepts two more fields.
- No change to sender addresses, archive links or recipients.
