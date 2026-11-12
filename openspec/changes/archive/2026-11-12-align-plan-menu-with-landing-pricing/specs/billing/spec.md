## MODIFIED Requirements

### Requirement: Plan menu
With billing active, the settings page SHALL offer a `Plan` menu. It SHALL show the three plans as cards with their names, a one-line tagline, feed limits and the features they include, the current plan, the usage of feeds, stars and share list entries against its limits, and the renewal or end date of a subscription. A Monthly/Yearly toggle, set to Monthly on opening, SHALL switch the price shown on the paid plans' cards between the monthly and the yearly price and the note under it between "Billed monthly" and "Billed annually"; the free plan's card SHALL show "Free" and "No payment required". The paid plan SHALL carry a "Recommended" badge. A paid plan's card SHALL start its list with "Everything in" the plan below it, plus. A free account SHALL see "Upgrade" for the paid and premium plan, for the interval chosen with the toggle. A subscribed account SHALL see the switch to the other paid plan, for that interval, and "Manage subscription". A subscription cancelled at the end of the period SHALL show its end date, the plan that follows and that it will not renew, and its "Manage subscription" help SHALL say the subscription can be resumed there.

#### Scenario: Free account
- **WHEN** a Starter user with 1 feed opens the Plan menu
- **THEN** it shows "Starter", "1 of 3 feeds", the three plans with "Up to 3 feeds", "Up to 50 feeds" and "Up to 150 feeds", and Upgrade options for Pro and Publisher

#### Scenario: Features per plan
- **WHEN** a user opens the Plan menu
- **THEN** Starter lists "MCP Server" and "Article starring"; Pro lists "Everything in Starter, plus", "MCP Server", "Article starring", "Sharing with AI-generated texts" and "Personal email digest"; Publisher lists "Everything in Pro, plus", those and "Newsletter editions to recipients" and "Public newsletter archive"

#### Scenario: Yearly toggle
- **WHEN** a Starter user chooses Yearly
- **THEN** the Pro and Publisher cards show Paddle's yearly prices with "Billed annually", and their Upgrade links open the checkout with the yearly interval

#### Scenario: Recommended plan
- **WHEN** a user opens the Plan menu
- **THEN** only the Pro card carries "Recommended"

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
