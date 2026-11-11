# Spec Delta

## MODIFIED Requirements

### Requirement: Recipients are added by the user and confirm by email
The Newsletter settings menu SHALL let a user add recipient addresses, several at once with one per line, and list each recipient with its status: `Pending`, `Confirmed` or `Unsubscribed`. Each new address SHALL be sent a confirmation mail naming the user and the newsletter name, from the same sender address as the newsletter's editions. Only confirmed recipients SHALL receive editions. Invalid and duplicate addresses SHALL be reported and skipped.

#### Scenario: Add recipients
- **WHEN** a user enters `a@example.com`, `b@example.com` and `not-an-address`
- **THEN** the first two are listed as `Pending` and get a confirmation mail, and `not-an-address` is reported as invalid

#### Scenario: Already listed
- **WHEN** a user adds an address that is already on their list
- **THEN** it is reported as already listed, and no second confirmation mail is sent

#### Scenario: Confirmation from the newsletter
- **WHEN** `NEWSLETTER_FROM_DOMAIN=news.example.com` and the newsletter "Running On Clouds" invites `a@example.com`
- **THEN** the confirmation mail is from `Running On Clouds <running_on_clouds@news.example.com>` and asks to subscribe to "Running On Clouds"
