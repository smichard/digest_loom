# Proposal

## Why

People evaluating a feed reader arrive with a list of feeds from another reader, and they want to know they can leave with it. OPML is the standard way to move a feed list between readers. Without it, every new user has to retype their feeds row by row, and that friction comes at exactly the point where a hosted service wins or loses a sign-up.

## What Changes

- **Export OPML:** the Feeds menu offers "Export OPML", which downloads the user's saved feed list as an OPML 2.0 file.
  - Feeds are grouped into folders by their first tag, so other readers show sensible folders.
  - All tags, the colour and the hidden flag are kept in attributes, so a re-import into this application loses nothing.
- **Import OPML:** the Feeds menu offers "Import OPML" for a file from another reader.
  - The file's feeds are added as new rows to the editor and are not saved yet.
  - Folder names and categories become tags, and feeds already in the list are skipped.
  - A summary says how many were added, skipped as duplicates, or skipped as invalid.
  - The user reviews the rows and saves as usual, so the existing validation and the feed quota apply unchanged.
- **Browser-side parsing:** the uploaded file is parsed in the browser and never sent to the server.

## Capabilities

### New Capabilities
- `feed-opml`: exporting the feed list as OPML and importing OPML files from other readers into the feed editor.

### Modified Capabilities
- None. Saving, validating and limiting feeds (`feed-config`, `resource-limits`) stay as they are, because imported rows go through the normal save.

## Impact

- **Code:**
  - A new authenticated `GET /settings/feeds/opml` export route and its controller method.
  - Import parsing and mapping in a new frontend module.
  - Two buttons and an import summary notice in the Feeds menu of `Settings.vue`.
- **Dependencies:** none at runtime. Export uses PHP's XML writer; import uses the browser's `DOMParser`. The import tests use `jsdom` as a new dev dependency.
- **Security:**
  - Import adds no server endpoint, so there is no server-side XML parsing of user files.
  - The export contains only the user's own saved rows.
- **Relation to other changes:** independent of `add-email-account-foundation`, so it can ship first.
