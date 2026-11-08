## MODIFIED Requirements

### Requirement: Stay signed in
The login page SHALL offer "Stay signed in". When the local login form is shown, the checkbox SHALL sit below the password field and directly above the "Sign in" button. When only OIDC is configured, it SHALL sit directly above the OIDC button. When ticked, a remember cookie SHALL keep the browser signed in across browser restarts, for both ways of signing in. For OIDC users it SHALL be honoured for at most `OIDC_SESSION_DAYS` (default 30) after their last OIDC login.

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

### Requirement: Sign out
The Account menu SHALL offer "Sign out". It SHALL end the session in this application and remove the remember cookie. The posts sidebar and the flip view drawer SHALL NOT show "Sign out" or the name of the signed-in user.

#### Scenario: Sign out
- **WHEN** a signed-in user chooses "Sign out" in the Account menu
- **THEN** they are on the login page, and opening `/` redirects to `/login` again

#### Scenario: Sidebar without account details
- **WHEN** a signed-in user opens `/` in the list layout, or opens the drawer in flip view
- **THEN** neither "Signed in as …" nor "Sign out" is shown, and the "Settings" link is still there
