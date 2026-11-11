# error-reporting Specification

## Purpose
Sends the application's unexpected errors to an external, Sentry-compatible error tracker so the operator learns about failures, without exposing users' personal data or secrets to that service.

## Requirements

### Requirement: Error reporting is opt-in
Errors SHALL be reported only when `SENTRY_DSN` is set. The DSN SHALL be accepted for Sentry and for Sentry-compatible services such as GlitchTip. Without it, nothing SHALL be sent anywhere.

#### Scenario: Not configured
- **WHEN** `SENTRY_DSN` is not set and an exception occurs
- **THEN** it is only written to the container log, as before

#### Scenario: GlitchTip
- **WHEN** `SENTRY_DSN` points to a GlitchTip project and a page throws an exception
- **THEN** the exception appears in that GlitchTip project

### Requirement: What is reported
Unhandled exceptions in web requests, console commands and queue jobs, and jobs that fail for good, SHALL be reported with the exception, stack trace, route or command name, environment (`SENTRY_ENVIRONMENT`, default `APP_ENV`) and release (the application version). Validation errors, 404s, 401s, 429s and refusals the application shows to users SHALL NOT be reported. Performance tracing SHALL be off unless `SENTRY_TRACES_SAMPLE_RATE` is above 0.

#### Scenario: Failed job
- **WHEN** a queue job throws on its last attempt
- **THEN** one error event with the job's class name is reported

#### Scenario: Expected refusal
- **WHEN** a user's save is refused by a quota
- **THEN** nothing is reported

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
