## ADDED Requirements

### Requirement: Account email carries the brand header
The HTML part of every account email SHALL start with a header showing the Digest Loom logo at the left and a "Get started" button at the right. The button SHALL link to `https://digestloom.app`. The outgoing newsletter edition SHALL NOT use this header.

#### Scenario: Header on an account email
- **WHEN** an address confirmation is sent
- **THEN** its HTML shows the logo at the top left and a "Get started" button at the top right that links to `https://digestloom.app`

#### Scenario: Newsletter edition unchanged
- **WHEN** a newsletter edition is sent
- **THEN** it shows neither this header nor this footer

### Requirement: Account email carries the brand footer
The HTML part of every account email SHALL end with a footer showing the logo, a postal address and a copyright line with the current year. The plain-text part SHALL end with the same address and copyright line.

#### Scenario: Footer in both parts
- **WHEN** any account email is sent
- **THEN** its HTML footer shows the logo, the address and "© <current year>", and its text part ends with the address and the same copyright line

### Requirement: Logo images are embedded
Logos in account email SHALL be embedded in the message itself and SHALL NOT be loaded from any server. Every embedded image SHALL have alternative text, so the header and footer still read with images off.

#### Scenario: Images off
- **WHEN** a mail client does not show images
- **THEN** the header still names "Digest Loom", the button still works and the footer still shows the address and copyright

## MODIFIED Requirements

### Requirement: Account email content
Every account email SHALL have a plain-text and an HTML part with the same content, SHALL name the application (`APP_NAME`), and SHALL say why it was sent. Links in email SHALL be absolute URLs on the configured `APP_URL`, except the "Get started" link to `https://digestloom.app` in the brand header. Emails SHALL NOT contain tracking pixels or third-party resources.

#### Scenario: Link on the configured host
- **WHEN** `APP_URL=https://digest.example` and a link is requested through a request with a forged `Host` header
- **THEN** the link in the email starts with `https://digest.example/`

#### Scenario: No remote content
- **WHEN** a sign-in email is opened in a mail client
- **THEN** it loads no images or other resources from any server, and its logos come from the message itself
