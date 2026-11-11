# newsletter-recipients Specification

## Purpose
Keeps each user's newsletter recipient list consent-based: recipients confirm before they receive editions and can unsubscribe from every edition.

## Requirements

### Requirement: Recipients are added by the user and confirm by email
The Newsletter settings menu SHALL let a user add recipient addresses, several at once with one per line, and list each recipient with its status: `Pending`, `Confirmed` or `Unsubscribed`. Each new address SHALL be sent a confirmation mail naming the user and the newsletter name, from the same sender address as the newsletter's editions. Only confirmed recipients SHALL receive editions. Invalid and duplicate addresses SHALL be reported and skipped.

#### Scenario: Add recipients
- **WHEN** a user enters `a@example.com`, `b@example.com` and `not-an-address`
- **THEN** the first two are listed as `Pending` and get a confirmation mail, and `not-an-address` is reported as invalid

#### Scenario: Already listed
- **WHEN** a user adds an address that is already on their list
- **THEN** it is reported as already listed, and no second confirmation mail is sent

#### Scenario: Confirmation from the newsletter
- **WHEN** `NEWSLETTER_FROM_DOMAIN=news.example.com` and the newsletter "Running On Clouds" invites `a@example.com`
- **THEN** the confirmation mail is from `Running On Clouds <running_on_clouds@news.example.com>` and asks to subscribe to "Running On Clouds"

### Requirement: Confirmation links need a click and expire
The confirmation mail SHALL contain a link that opens a page with a `Confirm subscription` button. Opening the link SHALL NOT confirm by itself, and pressing the button SHALL confirm and record the time. Links SHALL expire after 7 days and be single-use. The user SHALL be able to resend the confirmation to a pending recipient at most once per 24 hours.

#### Scenario: Confirm
- **WHEN** a recipient opens the link and presses `Confirm subscription`
- **THEN** the recipient is `Confirmed`, the confirmation time is stored, and the page says they will receive the newsletter

#### Scenario: Link scanner
- **WHEN** a mail security scanner fetches the confirmation link
- **THEN** the recipient stays `Pending`

#### Scenario: Expired link
- **WHEN** a recipient opens a confirmation link after 8 days
- **THEN** the page says the link has expired and the recipient stays `Pending`

#### Scenario: Resend too soon
- **WHEN** a user resends the confirmation to a pending recipient twice within an hour
- **THEN** the second resend is refused with the time when it is possible again

### Requirement: Every edition can be unsubscribed from
Each edition mail SHALL contain a personal unsubscribe link and support one-click unsubscribing through `List-Unsubscribe-Post`. Opening the link SHALL show an `Unsubscribe` button, and pressing it or a one-click request SHALL mark the recipient `Unsubscribed` with the time. A tampered link SHALL be rejected.

#### Scenario: Unsubscribe from the mail
- **WHEN** a recipient opens the unsubscribe link and presses `Unsubscribe`
- **THEN** the recipient is `Unsubscribed` and gets no later editions

#### Scenario: Mail client one-click
- **WHEN** a mail client sends the one-click unsubscribe request for a recipient
- **THEN** that recipient is `Unsubscribed` without opening a page

#### Scenario: Tampered link
- **WHEN** someone changes the recipient in an unsubscribe link
- **THEN** the page says the link is invalid and no recipient changes

### Requirement: Unsubscribed addresses stay suppressed
An address that unsubscribed from a user's newsletter SHALL NOT be invited or sent editions by that user again, also after the user removed it from the list and added it again. The user SHALL see such an address as `Unsubscribed` and be told it can't be invited again. The address SHALL be able to subscribe again only through a new confirmation it requests itself on the newsletter's public page; confirming SHALL lift the suppression.

#### Scenario: Remove and re-add
- **WHEN** a recipient unsubscribed, the user removes the address and adds it again
- **THEN** no confirmation mail is sent and the address is listed as `Unsubscribed`

#### Scenario: Subscribing again
- **WHEN** an unsubscribed address signs up on the newsletter's public page and confirms
- **THEN** it is `Confirmed` again and receives later editions

#### Scenario: Not confirmed again
- **WHEN** an unsubscribed address signs up on the public page and never confirms
- **THEN** it stays suppressed and receives no editions

### Requirement: Recipients can be removed
The user SHALL be able to remove a recipient. A removed recipient SHALL get no later editions and no further confirmation mails. Removing SHALL keep only the suppression of unsubscribed addresses.

#### Scenario: Remove a confirmed recipient
- **WHEN** a user removes a confirmed recipient
- **THEN** the address is no longer listed and gets no later editions

### Requirement: Recipient lists are limited
A user SHALL be able to keep at most `NEWSLETTER_MAX_RECIPIENTS` recipients (default 500), counting pending and confirmed ones. A user SHALL be able to send at most `NEWSLETTER_INVITES_PER_DAY` confirmation mails within 24 hours (default 50), counting resends. Additions beyond a limit SHALL be refused with a message naming the limit, while the ones within it are added.

#### Scenario: Invitation limit
- **WHEN** `NEWSLETTER_INVITES_PER_DAY=2` and a user adds three new addresses at once
- **THEN** two are added and invited, and the third is refused with "You can send at most 2 confirmation mails per day."

#### Scenario: Recipient limit
- **WHEN** a user with 500 recipients adds another address
- **THEN** it is refused with "Your newsletter can have at most 500 recipients."

### Requirement: Recipient addresses stay private
Recipient addresses SHALL be visible only to the user who added them. They SHALL NOT appear in other recipients' messages, in other users' pages, or in logs beyond what mail delivery itself records.

#### Scenario: Other user
- **WHEN** user B opens their Newsletter settings menu
- **THEN** none of user A's recipients are listed

### Requirement: Recipients can come from the public page
A recipient who signed up on the newsletter's public page SHALL be listed with the others in the Newsletter settings menu, with the status `Pending` until confirmed and then `Confirmed`, and SHALL be marked as self-signed-up. Such recipients SHALL count against the recipient limit, and each confirmation mail SHALL count against the daily invitation limit. The owner SHALL be able to remove them as any recipient.

#### Scenario: Listed
- **WHEN** a visitor signs up and confirms
- **THEN** the owner's list shows the address as `Confirmed` and self-signed-up

#### Scenario: Limits
- **WHEN** the owner already has 500 recipients and a visitor signs up
- **THEN** no recipient is added and no mail is sent
