# newsletter-signup Specification

## Purpose

Lets visitors subscribe to a newsletter from its public page with a double opt-in confirmation, protects the form from abuse and keeps a record of each consent.

## Requirements

### Requirement: Visitors can sign up on the public page
While the public page is on, the overview page SHALL show a sign-up form with one email field, a `Subscribe` button and a privacy notice, usable without an account or scripts. Submitting a valid address SHALL create a `Pending` recipient and send the existing confirmation mail. The subscription SHALL become active only after the recipient confirms.

#### Scenario: Sign up
- **WHEN** a visitor enters `a@example.com` and presses `Subscribe`
- **THEN** the page says "Please check your inbox to confirm your subscription.", the owner's list has `a@example.com` as `Pending`, and a confirmation mail is sent from the newsletter's address

#### Scenario: Confirm
- **WHEN** the visitor opens the mail's link and presses `Confirm subscription`
- **THEN** the address is `Confirmed`, and the next edition is sent to it with the unsubscribe link

#### Scenario: Not confirmed
- **WHEN** the visitor never presses `Confirm subscription`
- **THEN** the address gets no edition

#### Scenario: Page off
- **WHEN** a visitor posts the sign-up for a newsletter whose public page is off
- **THEN** the response is 404 and nothing is stored

### Requirement: The form carries a privacy notice
The notice SHALL say how the address is used and SHALL link to `NEWSLETTER_PRIVACY_URL` when the operator sets it.

#### Scenario: Privacy link
- **WHEN** `NEWSLETTER_PRIVACY_URL=https://example.org/privacy` is set
- **THEN** the notice links to it, and without the variable the notice has no link

### Requirement: Every sign-up outcome has on-page feedback
The page SHALL show a message next to the form for success, for an invalid address (`Please enter a valid email address.`), for too many attempts (`Too many attempts, please try again later.`) and for a newsletter at its recipient or invitation limit (`This newsletter can't accept sign-ups right now.`). Messages SHALL be escaped and the typed address kept after a refusal.

#### Scenario: Invalid address
- **WHEN** a visitor submits `not-an-address`
- **THEN** the page shows "Please enter a valid email address." and keeps the typed text

#### Scenario: Limit reached
- **WHEN** the owner has reached the recipient limit
- **THEN** the page shows "This newsletter can't accept sign-ups right now." and nothing is stored

### Requirement: Sign-up never reveals who is subscribed
An address that is already pending, confirmed or unsubscribed SHALL get exactly the success message, with no difference in text or status.

#### Scenario: Already subscribed
- **WHEN** a visitor submits an address that is already confirmed
- **THEN** the page shows the success message, no new recipient is created and no mail is sent

#### Scenario: Pending again
- **WHEN** a visitor submits a pending address a second time within 24 hours
- **THEN** the page shows the success message and no second mail is sent

#### Scenario: Confirmation lost
- **WHEN** a visitor submits a pending address more than 24 hours after the last mail
- **THEN** the page shows the success message and a new confirmation mail is sent

### Requirement: The sign-up endpoint resists abuse
The form SHALL have a hidden honeypot field and a time check. A submission that fills the honeypot or arrives within 3 seconds of the page being served SHALL get the success message without storing anything or sending a mail. Requests SHALL be limited to 5 per minute per IP and 60 per hour per newsletter, answered with the too-many-attempts message and status 429. The owner's daily invitation limit SHALL apply as well.

#### Scenario: Honeypot
- **WHEN** a bot fills the hidden field
- **THEN** it sees the success message, no recipient is created and no mail is sent

#### Scenario: Too fast
- **WHEN** a form is submitted one second after it was served
- **THEN** nothing is stored and no mail is sent

#### Scenario: Per-IP limit
- **WHEN** one IP sends six sign-ups within a minute
- **THEN** the sixth gets 429 with the too-many-attempts message and the first five were processed

#### Scenario: Mail bombing
- **WHEN** one IP tries to sign up the same victim address on many newsletters
- **THEN** each address gets at most one confirmation mail per newsletter per 24 hours and the per-IP limit stops the rest

### Requirement: Consent is recorded
A sign-up SHALL store the time of the request and the page it came from (the newsletter's overview or an edition's address). Confirming SHALL store the confirmation time as now. The owner's list SHALL show a recipient's source and consent time, and the account export SHALL include both. No account SHALL be created for a visitor.

#### Scenario: Stored
- **WHEN** a visitor signs up from edition 3's page
- **THEN** the recipient has the sign-up time, the source `edition_3`, and after confirmation the confirmation time

#### Scenario: No account
- **WHEN** a visitor signs up and confirms
- **THEN** no user exists for the address

#### Scenario: Export
- **WHEN** the owner downloads their data
- **THEN** each self-signed-up recipient has its source and consent time

### Requirement: The confirmation mail names the newsletter
The confirmation mail SHALL be sent through the application's mail setup, from the newsletter's sender address, naming the newsletter and the page where the visitor signed up, and SHALL ask to confirm. It SHALL not contain the visitor's address anywhere but its recipient field. Its text SHALL come from translatable strings.

#### Scenario: Content
- **WHEN** a visitor signs up for "Running On Clouds"
- **THEN** the mail asks to confirm the subscription to "Running On Clouds" and links to the confirmation page
