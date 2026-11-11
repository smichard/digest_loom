# custom-links Specification

## Purpose
Lets a user attach their own links, each with an optional label, to any post, and shows those links wherever the post appears for that user, including the digests and newsletters they send.

## Requirements

### Requirement: Custom links on a post
Every post that shows the post actions SHALL offer an "Add link" action next to the star and share actions. The user SHALL be able to attach up to ten custom links to a post, each with a URL and an optional label. The links SHALL belong to the user alone and SHALL stay with the post wherever it appears, including when the same article comes from several feeds.

#### Scenario: Add a link
- **WHEN** a user chooses "Add link" on a post, enters `https://web.archive.org/web/2026/https://example.com/a` and a label "Archive" and saves
- **THEN** the post shows the link "Archive" at once, without a page reload

#### Scenario: Several links
- **WHEN** a user adds three links to one post
- **THEN** all three are shown in the order they were added

#### Scenario: Two users, one post
- **WHEN** users A and B follow the same feed and A adds a link to one of its posts
- **THEN** B's view of that post shows no link

#### Scenario: Same article in two feeds
- **WHEN** a user adds a link to an article that two of their feeds carry
- **THEN** the link shows on both entries

### Requirement: Link URLs and labels
A link's URL SHALL be required, trimmed, at most 2048 characters and an `http://` or `https://` address; any other scheme, such as `javascript:` or `data:`, SHALL be refused with an error next to the field and nothing saved. A label SHALL be at most 50 characters. Without a label the link SHALL show its domain, without a leading `www.`. The URL SHALL be stored as entered after trimming, without rewriting or shortening.

#### Scenario: Dangerous scheme
- **WHEN** a user saves the URL `javascript:alert(1)` or `data:text/html,x`
- **THEN** the form shows that only http and https addresses are allowed, and nothing is saved

#### Scenario: Domain as label
- **WHEN** a user saves `https://www.example.com/read/1` without a label
- **THEN** the link is shown as `example.com`

#### Scenario: Long label
- **WHEN** a user enters a label of 51 characters
- **THEN** the form shows that labels have at most 50 characters, and nothing is saved

#### Scenario: Request sent directly
- **WHEN** a request saves a link with the URL `ftp://example.com/x`
- **THEN** it is refused, whatever the form would have done

### Requirement: At most ten links per post
A post SHALL hold at most ten custom links of one user. The limit SHALL be enforced on the server, and "Add link" SHALL say that the limit is reached once it is.

#### Scenario: Eleventh link
- **WHEN** a user with ten links on a post adds an eleventh
- **THEN** it is refused with a message that ten is the maximum, and the form says so before sending

#### Scenario: Limit per post
- **WHEN** a user has ten links on one post
- **THEN** another post can still get its own links

### Requirement: Edit and delete links
A user SHALL be able to change the URL and the label of a custom link and to delete it, without a page reload. Deleting SHALL ask for a short confirmation. Deleting a link SHALL leave the post untouched.

#### Scenario: Edit
- **WHEN** a user changes a link's label and saves
- **THEN** the post shows the new label, and the link keeps its place in the order

#### Scenario: Delete
- **WHEN** a user deletes a link and confirms
- **THEN** it disappears from the post, and the post, its star and its share list entry are unchanged

#### Scenario: Another user's link
- **WHEN** a request edits or deletes a link of another user
- **THEN** it is refused as not found, and the link is unchanged

### Requirement: Links are shown with the post
A post with custom links SHALL show them as a compact group below its description, set apart from the original article link, with a link icon and the label of each, in the order they were added. A link icon with the number of links SHALL show on the post's action row as soon as one exists. Every custom link SHALL open in a new tab with `rel="noopener noreferrer"`. The group and the count SHALL be shown in every post format.

#### Scenario: Indicator
- **WHEN** a post has two custom links
- **THEN** its action row shows a link icon with 2, and the post shows both links below its description

#### Scenario: Opening a link
- **WHEN** a user opens a custom link
- **THEN** it opens in a new tab and the new page cannot reach the app through `window.opener`

#### Scenario: No links
- **WHEN** a post has no custom link
- **THEN** it shows no group and no count, only the "Add link" action

#### Scenario: Formats
- **WHEN** a post with links is shown as a card, in the grid, in the list, compact and in the flip view
- **THEN** each format shows the links or, where space is short, the count that opens them

### Requirement: Adding links is accessible
Adding, editing and deleting links SHALL work with the keyboard alone and at phone width. The form SHALL be labelled for screen readers, move focus into itself when it opens, close with Escape and return focus to the action that opened it.

#### Scenario: Keyboard
- **WHEN** a user opens "Add link" with Enter, fills the fields, saves with Enter and closes with Escape
- **THEN** every step works, focus returns to the "Add link" action, and no mouse was needed

### Requirement: Links follow their post's life
When a post is pruned or its feed is unfollowed and no longer anyone's post, the user's custom links for it SHALL be removed, unless the post is still starred or on the user's share list, in which case its links SHALL stay with it until it is neither. Deleting an account SHALL delete its custom links.

#### Scenario: Pruned post
- **WHEN** a post with custom links is pruned and the user never starred it
- **THEN** its custom links are removed by the next pruning run

#### Scenario: Starred post
- **WHEN** a starred post with custom links is pruned
- **THEN** its links stay, and show with the starred post

#### Scenario: Unstarred later
- **WHEN** that user unstars the post after it was pruned, and the pruning runs again
- **THEN** its links are removed

#### Scenario: Account deleted
- **WHEN** a user deletes their account
- **THEN** their custom links are deleted with it
