# post-browsing Specification

## Purpose
Defines how readers search and page through posts in the web UI across all layouts, including the flip view.

## Requirements

### Requirement: Pagination preserves the search query
When a search is active, links to the previous and next page SHALL keep the search query, in every post layout including the flip view.

#### Scenario: Next page of a search
- **WHEN** the reader searches for `kubernetes` and follows the "Next page" link
- **THEN** page 2 shows only posts matching `kubernetes` and the search box still shows `kubernetes`

#### Scenario: Flip view page tiles
- **WHEN** the reader is in flip view with an active search and selects the next-page or previous-page tile
- **THEN** the loaded page keeps the search query

#### Scenario: No search active
- **WHEN** no search is active and the reader follows a pagination link
- **THEN** the URL contains only the page number and no empty query parameter

### Requirement: Search submits once
Submitting the search box SHALL trigger exactly one page visit.

#### Scenario: Press Enter
- **WHEN** the reader types a term in the search box and presses Enter
- **THEN** exactly one request for the search results is made

### Requirement: Posts can be filtered by age
Post listings (home, tag and feed views) SHALL accept a `since` parameter with the values `24h`, `7d` and `30d`. When it is set, only posts published within that period before the request SHALL be listed. A missing or unknown value SHALL list all posts.

#### Scenario: Last 24 hours
- **WHEN** a reader opens `/?since=24h`
- **THEN** only posts published in the last 24 hours are listed

#### Scenario: Unknown value
- **WHEN** a reader opens `/?since=1y`
- **THEN** all posts are listed, as without the parameter

#### Scenario: Combined with search
- **WHEN** a reader opens `/t/Ecosystem?since=7d&query=partnership`
- **THEN** only posts tagged `#Ecosystem` from the last 7 days whose title or description contains `partnership` are listed

### Requirement: Time filter control
The posts toolbar (desktop), the filter control of the mobile header and the flip view drawer SHALL show the options `All`, `24 h`, `7 days` and `30 days`, with the active one highlighted. Choosing one SHALL reload the current view with that filter, keep any search query, and start at page 1.

#### Scenario: Choose 7 days
- **WHEN** a reader on `/t/Ecosystem` chooses `7 days`
- **THEN** the page reloads as `/t/Ecosystem?since=7d` on page 1 and `7 days` is highlighted

#### Scenario: Back to all
- **WHEN** a reader with `since=24h` chooses `All`
- **THEN** the `since` parameter is removed and all posts are listed

#### Scenario: On a phone
- **WHEN** a reader opens the filter control in the mobile header and chooses `30 days`
- **THEN** the page reloads with `since=30d` on page 1 and the control shows `30 days` as active

### Requirement: Time filter is kept while browsing
Next/previous page controls (including flip view page tiles) and search submissions SHALL keep the active time filter. Following a tag or feed link SHALL NOT carry it over.

#### Scenario: Paging
- **WHEN** a reader on `/?since=30d` follows `Next Page`
- **THEN** the next page is `/?page=2&since=30d`

#### Scenario: Search
- **WHEN** a reader with `since=24h` submits a search
- **THEN** the search results are also limited to the last 24 hours

#### Scenario: Flip view label
- **WHEN** flip view shows `/t/Ecosystem?since=24h`
- **THEN** the menu button reads `Posts / #Ecosystem · 24 h`
