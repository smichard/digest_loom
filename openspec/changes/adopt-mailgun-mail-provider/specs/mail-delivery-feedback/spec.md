# Spec Delta

## Purpose

Lets the mail provider tell the application which addresses can't be reached or complained, so newsletter editions are no longer sent to them. It covers receiving the provider's events and what they change.

## ADDED Requirements

### Requirement: Mailgun events are accepted only with a valid signature
The application SHALL accept Mailgun's webhook only when a Mailgun signing key is configured, and SHALL verify each event's signature and timestamp against it. An event with an invalid signature, a timestamp older than 5 minutes or a malformed body SHALL be refused and change nothing. Without a configured signing key the endpoint SHALL answer as if it did not exist.

#### Scenario: Valid event
- **WHEN** Mailgun posts an event signed with the configured key
- **THEN** the application answers success and processes it

#### Scenario: Forged event
- **WHEN** someone posts an event with a wrong signature
- **THEN** the application answers 401 and no recipient or suppression changes

#### Scenario: Replayed event
- **WHEN** a correctly signed event is posted again 10 minutes after its timestamp
- **THEN** the application refuses it and changes nothing

#### Scenario: Not configured
- **WHEN** no Mailgun signing key is set and anything is posted to the endpoint
- **THEN** the application answers 404

### Requirement: Each event is processed once
A repeated delivery of the same Mailgun event, which Mailgun does after a timeout or error, SHALL have no further effect. A failure while processing SHALL be answered with a server error so that Mailgun retries.

#### Scenario: Retried event
- **WHEN** Mailgun delivers the same event twice
- **THEN** the second delivery is acknowledged and nothing changes again

### Requirement: Permanent failures suppress the address
A `failed` event with severity `permanent` SHALL suppress that address for every user's newsletter and mark each of its recipient entries as `Bounced`. Temporary failures SHALL change nothing, because the provider retries them itself.

#### Scenario: Hard bounce
- **WHEN** Mailgun reports a permanent failure for `gone@example.com`, which is a recipient of two users
- **THEN** both users list it as `Bounced`, and it receives no later editions or confirmation mails from either

#### Scenario: Soft bounce
- **WHEN** Mailgun reports a temporary failure because a mailbox is full
- **THEN** the recipient stays as it was and still receives the next edition

### Requirement: Complaints unsubscribe the address
A `complained` event SHALL unsubscribe that address from every user's newsletter and suppress it, exactly as if its owner had used the unsubscribe link.

#### Scenario: Spam complaint
- **WHEN** a recipient marks an edition as spam and Mailgun reports the complaint
- **THEN** the address is listed as `Unsubscribed` for every user who had it and receives no later editions

### Requirement: Events for unknown addresses are harmless
An event for an address no user has as a recipient SHALL be acknowledged without any change and without writing the address to the log. The application SHALL ignore event types it does not act on.

#### Scenario: Unknown address
- **WHEN** Mailgun reports a complaint for an address that is on no list
- **THEN** the application answers success and nothing changes

#### Scenario: Delivered event
- **WHEN** Mailgun posts a `delivered` event
- **THEN** it is acknowledged and nothing changes
