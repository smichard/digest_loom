# Proposal

## Why

A public service needs revenue that covers fetching, storage, mail and support. A free tier with one paid plan keeps the sign-up barrier low while the features that cost the operator money (many feeds, the digest, AI share texts) pay for themselves. Paddle acts as merchant of record: it sells to the customer and handles EU VAT, invoices and tax remittance, which a small German operator would otherwise have to do for every country.

## What Changes

- **Two plans when billing is enabled:**
  - **Free:** lower quotas. The defaults are 20 feeds, 500 stars and 20 share list entries, with no AI share texts and no digest.
  - **Paid:** the existing quota settings and all features. It is named by `BILLING_PLAN_NAME`, default "Pro".

  Both plans are configurable by environment variables. Without billing, every user keeps today's limits.
- **Plan menu:** a new settings menu shows the current plan, usage against its limits, and the actions available for it:
  - "Upgrade" (monthly or yearly) opens Paddle's checkout.
  - "Manage subscription" opens Paddle's customer portal, where the user can cancel, change payment details or download invoices.
- **Plan changes from Paddle's webhooks:** the plan follows Paddle's signed webhooks (subscription created, updated, past due, paused, canceled), processed idempotently and in order.
  - Past-due subscriptions keep the paid plan during Paddle's retry period.
  - A cancelled subscription keeps it until the paid period ends.
- **Downgrading deletes nothing:** above the free limits, adding more is refused, the digest stops, and AI generation is refused with a message that names the paid plan.
- **Account deletion cancels the subscription:** deleting an account first cancels its Paddle subscription immediately.
- **Checkout page:** a dedicated checkout page on the app's own domain loads Paddle.js under its own Content Security Policy. Every other page keeps the strict policy.

## Capabilities

### New Capabilities
- `billing`: plans and their entitlements, checkout, the customer portal, webhook processing, and subscription effects on accounts.

### Modified Capabilities
- `resource-limits`: with billing enabled, the per-user quotas, the AI generation limit and the usage display come from the user's plan.
- `web-security`: the Content Security Policy allows Paddle's checkout resources on the checkout page only.
- `authentication`: the Paddle webhook joins the routes that need no session. The delta builds on the version from `add-email-digest`, so this change is archived after it.

## Impact

- **Depends on:**
  - `add-email-account-foundation`, for verified emails to prefill checkout and for account deletion.
  - `add-email-digest`, whose digest becomes a paid feature.
- **Code:**
  - A `subscriptions` table and a `paddle_events` table, a Paddle API client (Laravel HTTP client to the fixed Paddle API host), and entitlement resolution in `Quota`.
  - The Plan menu, the checkout page with its JS module, a webhook route exempt from CSRF, and a Caddy rule for the checkout page's CSP.
- **Configuration:** `BILLING_ENABLED`, `PADDLE_ENVIRONMENT`, `PADDLE_API_KEY`, `PADDLE_CLIENT_TOKEN`, `PADDLE_WEBHOOK_SECRET`, `PADDLE_PRICE_MONTHLY`, `PADDLE_PRICE_YEARLY`, `BILLING_PLAN_NAME` and the `PLAN_FREE_*` limits.
- **Legal and business:** prices, the Paddle account and its verification, and the terms that checkout links to are the operator's responsibility and are not part of the code.
