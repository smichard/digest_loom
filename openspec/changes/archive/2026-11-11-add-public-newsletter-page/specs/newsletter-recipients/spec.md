# Spec Delta

## MODIFIED Requirements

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

## ADDED Requirements

### Requirement: Recipients can come from the public page
A recipient who signed up on the newsletter's public page SHALL be listed with the others in the Newsletter settings menu, with the status `Pending` until confirmed and then `Confirmed`, and SHALL be marked as self-signed-up. Such recipients SHALL count against the recipient limit, and each confirmation mail SHALL count against the daily invitation limit. The owner SHALL be able to remove them as any recipient.

#### Scenario: Listed
- **WHEN** a visitor signs up and confirms
- **THEN** the owner's list shows the address as `Confirmed` and self-signed-up

#### Scenario: Limits
- **WHEN** the owner already has 500 recipients and a visitor signs up
- **THEN** no recipient is added and no mail is sent
