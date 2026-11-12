# Spec Delta

## MODIFIED Requirements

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
