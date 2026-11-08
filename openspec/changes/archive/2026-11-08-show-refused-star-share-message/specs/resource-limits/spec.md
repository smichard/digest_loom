## ADDED Requirements

### Requirement: Refused star and share clicks show the reason
When starring, unstarring, adding to or removing from the share list is refused, the posts views (list, card, compact, grid, flip and the starred view) SHALL revert the button and show the server's message in a notice that announces itself to screen readers and disappears after a few seconds. A refusal without a message SHALL show "Couldn't save the change. Try again."

#### Scenario: Star limit reached
- **WHEN** a user at the star limit stars another post in the list view
- **THEN** the star reverts and a notice shows "You can star at most 5000 posts. Unstar some to add more."

#### Scenario: Rate limited in flip view
- **WHEN** a user in flip view adds a post to the share list and the request gets 429
- **THEN** the button reverts and a notice shows "Too many requests, try again in a moment." above the flip view

#### Scenario: Network failure
- **WHEN** the star request fails because the server can't be reached
- **THEN** the star reverts and a notice shows "Couldn't save the change. Try again."

#### Scenario: Notice goes away
- **WHEN** a notice is shown and a few seconds pass
- **THEN** the notice disappears
