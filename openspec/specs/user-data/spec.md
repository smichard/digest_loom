# user-data Specification

## Purpose
Each signed-in user has their own feeds, stars, share list and settings within one installation, while each feed URL is fetched only once.

## Requirements

### Requirement: All data belongs to one user
Feeds, starred posts, the share list and all settings SHALL belong to exactly one user. A user SHALL NOT be able to see, change or remove another user's data through any page or endpoint.

#### Scenario: Isolation of stars
- **WHEN** user A stars a post and user B opens the starred view
- **THEN** user B doesn't see the post

#### Scenario: Isolation by URL
- **WHEN** user A and user B both star the same post URL and user A unstars it
- **THEN** the post is still starred for user B, with its thumbnail

#### Scenario: Isolation of the share list
- **WHEN** user B sends `DELETE /share` with the URL of a post on user A's share list
- **THEN** user A's share list is unchanged

### Requirement: A feed URL is fetched once
A feed URL followed by several users SHALL be fetched and stored once. Each user SHALL see its posts with their own feed name, colour and tags. Feed URLs that no user follows SHALL NOT be fetched.

#### Scenario: Same feed, two names
- **WHEN** user A follows `https://example.com/feed.xml` as "Example" with tag `news` and user B follows it as "Ex" with tag `tech`
- **THEN** one fetch stores the posts once, user A sees them under "Example" in `#news`, and user B sees them under "Ex" in `#tech`

#### Scenario: Unfollowed feed
- **WHEN** the last user removes a feed URL
- **THEN** the scheduled update no longer fetches it

### Requirement: New users start empty
A user without feeds SHALL see a notice in the posts views pointing to Settings → Feeds, instead of posts.

#### Scenario: First login
- **WHEN** a new user signs in for the first time
- **THEN** the home page shows "No feeds yet." with a link to `/settings/feeds`

### Requirement: Upgrades start blank
Upgrading to this version SHALL NOT carry over starred posts, the share list, saved settings or `feeds.txt` from earlier versions.

#### Scenario: Upgrade
- **WHEN** an installation with stars and a `feeds.txt` is upgraded and a user signs in
- **THEN** they have no stars, no share list entries, default settings and no feeds
