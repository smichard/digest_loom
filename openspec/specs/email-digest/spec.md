# email-digest Specification

## Purpose
Sends each user who wants it a regular email of the new posts from their feeds, optionally with a short AI-written overview, at a time they choose, and lets them stop it with one click.

## Requirements

### Requirement: Digests are opt-in per installation and per user
Digests SHALL be available only when `DIGEST_ENABLED=true` and transactional email is configured. A user SHALL receive a digest only after setting it up and leaving it switched on, and only while their account email is verified. A user SHALL have no digest by default.

#### Scenario: Installation without digests
- **WHEN** `DIGEST_ENABLED` is not set
- **THEN** the settings page has no Digest menu and no digest is ever sent

#### Scenario: Unverified email
- **WHEN** digests are enabled for the installation and a user's email is not verified
- **THEN** the Digest menu says "Add and confirm an email address in Account to receive digests." and none of its digests can be switched on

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
A digest SHALL list up to 30 posts first seen since the previous send of that digest, or within the last period for its first send. They SHALL come from the feeds with any of the digest's tags, or from the home page feeds when it has no tag, newest first, with duplicates collapsed as in the app. Each item SHALL show its title linked to the post, feed name, date and short description. The digest SHALL link to the app and to the Digest menu.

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

### Requirement: No empty digests
When no post qualifies for a period, no email SHALL be sent, and the next digest SHALL cover the posts since the last digest that was sent.

#### Scenario: Quiet day
- **WHEN** a daily digest is due and no new posts arrived in its scope
- **THEN** no email is sent

### Requirement: Optional AI summary
When a digest has its AI summary switched on and the user's AI provider is set up, the digest SHALL start with an overview of at most about 120 words, generated by their provider from the listed titles, feeds and descriptions. It SHALL be shown as plain text. It SHALL count as one AI generation per digest sent. If the provider fails or no generation is left, the digest SHALL be sent without the summary.

#### Scenario: Summary included
- **WHEN** a user with OpenAI set up and the summary switched on gets a digest of 12 posts
- **THEN** the email starts with a short overview of those posts, followed by the list

#### Scenario: Provider fails
- **WHEN** the AI provider returns an error while the digest is prepared
- **THEN** the digest is sent on time without a summary, and the user's share list is not affected

#### Scenario: Generations used up
- **WHEN** the user has used all of today's AI generations
- **THEN** the digest is sent without a summary and no AI request is made

#### Scenario: Markup in the summary
- **WHEN** the provider's text contains `<a href="https://evil.example">click</a>`
- **THEN** the email shows that text literally and contains no link to `evil.example`

#### Scenario: Summary only for one digest
- **WHEN** a user has two digests due at the same time and only one has the AI summary switched on
- **THEN** only that digest's email starts with a summary, and one generation is used

### Requirement: One-click unsubscribe
Every digest email SHALL contain an unsubscribe link for that digest and `List-Unsubscribe` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click` headers. Using the link or a one-click POST SHALL switch that digest off without signing in, and leave the user's other digests as they are. The link SHALL only work for that user's digest. A link from a digest email sent before digests had names, which names no digest, SHALL switch off all of that user's digests.

#### Scenario: Unsubscribe from the email
- **WHEN** a recipient opens the unsubscribe link in a browser without a session and chooses "Turn off digest"
- **THEN** the page names the digest and says it is turned off, and that digest is not sent again

#### Scenario: Mail client one-click
- **WHEN** a mail client sends `POST` to the `List-Unsubscribe` URL with `List-Unsubscribe=One-Click`
- **THEN** that digest is switched off

#### Scenario: Tampered link
- **WHEN** the unsubscribe link's user part is changed to another user
- **THEN** nothing changes and the page says the link is invalid

#### Scenario: Other digests continue
- **WHEN** a user with two digests unsubscribes from one of them
- **THEN** the other is still sent on its schedule, and the first shows as off in the Digest menu

#### Scenario: Link from before
- **WHEN** a recipient opens an unsubscribe link from a digest sent before this change and confirms
- **THEN** all of their digests are switched off

### Requirement: Up to ten digests
A user SHALL be able to have up to ten digests. The limit SHALL hold for every request, not only in the table: a save with more than ten rows SHALL be refused and change nothing. "Add digest" SHALL be disabled with a hint when ten rows exist. A user MAY have no digest.

#### Scenario: Tenth digest
- **WHEN** a user with nine digests adds a tenth and saves
- **THEN** all ten are stored and "Add digest" is disabled with a hint

#### Scenario: Eleven rows sent directly
- **WHEN** a request saves eleven digests
- **THEN** it is refused, with a message that ten is the maximum, and the user's digests are unchanged

#### Scenario: Delete all
- **WHEN** a user deletes every row and saves
- **THEN** they have no digest and receive none

### Requirement: Digest names
Each digest SHALL have a name of 1 to 50 characters, unique among the user's digests regardless of case. A save with a missing, too long or duplicate name SHALL be refused and change nothing, and the table SHALL mark the rows concerned with a message each.

#### Scenario: Duplicate name
- **WHEN** a user saves two rows named "Morning Briefing" and "morning briefing"
- **THEN** nothing is saved and both rows show that the name is already used

#### Scenario: Missing name
- **WHEN** a user saves a row with an empty name
- **THEN** nothing is saved and the row shows that a name is required

### Requirement: Digests are saved together
A save SHALL replace the user's digests with the rows sent, in one step: when any row is invalid, nothing SHALL change, and the response SHALL name the problem of each invalid row. Rows that existed before and are sent again SHALL keep their delivery history; rows no longer sent SHALL be deleted with their history.

#### Scenario: One bad row
- **WHEN** a user changes three rows, one of which has a duplicate name, and saves
- **THEN** none of the three changes is stored and the bad row is marked

#### Scenario: Kept history
- **WHEN** a user renames a digest that was sent last week and saves
- **THEN** the digest is not sent again for last week's period

### Requirement: Digest subject names the digest
Each digest email SHALL name its digest in the subject, as "<application name> — <digest name>: <n> new posts", and in its heading.

#### Scenario: Two digests, two subjects
- **WHEN** a user's "Morning Briefing" and "Weekend Reads" are due and both have posts
- **THEN** the emails' subjects start with "<application name> — Morning Briefing" and "<application name> — Weekend Reads"

### Requirement: Digests use the account time zone
Every digest time SHALL be read in the account time zone. Changing the account time zone SHALL apply to future due times without any further action.

#### Scenario: Time zone change
- **WHEN** a user with a daily digest at 07:00 changes the account time zone from `Europe/Berlin` to `America/New_York`
- **THEN** the next digest is due at 07:00 New York time

### Requirement: Existing digest moves into the table
When the application is updated, every user who had saved digest settings SHALL get one digest from them, named "Digest", with the same frequency, weekday, hour, tags, AI summary choice and on/off state, and their digest time zone SHALL become their account time zone. The history of sent digests SHALL stay attached to it. No user SHALL receive a digest twice or miss one because of the update.

#### Scenario: Migrated digest
- **WHEN** a user had a weekly digest on Monday at 07:00 in `Europe/Berlin` with the tag `news`, and the application is updated
- **THEN** the table shows one digest "Digest", weekly, Monday, 07:00, tag `news`, and the account time zone is `Europe/Berlin`

#### Scenario: Switched off before
- **WHEN** a user had saved settings with the digest switched off, and the application is updated
- **THEN** their digest "Digest" exists with the same settings, switched off, and nothing is sent

#### Scenario: Deploy day
- **WHEN** a digest was sent at 07:00 and the application is updated at 07:05
- **THEN** no second digest is sent for that 07:00, and the next one is due the next day

#### Scenario: Never set up
- **WHEN** a user never saved digest settings
- **THEN** they have no digest after the update

### Requirement: Removed tags leave the digests
When a tag no longer belongs to any of a user's feeds, it SHALL be removed from all their digests. A digest that had tags and has none left SHALL be switched off, so that it does not start listing all feeds.

#### Scenario: Tag removed
- **WHEN** a user removes the tag `news` from their last feed that had it, and a digest had the tags `news` and `tech`
- **THEN** that digest has only `tech`

#### Scenario: Last tag removed
- **WHEN** a digest had only the tag `news`, and no feed has it any more
- **THEN** the digest is switched off and has no tag
