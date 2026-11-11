# Proposal

## Why

A public service needs revenue that covers fetching, storage, mail and support. A free tier with two paid plans keeps the sign-up barrier low while the features that cost the operator money (many feeds, the digest, AI share texts) pay for themselves. Paddle acts as merchant of record: it sells to the customer and handles EU VAT, invoices and tax remittance, which a small German operator would otherwise have to do for every country.

Billing is meant only for operators who run the service as SaaS. It is strictly opt-in: self-hosted installations keep exactly today's behaviour and limits.

## What Changes

- **Three plans when billing is enabled:**
  - **Free:** at most 2 feeds, 500 stars and 20 share list entries, with no AI share texts and no digest.
  - **Paid:** named by `BILLING_PLAN_NAME`, default "Pro". Up to 30 feeds, AI share texts and the digest, the other limits from `LIMIT_*`.
  - **Premium:** named by `BILLING_PREMIUM_PLAN_NAME`, default "Premium". Unlimited feeds and everything of the paid plan.

  The feed limits are configurable (`PLAN_FREE_FEEDS`, `PLAN_PAID_FEEDS`, `PLAN_PREMIUM_FEEDS`, `0` = unlimited), as are the free plan's other limits. Each paid plan has its own monthly and yearly Paddle prices, and the plan follows the price of the account's subscription. Without billing, every user keeps today's limits and features, and there is no Plan menu.
- **Plan menu:** a new settings menu shows the three plans with their feed limits and prices, the current plan, usage against its limits, and the actions available for it:
  - On Free, "Upgrade" to the paid or premium plan (monthly or yearly) opens Paddle's checkout.
  - On a paid plan, switching between the paid and premium plan changes the price of the existing subscription through Paddle's API, prorated. It never creates a second subscription.
  - "Manage subscription" opens Paddle's customer portal, where the user can cancel, change payment details or download invoices.
- **Plan changes from Paddle's webhooks:** the plan follows Paddle's signed webhooks (subscription created, updated, past due, paused, canceled), processed idempotently and in order. A plan change becomes effective only when its webhook arrives.
  - Past-due subscriptions keep their plan during Paddle's retry period.
  - A cancelled subscription keeps it until the paid period ends.
- **Downgrading deletes nothing:** above the new plan's limits, adding more is refused, the digest stops, and AI generation is refused with a message that names the paid plan.
- **Account deletion cancels the subscription:** deleting an account first cancels its Paddle subscription immediately.
- **Data export:** the export includes the account's subscription (plan, status and dates), without Paddle identifiers.
- **Checkout page:** a dedicated checkout page on the app's own domain loads Paddle.js under its own Content Security Policy. Every other page keeps the strict policy.

## Capabilities

### New Capabilities
- `billing`: plans and their entitlements, checkout, the customer portal, webhook processing, and subscription effects on accounts.

### Modified Capabilities
- `resource-limits`: with billing enabled, the per-user quotas, the AI generation limit and the usage display come from the user's plan.
- `data-export`: the export contains the subscription.
- `web-security`: the Content Security Policy allows Paddle's checkout resources on the checkout page only.
- `authentication`: the Paddle webhook joins the routes that need no session. The delta builds on the current main version, which already has the email-link and digest-unsubscribe exceptions.

## Impact

- **Depends on:**
  - `add-email-account-foundation`, for verified emails to prefill checkout and for account deletion.
  - `add-email-digest`, whose digest becomes a paid feature.
- **Code:**
  - A `subscriptions` table and a `paddle_events` table, a Paddle API client (Laravel HTTP client to the fixed Paddle API host), and entitlement resolution in `Quota`.
  - The plan change endpoint, which updates the subscription's price at Paddle.
  - The Plan menu, the checkout page with its JS module, a webhook route exempt from CSRF, and a Caddy rule for the checkout page's CSP.
- **Configuration:** `BILLING_ENABLED`, `PADDLE_ENVIRONMENT`, `PADDLE_API_KEY`, `PADDLE_CLIENT_TOKEN`, `PADDLE_WEBHOOK_SECRET`, `PADDLE_PRICE_PRO_MONTHLY`, `PADDLE_PRICE_PRO_YEARLY`, `PADDLE_PRICE_PREMIUM_MONTHLY`, `PADDLE_PRICE_PREMIUM_YEARLY`, `BILLING_PLAN_NAME`, `BILLING_PREMIUM_PLAN_NAME`, `PLAN_PAID_FEEDS`, `PLAN_PREMIUM_FEEDS` and the `PLAN_FREE_*` limits.
- **Legal and business:** prices, the Paddle account and its verification, and the terms that checkout links to are the operator's responsibility and are not part of the code.
