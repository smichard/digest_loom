# Spec Delta

## MODIFIED Requirements

### Requirement: The starred feed requires a token
`/favorites` SHALL only be served with a `token` query parameter that matches a user's feed token. Without a token or with an unknown token it SHALL return 404. No session SHALL be needed. Regenerating the token in the Favorites menu SHALL invalidate the old URL immediately. The token feed SHALL keep working whether or not the page or the public feed is published, and on every plan.

#### Scenario: Valid token
- **WHEN** a feed reader without a session requests `/favorites?token=<valid token>`
- **THEN** it gets the RSS feed

#### Scenario: Missing or wrong token
- **WHEN** `/favorites` is requested without a token or with an unknown token
- **THEN** the response is 404

#### Scenario: Regenerated token
- **WHEN** a user regenerates their feed URL
- **THEN** the old URL returns 404 and the new URL returns the feed

#### Scenario: Page not published
- **WHEN** the owner has not published a favorites page and a feed reader requests their token URL
- **THEN** it gets the RSS feed as before

## ADDED Requirements

### Requirement: The starred posts can be published as a feed without a token
While the owner publishes the page and its feed, `/<id>/favorites.xml` SHALL serve their starred posts as the same RSS 2.0 feed as the token feed, without a token and without a session. Its channel link SHALL be the public page, and its self link SHALL be its own address. It SHALL NOT contain the feed token or any other account detail.

#### Scenario: Public feed
- **WHEN** a feed reader requests `/<id>/favorites.xml` while the page and feed are published
- **THEN** it gets the RSS feed of the owner's starred posts, whose channel link is `/<id>/favorites`

#### Scenario: Same content
- **WHEN** the owner stars an article
- **THEN** it appears in both the public feed and the token feed

#### Scenario: No token
- **WHEN** the public feed is read
- **THEN** neither its body nor its links contain the owner's feed token

#### Scenario: Not published
- **WHEN** the feed or the page is not published
- **THEN** `/<id>/favorites.xml` answers 404
