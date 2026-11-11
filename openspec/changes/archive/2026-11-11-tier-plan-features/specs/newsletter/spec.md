# Spec Delta

## MODIFIED Requirements

### Requirement: Newsletters are opt-in for the operator
Newsletters SHALL be offered only when `NEWSLETTER_ENABLED` is `true` and mail is configured. Otherwise the newsletter page, the Newsletter settings menu, the share list's `Add to newsletter` button and the sidebar link SHALL be absent, and the newsletter routes SHALL return 404. Turning newsletters off SHALL NOT delete any newsletter data.

While billing is active, an account SHALL have newsletters only on a plan that includes them. On another plan, the sidebar link, the Newsletter settings menu and the `Add to newsletter` button SHALL be absent, the newsletter page and the Newsletter settings menu SHALL show the upgrade note "The newsletter is part of <premium plan name>." with a link to the Plan menu, and every newsletter action SHALL be refused with that note. The newsletter data SHALL be kept untouched. Recipients' confirmation and unsubscribe links SHALL keep working, and an edition whose send started before SHALL still be delivered.

#### Scenario: Not enabled
- **WHEN** `NEWSLETTER_ENABLED` is unset and a user opens `/newsletter`
- **THEN** the response is 404 and the share list shows no `Add to newsletter` button

#### Scenario: Mail not configured
- **WHEN** `NEWSLETTER_ENABLED=true` but mail is not configured
- **THEN** newsletters are unavailable as if they were not enabled

#### Scenario: Pro account
- **WHEN** newsletters are enabled, billing is active and a Pro user opens `/newsletter`
- **THEN** the page shows "The newsletter is part of Publisher." with a link to the Plan menu, and the sidebar and share list show no newsletter link or button

#### Scenario: Refused action
- **WHEN** a Pro user sends a request to add a link, save the edition, send it or add recipients
- **THEN** it is refused with "The newsletter is part of Publisher." and nothing changes

#### Scenario: Downgrade keeps the data
- **WHEN** a Publisher user with two sent editions and ten recipients goes back to Pro and later upgrades to Publisher again
- **THEN** the editions, recipients and templates are back unchanged

#### Scenario: Unsubscribe after a downgrade
- **WHEN** a recipient of a user who is now on Pro clicks the unsubscribe link of an earlier edition
- **THEN** the recipient is unsubscribed as usual

#### Scenario: Self-hosted
- **WHEN** newsletters are enabled and billing is not active
- **THEN** every account has newsletters
