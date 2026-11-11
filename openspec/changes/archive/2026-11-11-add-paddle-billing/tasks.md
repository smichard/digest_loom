# Tasks

## 1. Plans and entitlements

- [x] 1.1 Add billing config (`BILLING_ENABLED`, `BILLING_PLAN_NAME`, `BILLING_PREMIUM_PLAN_NAME`, `PADDLE_*` with four prices, `PLAN_FREE_*`, `PLAN_PAID_FEEDS`, `PLAN_PREMIUM_FEEDS`) and a `Billing::active()` check that logs missing settings once. Verify the "Self-hosted" and "Incomplete settings" scenarios with unit tests
- [x] 1.2 Add the `subscriptions` table, `users.paddle_customer_id` and a `Subscription` model with `isEntitling()` per design §5. Verify unit tests for every status, and a scheduled cancel before and after its date
- [x] 1.3 Add `Entitlements::for(User)` (design §1, §9) with a request-scoped memo. Verify unit tests: billing inactive gives `LIMIT_*` and all features, a free user gets 2 feeds, a Pro price 30 feeds, a Premium price unlimited feeds, an unknown price Pro
- [x] 1.4 Replace `Quota::limit()` with `Quota::limitFor($user, …)` and update every caller. Verify the existing quota tests pass unchanged and that the new `resource-limits` scenarios "Free plan limit", "Plan ends" and "Free plan count" pass

## 2. Paddle API client

- [x] 2.1 Add `PaddleClient` (environment base URL, bearer key, 10-second timeout, `BillingException`) with `ensureCustomer`, `createTransaction`, `changePrice`, `portalSession`, `cancelNow` and `price` (design §3). Verify `Http::fake()` tests for each call, including the "customer already exists" lookup and error mapping

## 3. Webhooks

- [x] 3.1 Add the `paddle_events` table and `POST /billing/paddle/webhook` (public, CSRF-exempt, throttled) with signature and timestamp verification over the raw body, accepting any `h1` (design §5). Verify the "Forged webhook" scenario plus tests for an expired timestamp and a rotated secret
- [x] 3.2 Process `subscription.*` events: idempotent by `event_id`, ordered by `occurred_at`, user from `custom_data.user_id` or the customer ID, unknown users acknowledged. Verify the "Duplicate delivery", "Out of order", "Payment failed" and "Ended" scenarios with payload fixtures for both paid plans

## 4. Checkout

- [x] 4.1 Add `GET /billing/checkout?plan=…&interval=…` (authenticated, verified email required) that ensures the customer, creates the transaction and redirects to `checkout.url`. Verify the "Without verified email" scenario and a faked successful redirect
- [x] 4.2 Add `GET /billing/pay` (a Blade page loading Paddle.js and `billing.js` with `data-` attributes and no inline script) and `resources/js/billing.js` (initialize Paddle, success URL `/settings/plan?checkout=success`). Verify a feature test of the page markup and Vitest tests for the module's initialization arguments
- [x] 4.3 Check Paddle's current CSP guidance for Paddle.js. Build `CSP_BILLING_HEADER` in `docker/run.sh` and set it only for `/billing/pay` in the Caddyfile (design §6). Verify with `curl -I` against the built image that `/billing/pay` carries Paddle's sources and `/settings/plan` carries the unchanged policy (the "Checkout page only" scenario)

## 5. Plan menu and customer portal

- [x] 5.1 Add the `Plan` settings menu (the three plans with feed limits and prices, current plan, usage against limits, renewal or end date, Upgrade to Pro or Premium with monthly/yearly prices, "Manage subscription", the "activating…" state with bounded polling). Verify Inertia prop tests for the "Free account" and "Cancelled but still paid" scenarios, `npm test`, and that the menu is absent when billing is inactive
- [x] 5.2 Add `GET /billing/portal` (authenticated) that creates a portal session and redirects. Verify the "Open portal" scenario with a faked client
- [x] 5.3 Add `POST /billing/change` (authenticated) that changes the subscription's price between Pro and Premium (design §9), and the switch in the Plan menu with polling until the webhook confirms. Verify the "Upgrade to Premium", "Down to Pro with many feeds" and "Paddle refuses the change" scenarios with `Http::fake()`

## 6. Feature gating

- [x] 6.1 Gate AI share texts by the `ai` feature in `SharePostController::store` and `retry` (design §7). Verify the "Share on free" and "Plan without AI" scenarios
- [x] 6.2 Gate digests by the `digest` feature in the digest eligibility query and `SendDigestJob`, and show the upgrade note in the Digest and Social Media menus. Verify the "Digest on free" scenario

## 7. Account deletion

- [x] 7.1 Call `Billing::beforeAccountDeletion()` from the account deletion action, cancelling immediately and aborting on `BillingException` (design §8). Verify the "Delete subscribed account" and "Paddle unreachable" scenarios, and that nothing is deleted in the failure case
- [x] 7.2 Add the subscription (plan, status, dates, no Paddle IDs) to the data export. Verify the data-export "Subscription" scenario

## 8. Documentation and integration checks

- [x] 8.1 Document the Paddle setup (Pro and Premium prices, default payment link, notification destination and events, client token, sandbox), all variables, plan behaviour and the transition advice from the migration plan in README. Verify the variables match the config
- 8.2 Moved to the Go-Live Checks epic (rss-mx9.1): the end-to-end check in Paddle's sandbox now runs against the live sandbox deployment instead of a public tunnel. End-to-end check in Paddle's sandbox with the built image behind a public tunnel. Upgrade with a test card, verify the webhook makes the account Pro, switch to Premium and back, open the portal and cancel, then verify the account shows "Pro until …" and, after the sandbox period ends or an immediate cancel, the free plan
  - Open: needs the operator's Paddle sandbox account and a public tunnel; not done during implementation. It also verifies the Paddle.js CSP sources (design, group 4 note) against real webhook payloads.
- [x] 8.3 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-paddle-billing --strict`, and verify all pass

## Workflow follow-up

- Implement after `add-email-account-foundation` and `add-email-digest` are applied.
- Track the work in beads (`bd`), one bead per task group (`rss-ajx.N`).
- Archive with `/opsx:archive` after review (`add-email-digest`, whose `authentication` version the delta builds on, is already archived). Then verify the new `billing` main spec and the updated `resource-limits`, `web-security`, `authentication` and `data-export` specs.
