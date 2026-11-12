## MODIFIED Requirements

### Requirement: Plan menu
With billing active, the settings page SHALL offer a `Plan` menu. It SHALL show the three plans with their names, feed limits, the features they include and monthly and yearly prices, the current plan, the usage of feeds, stars and share list entries against its limits, and the renewal or end date of a subscription. A free account SHALL see "Upgrade" for the paid and premium plan. A subscribed account SHALL see the switch to the other paid plan and "Manage subscription". A subscription cancelled at the end of the period SHALL show its end date, the plan that follows and that it will not renew, and its "Manage subscription" help SHALL say the subscription can be resumed there.

#### Scenario: Free account
- **WHEN** a Starter user with 1 feed opens the Plan menu
- **THEN** it shows "Starter", "1 of 3 feeds", the three plans with "3 feeds", "50 feeds" and "150 feeds", and Upgrade options for Pro and Publisher

#### Scenario: Features per plan
- **WHEN** a user opens the Plan menu
- **THEN** Starter lists starring, Pro lists starring, sharing and the email digest, and Publisher lists starring, sharing, the email digest and the newsletter

#### Scenario: Cancelled but still paid
- **WHEN** a user cancelled in the customer portal and the paid period ends on 2026-12-12
- **THEN** the menu shows "Pro until 12 Dec 2026, then Starter. Your subscription won't renew." and "Manage subscription"

#### Scenario: Resume hint
- **WHEN** a cancel is scheduled
- **THEN** the help text under "Manage subscription" says the user can resume the subscription there

#### Scenario: Renewing subscription
- **WHEN** a subscription has no cancel scheduled
- **THEN** the menu shows "Pro, renews on" with the date and the help text does not mention resuming

#### Scenario: Complimentary plan after the end
- **WHEN** a cancel is scheduled and the user has a complimentary plan
- **THEN** the line names the complimentary plan as the one that follows

### Requirement: Which subscription states entitle a paid plan
A subscription SHALL entitle its plan while it is `active`, `trialing` or `past_due`, and, when canceled at the end of the period, only until that end has passed. `paused` and `canceled` subscriptions SHALL NOT entitle a plan. When a plan ends, nothing the user saved SHALL be deleted: data above the new plan's limits stays readable and removable, and only adding more is refused.

#### Scenario: Payment failed
- **WHEN** a renewal payment fails and Paddle reports `past_due`
- **THEN** the user keeps their paid plan while Paddle retries

#### Scenario: Ended
- **WHEN** Paddle reports the subscription `canceled` after the period ended
- **THEN** the user is on the free plan, and nothing they saved is deleted

#### Scenario: Over the free limits
- **WHEN** a user with 10 feeds, 20 starred posts and 10 share list entries is on Starter after their plan ended
- **THEN** all of them are still listed, the Plan menu shows usage above the limits such as "10 of 3 feeds", and adding a feed, starring a post or sharing a post is refused until the count is under the limit
