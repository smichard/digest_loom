# Spec Delta

## MODIFIED Requirements

### Requirement: Every page requires a login
Every page and endpoint SHALL require a signed-in user, except: login page and request, OIDC redirect and callback, digest unsubscribe link, newsletter confirmation and unsubscribe links, a newsletter's public archive, the Paddle webhook, `/health` and `/favorites` with a valid token, and `/up`. Unauthenticated page requests SHALL be redirected to `/login` and returned to the requested URL after login. Unauthenticated JSON requests SHALL get a 401.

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

### Requirement: Stay signed in
The login page SHALL offer "Stay signed in": below the password field and directly above "Sign in" when the local form is shown, directly above the OIDC button when only OIDC is configured. When ticked, a remember cookie SHALL keep the browser signed in across restarts, for every way of signing in. For OIDC users it SHALL be honoured for at most `OIDC_SESSION_DAYS` (default 30) after their last OIDC login.

#### Scenario: Position with a local account
- **WHEN** a local account is configured and a visitor opens `/login`
- **THEN** the order is the username field, the password field, "Stay signed in", then the "Sign in" button

#### Scenario: Position with OIDC only
- **WHEN** only OIDC is configured and a visitor opens `/login`
- **THEN** "Stay signed in" is shown directly above the OIDC button

#### Scenario: Kiosk restart
- **WHEN** a kiosk browser signed in with "Stay signed in" is restarted and opens `/t/News?autoplay=30`
- **THEN** the page opens without a login prompt

#### Scenario: Image update
- **WHEN** the container is recreated from a newer image with the same storage volume
- **THEN** a browser with a remember cookie is still signed in

#### Scenario: Email sign-in
- **WHEN** a visitor opens a former email sign-in link `/auth/email/<token>`
- **THEN** the page is not found and no remember cookie is set

### Requirement: Fail closed without a login method
When neither a local user nor OIDC is configured, the login page SHALL explain which environment variables to set, and no other page SHALL be reachable.

#### Scenario: Nothing configured
- **WHEN** the container starts without `AUTH_*` and `OIDC_*` variables and a visitor opens `/`
- **THEN** they see the login page with the setup notice and no posts

#### Scenario: Email sign-in only
- **WHEN** only `AUTH_EMAIL_ENABLED=true` with a configured mailer is set
- **THEN** the login page shows the setup notice and no email form, because email sign-in no longer exists
