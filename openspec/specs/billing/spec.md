# billing Specification

## Purpose
Lets an installation run as SaaS sell two paid plans next to a free tier through Paddle as merchant of record, and keeps each account's plan and its limits in line with the customer's Paddle subscription. Self-hosted installations are unaffected.

## Requirements

### Requirement: Billing is opt-in per installation
Billing SHALL be active only when `BILLING_ENABLED=true` and the Paddle settings, including all four prices, are complete. Without it there SHALL be no Plan menu, no billing routes and no plan limits or feature gating: every user SHALL have the `LIMIT_*` values and all features.

#### Scenario: Self-hosted
- **WHEN** `BILLING_ENABLED` is not set
- **THEN** the settings page has no Plan menu, `/billing/checkout` returns 404, and limits are the `LIMIT_*` values

#### Scenario: Incomplete settings
- **WHEN** `BILLING_ENABLED=true` but `PADDLE_WEBHOOK_SECRET` is missing
- **THEN** billing stays inactive and the log names the missing setting

### Requirement: Free, paid and premium plans
With billing active, every account SHALL be on the free plan unless it has an entitling subscription, whose price SHALL decide between the paid plan (`BILLING_PLAN_NAME`, default "Pro", `PADDLE_PRICE_PRO_*`) and the premium plan (`BILLING_PREMIUM_PLAN_NAME`, default "Publisher", `PADDLE_PRICE_PREMIUM_*`). The free plan SHALL be named by `BILLING_FREE_PLAN_NAME`, default "Starter". Both paid plans SHALL have the other `LIMIT_*` values.

#### Scenario: Free plan limits
- **WHEN** billing is active and none of `PLAN_FREE_*` is set
- **THEN** a Starter user can follow 3 feeds and star 500 posts, and has no share list, no digest and no newsletter

#### Scenario: New account
- **WHEN** billing is active and a new user signs up
- **THEN** they are on Starter with a limit of 3 feeds

#### Scenario: Paid account
- **WHEN** a user's subscription with a `PADDLE_PRICE_PRO_MONTHLY` price is active
- **THEN** they are on Pro with a limit of 50 feeds, the other `LIMIT_*` values, the share list with AI share texts and the digest, and no newsletter

### Requirement: Plan features
Plans SHALL have these limits (0 = unlimited) and features:

| Feature | Free | Paid | Premium |
|---|---|---|---|
| Feeds | `PLAN_FREE_FEEDS`, default 3 | `PLAN_PAID_FEEDS`, default 50 | `PLAN_PREMIUM_FEEDS`, default 150 |
| Starring | yes | yes | yes |
| Share list with AI share texts | `PLAN_FREE_SHARING`, default no | yes | yes |
| Email digest | `PLAN_FREE_DIGEST`, default no | yes | yes |
| Newsletter | no | no | yes |

A complimentary plan SHALL have those of the plan it grants.

#### Scenario: Premium account
- **WHEN** a user's subscription with a `PADDLE_PRICE_PREMIUM_YEARLY` price is active
- **THEN** they are on Publisher with a limit of 150 feeds, the share list, the digest and the newsletter

#### Scenario: Complimentary Publisher
- **WHEN** an administrator grants a free user a complimentary Publisher plan
- **THEN** the user has the newsletter like a paying Publisher user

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

### Requirement: Checkout through Paddle
"Upgrade" SHALL open Paddle's checkout for the chosen plan and price, linked to the signed-in account and prefilled with its verified email. Upgrading SHALL require a verified email. After checkout the user SHALL return to the Plan menu. The plan SHALL change only when Paddle's webhook confirms the subscription.

#### Scenario: Successful checkout
- **WHEN** a free user completes the monthly checkout
- **THEN** they return to the Plan menu, which shows "Payment received, activating…" until the webhook arrives, and then "Pro"

#### Scenario: Without verified email
- **WHEN** a user without a verified email chooses "Upgrade"
- **THEN** checkout does not open and the menu asks them to confirm an email in Account first

### Requirement: Switching between paid plans
A subscribed account SHALL switch between the paid and premium plan by changing the price of its existing subscription at Paddle, prorated, never by a second subscription. The plan SHALL change only when Paddle's webhook confirms the new price. Switching to a plan with a lower feed limit SHALL delete nothing.

#### Scenario: Upgrade to Premium
- **WHEN** a Pro user chooses Premium monthly
- **THEN** their subscription's price is changed at Paddle, and the menu shows Premium once the webhook arrives

#### Scenario: Down to Pro with many feeds
- **WHEN** a Premium user with 50 feeds switches to Pro and the webhook confirms it
- **THEN** their 50 feeds are kept, and saving more than 30 feed rows is refused with "You can follow at most 30 feeds."

#### Scenario: Paddle refuses the change
- **WHEN** Paddle's API returns an error for the change
- **THEN** the plan stays as it is and the menu says "Your plan could not be changed. Try again in a moment."

### Requirement: Customer portal
"Manage subscription" SHALL open Paddle's customer portal for the account's Paddle customer, where the user can cancel, change payment details and download invoices.

#### Scenario: Open portal
- **WHEN** a subscribed user chooses "Manage subscription"
- **THEN** the browser opens Paddle's customer portal for their customer

### Requirement: Webhooks keep the plan in line with Paddle
The application SHALL accept Paddle webhooks only with a valid `Paddle-Signature` for `PADDLE_WEBHOOK_SECRET`, at most 5 minutes old. Each event SHALL be processed at most once. An event older than the last processed event for the same subscription SHALL NOT override it.

#### Scenario: Forged webhook
- **WHEN** a request to the webhook URL has a missing or wrong signature
- **THEN** it gets 401 and no subscription changes

#### Scenario: Duplicate delivery
- **WHEN** Paddle delivers the same event twice
- **THEN** the second delivery is acknowledged with 200 and changes nothing

#### Scenario: Out of order
- **WHEN** a `subscription.updated` event that occurred before an already processed `subscription.canceled` event arrives late
- **THEN** the subscription stays canceled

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

### Requirement: Deleting an account cancels its subscription
When an account with an entitling subscription is deleted, the application SHALL cancel the subscription at Paddle with immediate effect before deleting the account. If Paddle cannot be reached, the deletion SHALL be refused with a message to try again, and nothing SHALL be deleted.

#### Scenario: Delete subscribed account
- **WHEN** a Pro or Premium user deletes their account
- **THEN** their Paddle subscription is canceled immediately and the account is deleted

#### Scenario: Paddle unreachable
- **WHEN** Paddle's API times out during the deletion
- **THEN** the account is kept and the form says "Your subscription could not be cancelled. Try again in a moment."

### Requirement: Features are refused on plans without them
A feature SHALL be refused on every plan that doesn't include it, with a note that names the cheapest plan that does and links to the Plan menu: "The share list is part of Pro.", "The digest is part of Pro." and "The newsletter is part of Publisher." Where a feature is missing, its links and buttons SHALL be absent and its pages SHALL show the note instead. The feature's data SHALL be kept untouched and be back as it was after an upgrade. No digest SHALL be sent on a plan without the digest.

#### Scenario: Share on Starter
- **WHEN** a Starter user asks to add a starred post to the share list
- **THEN** it is refused with "The share list is part of Pro." and the share list is unchanged

#### Scenario: Digest on Starter
- **WHEN** a Starter user had a digest turned on before downgrading
- **THEN** no further digest is sent and the Digest menu shows the upgrade note

#### Scenario: Back after an upgrade
- **WHEN** a Pro user with 12 share list entries goes back to Starter and later upgrades to Pro again
- **THEN** the 12 entries and their texts are shown again, unchanged
