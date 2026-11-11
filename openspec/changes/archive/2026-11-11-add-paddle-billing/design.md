# Design

## Context

- **Quotas:** `App\Limits\Quota` reads limits statically from `config('limits.*')` through `Quota::limit($name)`, which means the same limits for every user. Callers:
  - `SettingsController::updateFeeds` and `show` (the feed count)
  - `StarredPostController`
  - `SharePostController` (shares and generations)
  - the digest job from `add-email-digest`
- **CSP:** the policy is set by Caddy for every response (`docker/Caddyfile`, built in `docker/run.sh`). Laravel sets no CSP.
- **External services:** OIDC already talks to an operator-configured service with Laravel's HTTP client directly rather than `SafeHttp`, because the host is fixed configuration, not user input.
- **Account deletion** comes from `add-email-account-foundation`: `AccountController::destroy` behind `DELETE /settings/account`.
- **Share texts** come from `add-share-targets`: adding a post creates one text per selected network, and each text is one AI generation through `Quota::useGeneration`. The digest's AI summary uses the same call.
- **Paddle Billing (v2 API) facts this design relies on:**
  - Transactions are created server-side, and Paddle.js opens their checkout on the operator's "default payment link" page via `?_ptxn=`.
  - Subscriptions carry the transaction's `custom_data`.
  - Customer portal sessions are created through the API.
  - A subscription's price is changed with `PATCH /subscriptions/{id}` (new `items` and a `proration_billing_mode`); Paddle then sends `subscription.updated`.
  - Webhooks are signed with `Paddle-Signature: ts=…;h1=…`, an HMAC-SHA256 over `"{ts}:{raw body}"`.

## Goals / Non-Goals

**Goals:**
- The plan is derived from stored subscription state on every request. No cron job flips plans.
- Webhooks are idempotent, ordered per subscription, and verified before any parsing side effect.
- Paddle.js runs only on one page, under a policy that adds only Paddle's origins.

**Non-Goals:**
- More than two paid tiers, seats, coupons managed in the app, metered billing. Coupons can be used in Paddle's checkout without app changes.
- An in-app invoice list. Paddle's portal and emails provide invoices.
- Trials. Paddle can add them per price later; `trialing` already counts as entitled.
- Admin plan overrides. They belong to `add-admin-console`, which builds on `Entitlements`.

## Decisions

### 1. `Entitlements` resolves a user's plan; `Quota` asks it
A new `Entitlements::for(User)` returns the plan (`self_hosted`, `free`, `pro` or `premium`, Decision 9), its limits (`feeds`, `starred`, `shared`, `ai_generations_per_day`) and its features (`ai`, `digest`).
- Billing inactive → always `self_hosted` with today's `LIMIT_*` values and every feature. Self-hosted behaviour is unchanged by construction.
- Billing active → the plan of the user's entitling subscription (Decision 5), chosen by its price (Decision 9), otherwise `free` with the `PLAN_FREE_*` values.

`Quota::limit($name)` becomes `Quota::limitFor(User $user, string $name)`, and every caller passes the user. A request-scoped memo (a `scoped` container binding) avoids repeated subscription queries; it memoises only the subscription lookup, so limits always reflect the current config, and saving or deleting a `Subscription` forgets the user's entry.
- *Alternative: write the plan's limits into per-user columns on webhook events.* Rejected. Changing `PLAN_FREE_*` would then need a data migration, and entitlement would drift from subscription state.

### 2. Data model
- `users.paddle_customer_id` (nullable, indexed, not unique): the account's Paddle customer. Account emails are not unique (a local and an OIDC account can share one) and Paddle keeps one customer per email, so two accounts can share a customer. Webhooks therefore identify the user by `custom_data.user_id` first and fall back to the customer ID only when exactly one account has it.
- `subscriptions`:
  - `user_id` (unique, cascade)
  - `paddle_subscription_id` (unique), `status`, `price_id`
  - `current_period_ends_at`, `scheduled_cancel_at` (nullable), `last_event_at`
  - timestamps
- `paddle_events`:
  - `event_id` (unique), `event_type`, `occurred_at`, `processed_at`
  - No payload is stored, to keep personal and payment data out of the database.

One subscription row per user is enough, because switching between the paid plans changes the price of the same subscription. A new subscription for the same user replaces the row, except that an event of an older, non-entitling subscription never replaces an entitling one.

### 3. Paddle API client
`PaddleClient` wraps Laravel's HTTP client:
- Base URL `https://api.paddle.com`, or `https://sandbox-api.paddle.com` for `PADDLE_ENVIRONMENT=sandbox`.
- Bearer `PADDLE_API_KEY`, a 10-second timeout, JSON errors mapped to a `BillingException`.

It provides:
- `ensureCustomer(User)`: create by verified email. On Paddle's "customer already exists" conflict, look the customer up by email. The ID is stored.
- `createTransaction(customerId, priceId, userId)`, with `custom_data: {user_id}`.
- `changePrice(subscriptionId, priceId)`: `PATCH /subscriptions/{id}` with the one new item and `proration_billing_mode: prorated_immediately`.
- `portalSession(customerId)`
- `cancelNow(subscriptionId)`
- `price(priceId)`: amount, currency and interval for the Plan menu, cached for an hour; a failure only hides the amount.

### 4. Checkout flow
1. "Upgrade" is a plain link to `GET /billing/checkout?plan=pro|premium&interval=monthly|yearly` (authenticated). A GET navigation sidesteps `form-action 'self'` restrictions on cross-origin redirects.
2. The controller requires a verified email, ensures the customer, creates the transaction and redirects to the transaction's `checkout.url`. That is the default payment link configured in Paddle as `<APP_URL>/billing/pay`, with `?_ptxn=txn_…`.
3. `GET /billing/pay` (authenticated) renders a minimal Blade page. It loads `https://cdn.paddle.com/paddle/v2/paddle.js` and the app's own `billing.js` module, which reads the client token, environment and success URL from `data-` attributes, so there is no inline script. It calls `Paddle.Initialize` and lets Paddle.js pick up `_ptxn`.
4. After payment Paddle.js redirects to `/settings/plan?checkout=success`. While the user has no entitling subscription, that page shows "Payment received, activating…" and reloads its props every few seconds for up to a minute.

- *Alternative: Paddle.js overlay on the settings page.* Rejected. It would widen the CSP of the whole settings page.
- *Alternative: a fully Paddle-hosted checkout URL.* Not chosen, because it doesn't fit the documented transaction plus default payment link flow this design relies on. If Paddle's hosted checkout supports server-created transactions, it could replace the pay page later without changing the specs.

### 5. Webhooks and entitlement
`POST /billing/paddle/webhook` is public, exempt from CSRF, and throttled per IP.
1. Read the raw body.
2. Verify the signature for any `h1` value (Paddle sends several during secret rotation) and require `|now - ts| ≤ 300 s`. Failure → 401.
3. Insert `paddle_events.event_id`. A unique violation means the event was already processed → 200.
4. For `subscription.*` events: find the user by `custom_data.user_id`, falling back to `paddle_customer_id`, and upsert the subscription only if `occurred_at > last_event_at`. Unknown users or event types are acknowledged with 200 and logged.

A subscription is entitling when `status ∈ {active, trialing, past_due}` and it has no scheduled cancel whose effective date has passed. A subscription cancelled at the end of the period stays `active` with a scheduled cancel at Paddle until that date, so it keeps its plan until then, and it loses it at that date even if the `subscription.canceled` webhook is late. `paused` and `canceled` are not entitling. (The original wording, "status in the set, *or* a future scheduled cancel", would have let a late webhook keep the plan past the end; the spec's "only until that end has passed" says the same as this rule.)

Processing runs synchronously within the request. It is fast and avoids a lost-event window. Paddle retries non-2xx responses.

### 6. CSP for the pay page
`docker/run.sh` builds a second header value, `CSP_BILLING_HEADER`. It takes the base policy and adds:
- Paddle's script origin (`https://cdn.paddle.com`) to `script-src`
- Paddle's checkout origins (`https://buy.paddle.com`, `https://sandbox-buy.paddle.com`) to `frame-src`
- `https://*.paddle.com` to `connect-src`

The Caddyfile sets it for `path /billing/pay` only, replacing the global header with Caddy's `header` ordering. `CSP_EXTRA` applies to both. The exact origins are checked against Paddle's published CSP guidance during implementation (task 4.3). Changing them doesn't change the spec, which says "the sources Paddle's checkout needs, and nothing else".

### 7. Feature gating
- `Quota::useGeneration` checks `Entitlements` for `ai` before counting and throws `QuotaExceeded` with the plan message. Every caller goes through it: `SharePostController::store` creates one text per selected network and stores each as failed with that message, `retry` is refused with it, and the digest's AI summary is left out. Without the `ai` feature no generation is counted and no AI request is made.
- The digest's eligibility query and `SendDigestJob` check `digest`.
- The Digest and Social Media menus show the upgrade note from the props.

### 8. Deletion hook
`AccountController::destroy` calls `Billing::beforeAccountDeletion($user)` after the name confirmation and before anything is deleted. If the user has an entitling subscription, it calls `cancelNow()`. A `BillingException` aborts the deletion with the spec's message. After a successful cancel, the deletion proceeds, and the later `subscription.canceled` webhook finds no user and is acknowledged.

### 9. Three plans, the paid plan by price (requirement change during implementation)
The user changed the plan model during implementation, before anything was committed: one free and *two* paid plans instead of free plus one paid.
- **Free:** `PLAN_FREE_FEEDS` (default 2, was 20), `PLAN_FREE_STARRED`, `PLAN_FREE_SHARED`, no AI or digest unless `PLAN_FREE_AI`/`PLAN_FREE_DIGEST`.
- **Pro** (`BILLING_PLAN_NAME`): `PLAN_PAID_FEEDS` (default 30), the other `LIMIT_*` values, all features. Prices `PADDLE_PRICE_PRO_MONTHLY`/`_YEARLY`.
- **Premium** (`BILLING_PREMIUM_PLAN_NAME`): `PLAN_PREMIUM_FEEDS` (default 0 = unlimited), the other `LIMIT_*` values, all features. Prices `PADDLE_PRICE_PREMIUM_MONTHLY`/`_YEARLY`.

The single `PADDLE_PRICE_MONTHLY`/`_YEARLY` are replaced, and all four prices are required for billing to be active. The plan is derived from the entitling subscription's `price_id`: a premium price gives Premium, anything else Pro. An unknown price (for example one retired in Paddle) falls back to Pro, the cheaper paid plan, and is logged.

Switching between Pro and Premium is `POST /billing/change {plan, interval}`: it calls `changePrice` on the existing subscription, prorated immediately, and the menu then polls like the "activating…" state until the webhook reports the new price. It is never a second checkout, so a customer never pays two subscriptions. A downgrade to a plan with a lower feed limit deletes nothing; the existing quota rule refuses saving more rows than the new limit.
- *Alternative: a second subscription per tier.* Rejected: double billing, and the one-row data model would have to track several subscriptions.
- *Alternative: configurable tier list.* Rejected as speculative; two named tiers cover the request.

## Implementation notes and deviations

Recorded while implementing; each names the task group it belongs to.

- **Plan (before group 1):** the `authentication` delta was checked against the current main requirement (email-link and digest-unsubscribe exceptions) and only adds the Paddle webhook. To keep every main requirement under 500 bytes after archiving, the billing parts of `resource-limits` ("Plans set the quotas when billing is active") and `web-security` ("The checkout page allows Paddle's checkout") became ADDED requirements next to minimally modified ones, and the export of the subscription became a new `data-export` delta with an ADDED requirement.
- **Group 1:** `Entitlements` is a `scoped` container binding that memoises only the subscription lookup (the plan key per user), not the limits, so changing config mid-request or in tests is seen at once. Without billing it returns a `self_hosted` plan (the `LIMIT_*` values, every feature) rather than "paid", so nothing billing-specific shows on a self-hosted installation. `Quota::ensureCanSaveFeeds` now takes the user as well. `phpunit.xml` sets `BILLING_ENABLED=false` so a local `.env` can't leak into the tests.
- **Group 2:** `ensureCustomer` looks the customer up by email after Paddle's `409 customer_already_exists` (as designed; Paddle's error detail also names the ID, but the lookup doesn't depend on its wording). Transactions use `collection_mode: automatic` and `custom_data.user_id` as a string. `price()` (for the Plan menu) formats Paddle's minor units by hand with two decimals (none for JPY/KRW), because the image has no `intl` extension. The client uses `PATCH /subscriptions/{id}` with `proration_billing_mode: prorated_immediately` for plan switches (design §9). All tests use `Http::fake()` with `preventStrayRequests()`; payloads are handwritten from Paddle's API reference, since no sandbox recordings exist yet.
- **Group 3:** the webhook payload fixtures in `tests/Fixtures/paddle/` are handwritten from Paddle's documented `subscription.*` payloads (task 3.2 said "recorded sandbox payloads"; there is no sandbox account yet, and task 8.2 is where real payloads get checked). They cover Pro and Premium prices, past due, scheduled cancel, canceled and paused. The webhook answers 404 while billing is inactive, like the other billing routes, and 400 for a correctly signed body that isn't an event. The event row and the subscription change are written in one transaction, so a processing failure (500) leaves the event unrecorded and Paddle's retry processes it. `last_event_at` and `paddle_events.occurred_at` keep microseconds, so two events of the same second keep their order. Throttling reuses the `read` limiter, which is per IP without a session.
- **Group 4:** checkout takes `plan` and `interval`; an unknown combination, a missing verified email (`?checkout=email`) or a Paddle failure (`?checkout=failed`) redirect back to the Plan menu, which explains them, and a subscriber is sent back too (plan switches go through §9, never a second checkout). The pay page also passes a cancel URL: closing the checkout without paying returns to the Plan menu, and if Paddle.js didn't load (blocked or offline) the page says so. `billing.js` is a separate Vite entry so other pages never load it. **CSP sources:** Paddle publishes no CSP list (developer.paddle.com's Paddle.js, checkout and default-payment-link pages were checked); the page uses the documented script origin `https://cdn.paddle.com`, frames `https://buy.paddle.com` and `https://sandbox-buy.paddle.com`, and `connect-src https://*.paddle.com`. They are to be verified in the sandbox check (task 8.2), where a blocked style or image source would show as a console violation. `add_csp_sources` in `docker/run.sh` adds them after `CSP_EXTRA` is applied, so a `CSP_EXTRA` that replaces `script-src` still keeps Paddle's script on the pay page. The Caddyfile sets the CSP with two mutually exclusive path matchers (`/billing/pay` and everything else) rather than overriding the global header, so Caddy's directive ordering doesn't matter. Checked with `curl -I` against the built image on port 8094: `/billing/pay` carries Paddle's sources, `/settings`, `/settings/plan` and `/build/manifest.json` the unchanged policy, each with exactly one CSP header.
- **Group 5:** the settings page gets a `billing` flag (whether the Plan menu is listed) on every menu, and the Plan menu's values only on `/settings/plan`, so other menus never call Paddle. Monthly and yearly prices come from Paddle's API (`PaddleClient::price`, cached for an hour); when Paddle can't answer, the menu shows "Monthly"/"Yearly" without amounts. Dates are shown as `YYYY-MM-DD` in UTC. A `past_due` subscription shows a note to update the payment details. "Manage subscription" is offered whenever the account has a Paddle customer and a subscription row, also after it ended, so invoices stay reachable. The "Without verified email" case is a permanent note on the free Plan menu (the Upgrade links are hidden), not only a message after the redirect. Polling (after checkout and after a switch) reloads the `plan` prop every 3 seconds, at most 20 times (one minute), then asks to reload later. A switch is offered for both intervals of the other paid plan; switching only the interval within a plan is not offered (out of scope). `POST /billing/change` refuses a free account, a non-entitling subscription and the current plan with 422.
- **Group 6:** the `ai` check sits in `Quota::useGeneration` (design §7 as updated), so it covers every network's text of a new share list entry, retries and the digest's AI summary in one place, without counting a generation. On a plan without `ai` the share list shows no generations counter and failed texts link to the Plan menu. The digest is checked both when queuing (`rss:send-digests` skips the user) and in `SendDigestJob` (a delivery queued before a downgrade is deleted unsent). Saved digest settings stay, so an upgrade resumes the digest. The Digest menu locks turning the digest on (turning it off still works) and refuses `enabled=true` with "The digest is part of Pro."; its AI summary needs the `ai` feature too, which matters only when `PLAN_FREE_DIGEST=true` and `PLAN_FREE_AI=false`.
- **Group 7:** the hook is `AccountController::destroy` (the foundation's deletion action), after the name confirmation and before any data is touched; a refusal answers 422 with the spec's message, which the Account menu's delete form already shows. `Billing::beforeAccountDeletion` cancels every subscription that isn't `canceled` yet, not only entitling ones: a `paused` subscription could resume and charge a deleted account. It also cancels after billing was turned off (rollback), as long as `PADDLE_API_KEY` is set; without the key it logs a warning and lets the deletion proceed rather than locking the account forever. Task 7.2 (new) adds the subscription to the data export: plan name, interval, status, period end, scheduled cancel and creation date, with no Paddle customer, subscription or price IDs (data-export delta). The Account menu's delete text says that a subscription is cancelled immediately when billing is active.
- **Group 8:** README has a "Billing (SaaS only)" section (plans, variables, Paddle setup, transition advice) and `.env.example` lists every billing variable; a script compared both against `config/billing.php`. The notification destination lists all `subscription.*` events the sync handles (also `activated` and `resumed`) plus `transaction.completed`, which is only acknowledged. Task 8.2, the sandbox end-to-end check, is left open for the operator.

## Risks / Trade-offs

- **[Risk]** A delayed webhook leaves a paying user on free for a while. → The "activating…" state polls, and Paddle usually delivers within seconds. Support can replay events from Paddle's dashboard; replays are idempotent.
- **[Risk]** Webhook secret leak lets someone forge plan changes. → The secret is environment-only, signatures and timestamps are verified, and `custom_data.user_id` must belong to an existing user. Forged upgrades still need a valid HMAC.
- **[Risk]** Paddle.js changes its origins and the CSP blocks checkout. → The origins are configurable through `CSP_EXTRA`, and the browser checkout check (task 8.2) catches it before release.
- **[Trade-off]** Past-due keeps the paid plan during Paddle's dunning, so a few days of unpaid service are possible. → Standard practice; it avoids cutting off customers with expired cards.
- **[Risk]** Paddle's customer email and the account email diverge. → The portal is linked by customer ID, not email, and the email is only used to create the customer.

## Migration Plan

1. Migrations: `users.paddle_customer_id`, `subscriptions`, `paddle_events`.
2. Paddle setup (README):
   - monthly and yearly prices for Pro and for Premium
   - the default payment link `<APP_URL>/billing/pay`
   - a notification destination `<APP_URL>/billing/paddle/webhook` for `subscription.*` and `transaction.completed`
   - a client-side token
   - sandbox first
3. Deploy with `BILLING_ENABLED` unset, configure Paddle, test in the sandbox, then enable. Existing users fall to free when billing is enabled, so the operator announces it beforehand or raises `PLAN_FREE_*` for a transition period.
4. Rollback: unset `BILLING_ENABLED`; everyone returns to `LIMIT_*`. Tables can stay.
