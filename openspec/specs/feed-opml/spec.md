# feed-opml Specification

## Purpose
Lets users bring their feed list from another reader and take it to another reader, using the OPML format that feed readers commonly exchange.

## Requirements

### Requirement: Export the feed list as OPML
The Feeds menu SHALL offer "Export OPML". It SHALL download the signed-in user's saved feed list, in saved order, as an OPML 2.0 file named `<app-name>-feeds-<YYYY-MM-DD>.opml`. Unsaved edits in the editor SHALL NOT be included.

#### Scenario: Download
- **WHEN** a user with three saved feeds chooses "Export OPML"
- **THEN** the browser downloads an OPML 2.0 file with three feed outlines in the saved order

#### Scenario: Unsaved rows
- **WHEN** a user adds a row in the editor without saving and exports
- **THEN** the file does not contain the unsaved row

#### Scenario: Only own feeds
- **WHEN** users A and B have different feed lists and A exports
- **THEN** the file contains only A's feeds

### Requirement: Exported outlines carry everything a re-import needs
Each feed SHALL be an outline with `type="rss"`, its title as `text` and `title`, its feed URL as `xmlUrl`, and its picture origin, if set, as `htmlUrl`. Feeds SHALL be nested in a folder outline named after their first tag. All tags, the colour and the hidden flag SHALL be kept in attributes that this application reads back on import.

#### Scenario: Folder by first tag
- **WHEN** a feed "Example" has the tags `news, tech`
- **THEN** it is exported inside a folder outline `news`, and re-importing the file gives it the tags `news, tech`

#### Scenario: Colour and hidden flag
- **WHEN** a hidden feed with colour `#0078b9` is exported and the file is imported into an empty list
- **THEN** the imported row is hidden and has colour `#0078b9`

### Requirement: Import OPML into the feed editor
The Feeds menu SHALL offer "Import OPML" for a file of at most 1 MB. Feeds from the file SHALL be appended as new rows in the editor without saving. The user SHALL save to keep them, and saving SHALL apply the usual validation and feed limit. The file SHALL NOT be uploaded to the server.

#### Scenario: Import then save
- **WHEN** a user imports a file with 10 feeds and saves
- **THEN** the 10 feeds are in their saved list

#### Scenario: Import without saving
- **WHEN** a user imports a file and leaves the page without saving
- **THEN** their saved feed list is unchanged

#### Scenario: Over the feed limit
- **WHEN** a user with 295 feeds and a limit of 300 imports 10 new feeds and saves
- **THEN** nothing is saved and the usual "You can follow at most 300 feeds." message is shown

#### Scenario: Too large
- **WHEN** a user picks a 3 MB file
- **THEN** nothing is added and the menu says "The OPML file is too large (at most 1 MB)."

### Requirement: Imported rows are mapped from the outline
Every outline with an `xmlUrl` SHALL become a row:

- Its title SHALL come from `text`, else `title`, else the feed URL's host.
- Its tags SHALL come from this application's tag attribute, else from the names of its enclosing folders and its `category` attribute.
- Whitespace in a tag SHALL become `-` and `#` SHALL be removed.
- A feed without any tag SHALL get the tag `imported`.

#### Scenario: Folders from another reader
- **WHEN** an OPML from another reader has a feed inside the folder `Tech News`
- **THEN** the imported row has the tag `Tech-News`

#### Scenario: No folder or category
- **WHEN** a feed outline sits at the top level without a category
- **THEN** the imported row has the tag `imported`

#### Scenario: Title fallback
- **WHEN** an outline has an `xmlUrl` of `https://blog.example.org/feed` and no `text` or `title`
- **THEN** the imported row's title is `blog.example.org`

### Requirement: Import skips duplicates and invalid entries and reports them
Import SHALL skip feeds whose URL is already in the editor or appears earlier in the file. It SHALL also skip outlines whose `xmlUrl` is not an `http` or `https` URL. It SHALL then show how many feeds were added, skipped as already listed, and skipped as invalid. A file that is not OPML SHALL add nothing and say so.

#### Scenario: Summary
- **WHEN** a file has 12 feeds, of which 3 are already in the list and 1 has a `feed://` URL
- **THEN** 8 rows are added and the menu says "Added 8 feeds. Skipped 3 already in your list and 1 invalid."

#### Scenario: Not OPML
- **WHEN** a user imports an HTML page renamed to `.opml`
- **THEN** nothing is added and the menu says "This file is not an OPML feed list."
