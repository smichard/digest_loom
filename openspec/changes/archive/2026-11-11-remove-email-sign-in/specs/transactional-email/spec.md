# Spec Delta

## MODIFIED Requirements

### Requirement: Email is configured by the operator
Transactional email SHALL count as configured only when `MAIL_MAILER` names a mailer, `MAIL_FROM_ADDRESS` is set and `APP_URL` is set, because links in mails are built from it. Without it, features that need to send email SHALL stay off, and the rest of the application SHALL work as before.

#### Scenario: Self-hosted without mail
- **WHEN** an installation sets no `MAIL_*` variables
- **THEN** no feature offers to send email, and signing in, reading and starring work as before

#### Scenario: Sender
- **WHEN** `MAIL_FROM_ADDRESS=hello@digest.example` and `MAIL_FROM_NAME=DigestLoom` are set and an address confirmation is sent
- **THEN** the email comes from `DigestLoom <hello@digest.example>`

### Requirement: Email is sent in the background
Email SHALL be queued and sent by the queue worker, not during the web request. A failed delivery SHALL be logged without the message body or any link token, and SHALL NOT change the response the visitor already received.

#### Scenario: Mail server down
- **WHEN** the mail server refuses connections while an address change is requested
- **THEN** the user still gets the answer shown before sending, and the log records the failed delivery without the link
