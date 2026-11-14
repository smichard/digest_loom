# authentication Specification

## Purpose
Only people with a local account or an allowed OIDC identity can use the application. Kiosk displays and feed consumers keep working.

## Requirements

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

### Requirement: Local login from environment variables
When `AUTH_USERNAME` and either `AUTH_PASSWORD` or `AUTH_PASSWORD_HASH` are set, the login page SHALL offer a username and password form. `AUTH_PASSWORD_HASH` SHALL take precedence over `AUTH_PASSWORD`. The password SHALL NOT be stored in the database. On success the local account SHALL be created if it doesn't exist.

#### Scenario: Correct credentials
- **WHEN** `AUTH_USERNAME=admin` and `AUTH_PASSWORD=secret` are set and a visitor signs in with `admin` / `secret`
- **THEN** they are signed in, and the `users` table holds a `local` account `admin` without any password column value

#### Scenario: Wrong credentials
- **WHEN** a visitor signs in with a wrong password
- **THEN** the login page shows "Wrong username or password." and no session is created

#### Scenario: Hash wins
- **WHEN** both `AUTH_PASSWORD=old` and `AUTH_PASSWORD_HASH` (bcrypt of `new`) are set
- **THEN** `new` signs in and `old` does not

#### Scenario: Password changed
- **WHEN** a browser holds a remember cookie for the local account and `AUTH_PASSWORD` is changed and the container restarted
- **THEN** that browser is asked to sign in again

### Requirement: Changed local account signs out its browsers
When the local account's username or password changes, or the local account is no longer configured, every browser signed in as a local account SHALL be signed out on its next request, whether it has an open session or a remember cookie. Pages SHALL redirect to the login page and JSON requests SHALL get a 401. The account's data SHALL be kept. OIDC users SHALL NOT be affected.

#### Scenario: Local account removed
- **WHEN** a browser is signed in as the local account `admin`, and `AUTH_USERNAME` and `AUTH_PASSWORD` are removed and the container restarted
- **THEN** its next page request redirects to the login page, a JSON request gets a 401, and `admin`'s starred posts are still in the database

#### Scenario: Username removed, password kept
- **WHEN** a browser holds a remember cookie for the local account and only `AUTH_USERNAME` is removed
- **THEN** that browser is asked to sign in again

#### Scenario: Username renamed
- **WHEN** a browser is signed in as the local account `admin` and `AUTH_USERNAME` is changed to `barry`
- **THEN** that browser is asked to sign in again

#### Scenario: OIDC users unaffected
- **WHEN** an OIDC user is signed in and the local account is removed
- **THEN** they stay signed in

### Requirement: Login attempts are throttled
After 5 failed local login attempts within a minute for the same username and IP, further attempts SHALL be refused with a "Too many attempts" message until the minute has passed.

#### Scenario: Sixth attempt
- **WHEN** a visitor fails 5 times in a minute and tries again with the correct password
- **THEN** the attempt is refused with the throttle message

### Requirement: OIDC login button and flow
When `OIDC_ISSUER`, `OIDC_CLIENT_ID` and `OIDC_CLIENT_SECRET` are set, the login page SHALL show a button labelled with `OIDC_BUTTON_LABEL` (default "Sign in with SSO"). The flow SHALL use discovery, the authorization code flow with PKCE, `state` and `nonce`, and SHALL validate the ID token.

#### Scenario: SSO button shown
- **WHEN** `OIDC_ISSUER`, `OIDC_CLIENT_ID` and `OIDC_CLIENT_SECRET` are set and `OIDC_BUTTON_LABEL` is not
- **THEN** the login page shows a "Sign in with SSO" button that starts the OIDC flow

#### Scenario: Invalid state
- **WHEN** the callback is called with a `state` that doesn't match the session
- **THEN** the login is refused and no session is created

### Requirement: OIDC login with an allowlist
A user SHALL be admitted through OIDC only if one of their groups is in `OIDC_ALLOWED_GROUPS`, or their email is in `OIDC_ALLOWED_EMAILS` and the provider marks it as verified (`email_verified` in the ID token or the userinfo response), or `OIDC_ALLOW_ALL=true`. The allowlist SHALL be checked on every OIDC login. An account SHALL be created on the first admitted login. Refused logins SHALL NOT create an account.

#### Scenario: Allowed by group
- **WHEN** `OIDC_ALLOWED_GROUPS=rss` and Authelia returns a user in group `rss`
- **THEN** the user is signed in, and an `oidc` account keyed by issuer and `sub` exists

#### Scenario: Unverified email
- **WHEN** `OIDC_ALLOWED_EMAILS=alice@example.com` and the provider returns that email without `email_verified` set to true
- **THEN** the login is refused and no account is created

#### Scenario: Not in the allowlist
- **WHEN** Authelia returns a user who is in neither the allowed groups nor the allowed emails
- **THEN** the login page shows "Your account is not allowed to use this site." and no account is created

#### Scenario: No allowlist configured
- **WHEN** OIDC is configured without `OIDC_ALLOWED_GROUPS`, `OIDC_ALLOWED_EMAILS` or `OIDC_ALLOW_ALL`
- **THEN** every OIDC login is refused with a message naming these variables

#### Scenario: Removed from the group
- **WHEN** an existing OIDC user is removed from group `rss` and signs in again through the provider
- **THEN** the login is refused

### Requirement: Stay signed in
The login page SHALL offer "Stay signed in" below the password field and directly above "Sign in" when the local form is shown. When only OIDC is configured it SHALL NOT offer it, and every OIDC sign-in SHALL be remembered. When ticked or remembered, a remember cookie SHALL keep the browser signed in across restarts, for every way of signing in. For OIDC users it SHALL be honoured for at most `OIDC_SESSION_DAYS` (default 30) after their last OIDC login.

#### Scenario: Position with a local account
- **WHEN** a local account is configured and a visitor opens `/login`
- **THEN** the order is the username field, the password field, "Stay signed in", then the "Sign in" button

#### Scenario: Position with OIDC only
- **WHEN** only OIDC is configured and a visitor opens `/login`
- **THEN** no "Stay signed in" checkbox is shown and the OIDC button starts a sign-in that is remembered

#### Scenario: Kiosk restart
- **WHEN** a kiosk browser signed in with "Stay signed in" is restarted and opens `/t/News?autoplay=30`
- **THEN** the page opens without a login prompt

#### Scenario: Image update
- **WHEN** the container is recreated from a newer image with the same storage volume
- **THEN** a browser with a remember cookie is still signed in

#### Scenario: Email sign-in
- **WHEN** a visitor opens a former email sign-in link `/auth/email/<token>`
- **THEN** the page is not found and no remember cookie is set

### Requirement: Sign out
The Account menu SHALL offer "Sign out". It SHALL end the session in this application and remove the remember cookie. The posts navigation (sidebar and bottom bar) and the flip view drawer SHALL NOT show "Sign out" or the name of the signed-in user.

#### Scenario: Sign out
- **WHEN** a signed-in user chooses "Sign out" in the Account menu
- **THEN** they are on the login page, and opening `/` redirects to `/login` again

#### Scenario: Sidebar without account details
- **WHEN** a signed-in user opens `/` in the list layout, at phone width, or opens the drawer in flip view
- **THEN** neither "Signed in as …" nor "Sign out" is shown, and the "Settings" link is still there

### Requirement: Fail closed without a login method
When neither a local user nor OIDC is configured, the login page SHALL explain which environment variables to set, and no other page SHALL be reachable.

#### Scenario: Nothing configured
- **WHEN** the container starts without `AUTH_*` and `OIDC_*` variables and a visitor opens `/`
- **THEN** they see the login page with the setup notice and no posts

#### Scenario: Email sign-in only
- **WHEN** only `AUTH_EMAIL_ENABLED=true` with a configured mailer is set
- **THEN** the login page shows the setup notice and no email form, because email sign-in no longer exists

### Requirement: Account menu
The settings page SHALL have an `Account` menu. It SHALL show the signed-in user's name, the sign-in method, the contact email and whether it is verified, for accounts that have newsletters or the favorites page the author details directly below the email, the time zone directly below them (below the email for other accounts), "Download my data", "Delete account" and "Sign out". The starred posts feed URL and its "Regenerate feed URL" button SHALL be in the Favorites menu, not here.

#### Scenario: Account menu
- **WHEN** a signed-in user opens `/settings/account`
- **THEN** the menu shows their name, "Local account", "Email link" or the OIDC button label, "Download my data" and "Delete account", and no feed URL

#### Scenario: Contact email
- **WHEN** an email account user `dana@example.org` opens `/settings/account`
- **THEN** the menu shows `dana@example.org` marked as verified

#### Scenario: Author details below the email
- **WHEN** a signed-in user whose plan includes newsletters or the favorites page opens `/settings/account`
- **THEN** below the email are, in this order, "Your name", "Profile picture" and "LinkedIn profile", and the time zone selector follows them

#### Scenario: No newsletters
- **WHEN** a user whose plan has neither newsletters nor the favorites page opens `/settings/account`
- **THEN** the menu shows no author details and the time zone sits directly below the email

#### Scenario: Time zone below the email
- **WHEN** a signed-in user opens `/settings/account`
- **THEN** a time zone selector with all IANA time zones sits below the email and the author details when shown, showing the saved zone, or the browser's zone when none was saved

#### Scenario: Feed in the Favorites menu
- **WHEN** a signed-in user opens `/settings/favorites`
- **THEN** their personal `/favorites?token=…` URL is shown there with a copy button and a "Regenerate feed URL" button

#### Scenario: Saving the time zone
- **WHEN** a user chooses `Europe/Berlin` and saves
- **THEN** it is stored for the account, the Digest menu shows "All times shown in Europe/Berlin.", and the Digest menu has no time zone selector

#### Scenario: Invalid time zone
- **WHEN** a request saves a time zone that is not an IANA identifier
- **THEN** it is refused and the saved time zone is unchanged

### Requirement: OIDC sign-out ends the provider session
When a user who signed in through OIDC chooses "Sign out", the application SHALL end its own session and then send the browser to the provider's end-session endpoint from the discovery document, with the user's ID token as `id_token_hint` and the application's login page as `post_logout_redirect_uri`. The user SHALL then land on the login page, and the next OIDC sign-in SHALL ask the provider for credentials unless the provider session was kept on purpose.

#### Scenario: Signed out at the provider
- **WHEN** an OIDC user chooses "Sign out" and the provider supports end-session
- **THEN** the application session and remember cookie are gone and the browser is sent to the provider's end-session endpoint with `id_token_hint` and `post_logout_redirect_uri`, and afterwards the login page is shown

#### Scenario: Next sign-in needs credentials
- **WHEN** that user clicks the single sign-on button again
- **THEN** the provider asks for credentials instead of returning to the application right away

#### Scenario: Endpoint comes from discovery
- **WHEN** the end-session URL is built
- **THEN** it uses the `end_session_endpoint` of the issuer's discovery document, not a configured or hardcoded URL

### Requirement: Sign-out never gets stuck on the provider
Sign-out SHALL always end the application session. When the provider has no end-session endpoint, its discovery document is unreachable, or the ID token is no longer known, the application SHALL still sign the user out locally and show the login page, and SHALL log why the provider session was not ended. When only the ID token is unknown, the end-session request SHALL carry `client_id` instead of `id_token_hint`.

#### Scenario: Provider without end-session
- **WHEN** an OIDC user signs out and the discovery document has no `end_session_endpoint`
- **THEN** they are on the login page, signed out of the application, and the reason is logged

#### Scenario: Provider unreachable
- **WHEN** an OIDC user signs out and the discovery document cannot be fetched
- **THEN** the application session and remember cookie are removed, the login page is shown and the error is logged

#### Scenario: Session restored from the remember cookie
- **WHEN** an OIDC user whose session came back from the "Stay signed in" cookie signs out
- **THEN** the end-session request carries `client_id` and `post_logout_redirect_uri` without `id_token_hint`

### Requirement: Other sign-in methods keep a local sign-out
Signing out a local-account or email sign-in user SHALL NOT contact an identity provider.

#### Scenario: Local account signs out
- **WHEN** the local account signs out while OIDC is configured
- **THEN** they are on the login page and no request goes to the provider
