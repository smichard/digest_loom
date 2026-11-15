## MODIFIED Requirements

### Requirement: Digest menu
When digests are available, the settings page SHALL offer a `Digest` menu with a table of the user's digests, one row each, and an "Add digest" button below it. A row SHALL have:

- a name
- a frequency of "daily", "weekdays" or "weekly", listed in that order, with a weekday for weekly
- the delivery hour (00:00 to 23:00)
- the tags whose feeds it lists, chosen from the tags of the user's feeds and shown as removable chips, or no tag for all feeds on the home page; the choice SHALL be made in a dropdown that opens over the page without moving the table rows, lets the user tick several tags while it stays open, and closes on a click outside it or on `Escape`
- "AI summary", which is off for a new row and can be switched on only when the user's AI provider is set up
- "On", which is on for a new row
- a delete action

All rows SHALL be edited in place and saved together with one Save. A hint near the table SHALL name the account time zone that the times use. Changes SHALL take effect when saved.

#### Scenario: Weekly on Monday
- **WHEN** a user in `Europe/Berlin` saves a weekly digest, Monday, 07:00
- **THEN** that digest is next due on the next Monday at 07:00 Berlin time

#### Scenario: Weekdays
- **WHEN** a user saves a weekdays digest at 07:00
- **THEN** the row shows "Weekdays" and no weekday select, and the digest is next due on the next Monday to Friday at 07:00 in the account time zone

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

### Requirement: Digests are delivered on schedule, once per period
Each digest SHALL be due on its own schedule, in the account time zone, and SHALL be sent within 15 minutes after its due time. Each digest SHALL be sent at most once per period, even if the scheduler or queue runs twice or restarts. A weekdays digest SHALL be due Monday to Friday only, at its hour, and SHALL have no due time on Saturday or Sunday.

#### Scenario: Due time
- **WHEN** a daily digest is due at 07:00 and the scheduler runs at 07:00 and 07:15
- **THEN** exactly one digest is sent, between 07:00 and 07:15

#### Scenario: Daylight saving
- **WHEN** a user in `Europe/Berlin` has a daily digest at 07:00 and the clocks change overnight
- **THEN** the next digest still arrives at 07:00 Berlin time

#### Scenario: Two digests
- **WHEN** a user has a daily digest at 07:00 and a weekly digest on Saturday at 09:00
- **THEN** each is sent at its own time, and on a Saturday the user gets both, as separate emails

#### Scenario: Weekdays rhythm
- **WHEN** a weekdays digest is due at 07:00 and the scheduler runs from Friday to Monday
- **THEN** it is sent on Friday and on Monday, and not on Saturday or Sunday

#### Scenario: Weekdays saved on a weekend
- **WHEN** a user saves a weekdays digest on a Saturday
- **THEN** nothing is sent for the Friday that passed, and the first digest is the next Monday

#### Scenario: Time zone changed
- **WHEN** a user changes the account time zone, and a due time of a digest lies between the old and the new local time
- **THEN** no digest is sent for a due time that passed before the change

### Requirement: Digest content
A digest SHALL list up to 30 posts first seen since the previous send of that digest, or within the last period for its first send. The last period of a weekdays digest SHALL be the working day before, so Monday's digest starts where Friday's ended and covers the weekend. They SHALL come from the feeds with any of the digest's tags, or from the home page feeds when it has no tag, newest first, with duplicates collapsed as in the app. Each item SHALL show its title linked to the post, feed name, date and short description. The digest SHALL link to the app and to the Digest menu.

#### Scenario: Scope by tag
- **WHEN** a user's digest has the tag `news` only and posts arrive in feeds tagged `news` and `tech`
- **THEN** the digest lists only the posts from `news` feeds

#### Scenario: More than 30 posts
- **WHEN** 45 posts arrived since the last digest
- **THEN** the digest lists the 30 newest and says "and 15 more" with a link to the app

#### Scenario: Hidden feeds
- **WHEN** a digest has no tag and a feed is hidden
- **THEN** the hidden feed's posts are not in the digest

#### Scenario: Several tags
- **WHEN** a digest has the tags `news` and `longreads` and posts arrive in feeds tagged `news`, `longreads` and `tech`
- **THEN** it lists the posts of the `news` feeds and the `longreads` feeds, and none of the `tech` feeds

#### Scenario: Digests do not share a period
- **WHEN** a user has two digests and one of them was sent a day ago
- **THEN** the other digest's posts are counted from its own previous send, not from that one

#### Scenario: Monday covers the weekend
- **WHEN** a weekdays digest is sent on Monday and posts arrived on Saturday and Sunday
- **THEN** the Monday digest lists those posts, counted from Friday's due time
