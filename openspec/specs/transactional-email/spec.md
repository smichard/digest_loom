# transactional-email Specification

## Purpose
Defines how the application sends account email such as sign-in links, address confirmations and account notices: when sending is available, how messages leave the application, and what they may contain.

## Requirements

### Requirement: Email is configured by the operator
Transactional email SHALL count as configured only when `MAIL_MAILER` names a mailer, `MAIL_FROM_ADDRESS` is set and `APP_URL` is set, because links in mails are built from it. Without it, features that need to send email SHALL stay off, and the rest of the application SHALL work as before.

#### Scenario: Self-hosted without mail
- **WHEN** an installation sets no `MAIL_*` variables
- **THEN** no feature offers to send email, and signing in, reading and starring work as before

#### Scenario: Sender
- **WHEN** `MAIL_FROM_ADDRESS=hello@digest.example` and `MAIL_FROM_NAME=DigestLoom` are set and a sign-in link is sent
- **THEN** the email comes from `DigestLoom <hello@digest.example>`

### Requirement: Email is sent in the background
Email SHALL be queued and sent by the queue worker, not during the web request. A failed delivery SHALL be logged without the message body or any link token, and SHALL NOT change the response the visitor already received.

#### Scenario: Mail server down
- **WHEN** the mail server refuses connections while a sign-in link is requested
- **THEN** the visitor still sees the "Check your inbox" message, and the log records the failed delivery without the link

### Requirement: Account email content
Every account email SHALL have a plain-text and an HTML part with the same content, SHALL name the application (`APP_NAME`), and SHALL say why it was sent. Links in email SHALL be absolute URLs on the configured `APP_URL`. Emails SHALL NOT contain tracking pixels or third-party resources.

#### Scenario: Link on the configured host
- **WHEN** `APP_URL=https://digest.example` and a link is requested through a request with a forged `Host` header
- **THEN** the link in the email starts with `https://digest.example/`

#### Scenario: No remote content
- **WHEN** a sign-in email is opened in a mail client
- **THEN** it loads no images or other resources from any server
