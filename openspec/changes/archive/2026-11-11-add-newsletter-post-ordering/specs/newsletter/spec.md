# Spec Delta

## MODIFIED Requirements

### Requirement: The link section lists the edition's posts
The link section SHALL list the current edition's posts in the order the user arranged them, by default the order they were added, each with title, feed name, a description cut to 300 characters and its link. Each entry SHALL have a `Remove` button. An edition's posts SHALL be copies, so removing the post from the share list, unstarring it or pruning old posts SHALL NOT change any edition.

#### Scenario: Order and content
- **WHEN** a user adds post A and then post B to the current edition
- **THEN** the link section shows A above B, each with title, feed name, description and link

#### Scenario: Removed from the share list
- **WHEN** a post in the current edition is removed from the share list
- **THEN** it is still in the edition's link section

#### Scenario: Arranged order
- **WHEN** a user adds posts A, B and C and moves C to the top
- **THEN** the link section lists C, A, B, and still does after a reload

## ADDED Requirements

### Requirement: Posts are reordered by dragging
Each post in the current edition's link section SHALL have a visible drag handle, and only the handle SHALL start a drag, so text selection, links and the `Remove` button keep working. While dragging, the post SHALL look lifted and a placeholder SHALL show where it would land. Dropping SHALL reorder the list at once, without a page reload.

#### Scenario: Drag with the mouse
- **WHEN** a user drags the handle of the third post above the first and drops it
- **THEN** the list shows it first, without a reload, and the other posts keep their relative order

#### Scenario: Only the handle drags
- **WHEN** a user selects text in a post's description or presses `Remove`
- **THEN** no drag starts, the text is selected and the post is removed

### Requirement: Dragging can be cancelled and works by touch
Pressing Escape during a drag SHALL cancel it and restore the post's place, saving nothing. On a touch screen a drag SHALL start by pressing and holding the handle, and the list SHALL scroll when a post is dragged near the top or bottom edge of the view.

#### Scenario: Cancel
- **WHEN** a user presses Escape while dragging a post
- **THEN** the post returns to its original place and nothing is saved

#### Scenario: Touch
- **WHEN** a user presses and holds a handle on a phone and drags
- **THEN** the post is lifted and moves, a short touch on the handle starts nothing, and a drag near the screen edge scrolls the list

### Requirement: Posts can be reordered without a pointer
Each post SHALL have "Move up" and "Move down" controls, the first post's "Move up" and the last post's "Move down" disabled. The drag handle SHALL also work from the keyboard: Space or Enter grabs the post, the arrow keys move it, Space or Enter drops it and Escape cancels. Every move SHALL be announced in a live region as "'<title>' moved to position <n> of <total>", and a cancelled move as returned to its place.

#### Scenario: Buttons
- **WHEN** a user presses "Move down" on the first of three posts
- **THEN** it is second, and the live region says "'<title>' moved to position 2 of 3"

#### Scenario: Keyboard
- **WHEN** a user focuses a handle, presses Space, presses the up arrow twice and presses Space
- **THEN** the post is two places higher, each step was announced, and the order is saved once

#### Scenario: Keyboard cancel
- **WHEN** a user grabs a post with Space, moves it and presses Escape
- **THEN** the post is back where it was and the live region says so

#### Scenario: Ends of the list
- **WHEN** the first post is focused
- **THEN** its "Move up" is disabled and the up arrow does nothing

### Requirement: The order is saved automatically
After a change of order the application SHALL save it by itself, after a short pause of about half a second so that several quick moves are saved together, and show "Order saved" when it succeeded. The saved order SHALL survive a reload and later edits of the edition. For a short time after a change an "Undo" control SHALL restore the order before the last change and save that. When saving fails, the list SHALL return to the last saved order and an error message SHALL say so.

#### Scenario: Saved
- **WHEN** a user drops a post in a new place and waits a second
- **THEN** "Order saved" is shown and a reload shows the same order

#### Scenario: Several quick moves
- **WHEN** a user moves a post three times within half a second
- **THEN** one request saves the final order

#### Scenario: Undo
- **WHEN** a user reorders and presses "Undo"
- **THEN** the order before that reorder is back and saved

#### Scenario: Save fails
- **WHEN** the save request fails
- **THEN** the list shows the last saved order and an error message says the order could not be saved

### Requirement: One order for every output
The order of the edition's posts SHALL come from one stored order. The preview, the sent email, the "View Online" page and the public edition page SHALL all list the posts in it, and a sent edition SHALL keep the order it was sent with.

#### Scenario: Parity
- **WHEN** an edition with an arranged order is previewed, sent and then opened as "View Online" and as the public edition page
- **THEN** the posts are in the same order in all four, in the HTML and in the text part of the email

#### Scenario: Order after sending
- **WHEN** the owner arranges the next edition differently
- **THEN** the sent edition keeps its own order

### Requirement: Adding and removing keeps the order
A post added to the current edition SHALL appear at the end without moving the others. Removing a post SHALL leave the others in their order. An edition that was never rearranged SHALL list its posts as before, in the order they were added, with no change for existing editions.

#### Scenario: Added later
- **WHEN** a user has arranged three posts and then adds a fourth
- **THEN** the fourth is last and the other three keep their arranged order

#### Scenario: Removal
- **WHEN** a user removes the middle post of an arranged edition
- **THEN** the others keep their relative order

#### Scenario: Never rearranged
- **WHEN** an edition from before this change, or one that was never rearranged, is opened
- **THEN** its posts are in the order they were added

### Requirement: Only the current edition can be arranged
A request to change the order SHALL apply to the current edition of the signed-in user only. A sent edition, another user's edition and a request without a session SHALL be refused and change nothing.

#### Scenario: Sent edition
- **WHEN** a request tries to reorder the posts of a sent edition
- **THEN** it is rejected and the edition is unchanged

#### Scenario: Other user
- **WHEN** a request lists another user's post URLs
- **THEN** nothing of the other user's edition changes

### Requirement: Concurrent changes resolve last write wins
When the order is saved from two sessions, the save that arrives last SHALL decide the order. A post that the saved order does not name, because it was added in the meantime, SHALL be kept at the end, and a post it names that was removed in the meantime SHALL be ignored.

#### Scenario: Two sessions
- **WHEN** two sessions arrange the same edition differently and save one after the other
- **THEN** the edition has the order of the later save

#### Scenario: Added in the meantime
- **WHEN** a session saves an order while another session has added a post
- **THEN** the added post is kept, at the end

### Requirement: Large editions stay smooth
Reordering an edition of 50 or more posts SHALL not re-render the other posts, and a move SHALL send one small request.

#### Scenario: Hundred posts
- **WHEN** a user moves a post in an edition of 100 posts
- **THEN** only the posts between the old and new place change position, and one request is sent after the pause
