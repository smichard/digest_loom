# Spec Delta

## ADDED Requirements

### Requirement: A reader can refresh a followed feed now
Each feed card SHALL offer a refresh button, labelled for screen readers with the feed's name, that starts a fetch of that feed straight away, whether or not the feed is outdated. Only a signed-in user SHALL be able to start it, and only for a feed they follow; for any other feed the request SHALL be refused as not found and nothing SHALL be fetched.

#### Scenario: Refresh a feed that is not outdated
- **WHEN** a reader follows a feed that was fetched 10 minutes ago and selects its refresh button
- **THEN** a fetch of that feed starts at once

#### Scenario: Feed the reader does not follow
- **WHEN** a signed-in user asks to refresh the URL of a feed only another account follows
- **THEN** the request is answered with 404 and no fetch starts

#### Scenario: Not signed in
- **WHEN** a refresh is requested without a session
- **THEN** the request is answered with 401 and no fetch starts

#### Scenario: Button named for screen readers
- **WHEN** a screen reader reaches the refresh button of the feed "Tech News"
- **THEN** it announces "Refresh Tech News now"

### Requirement: Refreshes of a recently fetched feed are skipped
A refresh SHALL start no new fetch when the feed was fetched less than one minute ago or a fetch of it is already queued or running. Such a request SHALL succeed and return the feed's current state, so the reader sees no error. Refresh requests SHALL count against the rate limit for changing requests.

#### Scenario: Fetched seconds ago
- **WHEN** a feed was fetched 20 seconds ago and a reader selects its refresh button
- **THEN** no new fetch starts and the card shows the feed's current state without an error

#### Scenario: Fetch already running
- **WHEN** a fetch of a feed is queued and a second reader who follows it selects its refresh button
- **THEN** no second fetch is queued

#### Scenario: Rate limit
- **WHEN** a user has used up the changing-request limit for the minute and selects a refresh button
- **THEN** the request is answered with 429 and the UI shows "Too many requests, try again in a moment."

### Requirement: The feed card shows the progress of a refresh
While a refresh the reader started is running, the card SHALL show "Reloading feed..." and its refresh button SHALL be disabled. The card SHALL show "Reloaded, refresh to show changes" only once the feed's last fetch time is later than it was when the reader selected the button. If the fetch does not finish within two minutes, the card SHALL stop waiting and return to its normal state.

#### Scenario: Reloaded after the fetch finished
- **WHEN** a reader refreshes a feed that is not outdated and the fetch finishes 5 seconds later
- **THEN** the card shows "Reloading feed..." until then, and "Reloaded, refresh to show changes" after it

#### Scenario: Not reported early
- **WHEN** a reader refreshes a feed that is not outdated and the fetch has not run yet
- **THEN** the card does not show "Reloaded, refresh to show changes"

#### Scenario: Fetch never finishes
- **WHEN** the queue worker is stopped and a reader refreshes a feed
- **THEN** after two minutes the card stops showing "Reloading feed..." and the button can be selected again
