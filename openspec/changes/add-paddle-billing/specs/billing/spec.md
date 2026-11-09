# Spec Delta

## Purpose

Lets a hosted installation sell one paid plan next to a free tier through Paddle as merchant of record, and keeps each account's plan and its limits in line with the customer's Paddle subscription.

## ADDED Requirements

### Requirement: Billing is opt-in per installation
Billing SHALL be active only when `BILLING_ENABLED=true` and the Paddle settings are complete. Without it there SHALL be no Plan menu and no billing routes, and every user SHALL have the limits and features configured today.

#### Scenario: Self-hosted
- **WHEN** `BILLING_ENABLED` is not set
- **THEN** the settings page has no Plan menu, `/billing/checkout` returns 404, and limits are the `LIMIT_*` values

#### Scenario: Incomplete settings
- **WHEN** `BILLING_ENABLED=true` but `PADDLE_WEBHOOK_SECRET` is missing
- **THEN** billing stays inactive and the log names the missing setting

### Requirement: Free and paid plans
With billing active, every account SHALL be on the free plan unless it has an entitling subscription.
- **Free plan:** limits from `PLAN_FREE_FEEDS` (default 20), `PLAN_FREE_STARRED` (500) and `PLAN_FREE_SHARED` (20). AI share texts and the digest only when `PLAN_FREE_AI=true` or `PLAN_FREE_DIGEST=true` (both default false).
- **Paid plan:** named `BILLING_PLAN_NAME` (default "Pro"), with the `LIMIT_*` values and all features.

#### Scenario: New account
- **WHEN** billing is active and a new user signs up
- **THEN** they are on the free plan with a limit of 20 feeds

#### Scenario: Paid account
- **WHEN** a user's subscription is active
- **THEN** their limits are the `LIMIT_*` values and they can use AI share texts and the digest

### Requirement: Paid features are refused on the free plan
On the free plan, adding a share list entry SHALL record it as failed with "AI share texts are part of <plan name>." and a link to the Plan menu, without an AI request. The Digest menu SHALL explain that the digest is part of the paid plan, and no digest SHALL be sent.

#### Scenario: Share on free
- **WHEN** a free user adds a starred post to the share list
- **THEN** it appears as failed with "AI share texts are part of Pro." and no AI request is sent

#### Scenario: Digest on free
- **WHEN** a free user had a digest turned on before downgrading
- **THEN** no further digest is sent and the Digest menu shows the upgrade note

### Requirement: Plan menu
With billing active, the settings page SHALL offer a `Plan` menu. It SHALL show the current plan, the usage of feeds, stars and share list entries against the plan's limits, and the renewal or end date of a subscription. A free account SHALL see "Upgrade" with monthly and yearly prices. A subscribed account SHALL see "Manage subscription".

#### Scenario: Free account
- **WHEN** a free user with 12 feeds opens the Plan menu
- **THEN** it shows "Free", "12 of 20 feeds" and the Upgrade options

#### Scenario: Cancelled but still paid
- **WHEN** a user cancelled in the customer portal and the paid period ends on 2027-01-31
- **THEN** the menu shows "Pro until 2027-01-31" and "Manage subscription"

### Requirement: Checkout through Paddle
"Upgrade" SHALL open Paddle's checkout for the chosen price, linked to the signed-in account and prefilled with its verified email. Upgrading SHALL require a verified email. After checkout the user SHALL return to the Plan menu. The plan SHALL change only when Paddle's webhook confirms the subscription.

#### Scenario: Successful checkout
- **WHEN** a free user completes the monthly checkout
- **THEN** they return to the Plan menu, which shows "Payment received, activating…" until the webhook arrives, and then "Pro"

#### Scenario: Without verified email
- **WHEN** a user without a verified email chooses "Upgrade"
- **THEN** checkout does not open and the menu asks them to confirm an email in Account first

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

### Requirement: Which subscription states entitle the paid plan
A subscription SHALL entitle the paid plan while it is `active`, `trialing` or `past_due`. It SHALL also entitle the plan while it is canceled at the end of the period and that end has not passed. `paused` and `canceled` subscriptions SHALL NOT entitle it.

#### Scenario: Payment failed
- **WHEN** a renewal payment fails and Paddle reports `past_due`
- **THEN** the user keeps Pro while Paddle retries

#### Scenario: Ended
- **WHEN** Paddle reports the subscription `canceled` after the period ended
- **THEN** the user is on the free plan, and nothing they saved is deleted

### Requirement: Deleting an account cancels its subscription
When an account with an entitling subscription is deleted, the application SHALL cancel the subscription at Paddle with immediate effect before deleting the account. If Paddle cannot be reached, the deletion SHALL be refused with a message to try again, and nothing SHALL be deleted.

#### Scenario: Delete subscribed account
- **WHEN** a Pro user deletes their account
- **THEN** their Paddle subscription is canceled immediately and the account is deleted

#### Scenario: Paddle unreachable
- **WHEN** Paddle's API times out during the deletion
- **THEN** the account is kept and the form says "Your subscription could not be cancelled. Try again in a moment."
