# Spec Delta

## MODIFIED Requirements

### Requirement: Free, paid and premium plans
With billing active, every account SHALL be on the free plan unless it has an entitling subscription, whose price SHALL decide between the paid plan (`BILLING_PLAN_NAME`, default "Pro", `PADDLE_PRICE_PRO_*`) and the premium plan (`BILLING_PREMIUM_PLAN_NAME`, default "Publisher", `PADDLE_PRICE_PREMIUM_*`). The free plan SHALL be named by `BILLING_FREE_PLAN_NAME`, default "Starter". The feed limits SHALL be `PLAN_FREE_FEEDS` (default 3), `PLAN_PAID_FEEDS` (default 50) and `PLAN_PREMIUM_FEEDS` (default 150), where 0 means unlimited. The plans SHALL include these features:

| Feature | Free | Paid | Premium |
|---|---|---|---|
| Starring | yes | yes | yes |
| Sharing (the share list with AI share texts) | `PLAN_FREE_SHARING`, default no | yes | yes |
| Email digest | `PLAN_FREE_DIGEST`, default no | yes | yes |
| Newsletter | no | no | yes |

Both paid plans SHALL have the other `LIMIT_*` values. A complimentary plan SHALL include the features of the plan it grants.

#### Scenario: Free plan limits
- **WHEN** billing is active and none of `PLAN_FREE_*` is set
- **THEN** a Starter user can follow 3 feeds and star 500 posts, and has no share list, no digest and no newsletter

#### Scenario: New account
- **WHEN** billing is active and a new user signs up
- **THEN** they are on Starter with a limit of 3 feeds

#### Scenario: Paid account
- **WHEN** a user's subscription with a `PADDLE_PRICE_PRO_MONTHLY` price is active
- **THEN** they are on Pro with a limit of 50 feeds, the other `LIMIT_*` values, the share list with AI share texts and the digest, and no newsletter

#### Scenario: Premium account
- **WHEN** a user's subscription with a `PADDLE_PRICE_PREMIUM_YEARLY` price is active
- **THEN** they are on Publisher with a limit of 150 feeds, the share list, the digest and the newsletter

#### Scenario: Complimentary Publisher
- **WHEN** an administrator grants a free user a complimentary Publisher plan
- **THEN** the user has the newsletter like a paying Publisher user

### Requirement: Plan menu
With billing active, the settings page SHALL offer a `Plan` menu. It SHALL show the three plans with their names, feed limits, the features they include and monthly and yearly prices, the current plan, the usage of feeds, stars and share list entries against its limits, and the renewal or end date of a subscription. A free account SHALL see "Upgrade" for the paid and premium plan. A subscribed account SHALL see the switch to the other paid plan and "Manage subscription".

#### Scenario: Free account
- **WHEN** a Starter user with 1 feed opens the Plan menu
- **THEN** it shows "Starter", "1 of 3 feeds", the three plans with "3 feeds", "50 feeds" and "150 feeds", and Upgrade options for Pro and Publisher

#### Scenario: Features per plan
- **WHEN** a user opens the Plan menu
- **THEN** Starter lists starring, Pro lists starring, sharing and the email digest, and Publisher lists starring, sharing, the email digest and the newsletter

#### Scenario: Cancelled but still paid
- **WHEN** a user cancelled in the customer portal and the paid period ends on 2027-01-31
- **THEN** the menu shows "Pro until 2027-01-31" and "Manage subscription"

## ADDED Requirements

### Requirement: Features are refused on plans without them
A feature SHALL be refused on every plan that doesn't include it, with a note that names the cheapest plan that does and links to the Plan menu: "The share list is part of Pro.", "The digest is part of Pro." and "The newsletter is part of Publisher." Where a feature is missing, its links and buttons SHALL be absent and its pages SHALL show the note instead. The feature's data SHALL be kept untouched and SHALL be back as it was after an upgrade. No digest SHALL be sent on a plan without the digest.

#### Scenario: Share on Starter
- **WHEN** a Starter user asks to add a starred post to the share list
- **THEN** it is refused with "The share list is part of Pro." and the share list is unchanged

#### Scenario: Digest on Starter
- **WHEN** a Starter user had a digest turned on before downgrading
- **THEN** no further digest is sent and the Digest menu shows the upgrade note

#### Scenario: Back after an upgrade
- **WHEN** a Pro user with 12 share list entries goes back to Starter and later upgrades to Pro again
- **THEN** the 12 entries and their texts are shown again, unchanged

## REMOVED Requirements

### Requirement: Paid features are refused on the free plan
**Reason**: Replaced by "Features are refused on plans without them", which covers every plan that lacks a feature, not only the free one, and names the plan that includes it.
**Migration**: None; the free plan is now Starter and its refusals follow the new requirement.
