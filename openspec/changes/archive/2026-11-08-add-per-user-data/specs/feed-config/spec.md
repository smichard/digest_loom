# Spec Delta

## Purpose

Feeds are managed per user in the browser and stored in the database. The plain-text feeds file and its line format are no longer used.

## ADDED Requirements

### Requirement: Feeds are stored per user
Saving the Feeds menu SHALL store the signed-in user's feed list in the database, replacing their previous list. It SHALL NOT read or write any file. Other users' feed lists SHALL be unaffected. A feed's tags SHALL be stored and exposed as an ordered list.

#### Scenario: Save
- **WHEN** a user saves three feed rows
- **THEN** their feed list holds exactly those three feeds in that order, and other users' lists are unchanged

#### Scenario: Restart
- **WHEN** the container is recreated with the same storage volume
- **THEN** each user's Feeds menu shows the same rows as before

#### Scenario: Tag order
- **WHEN** a user saves a feed with the tags `b, a`
- **THEN** the page data lists the feed's tags as the JSON array `["#b", "#a"]`

### Requirement: Colour and hidden flag are editable
Each feed row SHALL offer a colour (empty for the default) and a "Hidden" checkbox. A colour SHALL be a CSS colour value. Invalid values SHALL be rejected with an error next to the field and nothing saved. Hidden feeds SHALL be left off the home page but shown through tag and feed filters, as before.

#### Scenario: Set colour and hidden
- **WHEN** a user sets the colour `#0078b9` and ticks "Hidden" on a feed and saves
- **THEN** its posts use that colour and don't appear on the home page, but appear under the feed's tag

### Requirement: Feeds menu lists the user's feeds as rows
The Feeds menu of the settings page SHALL show every feed in the signed-in user's feed list as one editable row, in saved order, including hidden feeds. Each row SHALL have six fields:
- Title.
- Tags: written without `#`, separated by `, `.
- Feed URL.
- Picture origin: the website used for the feed's favicon, empty when none is set.
- Colour: empty for the default.
- Hidden: a checkbox.

Title, Tags and Feed URL SHALL be marked as required.

#### Scenario: Existing feed shown as a row
- **WHEN** a user's feed list contains the feed `https://news.google.com/rss/search?q=Acme` titled `Acme News` with the tags `#acme` and `#news` and the picture origin `https://www.example.com`
- **THEN** a row shows the title `Acme News`, the tags `acme, news`, that URL and the picture origin `https://www.example.com`

#### Scenario: Empty list
- **WHEN** a user has no feeds
- **THEN** the Feeds menu shows no rows and offers to add one

## MODIFIED Requirements

### Requirement: Feed rows can be added and removed
The Feeds menu SHALL let a user add a new empty row at the end of the list and remove any row. Changes SHALL only take effect when the user saves.

#### Scenario: Add a feed
- **WHEN** a user adds a row, fills in title `Tech News`, tags `tech`, URL `https://example.com/feed.xml`, and saves
- **THEN** the feed is listed in that user's posts views' sidebar on the next page load, with the tag `#tech`

#### Scenario: Remove a feed
- **WHEN** a user removes a row and saves
- **THEN** that feed no longer appears in that user's posts views

#### Scenario: Leave without saving
- **WHEN** a user adds a row and leaves the page without saving
- **THEN** the user's feed list is unchanged

### Requirement: Feed rows are validated before saving
Saving SHALL store nothing and show an error at each invalid field when any row fails one of these checks:
- Title, Tags or Feed URL is empty.
- Feed URL or picture origin is not an `http` or `https` URL, or contains whitespace.
- A tag contains whitespace or a `#` after its start.
- The colour is set and is not a valid CSS colour value.
- Two rows have the same Feed URL.

The picture origin and the colour MAY be empty.

#### Scenario: Missing tags
- **WHEN** a row has a title and URL but an empty Tags field and the user saves
- **THEN** nothing is saved and the Tags field of that row shows that it is required

#### Scenario: Invalid URL
- **WHEN** a row's Feed URL is `example.com/feed`
- **THEN** nothing is saved and the URL field shows that it must start with `http://` or `https://`

#### Scenario: Invalid picture origin
- **WHEN** a row's picture origin is `example.com`
- **THEN** nothing is saved and the picture origin field shows that it must start with `http://` or `https://`

#### Scenario: Duplicate URL
- **WHEN** two rows have the same Feed URL
- **THEN** nothing is saved and the second row's URL field shows that the feed is already listed

#### Scenario: Optional picture origin
- **WHEN** a row has title, tags and URL and an empty picture origin
- **THEN** it is saved without a picture origin

#### Scenario: Brackets in a title
- **WHEN** a row's title is `News [EU]`
- **THEN** it is saved with that title

## REMOVED Requirements

### Requirement: Feeds menu lists the configured feeds as rows
**Reason**: Described rows read from the feeds file. Replaced by "Feeds menu lists the user's feeds as rows", which reads the user's list from the database and adds the colour and hidden fields.
**Migration**: None.

### Requirement: Saving writes the feeds file
**Reason**: Feeds are stored per user in the database. There is no feeds file any more.
**Migration**: Re-enter feeds under Settings → Feeds after upgrading. The upgrade starts blank.

### Requirement: Saving keeps colours and hidden flags
**Reason**: Colour and hidden flag are now edited in the Feeds menu itself, so they no longer need to be preserved from a file.
**Migration**: None. Set colour and hidden in the Feeds menu.

### Requirement: Fields are separated by any whitespace
**Reason**: There are no feed lines to split any more. Each field has its own input in the Feeds menu.
**Migration**: None.

### Requirement: Tags are an ordered list
**Reason**: Described the parsing of tags from a feed line. Tag order is now covered by "Tags are entered comma-separated" and "Feeds are stored per user".
**Migration**: None.

### Requirement: Feed line can name the feed's website
**Reason**: The `site=` token belonged to the line format. The picture origin is now its own field, validated by "Feed rows are validated before saving".
**Migration**: Enter the website in the picture origin field.

### Requirement: Site token survives config round trips
**Reason**: There is no text config that could be written back or URL-encoded any more.
**Migration**: None.
