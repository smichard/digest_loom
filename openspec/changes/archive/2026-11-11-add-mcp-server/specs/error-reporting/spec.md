# Spec Delta

## MODIFIED Requirements

### Requirement: Reports carry no personal data or secrets
Reports SHALL identify the user only by account ID. They SHALL NOT contain:
- email addresses, names or IP addresses
- request bodies
- cookies, `Authorization` headers or API keys
- feed tokens, MCP tokens, or the tokens in sign-in, confirmation and unsubscribe links

These SHALL be removed from URLs, headers, breadcrumbs and exception messages before an event leaves the application.

#### Scenario: Feed token in URL
- **WHEN** an exception occurs while serving `/favorites?token=abc123…`
- **THEN** the reported URL shows `/favorites?token=[redacted]`

#### Scenario: Sign-in link
- **WHEN** an exception occurs on `/auth/email/<token>`
- **THEN** the reported URL shows `/auth/email/[redacted]`

#### Scenario: Signed-in user
- **WHEN** an exception occurs for a signed-in user
- **THEN** the report contains their account ID and neither their email nor their IP address

#### Scenario: MCP token
- **WHEN** an exception occurs while serving a request to `/mcp` with `Authorization: Bearer mcp_dl_…`
- **THEN** the report contains neither the header nor the token
