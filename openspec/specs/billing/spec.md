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
With billing active, every account SHALL be on the free plan unless it has an entitling subscription, whose price SHALL decide between the paid plan (`BILLING_PLAN_NAME`, default "Pro", `PADDLE_PRICE_PRO_*`) and the premium plan (`BILLING_PREMIUM_PLAN_NAME`, default "Premium", `PADDLE_PRICE_PREMIUM_*`). The feed limits SHALL be `PLAN_FREE_FEEDS` (default 2), `PLAN_PAID_FEEDS` (30) and `PLAN_PREMIUM_FEEDS` (0 = unlimited). Both paid plans SHALL have every feature and the other `LIMIT_*` values.

#### Scenario: Free plan limits
- **WHEN** billing is active and none of `PLAN_FREE_*` is set
- **THEN** a free user can follow 2 feeds, star 500 posts and keep 20 share list entries, and has no AI share texts and no digest

#### Scenario: New account
- **WHEN** billing is active and a new user signs up
- **THEN** they are on the free plan with a limit of 2 feeds

#### Scenario: Paid account
- **WHEN** a user's subscription with a `PADDLE_PRICE_PRO_MONTHLY` price is active
- **THEN** they are on Pro with a limit of 30 feeds, the other `LIMIT_*` values, AI share texts and the digest

#### Scenario: Premium account
- **WHEN** a user's subscription with a `PADDLE_PRICE_PREMIUM_YEARLY` price is active
- **THEN** they are on Premium and adding feeds is never refused for count reasons

### Requirement: Paid features are refused on the free plan
On the free plan, adding a share list entry SHALL record it as failed with "AI share texts are part of <plan name>." and a link to the Plan menu, without an AI request. The Digest menu SHALL explain that the digest is part of the paid plan, and no digest SHALL be sent.

#### Scenario: Share on free
- **WHEN** a free user adds a starred post to the share list
- **THEN** it appears as failed with "AI share texts are part of Pro." and no AI request is sent

#### Scenario: Digest on free
- **WHEN** a free user had a digest turned on before downgrading
- **THEN** no further digest is sent and the Digest menu shows the upgrade note

### Requirement: Plan menu
With billing active, the settings page SHALL offer a `Plan` menu. It SHALL show the three plans with their feed limits and monthly and yearly prices, the current plan, the usage of feeds, stars and share list entries against its limits, and the renewal or end date of a subscription. A free account SHALL see "Upgrade" for the paid and premium plan. A subscribed account SHALL see the switch to the other paid plan and "Manage subscription".

#### Scenario: Free account
- **WHEN** a free user with 1 feed opens the Plan menu
- **THEN** it shows "Free", "1 of 2 feeds", the three plans with "2 feeds", "30 feeds" and "Unlimited feeds", and Upgrade options for Pro and Premium

#### Scenario: Cancelled but still paid
- **WHEN** a user cancelled in the customer portal and the paid period ends on 2027-01-31
- **THEN** the menu shows "Pro until 2027-01-31" and "Manage subscription"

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
A subscription SHALL entitle its plan while it is `active`, `trialing` or `past_due`, and, when canceled at the end of the period, only until that end has passed. `paused` and `canceled` subscriptions SHALL NOT entitle a plan.

#### Scenario: Payment failed
- **WHEN** a renewal payment fails and Paddle reports `past_due`
- **THEN** the user keeps their paid plan while Paddle retries

#### Scenario: Ended
- **WHEN** Paddle reports the subscription `canceled` after the period ended
- **THEN** the user is on the free plan, and nothing they saved is deleted

### Requirement: Deleting an account cancels its subscription
When an account with an entitling subscription is deleted, the application SHALL cancel the subscription at Paddle with immediate effect before deleting the account. If Paddle cannot be reached, the deletion SHALL be refused with a message to try again, and nothing SHALL be deleted.

#### Scenario: Delete subscribed account
- **WHEN** a Pro or Premium user deletes their account
- **THEN** their Paddle subscription is canceled immediately and the account is deleted

#### Scenario: Paddle unreachable
- **WHEN** Paddle's API times out during the deletion
- **THEN** the account is kept and the form says "Your subscription could not be cancelled. Try again in a moment."
