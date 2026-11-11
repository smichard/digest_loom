# Spec Delta

## MODIFIED Requirements

### Requirement: Every page requires a login
Every page and endpoint SHALL require a signed-in user, except: login page and request, OIDC redirect and callback, digest unsubscribe link, the MCP endpoint `/mcp` (which has its own token), newsletter confirmation and unsubscribe links, a newsletter's public archive, the Paddle webhook, `/health` and `/favorites` with a valid token, and `/up`. Unauthenticated page requests SHALL be redirected to `/login` and returned to the requested URL after login. Unauthenticated JSON requests SHALL get a 401.

#### Scenario: Redirect and return
- **WHEN** a visitor without a session opens `/t/customer?autoplay=30`
- **THEN** they are redirected to `/login`, and after signing in they land on `/t/customer?autoplay=30`

#### Scenario: JSON request
- **WHEN** a request without a session sends `PUT /settings`
- **THEN** it gets a 401 and nothing is changed

#### Scenario: Health check
- **WHEN** `/up` is requested without a session
- **THEN** it returns 200

#### Scenario: Digest unsubscribe
- **WHEN** a visitor without a session opens a valid digest unsubscribe link
- **THEN** the unsubscribe page is shown instead of a redirect to `/login`

#### Scenario: Newsletter links
- **WHEN** a recipient without a session opens a newsletter confirmation or unsubscribe link
- **THEN** the confirmation or unsubscribe page is shown instead of a redirect to `/login`, while `/newsletter` without a session redirects to `/login`

#### Scenario: Newsletter archive
- **WHEN** a visitor without a session opens the public archive of a newsletter whose archive is published
- **THEN** the archive page is shown instead of a redirect to `/login`

#### Scenario: Paddle webhook
- **WHEN** Paddle sends a signed webhook to `/billing/paddle/webhook`
- **THEN** it is processed without a session, while `/billing/checkout` without a session redirects to `/login`

#### Scenario: Health endpoint
- **WHEN** a monitor without a session requests `/health` with the configured token
- **THEN** it gets the health report instead of a redirect to `/login`

#### Scenario: Email link pages
- **WHEN** a visitor without a session opens a former email sign-in link `/auth/email/<token>`
- **THEN** the page is not found and nobody is signed in

#### Scenario: MCP endpoint
- **WHEN** a client without a session sends a request with a valid MCP token to `/mcp`
- **THEN** the request is accepted instead of being redirected to `/login`, while a request to `/mcp` without a valid token gets a 401
