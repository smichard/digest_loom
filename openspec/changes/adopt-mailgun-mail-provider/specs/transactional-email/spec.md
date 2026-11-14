# Spec Delta

## ADDED Requirements

### Requirement: Mailgun is a supported mailer
`MAIL_MAILER=mailgun` SHALL send through Mailgun's API using the sending domain, the API key and the region endpoint the operator configures; the EU region SHALL be selectable. Counting as configured, queuing, retries and the sender rules SHALL be the same as for any other mailer. SMTP to Mailgun SHALL keep working unchanged.

#### Scenario: Native mailer
- **WHEN** `MAIL_MAILER=mailgun`, a sending domain and an API key are set and an address confirmation is sent
- **THEN** the message is delivered through Mailgun and comes from `MAIL_FROM_ADDRESS`

#### Scenario: EU region
- **WHEN** the Mailgun endpoint is set to the EU API host
- **THEN** messages are sent through the EU endpoint

#### Scenario: Missing credentials
- **WHEN** `MAIL_MAILER=mailgun` but no API key is set
- **THEN** a delivery fails and is logged and retried like any other failed delivery, without the message body or any link token

### Requirement: The application adds no tracking at the provider
Messages SHALL NOT ask the provider to track opens or clicks, and the documented provider setup SHALL turn tracking off for the sending domain, so no pixel is added and no link is rewritten.

#### Scenario: Message through Mailgun
- **WHEN** a newsletter edition is sent through Mailgun
- **THEN** it contains no tracking pixel and every link in it is the one the curator added

### Requirement: Every message from a newsletter's sender address is deliverable
With `NEWSLETTER_FROM_DOMAIN` set, the operator documentation SHALL tell which DNS records the sending domain needs and what happens to a reply sent to a newsletter's sender address, so replies don't vanish. Replies SHALL still go to the curator through `Reply-To`.

#### Scenario: Reply to the sender address
- **WHEN** a recipient writes to `<public_id>@news.example.com` instead of replying
- **THEN** the documented setup either bounces it at once or delivers it to a mailbox the operator chose
