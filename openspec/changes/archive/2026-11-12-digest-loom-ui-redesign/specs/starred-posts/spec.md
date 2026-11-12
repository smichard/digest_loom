# Spec Delta

## RENAMED Requirements

- FROM: `### Requirement: Sidebar links to the share list`
- TO: `### Requirement: Navigation links to the share list`

## MODIFIED Requirements

### Requirement: Starred view lists starred posts
The navigation (the sidebar on desktop, the bottom bar on a phone and the flip view drawer) SHALL contain a `Starred` link with the number of starred posts on the server. It SHALL open a view at `/starred` listing all starred posts in the current layout, most recently starred first. Posts unstarred in this view SHALL disappear from it. With no starred posts the view SHALL say so. Changes made on another device SHALL appear after the page is reloaded.

#### Scenario: Open the starred view
- **WHEN** the server holds 3 starred posts and a reader clicks `Starred - 3` in the navigation
- **THEN** `/starred` shows those 3 posts, the most recently starred first

#### Scenario: Unstar in the starred view
- **WHEN** a reader unstars a post in the starred view
- **THEN** it is removed from the list and the count drops by one

#### Scenario: Empty
- **WHEN** a reader opens `/starred` and the server holds no starred posts
- **THEN** the view says there are no starred posts

#### Scenario: Flip view
- **WHEN** the starred view is opened while the flip layout is selected
- **THEN** the starred posts are shown as flip tiles, without next/previous server page tiles

### Requirement: Navigation links to the share list
The navigation of every posts view (home, tag, feed and starred, and the flip view drawer) SHALL show a `Share List - N` link, where N is the number of listed posts, directly after the `Starred - N` link and in the same size. The link SHALL open the share view. In the bottom bar of a phone the item SHALL be labelled `Share List` with the count as a badge whose accessible name reads `Share List - N`.

#### Scenario: In the starred view
- **WHEN** a reader opens the starred view
- **THEN** a `Share List - N` link appears after `Starred - N`, and clicking it opens `/share`

#### Scenario: Home view
- **WHEN** a reader opens the home view
- **THEN** a `Share List - N` link appears after `Starred - N`, and clicking it opens `/share`

#### Scenario: On a phone
- **WHEN** a reader opens the home view at phone width
- **THEN** the bottom bar has a `Share List` item with a count badge, and activating it opens `/share`

### Requirement: Starred link shows the count after a dash
The navigation's starred link SHALL read `Starred - N`, where N is the number of starred posts. In the bottom bar of a phone the item SHALL be labelled `Starred` with the count as a badge whose accessible name reads `Starred - N`.

#### Scenario: Seven starred posts
- **WHEN** seven posts are starred and a reader opens any posts view
- **THEN** the navigation shows `Starred - 7`

#### Scenario: On a phone
- **WHEN** seven posts are starred and a reader opens any posts view at phone width
- **THEN** the bottom bar's starred item shows the count 7 and is announced as `Starred - 7`
