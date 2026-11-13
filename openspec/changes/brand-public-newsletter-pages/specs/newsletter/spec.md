## ADDED Requirements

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
Below the template footer and the unsubscribe link, the HTML part of an edition mail SHALL show the brand footer: the Digest Loom logo, the postal address, a copyright line with the current year and a link to `https://digestloom.app`. The plain-text part SHALL end with the address, the copyright line and the same address. The logo SHALL be embedded in the message and have alternative text.

#### Scenario: Footer
- **WHEN** an edition is sent
- **THEN** its HTML ends with the logo, the address, "© <current year> Digest Loom" and a link to `https://digestloom.app`, and its text part ends with the address, the copyright line and `https://digestloom.app`

#### Scenario: Images off
- **WHEN** a mail client does not show images
- **THEN** the address, the copyright line and the link are still readable

#### Scenario: Unsubscribe stays reachable
- **WHEN** an edition is sent
- **THEN** the unsubscribe link is above the brand footer and still unsubscribes only that recipient

## MODIFIED Requirements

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
