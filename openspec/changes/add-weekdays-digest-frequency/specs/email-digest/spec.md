## MODIFIED Requirements

### Requirement: Digest menu
When digests are available, the settings page SHALL offer a `Digest` menu with a table of the user's digests, one row each, and an "Add digest" button below it. A row SHALL have:

- a name
- "daily", "weekdays" or "weekly", in this order in the dropdown, with a weekday for weekly
- the delivery hour (00:00 to 23:00)
- the tags whose feeds it lists, chosen from the tags of the user's feeds and shown as removable chips, or no tag for all feeds on the home page; the choice SHALL be made in a dropdown that opens over the page without moving the table rows, lets the user tick several tags while it stays open, and closes on a click outside it or on `Escape`
- "AI summary", which is off for a new row and can be switched on only when the user's AI provider is set up
- "On", which is on for a new row
- a delete action

All rows SHALL be edited in place and saved together with one Save. A hint near the table SHALL name the account time zone that the times use. Changes SHALL take effect when saved.

#### Scenario: Weekly on Monday
- **WHEN** a user in `Europe/Berlin` saves a weekly digest, Monday, 07:00
- **THEN** that digest is next due on the next Monday at 07:00 Berlin time

#### Scenario: Weekdays option
- **WHEN** a user opens the frequency dropdown of a row
- **THEN** it offers "Daily", "Weekdays" and "Weekly" in this order, and choosing "Weekdays" shows no weekday dropdown

#### Scenario: Save weekdays
- **WHEN** a user in `Europe/Berlin` saves a weekdays digest at 07:00 and reloads the page
- **THEN** the row shows "Weekdays" and 07:00

#### Scenario: AI not set up
- **WHEN** a user without an AI provider opens the Digest menu
- **THEN** the "AI summary" checkboxes are disabled with a link to the AI menu

#### Scenario: New user
- **WHEN** a user who never set up a digest opens the Digest menu
- **THEN** the table shows no rows and the "Add digest" button

#### Scenario: Add, edit and delete without reload
- **WHEN** a user adds a row, changes another and deletes a third before saving
- **THEN** the table shows these changes at once, and Save stores them together

#### Scenario: Time zone hint
- **WHEN** the account time zone is `Europe/Berlin`
- **THEN** the table shows "All times shown in Europe/Berlin."

#### Scenario: Keyboard
- **WHEN** a user uses only the keyboard
- **THEN** they can reach and change every field, the tag selection and both checkboxes of every row, and the row's delete action

#### Scenario: Open the tag dropdown
- **WHEN** the user presses `Choose tags` in a row that has another row below it
- **THEN** the tag list appears over the page and the row below stays where it was

#### Scenario: Several tags
- **WHEN** the user ticks `news` and then `tech` in the open dropdown
- **THEN** the dropdown stays open and the row shows the chips `#news` and `#tech`

#### Scenario: Close
- **WHEN** the dropdown is open and the user presses `Escape` or clicks outside it
- **THEN** it closes, and after `Escape` the `Choose tags` button has the focus

## ADDED Requirements

### Requirement: Weekdays digests skip the weekend
A digest with the frequency "weekdays" SHALL be due at its hour on every Monday to Friday and on no Saturday or Sunday, with the days taken in the account time zone. The digest due on a Monday SHALL cover the posts since the previous Friday's due time, and every other weekday's digest SHALL cover the posts since the previous day's due time.

#### Scenario: Friday evening to Monday
- **WHEN** a weekdays digest is set for 07:00 and the time is Saturday 12:00
- **THEN** its latest due time is Friday 07:00, and no digest is sent until Monday 07:00

#### Scenario: Monday covers the weekend
- **WHEN** a weekdays digest is sent on Monday at 07:00 and the Friday digest was sent
- **THEN** it lists the posts that arrived between Friday 07:00 and Monday 07:00

#### Scenario: Midweek
- **WHEN** a weekdays digest is set for 07:00 and the time is Wednesday 07:05
- **THEN** it is due for Wednesday 07:00 and is sent once
