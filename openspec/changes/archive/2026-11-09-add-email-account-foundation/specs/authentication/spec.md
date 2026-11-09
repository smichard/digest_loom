# Spec Delta

## MODIFIED Requirements

### Requirement: Every page requires a login
Every page and endpoint SHALL require a signed-in user. The only exceptions SHALL be the login page and login request, the OIDC redirect and callback, the email sign-in link request and confirmation, the health check `/up` and `/favorites` with a valid token. Unauthenticated page requests SHALL be redirected to `/login` and returned to the requested URL after login. Unauthenticated JSON requests SHALL get a 401.

#### Scenario: Redirect and return
- **WHEN** a visitor without a session opens `/t/customer?autoplay=30`
- **THEN** they are redirected to `/login`, and after signing in they land on `/t/customer?autoplay=30`

#### Scenario: JSON request
- **WHEN** a request without a session sends `PUT /settings`
- **THEN** it gets a 401 and nothing is changed

#### Scenario: Health check
- **WHEN** `/up` is requested without a session
- **THEN** it returns 200

#### Scenario: Email link pages
- **WHEN** email sign-in is enabled and a visitor without a session opens a sign-in link
- **THEN** the confirmation page is shown instead of a redirect to `/login`

### Requirement: Stay signed in
The login page SHALL offer "Stay signed in". When the local login form is shown, the checkbox SHALL sit below the password field and directly above the "Sign in" button. When only OIDC is configured, it SHALL sit directly above the OIDC button. For email sign-in it SHALL be on the link's confirmation page, which is shown in the browser that gets signed in. When ticked, a remember cookie SHALL keep the browser signed in across browser restarts, for every way of signing in. For OIDC users it SHALL be honoured for at most `OIDC_SESSION_DAYS` (default 30) after their last OIDC login.

#### Scenario: Position with a local account
- **WHEN** a local account is configured and a visitor opens `/login`
- **THEN** the order is the username field, the password field, "Stay signed in", then the "Sign in" button

#### Scenario: Position with OIDC only
- **WHEN** only OIDC is configured and a visitor opens `/login`
- **THEN** "Stay signed in" is shown directly above the OIDC button

#### Scenario: Email sign-in
- **WHEN** a visitor opens an email sign-in link
- **THEN** the confirmation page shows "Stay signed in" directly above its "Sign in" button

#### Scenario: Kiosk restart
- **WHEN** a kiosk browser signed in with "Stay signed in" is restarted and opens `/t/News?autoplay=30`
- **THEN** the page opens without a login prompt

#### Scenario: Image update
- **WHEN** the container is recreated from a newer image with the same storage volume
- **THEN** a browser with a remember cookie is still signed in

### Requirement: Fail closed without a login method
When no local user, OIDC or email sign-in is configured, the login page SHALL explain which environment variables to set, and no other page SHALL be reachable.

#### Scenario: Nothing configured
- **WHEN** the container starts without `AUTH_*` and `OIDC_*` variables and a visitor opens `/`
- **THEN** they see the login page with the setup notice and no posts

#### Scenario: Email sign-in only
- **WHEN** only `AUTH_EMAIL_ENABLED=true` with a configured mailer is set
- **THEN** the login page shows the email form and no setup notice

### Requirement: Account menu
The settings page SHALL have an `Account` menu. It SHALL show the signed-in user's name, the sign-in method, the contact email and whether it is verified, the personal `/favorites` URL with a copy button, a "Regenerate feed URL" button, "Download my data", "Delete account" and "Sign out".

#### Scenario: Account menu
- **WHEN** a signed-in user opens `/settings/account`
- **THEN** the menu shows their name, "Local account", "Email link" or the OIDC button label, their `/favorites?token=…` URL, "Download my data" and "Delete account"

#### Scenario: Contact email
- **WHEN** an email account user `dana@example.org` opens `/settings/account`
- **THEN** the menu shows `dana@example.org` marked as verified
