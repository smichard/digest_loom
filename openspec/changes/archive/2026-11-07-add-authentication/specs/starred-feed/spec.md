# Spec Delta

## Purpose

The starred feed stays usable for feed readers and agents without a session, but only with a secret per-user URL.

## ADDED Requirements

### Requirement: The starred feed requires a token
`/favorites` SHALL only be served with a `token` query parameter that matches a user's feed token. Without a token or with an unknown token it SHALL return 404. No session SHALL be needed. Regenerating the token in the Account menu SHALL invalidate the old URL immediately.

#### Scenario: Valid token
- **WHEN** a feed reader without a session requests `/favorites?token=<valid token>`
- **THEN** it gets the RSS feed

#### Scenario: Missing or wrong token
- **WHEN** `/favorites` is requested without a token or with an unknown token
- **THEN** the response is 404

#### Scenario: Regenerated token
- **WHEN** a user regenerates their feed URL
- **THEN** the old URL returns 404 and the new URL returns the feed

### Requirement: The announced feed URL carries the token
The `<link rel="alternate">` in every page and the feed's `atom:link` SHALL use the tokenised URL: the signed-in user's token for pages, and the request's token for the feed.

#### Scenario: Page head
- **WHEN** a signed-in user opens any page
- **THEN** the page head announces `/favorites?token=<their token>`
