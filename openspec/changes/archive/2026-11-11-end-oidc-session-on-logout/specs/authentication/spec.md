# Spec Delta

## ADDED Requirements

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
