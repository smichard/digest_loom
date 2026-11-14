# Spec Delta

## ADDED Requirements

### Requirement: Bounced addresses stay suppressed
An address that the mail provider reported as permanently undeliverable SHALL be listed as `Bounced`, SHALL NOT be invited or sent editions by any user, also after the user removed it and added it again, and SHALL NOT count against the recipient limit. The user SHALL be told it can't be invited again. The address SHALL be able to subscribe again only through a new confirmation it requests itself on the newsletter's public page; confirming SHALL lift the suppression.

#### Scenario: Remove and re-add
- **WHEN** a recipient is `Bounced`, the user removes the address and adds it again
- **THEN** no confirmation mail is sent and the address is listed as `Bounced`

#### Scenario: Limit
- **WHEN** a user with 499 confirmed recipients has one more address that bounced
- **THEN** the user can still add another address

#### Scenario: Subscribing again
- **WHEN** a bounced address signs up on the public page and confirms
- **THEN** it is `Confirmed` again and receives later editions

#### Scenario: Not sent
- **WHEN** an edition is sent and one recipient is `Bounced`
- **THEN** that recipient gets no mail and the others do
