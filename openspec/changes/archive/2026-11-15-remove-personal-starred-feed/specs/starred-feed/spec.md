## RENAMED Requirements

- FROM: `### Requirement: The starred posts can be published as a feed without a token`
- TO: `### Requirement: The public feed carries no account detail`

## MODIFIED Requirements

### Requirement: Starred posts are published as an RSS feed
While the owner publishes the public feed, `GET /<id>/favorites.xml` SHALL return a valid RSS 2.0 document with the content type `application/rss+xml`. It SHALL contain one item per starred post of the owner, most recently starred first, and no post of another user. The feed is generated from the current star list on every request.

#### Scenario: Feed lists starred posts
- **WHEN** posts A (starred yesterday) and B (starred today) are starred and a client requests the published `/<id>/favorites.xml`
- **THEN** the response is RSS 2.0 with two items, B first and then A

#### Scenario: Empty list
- **WHEN** no posts are starred and a client requests the published `/<id>/favorites.xml`
- **THEN** the response is a valid RSS 2.0 feed with a channel and no items

#### Scenario: Two users
- **WHEN** user A has starred two posts, user B one, and user B's public feed is requested
- **THEN** the feed contains only user B's post

### Requirement: The feed follows starring and unstarring
A post SHALL appear in the public feed as soon as it is starred and SHALL be absent as soon as it is unstarred. The feed SHALL not be cached by the server.

#### Scenario: Star adds an item
- **WHEN** a reader stars post C and a client then requests the published `/<id>/favorites.xml`
- **THEN** the feed contains an item for C

#### Scenario: Unstar removes an item
- **WHEN** a reader unstars post A and a client then requests the published `/<id>/favorites.xml`
- **THEN** the feed contains no item for A

### Requirement: Feed items describe the starred post
Each item SHALL contain the post title, the post URL as `link`, the post URL as `guid` (`isPermaLink="true"`), the stored description as plain text, the star time as `pubDate` (RFC 822), and the name of the post's feed as `category`. The channel SHALL be titled `<APP_NAME> – Starred` and use absolute URLs that respect the reverse proxy host and path prefix. All text SHALL be XML-escaped.

#### Scenario: Item content
- **WHEN** the post `Rust 2.0 released` from feed `Tech News`, linking to `https://example.com/rust`, was starred at 2026-10-21 08:00 UTC
- **THEN** its item has that title, `link` and `guid` `https://example.com/rust`, `category` `Tech News` and `pubDate` `Wed, 21 Oct 2026 08:00:00 +0000`

#### Scenario: Special characters
- **WHEN** a starred post's title is `AT&T <beta> "test"`
- **THEN** the feed is well-formed XML and a feed reader shows the title `AT&T <beta> "test"`

#### Scenario: Behind a sub-path proxy
- **WHEN** the app runs behind a proxy at `https://example.org/rss/` with `X-Forwarded-Prefix: /rss`
- **THEN** the feed's self link starts with `https://example.org/rss/`

### Requirement: The public feed carries no account detail
While the owner publishes the page and its feed, the channel link of `/<id>/favorites.xml` SHALL be the public page, and its self link SHALL be its own address. The feed SHALL NOT contain any other account detail such as an email address or a token.

#### Scenario: Public feed
- **WHEN** a feed reader requests `/<id>/favorites.xml` while the page and feed are published
- **THEN** it gets the RSS feed of the owner's starred posts, whose channel link is `/<id>/favorites`

#### Scenario: Same content
- **WHEN** the owner stars an article
- **THEN** it appears in the public feed

#### Scenario: No token
- **WHEN** the public feed is read
- **THEN** neither its body nor its links contain the owner's email address or any token

#### Scenario: Not published
- **WHEN** the feed or the page is not published
- **THEN** `/<id>/favorites.xml` answers 404

## REMOVED Requirements

### Requirement: The feed can be discovered from the starred view
**Reason**: The head link announced the personal token URL. The public feed is announced by the RSS icon on the public page.
**Migration**: None. Subscribe through the public page's RSS icon or the address shown in the Favorites menu.

### Requirement: The starred feed requires a token
**Reason**: The personal token feed is removed; the public feed is the only starred posts feed.
**Migration**: `/favorites` answers 404. Owners on Pro and Publisher turn on the public feed in the Favorites menu and subscribe to its address.

### Requirement: The announced feed URL carries the token
**Reason**: Nothing carries a token any more.
**Migration**: None.

### Requirement: The starred feed belongs to the token owner
**Reason**: Replaced by the owner-only rule in "Starred posts are published as an RSS feed".
**Migration**: None.
