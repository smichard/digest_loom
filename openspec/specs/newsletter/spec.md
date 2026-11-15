# newsletter Specification

## Purpose
Lets a reader curate posts from the share list into numbered newsletter editions with their own text and template, preview them, and send them to their confirmed recipients.

## Requirements

### Requirement: Newsletters are opt-in for the operator
Newsletters SHALL be offered only when `NEWSLETTER_ENABLED` is `true` and mail is configured. Otherwise the newsletter page, the Newsletter settings menu, the share list's `Add to newsletter` button and the sidebar link SHALL be absent, and the newsletter routes SHALL return 404. Turning newsletters off SHALL NOT delete any newsletter data.

#### Scenario: Not enabled
- **WHEN** `NEWSLETTER_ENABLED` is unset and a user opens `/newsletter`
- **THEN** the response is 404 and the share list shows no `Add to newsletter` button

#### Scenario: Mail not configured
- **WHEN** `NEWSLETTER_ENABLED=true` but mail is not configured
- **THEN** newsletters are unavailable as if they were not enabled

#### Scenario: Self-hosted
- **WHEN** newsletters are enabled and billing is not active
- **THEN** every account has newsletters

### Requirement: Newsletters follow the plan
While billing is active, an account SHALL have newsletters only on a plan that includes them. On another plan, the sidebar link, the Newsletter settings menu and the `Add to newsletter` button SHALL be absent, the newsletter page and the Newsletter settings menu SHALL show the upgrade note "The newsletter is part of <premium plan name>." with a link to the Plan menu, and every newsletter action SHALL be refused with that note.

#### Scenario: Pro account
- **WHEN** newsletters are enabled, billing is active and a Pro user opens `/newsletter`
- **THEN** the page shows "The newsletter is part of Publisher." with a link to the Plan menu, and the sidebar and share list show no newsletter link or button

#### Scenario: Refused action
- **WHEN** a Pro user sends a request to add a link, save the edition, send it or add recipients
- **THEN** it is refused with "The newsletter is part of Publisher." and nothing changes

### Requirement: A downgrade keeps the newsletter
After a downgrade to a plan without newsletters, the newsletter data SHALL be kept untouched. Recipients' confirmation and unsubscribe links SHALL keep working, and an edition whose send started before SHALL still be delivered.

#### Scenario: Downgrade keeps the data
- **WHEN** a Publisher user with two sent editions and ten recipients goes back to Pro and later upgrades to Publisher again
- **THEN** the editions, recipients and templates are back unchanged

#### Scenario: Unsubscribe after a downgrade
- **WHEN** a recipient of a user who is now on Pro clicks the unsubscribe link of an earlier edition
- **THEN** the recipient is unsubscribed as usual

### Requirement: Each user has one current edition
Each user SHALL have exactly one current edition, numbered one higher than their last sent edition, starting at 1. Only the current edition SHALL be editable. The newsletter page at `/newsletter` SHALL show the current edition's number, subject, free text, link section, and the `Preview` and `Send` actions.

#### Scenario: First visit
- **WHEN** a user who named their newsletter "Running On Clouds" and never sent an edition opens `/newsletter`
- **THEN** edition 1 is shown with an empty link section, an empty free text and the subject "Running On Clouds #1"

#### Scenario: Before a name
- **WHEN** a user without a newsletter name opens `/newsletter` for the first time
- **THEN** edition 1 has the subject "Newsletter #1"

#### Scenario: After sending
- **WHEN** a user sends edition 3 and opens `/newsletter`
- **THEN** edition 4 is shown, empty, and edition 3 is listed under past editions

### Requirement: Each link appears in at most one edition
A post's URL SHALL be added to at most one of the user's editions, current or sent. Adding a URL that is in a sent edition SHALL be refused with "Already sent in edition <number>." Adding a URL that is already in the current edition SHALL leave it unchanged. Removing a link from the current edition SHALL make it addable again. The rule SHALL apply per user.

#### Scenario: Sent before
- **WHEN** a post was in the sent edition 2 and the user tries to add it to edition 3
- **THEN** it is refused with "Already sent in edition 2." and edition 3 is unchanged

#### Scenario: Removed again
- **WHEN** a user adds a post to the current edition, removes it, and adds it again
- **THEN** the post is in the current edition once

#### Scenario: Other users
- **WHEN** user A sent a link in their edition 1 and user B adds the same link
- **THEN** it is added to user B's current edition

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

### Requirement: The free text is optional and saved
The current edition SHALL have a `Primary text` field of up to 5000 characters, shown in the mail as the design's primary text block, by default above the link section. The field SHALL accept the Markdown subset of `markdown-text`. Changes SHALL be saved on the server automatically, so they are kept after a reload and on other devices. An empty primary text SHALL be left out of the mail.

#### Scenario: Edit and reload
- **WHEN** a user writes a primary text, waits for it to be saved and reloads `/newsletter`
- **THEN** the text is shown in the `Primary text` field

#### Scenario: Empty text
- **WHEN** an edition with an empty primary text is previewed
- **THEN** the preview has no primary text block

#### Scenario: Markdown
- **WHEN** the user writes `A **bold** word` and previews
- **THEN** the preview shows a bold word

### Requirement: The free text can be enhanced with AI
Below the free text field an `Enhance with AI` button SHALL send the text and the titles of the edition's links to the user's AI provider, with built-in instructions to improve clarity and flow, keep the language, facts and meaning, keep its Markdown, and add no links. The answer SHALL replace the field's content and be saved. `Undo` SHALL restore the previous text until the text is edited again. Each use SHALL count as one AI generation.

#### Scenario: Enhance
- **WHEN** a user writes "hi all here are the links of the week" and clicks `Enhance with AI`
- **THEN** the field shows the provider's improved text, it is saved, and one AI generation is counted

#### Scenario: Markdown kept
- **WHEN** the text has a bold word and a link and the user enhances it
- **THEN** the answer keeps the bold word and the link

#### Scenario: Undo
- **WHEN** the user clicks `Undo` right after enhancing
- **THEN** the field shows "hi all here are the links of the week" again and that text is saved

#### Scenario: Empty text
- **WHEN** the free text field is empty
- **THEN** `Enhance with AI` is disabled

#### Scenario: Provider fails or limit reached
- **WHEN** the AI provider is not set up, fails, or the daily generation limit is used up
- **THEN** the free text is unchanged and the reason is shown next to the button, as in the share list

### Requirement: The preview shows the edition as sent
`Preview` SHALL open the current edition in a new tab as the HTML that recipients will receive, with the design, subject, free text and links. The unsubscribe link SHALL be shown as a placeholder that does nothing. The preview SHALL be visible only to the edition's owner.

#### Scenario: Preview
- **WHEN** a user with two links and a free text clicks `Preview`
- **THEN** a new tab shows the blocks of the design in their order, with both links in the chosen template's layout

#### Scenario: Another user
- **WHEN** user B requests user A's preview URL
- **THEN** the response is 404

#### Scenario: No plain-text link
- **WHEN** a user opens the newsletter page or a past edition
- **THEN** no `Plain text` link is offered

### Requirement: An edition is sent to the confirmed recipients
`Send` SHALL ask for confirmation, naming the number of confirmed recipients. Sending SHALL require a newsletter name, at least one link, at least one confirmed recipient and a verified email on the user's account. Otherwise `Send` SHALL be disabled with the missing item named. Once confirmed, the edition SHALL be frozen with its rendered content and sent date, and a new empty current edition SHALL start.

#### Scenario: Send
- **WHEN** a user with three confirmed recipients and two pending ones sends edition 1
- **THEN** the dialog says it goes to 3 recipients, each of the three gets one mail, the pending ones get none, and edition 2 starts empty

#### Scenario: Nothing to send
- **WHEN** the newsletter has no name, the current edition has no links, or the user has no confirmed recipient, or no verified email
- **THEN** `Send` is disabled and the page says which of these is missing

#### Scenario: Double click
- **WHEN** a user submits `Send` twice in quick succession
- **THEN** the edition is sent once and each recipient gets one mail

### Requirement: Edition mails are personal and safe to receive
Each recipient SHALL get a separate message showing no other recipient. It SHALL have HTML and plain-text parts, the edition's subject, the newsletter name as sender name, the user's verified email as reply address, a personal unsubscribe link, and `List-Unsubscribe` and `List-Unsubscribe-Post` headers. The sender address SHALL be `<newsletter id>@<NEWSLETTER_FROM_DOMAIN>` when that domain is set, else the installation's sender address. It SHALL load no remote resources but the link pictures; the brand footer's logo SHALL be embedded in the message.

#### Scenario: Headers
- **WHEN** an edition is sent to `a@example.com` by a user whose verified email is `curator@example.org`
- **THEN** the message to `a@example.com` has only that address in `To`, `Reply-To: curator@example.org`, and a `List-Unsubscribe` URL that unsubscribes only `a@example.com`

#### Scenario: Plain-text part
- **WHEN** the message is viewed in a plain-text mail client
- **THEN** it shows the free text, each link's title and URL, the footer and the unsubscribe URL

#### Scenario: Newsletter address
- **WHEN** `NEWSLETTER_FROM_DOMAIN=news.example.com` and the newsletter "Running On Clouds" with the ID `k3x9m2q7wz4a` sends an edition
- **THEN** the message is from `Running On Clouds <k3x9m2q7wz4a@news.example.com>`

#### Scenario: Same name, different senders
- **WHEN** two newsletters are both named "Running On Clouds" and both send an edition
- **THEN** each message is from its own newsletter's ID address

#### Scenario: No newsletter domain
- **WHEN** `NEWSLETTER_FROM_DOMAIN` is unset and `MAIL_FROM_ADDRESS=rss@example.org`
- **THEN** the message is from `Running On Clouds <rss@example.org>`

#### Scenario: Brand logo embedded
- **WHEN** an edition mail is opened
- **THEN** the footer logo comes from the message itself and no request goes to a server for it

### Requirement: Delivery runs in the background once per recipient
Sending SHALL be queued, with at most one delivery per edition and recipient, even when jobs are retried. The edition SHALL show how many messages are sent, pending and failed. A failed message SHALL be retried by the queue and then shown as failed, without being sent again by any later action. A recipient who unsubscribes before their message is sent SHALL NOT get it.

#### Scenario: Progress
- **WHEN** an edition to 100 recipients is being delivered and a user opens it
- **THEN** it shows the counts of sent, pending and failed messages, updated without a manual reload

#### Scenario: Retried job
- **WHEN** a delivery job is run twice for the same recipient
- **THEN** the recipient gets one message

### Requirement: Past editions are read-only
The newsletter page SHALL list the sent editions, newest first, with number, subject, sent date and recipient count. Opening one SHALL show its frozen content as it was sent, together with its delivery counts. Past editions, their links and their content SHALL NOT be changeable by any request; only whether an edition is published in the public archive SHALL be changeable. Later changes to the design SHALL NOT change past editions.

#### Scenario: View a past edition
- **WHEN** a user opens edition 2 from the list of past editions
- **THEN** the content sent in edition 2 is shown, with no edit, remove, enhance or send controls

#### Scenario: Change attempt
- **WHEN** a request tries to change the free text of, or remove a link from, a sent edition
- **THEN** it is rejected and the edition is unchanged

#### Scenario: Template edited later
- **WHEN** the design used by edition 2 gets a new accent colour
- **THEN** edition 2 still shows the colour it was sent with

#### Scenario: Hiding changes nothing else
- **WHEN** a user hides edition 2 from the archive
- **THEN** its subject, text, links, content and delivery counts are unchanged

### Requirement: The newsletter is per user
Editions, templates, recipients and deliveries SHALL belong to one user. Every newsletter page and request SHALL apply to the signed-in user's newsletter only.

#### Scenario: Other user's edition
- **WHEN** user B requests user A's past edition or tries to remove a link from it
- **THEN** the response is 404 and nothing changes

### Requirement: The newsletter is part of the account export and deletion
The account export SHALL include the newsletter's ID, name, introduction and archive toggle, the design (template, block order, tagline, footer and accent colour), every edition with its subject, primary text, secondary text, header image address, links, sent date and published state, and the recipients with their status and confirmation and unsubscribe times. Deleting an account SHALL delete all of the user's newsletter data, including the editions' header images, queued deliveries that were not sent yet and its public archive.

#### Scenario: Export
- **WHEN** a user with one sent edition that has a header image and a secondary text, and two recipients, downloads their data
- **THEN** the file contains the newsletter's ID, name and archive toggle, the design, the edition with its texts, image address, links and published state, and the two recipients with their status

#### Scenario: Deletion during delivery
- **WHEN** a user deletes their account while an edition is still being delivered
- **THEN** no further messages of that edition are sent

#### Scenario: Archive gone after deletion
- **WHEN** the account of "Running On Clouds" is deleted
- **THEN** its archive returns 404, and nothing of the newsletter remains, including the editions' header images

### Requirement: Each newsletter has a name and a permanent ID
The Newsletter settings menu SHALL let a user set their newsletter's title in a field labelled "Newsletter Title", 3 to 60 characters. Titles need not be unique: any number of newsletters MAY have the same title. Each newsletter SHALL get a unique random ID of 12 lower-case letters and digits when it is created, which SHALL NOT change when it is renamed. The menu SHALL show the sender address with the ID once the newsletter exists, and SHALL NOT show the archive link beside the title field.

#### Scenario: Name already used elsewhere
- **WHEN** another user's newsletter is titled "Weekly Links" and a user saves the title "Weekly Links"
- **THEN** the title is saved and the two newsletters have different IDs

#### Scenario: Same name, same user
- **WHEN** a user saves the title they already have
- **THEN** nothing changes and the ID stays the same

#### Scenario: Rename keeps the ID
- **WHEN** a user renames "Running On Clouds" to "Cloud Notes"
- **THEN** the newsletter keeps its ID, and the menu shows the new title

#### Scenario: Name length
- **WHEN** a user saves a title of two characters or of 61 characters
- **THEN** it is refused and nothing changes

#### Scenario: Names without letters
- **WHEN** a user saves the title "!!!"
- **THEN** it is saved, as it is 3 characters long

#### Scenario: Label and addresses
- **WHEN** a user with a saved newsletter opens the Newsletter settings menu
- **THEN** the field is labelled "Newsletter Title", a `Sender:` address is shown under it, and no `Archive:` line is shown there

### Requirement: Existing newsletters get an ID
When this change is deployed, every existing newsletter SHALL be given its own ID. Their archive links of the form `/n/<handle>` SHALL no longer work, and later editions SHALL be sent from the ID address when `NEWSLETTER_FROM_DOMAIN` is set. Stored editions, recipients, templates and the archive toggle SHALL stay as they were.

#### Scenario: Migrated newsletter
- **WHEN** the newsletter "Running On Clouds" with two sent editions and ten recipients exists before the deploy
- **THEN** after it, the newsletter has an ID, the editions and recipients are unchanged, and `/n/running_on_clouds` returns 404

#### Scenario: Same name before the deploy
- **WHEN** two newsletters could not share a name before and now do
- **THEN** each has a different ID and neither is affected by the other

### Requirement: Posts are reordered by dragging
Each post in the current edition's link section SHALL have a visible drag handle, and only the handle SHALL start a drag, so text selection, links and the `Remove` button keep working. While dragging, the post SHALL look lifted and a placeholder SHALL show where it would land, and nothing else SHALL be added to the page: no menu, extra copy of the post or extra row of its controls appears at the top of the page or anywhere else, from the start of the drag to its end. Dropping SHALL reorder the list at once, without a page reload, and SHALL leave no extra copy of the post, or of its controls, anywhere on the page: the post is shown once, in its new place.

#### Scenario: Drag with the mouse
- **WHEN** a user drags the handle of the third post above the first and drops it
- **THEN** the list shows it first, without a reload, and the other posts keep their relative order

#### Scenario: Only the handle drags
- **WHEN** a user selects text in a post's description or presses `Remove`
- **THEN** no drag starts, the text is selected and the post is removed

#### Scenario: Nothing is left behind
- **WHEN** a user drops a post at a new place
- **THEN** from the moment of the drop on, the post and its move and `Remove` buttons appear exactly once, in the new place, and no copy of them is drawn over the page

#### Scenario: No menu while dragging
- **WHEN** a user starts dragging a post and holds it anywhere over the list
- **THEN** the page shows the lifted post, the placeholder in the list and the other posts, and no menu or other copy of the post or its buttons appears at the top of the page or anywhere else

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

### Requirement: Edition mail shows the date and a link to the online version
The HTML part of an edition mail SHALL start, above the template content, with a line aligned to the right that shows the send date written like `November 13, 2026` and, when the edition has a public page, a separator and a link `View online` to it. An edition has a public page while the newsletter's public page is on and the edition is published. When it has none, the line SHALL show only the date. The plain-text part SHALL start with the same date and, where there is one, the address of the online version.

#### Scenario: With a public page
- **WHEN** edition 4 of a newsletter with a public page is sent on 13 November 2026
- **THEN** the mail starts with `November 13, 2026 | View online` at the top right, and the link opens edition 4's public page

#### Scenario: Without a public page
- **WHEN** an edition is sent while the public page is off
- **THEN** the line shows only the date and no link

#### Scenario: Hidden edition
- **WHEN** the owner hides an edition before sending it
- **THEN** the mail has no `View online` link

#### Scenario: Plain text
- **WHEN** the plain-text part of the edition 4 mail is read
- **THEN** it starts with `November 13, 2026` and the address of edition 4's public page

### Requirement: Edition mail ends with the brand footer
Below the newsletter footer block (when on) and the unsubscribe link, the HTML part of an edition mail SHALL show the brand footer: the Digest Loom logo, the postal address, a copyright line with the current year and a link to `https://digestloom.app`. The plain-text part SHALL end with the address, the copyright line and the same address. The logo SHALL be embedded in the message and have alternative text.

#### Scenario: Footer
- **WHEN** an edition is sent
- **THEN** its HTML ends with the logo, the address, "© <current year> Digest Loom" and a link to `https://digestloom.app`, and its text part ends with the address, the copyright line and `https://digestloom.app`

#### Scenario: Images off
- **WHEN** a mail client does not show images
- **THEN** the address, the copyright line and the link are still readable

#### Scenario: Unsubscribe stays reachable
- **WHEN** an edition is sent
- **THEN** the unsubscribe link is above the brand footer and still unsubscribes only that recipient

### Requirement: The newsletter keeps one design
A newsletter SHALL have one design (see `newsletter-design`) that every edition is rendered with. Editions SHALL NOT have a template choice, and users SHALL NOT be able to keep named templates. Every edition SHALL be headed with the newsletter name when the title block is on.

#### Scenario: One design
- **WHEN** a user opens `/newsletter` or the Newsletter settings menu
- **THEN** no template select or template list is offered, and the design editor is in the settings menu

### Requirement: Editions show the author byline
When the owner has set an author name, a profile picture or a LinkedIn profile, the edition mail and the edition's public page SHALL show them as a byline: the picture, the name, and the name linked to the LinkedIn profile when there is one. Parts the owner has not set SHALL be left out, and an owner who set none SHALL get no byline. The sender name of the mail SHALL stay the newsletter title.

#### Scenario: Full byline
- **WHEN** the owner has set the name "Jane Doe", a picture and a LinkedIn profile and sends an edition
- **THEN** the mail shows the picture and "Jane Doe" linked to the profile, and the From name is the newsletter title

#### Scenario: Name only
- **WHEN** the owner has set only a name
- **THEN** the byline shows the name without a picture or link

#### Scenario: Nothing set
- **WHEN** the owner has set no author details
- **THEN** the mail and the edition page show no byline

### Requirement: The byline comes from the account
Editions, the edition mail and the public pages SHALL take the byline from the author details in the owner's Account menu. Details that existed on the newsletter before they moved to the Account menu SHALL be kept, with their picture. A sent edition SHALL keep the byline it was sent with.

#### Scenario: Sending
- **WHEN** an owner has saved "Jane Doe" and a picture in the Account menu and sends an edition
- **THEN** the mail shows the picture and "Jane Doe", as it did when they were set in the Newsletter menu

#### Scenario: Changed after sending
- **WHEN** the owner changes their name in the Account menu after edition 1 was sent
- **THEN** edition 1's public page keeps the old name and edition 2 is sent with the new one

#### Scenario: Existing details
- **WHEN** an owner who set a name and a picture in the Newsletter menu before this change opens the Account menu
- **THEN** the same name and picture are shown there and the edition mail still shows them

#### Scenario: Not entered
- **WHEN** the owner has set no author details
- **THEN** the mail and the edition page show no byline

### Requirement: The edition has a header image
While the design's `Header image` block is on, the newsletter page SHALL show a `Header Image` section for the current edition, directly below the `Primary text` field, with the recommended size 1200×400 pixels, a preview, and `Upload image`/`Replace` and `Remove` actions. Changes SHALL be saved as soon as they are made, and the image SHALL belong to that edition only. While the block is off the section SHALL NOT be shown and a stored image SHALL be kept.

#### Scenario: Shown with the block
- **WHEN** the `Header image` block is on and the owner opens `/newsletter`
- **THEN** the `Header Image` section is shown below the `Primary text` field

#### Scenario: Hidden without the block
- **WHEN** the `Header image` block is off
- **THEN** the section is not shown, and an image stored on the edition is kept

#### Scenario: Upload
- **WHEN** the owner uploads a 1200×400 JPEG of 300 KB
- **THEN** the section shows its preview and `Preview` shows it as the header image block

#### Scenario: Replace and remove
- **WHEN** the owner replaces the image and then removes it
- **THEN** each change is shown at once and the preview follows

### Requirement: The edition's header image is checked and protected
The upload SHALL be a JPEG, PNG or WebP picture of at most 2 MB and at least 400 pixels wide, checked by content and not by file name, re-encoded without metadata in widths of 400, 800 and 1200 pixels and never enlarged. Anything else SHALL be refused with a message while the current image stays. Only the owner SHALL change the image, and only while the edition is a draft.

#### Scenario: Refused
- **WHEN** the owner uploads a GIF, a 3 MB PNG, a 399-pixel-wide JPEG or a text file named `x.jpg`
- **THEN** it is refused with a message and the current image, if any, stays

#### Scenario: Metadata
- **WHEN** a JPEG with GPS EXIF data is uploaded
- **THEN** none of the stored files contains EXIF data

#### Scenario: Small image
- **WHEN** a 900-pixel-wide image is uploaded
- **THEN** versions of 400 and 800 pixels are stored

#### Scenario: Sent edition
- **WHEN** a request tries to upload or remove the image of a sent edition
- **THEN** it is refused and nothing changes

#### Scenario: Other user
- **WHEN** user B sends a request to change user A's edition image
- **THEN** the response is 404 and nothing changes

### Requirement: The edition has a secondary text
While the design's `Secondary text` block is on, the newsletter page SHALL show a `Secondary text` field for the current edition, below the `Primary text` field and the header image section, holding up to 2000 characters of the Markdown subset of `markdown-text`. It SHALL be saved automatically like the primary text and shown in the mail as the design's secondary text block. A sent edition's secondary text SHALL NOT be changeable.

#### Scenario: Shown with the block
- **WHEN** the `Secondary text` block is on and the owner opens `/newsletter`
- **THEN** a `Secondary text` field is shown

#### Scenario: Per edition
- **WHEN** edition 5 was sent with the secondary text "See you in two weeks" and the owner opens edition 6
- **THEN** edition 6's secondary text is empty and edition 5 still shows its own

#### Scenario: Saved
- **WHEN** the owner writes a secondary text, waits for it to be saved and reloads
- **THEN** the text is shown

#### Scenario: Too long
- **WHEN** the owner writes 2001 characters
- **THEN** saving is refused with a message naming the 2000-character limit and the stored text is unchanged

#### Scenario: Unsafe input
- **WHEN** the text contains HTML markup
- **THEN** the mail shows it as text and renders no markup from it

#### Scenario: Sent edition
- **WHEN** a request tries to change the secondary text of a sent edition
- **THEN** it is refused and nothing changes

### Requirement: The secondary text field exists only with its block
While the design's `Secondary text` block is off, no secondary text field SHALL be shown on the newsletter page or in Settings → Newsletter, the stored text SHALL be kept, and the mail SHALL NOT show it. Switching the block on SHALL show the field again with the kept text.

#### Scenario: Hidden without the block
- **WHEN** the `Secondary text` block is off
- **THEN** no secondary text field is shown on `/newsletter` or in Settings → Newsletter, and the preview omits the text

#### Scenario: Switched back on
- **WHEN** the owner switches the block off, then on again
- **THEN** the field shows the text that was kept
