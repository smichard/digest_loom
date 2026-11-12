# Spec Delta

## MODIFIED Requirements

### Requirement: Sign out
The Account menu SHALL offer "Sign out". It SHALL end the session in this application and remove the remember cookie. The posts navigation (sidebar and bottom bar) and the flip view drawer SHALL NOT show "Sign out" or the name of the signed-in user.

#### Scenario: Sign out
- **WHEN** a signed-in user chooses "Sign out" in the Account menu
- **THEN** they are on the login page, and opening `/` redirects to `/login` again

#### Scenario: Sidebar without account details
- **WHEN** a signed-in user opens `/` in the list layout, at phone width, or opens the drawer in flip view
- **THEN** neither "Signed in as …" nor "Sign out" is shown, and the "Settings" link is still there
