## ADDED Requirements

### Requirement: Links can be added to the share list by URL
The share view SHALL have an `Add link` button in its top right corner, on the same line as the `Share List` title, and on no other page. Clicking it SHALL let the reader enter a URL. Submitting an `http` or `https` URL SHALL add it to the user's share list as an entry, without a page reload, with the link as its URL and the post's own copies of title, description and thumbnail taken from the linked page. The title SHALL be the page's `og:title`, else its `<title>`; the description its `og:description`, else its `meta` description, limited to 500 characters; the thumbnail its `og:image`, under the same type, size and address rules as post thumbnails. A link without a usable title SHALL use its host name as the title; one without a description or image SHALL have none. The entry's feed name SHALL be the link's host name. A URL that is not `http` or `https`, is longer than 2048 characters or is already in the share list SHALL NOT add an entry, and the reader SHALL see why.

#### Scenario: Button placement
- **WHEN** a reader opens `/share`
- **THEN** an `Add link` button is shown at the right end of the line holding the `Share List` title, and the starred, home and other views have no such button

#### Scenario: Add a link
- **WHEN** a reader enters `https://example.com/article`, whose page has an `og:title`, an `og:description` and an `og:image`, and submits
- **THEN** an entry with that title, description and thumbnail appears at the top of the share list without a reload, and the entry form is closed

#### Scenario: Page without metadata
- **WHEN** a reader adds a link whose page has no title, no description and no image, or can't be fetched
- **THEN** the entry is added with the host name as its title and no description or thumbnail

#### Scenario: Private address
- **WHEN** a reader adds `http://192.168.1.10/page`
- **THEN** the page is not requested, and the entry is added with the host name as its title and no thumbnail

#### Scenario: Not a web address
- **WHEN** a reader submits `ftp://example.com/file` or text that is not a URL
- **THEN** an error is shown next to the field and the share list is unchanged

#### Scenario: Already listed
- **WHEN** a reader adds a URL that is already in the share list, as a manual entry or from a star
- **THEN** the share list keeps one entry for it, unchanged, and the reader is told it is already listed

### Requirement: Added links are treated like other entries
An entry added by URL SHALL be shown, edited, shared, retried, removed and added to the newsletter exactly as an entry added from a star. Adding it SHALL start generating one text for each selected network under the rules of "Post text is generated once by AI", including the generation limit and the setting that switches generation on add off, in which case each tab shows `Generate`. The generation request SHALL use the fetched title, description, feed name and URL. Removing the entry SHALL delete its stored thumbnail. Adding a link SHALL require sharing in the plan, as for any entry, and SHALL be protected against cross-site requests.

#### Scenario: Texts are generated
- **WHEN** LinkedIn and Bluesky are selected, generation on add is on, and a reader adds a link
- **THEN** one request per network is sent to the AI provider with the link's title, description, host name and URL, and each text appears in its tab

#### Scenario: Generation on add is off
- **WHEN** generation on add is switched off and a reader adds a link
- **THEN** each network's tab shows `Generate` and no request is sent to the AI provider

#### Scenario: Add to newsletter
- **WHEN** a reader clicks `Add to newsletter` on a manually added entry
- **THEN** the link is in the current edition's link section with its title, description and thumbnail

#### Scenario: Remove
- **WHEN** a reader removes a manually added entry that has a thumbnail
- **THEN** the entry and its thumbnail file are gone, and the link can be added again

#### Scenario: Plan without sharing
- **WHEN** billing is active and a Starter user sends a request to add a link
- **THEN** it is refused with "The share list is part of Pro." and nothing is added, and the `Add link` button is not shown on `/share`

#### Scenario: Request without token
- **WHEN** a request to add a link arrives without a valid CSRF token
- **THEN** it is rejected and the share list is unchanged

## MODIFIED Requirements

### Requirement: The share list is per user
Adding, editing, retrying and removing share list entries, and the share view, SHALL apply to the signed-in user only. A post added from a star SHALL be one of the user's own starred posts. A link added by URL SHALL be added to the signed-in user's list only.

#### Scenario: Own list only
- **WHEN** user A adds a post to their share list and user B opens `/share`
- **THEN** user B doesn't see it

#### Scenario: Another user's star
- **WHEN** user B sends `POST /share` with the URL of a post only user A has starred
- **THEN** the request is rejected as "not starred" and nothing is added

#### Scenario: Another user's link
- **WHEN** user A adds a link by URL and user B opens `/share`
- **THEN** user B doesn't see it, and user B can add the same URL to their own list
