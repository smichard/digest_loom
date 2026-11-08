# outbound-requests Specification

## Purpose
Every request the server sends on behalf of a user (feeds, article pages, images, favicons, AI endpoints) stays on public addresses unless an operator allows more, and is bounded in size and time.

## Requirements

### Requirement: Only public addresses are fetched
Server-side requests SHALL only use the `http` and `https` schemes, on ports 80 and 443. They SHALL only connect to addresses that are globally routable, unless the target is allowlisted. All A and AAAA addresses of a host SHALL be checked, and the request SHALL be refused if any of them is not allowed. Alternative notations of an address (decimal, hexadecimal, IPv4-mapped IPv6, NAT64) SHALL be checked as the address they denote.

#### Scenario: Metadata address as a feed
- **WHEN** a user saves the feed URL `http://169.254.169.254/latest/meta-data/`
- **THEN** no request is sent and the feed shows "Address not allowed"

#### Scenario: Private address behind a public name
- **WHEN** a feed's host name resolves to `10.0.0.5`
- **THEN** no request is sent and the feed shows "Address not allowed"

#### Scenario: Hidden loopback notation
- **WHEN** a feed URL uses `http://2130706433/`, `http://0x7f.1/` or `http://[::ffff:127.0.0.1]/`
- **THEN** no request is sent

#### Scenario: Non-standard port
- **WHEN** a feed URL is `https://example.com:8443/feed.xml` and the host isn't allowlisted
- **THEN** no request is sent and the feed shows "Address not allowed"

#### Scenario: Credentials in the URL
- **WHEN** a feed URL contains user info such as `https://user:pass@example.com/feed.xml`
- **THEN** no request is sent

### Requirement: The checked address is the one connected to
A request SHALL connect to exactly the address that passed the check, so that a second DNS answer can't change the destination.

#### Scenario: DNS rebinding
- **WHEN** a host answers the check with a public address and would answer a second lookup with `127.0.0.1`
- **THEN** the request goes to the public address only

### Requirement: Redirects are checked hop by hop
Redirects SHALL be followed at most 5 times. Every target SHALL pass the same checks as the original URL and be pinned the same way.

#### Scenario: Redirect to an internal address
- **WHEN** a public feed URL redirects to `http://192.168.1.1/admin`
- **THEN** the redirect is not followed and the feed shows "Address not allowed"

#### Scenario: Redirect loop
- **WHEN** a URL redirects more than 5 times
- **THEN** the request stops and the feed shows "Too many redirects"

### Requirement: Operators can allow private targets
`FETCH_ALLOWED_HOSTS` SHALL accept comma-separated host names, `host:port` entries and CIDR ranges or single IPs. A host name entry SHALL allow that host on any port. A `host:port` entry SHALL allow only that port. A CIDR entry SHALL allow addresses in the range on ports 80 and 443. Allowlisted requests SHALL still follow the pinning, redirect, size and time rules.

#### Scenario: Local Ollama
- **WHEN** `FETCH_ALLOWED_HOSTS=ollama:11434` is set and the AI endpoint is `http://ollama:11434/v1`
- **THEN** generation requests reach the local server

#### Scenario: LAN feed
- **WHEN** `FETCH_ALLOWED_HOSTS=192.168.1.0/24` is set and a feed resolves to `192.168.1.20` on port 80
- **THEN** the feed is fetched

#### Scenario: Redirect out of the allowlist
- **WHEN** an allowlisted host redirects to `http://10.0.0.9/`, which isn't allowlisted
- **THEN** the redirect is not followed

### Requirement: Responses are bounded
Response bodies SHALL be read only up to a limit: 5 MB for feeds, 1 MB for article pages, 1 MB for images and 1 MB for AI responses, configurable through `FETCH_MAX_FEED_BYTES`, `FETCH_MAX_PAGE_BYTES` and `FETCH_MAX_IMAGE_BYTES`. Reading SHALL stop once the limit is reached. A connection SHALL time out after 5 seconds, and a request after 10 seconds (60 seconds for AI requests). At most `FETCH_MAX_ITEMS` (default 200) items SHALL be taken from one feed response.

#### Scenario: Oversized feed
- **WHEN** a feed response is 50 MB
- **THEN** reading stops after 5 MB, no posts are stored from it, and the feed shows "Response too large"

#### Scenario: Huge feed
- **WHEN** a valid feed response contains 3,000 items
- **THEN** only the first 200 are stored

#### Scenario: Slow server
- **WHEN** a server accepts the connection but sends nothing for 15 seconds
- **THEN** the request is aborted and the feed shows "Timed out"

### Requirement: Fetch errors don't reveal network details
The reason shown for a failed fetch SHALL be one of "Address not allowed", "Could not connect", "Timed out", "Response too large", "Too many redirects", "HTTP `<status>`" or "Invalid feed content". Connection details such as resolved addresses, ports or system error texts SHALL only be written to the log.

#### Scenario: Refused connection
- **WHEN** an allowlisted host refuses the connection
- **THEN** the feed shows "Could not connect", and the log has the full error with address and port
