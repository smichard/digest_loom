# feed-favicons Specification

## Purpose
Defines how the application finds, fetches and stores the website icon for each feed, and how that icon is shown in place of a missing post thumbnail.

## Requirements

### Requirement: Feed favicon is fetched from the feed's website
For each feed, the system SHALL find the site icon of the feed's website. If a picture origin is set for the feed (Settings → Feeds), that site's origin is used. A feed is shared by all its followers, and so is its favicon: when several followers set a picture origin, the one of the longest follower (the oldest non-empty one) SHALL be used, whichever follower's visit or the scheduler triggers the refresh. Otherwise the website is the origin of the newest post's URL, or the feed URL's origin if the feed has no posts. It SHALL prefer the largest icon declared in the page's `<link rel="…icon">` tags and fall back to `/favicon.ico`.

#### Scenario: Declared icons
- **WHEN** the site's home page declares a 32×32 `icon` and a 180×180 `apple-touch-icon`
- **THEN** the 180×180 icon is stored as the feed's favicon

#### Scenario: No declared icon
- **WHEN** the site's home page declares no icon and `/favicon.ico` returns an image
- **THEN** `/favicon.ico` is stored as the feed's favicon

#### Scenario: Feed served from a different host than its articles
- **WHEN** a feed URL is on `feeds.example-cdn.com` and its newest post links to `https://www.example.com/article`
- **THEN** the favicon is looked up on `https://www.example.com`

#### Scenario: Configured site
- **WHEN** a Google News search feed for Acme has the picture origin `https://www.example.com/insights/`
- **THEN** the favicon is looked up on `https://www.example.com`, not on news.google.com

#### Scenario: Followers with different picture origins
- **WHEN** Alice has followed a feed with picture origin `https://www.example.com` since before Bob followed it with picture origin `https://bob.example`
- **THEN** refreshes triggered by Alice, by Bob and by the scheduler all use `https://www.example.com`, and Bob's origin does not change the favicon Alice sees

### Requirement: Favicons are stored locally and fetched safely
Favicons SHALL be stored by the application and served from its own storage, so readers' browsers never contact third-party favicon services. Favicon requests SHALL follow the same private network and redirect checks as thumbnail requests. Only PNG, JPEG, GIF, WebP and ICO images up to 1 MB SHALL be stored. SVG SHALL be rejected.

#### Scenario: SVG icon rejected
- **WHEN** the only declared icon is an SVG file
- **THEN** no SVG is stored, and `/favicon.ico` is tried instead

#### Scenario: Private address
- **WHEN** the feed's website resolves to a private network address
- **THEN** no favicon request is made

### Requirement: Favicon lookups are limited
The system SHALL look up a feed's favicon at most once every 7 days, whether or not the lookup succeeded. It SHALL only look up favicons when post thumbnail loading is enabled (`APP_LOAD_POST_THUMBNAILS`).

#### Scenario: Recent failed lookup
- **WHEN** a feed's favicon lookup found no icon 2 days ago and the feed is refreshed
- **THEN** no new favicon lookup is made

#### Scenario: Thumbnails disabled
- **WHEN** `APP_LOAD_POST_THUMBNAILS=false` and a feed is refreshed
- **THEN** no favicon lookup is made

### Requirement: Favicon replaces the missing thumbnail on placeholder tiles
In flip view and grid view, a post without a thumbnail whose feed has a favicon SHALL show the favicon centered on its placeholder tile. The post title and feed name SHALL stay readable. Posts with a thumbnail, and the card, list and compact views, SHALL be unchanged.

#### Scenario: Flip view tile without a thumbnail
- **WHEN** a post without a thumbnail from a feed with a favicon appears in flip view
- **THEN** the tile shows the feed's favicon in its center on the placeholder background, along with the post title and feed name

#### Scenario: Feed without a favicon
- **WHEN** a post has no thumbnail and its feed has no favicon
- **THEN** the tile shows today's colored placeholder

#### Scenario: Post with a thumbnail
- **WHEN** a post has a thumbnail
- **THEN** the thumbnail is shown and the favicon is not

### Requirement: Favicon size suits the tile
The favicon SHALL be displayed at a size that grows with the tile: up to 54 px on small tiles, 72 px on medium tiles, and 108 px on large and extra-large flip tiles and grid tiles. It SHALL shrink to fit the space between the title and the feed name, keep a square aspect ratio, and sit on a light rounded backdrop so dark icons stay visible.

#### Scenario: Large flip tile
- **WHEN** a post without a thumbnail is shown on an extra-large flip tile
- **THEN** its feed favicon is shown at 108 × 108 px, centered

#### Scenario: Short tile
- **WHEN** a large tile is too short for a 108 px icon between the title and the feed name (for example on a phone in landscape)
- **THEN** the icon shrinks to the available height, stays square and does not overlap the title

#### Scenario: Small flip tile
- **WHEN** a post without a thumbnail is shown on a small flip tile
- **THEN** its feed favicon is shown at 54 × 54 px and does not overlap the title text

#### Scenario: Grid tile
- **WHEN** a post without a thumbnail is shown in grid view on a wide screen
- **THEN** its feed favicon is shown at up to 108 × 108 px and stays within the placeholder

### Requirement: Aggregator links do not give a favicon
Without a picture origin, the system SHALL NOT use news.google.com as a feed's website. Such feeds SHALL have no favicon and show the plain placeholder. A Google favicon stored earlier SHALL be removed at the next favicon check.

#### Scenario: Google News feed without site
- **WHEN** a feed's posts link to `https://news.google.com/rss/articles/…` and no follower set a picture origin for the feed
- **THEN** no favicon lookup is made, the feed has no favicon, and its tiles show the colored placeholder

#### Scenario: Previously stored Google favicon
- **WHEN** a Google News feed without a picture origin already has the Google favicon stored and its favicon check is due
- **THEN** the stored favicon is removed

### Requirement: Changing the configured site triggers a new lookup
When a feed's configured site differs from the site its last favicon lookup used (including adding or removing the picture origin), the next refresh of that feed SHALL look up the favicon again, regardless of the 7-day limit.

#### Scenario: Site added to an existing feed
- **WHEN** the picture origin `https://www.example.org` is added to the Initech-News feed, whose favicon was checked 1 day ago
- **THEN** the next refresh of that feed looks up the favicon on `https://www.example.org`

#### Scenario: Site unchanged
- **WHEN** a feed's picture origin is unchanged and its favicon was checked 2 days ago
- **THEN** no new favicon lookup is made at the next refresh

### Requirement: A changed favicon is shown without a stale cache
When a feed's stored favicon is replaced, readers SHALL see the new icon on the next page load without clearing their browser cache, even if the new icon is stored under the same file path.

#### Scenario: New icon under the same path
- **WHEN** a feed's Google `.ico` favicon is replaced by the site's own `.ico` favicon at the same storage path
- **THEN** the next page load requests the icon under a new URL and shows the new icon
