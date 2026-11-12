# starred-posts Specification

## Purpose
Lets a reader keep posts for later by starring them. Stars are stored in the reader's browser and listed in a dedicated view.

## Requirements

### Requirement: Posts can be starred and unstarred
Every post SHALL have a star control in card, list, compact, grid and flip layouts. Activating it SHALL star an unstarred post and unstar a starred one. Starred posts SHALL show a filled star; unstarred posts an outlined star. The control SHALL have an accessible label (`Star post` / `Unstar post`). In flip view, activating the star SHALL NOT open the post.

#### Scenario: Star in card view
- **WHEN** a reader clicks the outlined star on a post in card view
- **THEN** the star becomes filled and the post is starred

#### Scenario: Star on a flip tile
- **WHEN** a reader taps the star on a flip tile
- **THEN** the post is starred and the post link is not opened

#### Scenario: Same post elsewhere
- **WHEN** a post is starred and later shown again (another layout, page reload, or another tag view)
- **THEN** its star is shown filled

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

### Requirement: Starred posts are kept on the server
Stars SHALL be stored in the application database, keyed by post URL, with a copy of the post details needed to show it (as kept in the browser before). There SHALL be one list for the whole installation, shared by every browser and device. Starred posts SHALL remain listed after the post is pruned or its feed is removed. Only `http` and `https` URLs SHALL be stored.

#### Scenario: Star on one device, see it on another
- **WHEN** a reader stars a post on a phone and then opens the site on a laptop
- **THEN** the laptop shows the post's star filled and lists it under `Starred`

#### Scenario: Pruned post
- **WHEN** a starred post is deleted from the server by pruning
- **THEN** it still appears in the starred list with its title, link and feed name

#### Scenario: Container recreated
- **WHEN** the container is recreated with the same `/app/storage` volume
- **THEN** all stars are still present

#### Scenario: Unsafe URL rejected
- **WHEN** a star request arrives for the URL `javascript:alert(1)`
- **THEN** the server rejects it and nothing is stored

### Requirement: Starred thumbnails are kept
When a post with a thumbnail is starred, the server SHALL keep its own copy of the thumbnail image for as long as the post is starred, and the starred post SHALL show that copy. Pruning posts SHALL NOT delete it. Unstarring SHALL delete the copy. A post without a thumbnail, or whose thumbnail file is already gone, SHALL be starred without one.

#### Scenario: Thumbnail survives pruning
- **WHEN** a post with a thumbnail is starred and the post is later pruned together with its original thumbnail
- **THEN** the starred post still shows its thumbnail

#### Scenario: Unstar deletes the copy
- **WHEN** a starred post with a kept thumbnail is unstarred
- **THEN** the kept thumbnail file is deleted

### Requirement: Starring and unstarring update the server
Activating the star control SHALL update the button immediately and send the change to the server. Starring a post that is already starred, or unstarring one that is not, SHALL leave the list unchanged and not fail. If the server rejects the request or cannot be reached, the button SHALL return to its previous state without script errors. Star and unstar requests SHALL be protected against cross-site request forgery: a request without the site's CSRF token SHALL be rejected.

#### Scenario: Server unreachable
- **WHEN** a reader taps the star while the server cannot be reached
- **THEN** the star returns to its previous state and the page keeps working

#### Scenario: Cross-site request
- **WHEN** another website submits a star request to the reader without the CSRF token
- **THEN** the request is rejected and nothing is stored

#### Scenario: Star twice
- **WHEN** a star request arrives for a URL that is already starred
- **THEN** the list still contains that post once, with its original star time

### Requirement: Browser stars are imported once
When a browser that still holds stars in local storage from an earlier version opens the app, those stars SHALL be sent to the server once and added to the shared list, keeping their original star times. Posts already on the server SHALL not be duplicated or changed. After a successful import the browser's local copy SHALL be removed; if the import fails, the local copy SHALL be kept and the import retried on a later page load.

#### Scenario: First visit after the update
- **WHEN** a browser with 4 locally starred posts opens the app after the update
- **THEN** those 4 posts appear in the shared starred list and the browser's local stars are removed

#### Scenario: Two devices with overlapping stars
- **WHEN** a phone imports posts A and B and a laptop later imports posts B and C
- **THEN** the shared list contains A, B and C once each

#### Scenario: Import fails
- **WHEN** the server cannot be reached during the import
- **THEN** the local stars are kept and the import is tried again on the next page load

### Requirement: Starred posts show a share button
Every starred post SHALL show a share button immediately to the left of its star button, in the list, card, compact, grid and flip views. Posts that are not starred SHALL NOT show it. Starring a post SHALL show the button and unstarring SHALL hide it, both without a page reload.

#### Scenario: Starred post
- **WHEN** a starred post is shown in the list view
- **THEN** a share button appears directly left of its star

#### Scenario: Not starred
- **WHEN** a post that is not starred is shown in any view
- **THEN** no share button is shown for it

#### Scenario: Star a post
- **WHEN** a reader stars a post
- **THEN** the share button appears left of the star without a page reload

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

### Requirement: Stars are per user
Starring, unstarring and the starred view SHALL apply to the signed-in user only. Every device where the same user is signed in SHALL see the same stars. Browser stars imported from older versions SHALL be added to the signed-in user.

#### Scenario: Same user, two devices
- **WHEN** a user stars a post on their phone and reloads the starred view on their laptop
- **THEN** the post is listed

#### Scenario: Different users
- **WHEN** user A stars a post
- **THEN** the star button on that post is not filled for user B, and user B's starred count is unchanged

#### Scenario: Thumbnails per user
- **WHEN** users A and B star the same post and user A unstars it
- **THEN** user B's starred copy still shows its thumbnail
