# Design

## Context

- **Quotas:** `App\Limits\Quota` reads limits statically from `config('limits.*')` through `Quota::limit($name)`, which means the same limits for every user. Callers:
  - `SettingsController::updateFeeds` and `show` (the feed count)
  - `StarredPostController`
  - `SharePostController` (shares and generations)
  - the digest job from `add-email-digest`
- **CSP:** the policy is set by Caddy for every response (`docker/Caddyfile`, built in `docker/run.sh`). Laravel sets no CSP.
- **External services:** OIDC already talks to an operator-configured service with Laravel's HTTP client directly rather than `SafeHttp`, because the host is fixed configuration, not user input.
- **Account deletion** comes from `add-email-account-foundation` (`DELETE /settings/account`).
- **Paddle Billing (v2 API) facts this design relies on:**
  - Transactions are created server-side, and Paddle.js opens their checkout on the operator's "default payment link" page via `?_ptxn=`.
  - Subscriptions carry the transaction's `custom_data`.
  - Customer portal sessions are created through the API.
  - Webhooks are signed with `Paddle-Signature: ts=…;h1=…`, an HMAC-SHA256 over `"{ts}:{raw body}"`.

## Goals / Non-Goals

**Goals:**
- The plan is derived from stored subscription state on every request. No cron job flips plans.
- Webhooks are idempotent, ordered per subscription, and verified before any parsing side effect.
- Paddle.js runs only on one page, under a policy that adds only Paddle's origins.

**Non-Goals:**
- Several paid tiers, seats, coupons managed in the app, metered billing. Coupons can be used in Paddle's checkout without app changes.
- An in-app invoice list. Paddle's portal and emails provide invoices.
- Trials. Paddle can add them per price later; `trialing` already counts as entitled.
- Admin plan overrides. They belong to `add-admin-console`, which builds on `Entitlements`.

## Decisions

### 1. `Entitlements` resolves a user's plan; `Quota` asks it
A new `Entitlements::for(User)` returns the plan (`free` or `paid`), its limits (`feeds`, `starred`, `shared`, `ai_generations_per_day`) and its features (`ai`, `digest`).
- Billing inactive → always `paid` with today's `LIMIT_*` values and every feature. Self-hosted behaviour is unchanged by construction.
- Billing active → `paid` when the user's subscription is entitling (Decision 5), otherwise `free` with the `PLAN_FREE_*` values.

`Quota::limit($name)` becomes `Quota::limitFor(User $user, string $name)`, and every caller passes the user. A request-scoped memo avoids repeated subscription queries.
- *Alternative: write the plan's limits into per-user columns on webhook events.* Rejected. Changing `PLAN_FREE_*` would then need a data migration, and entitlement would drift from subscription state.

### 2. Data model
- `users.paddle_customer_id` (nullable, unique): one Paddle customer per account.
- `subscriptions`:
  - `user_id` (unique, cascade)
  - `paddle_subscription_id` (unique), `status`, `price_id`
  - `current_period_ends_at`, `scheduled_cancel_at` (nullable), `last_event_at`
  - timestamps
- `paddle_events`:
  - `event_id` (unique), `event_type`, `occurred_at`, `processed_at`
  - No payload is stored, to keep personal and payment data out of the database.

One subscription row per user is enough for one paid plan. A new subscription for the same user replaces the row.

### 3. Paddle API client
`PaddleClient` wraps Laravel's HTTP client:
- Base URL `https://api.paddle.com`, or `https://sandbox-api.paddle.com` for `PADDLE_ENVIRONMENT=sandbox`.
- Bearer `PADDLE_API_KEY`, a 10-second timeout, JSON errors mapped to a `BillingException`.

It provides:
- `ensureCustomer(User)`: create by verified email. On Paddle's "customer already exists" conflict, look the customer up by email. The ID is stored.
- `createTransaction(customerId, priceId, userId)`, with `custom_data: {user_id}`.
- `portalSession(customerId)`
- `cancelNow(subscriptionId)`

### 4. Checkout flow
1. "Upgrade" is a plain link to `GET /billing/checkout?interval=monthly|yearly` (authenticated). A GET navigation sidesteps `form-action 'self'` restrictions on cross-origin redirects.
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

A subscription is entitling when:
- `status ∈ {active, trialing, past_due}`, or
- it has a scheduled cancel whose effective date is still in the future.

`paused` and `canceled` are not entitling.

Processing runs synchronously within the request. It is fast and avoids a lost-event window. Paddle retries non-2xx responses.

### 6. CSP for the pay page
`docker/run.sh` builds a second header value, `CSP_BILLING_HEADER`. It takes the base policy and adds:
- Paddle's script origin (`https://cdn.paddle.com`) to `script-src`
- Paddle's checkout origins (`https://buy.paddle.com`, `https://sandbox-buy.paddle.com`) to `frame-src`
- `https://*.paddle.com` to `connect-src`

The Caddyfile sets it for `path /billing/pay` only, replacing the global header with Caddy's `header` ordering. `CSP_EXTRA` applies to both. The exact origins are checked against Paddle's published CSP guidance during implementation (task 4.3). Changing them doesn't change the spec, which says "the sources Paddle's checkout needs, and nothing else".

### 7. Feature gating
- `SharePostController::store` and `retry` check `Entitlements` for `ai` before `Quota::useGeneration`. Without it, the entry is stored as failed with the plan message, and a retry is refused with the same message.
- The digest's eligibility query and `SendDigestJob` check `digest`.
- The Digest and Social Media menus show the upgrade note from the props.

### 8. Deletion hook
The account deletion action calls `Billing::beforeAccountDeletion($user)`. If the user has an entitling subscription, it calls `cancelNow()`. A `BillingException` aborts the deletion with the spec's message. After a successful cancel, the deletion proceeds, and the later `subscription.canceled` webhook finds no user and is acknowledged.

## Risks / Trade-offs

- **[Risk]** A delayed webhook leaves a paying user on free for a while. → The "activating…" state polls, and Paddle usually delivers within seconds. Support can replay events from Paddle's dashboard; replays are idempotent.
- **[Risk]** Webhook secret leak lets someone forge plan changes. → The secret is environment-only, signatures and timestamps are verified, and `custom_data.user_id` must belong to an existing user. Forged upgrades still need a valid HMAC.
- **[Risk]** Paddle.js changes its origins and the CSP blocks checkout. → The origins are configurable through `CSP_EXTRA`, and the browser checkout check (task 8.2) catches it before release.
- **[Trade-off]** Past-due keeps the paid plan during Paddle's dunning, so a few days of unpaid service are possible. → Standard practice; it avoids cutting off customers with expired cards.
- **[Risk]** Paddle's customer email and the account email diverge. → The portal is linked by customer ID, not email, and the email is only used to create the customer.

## Migration Plan

1. Migrations: `users.paddle_customer_id`, `subscriptions`, `paddle_events`.
2. Paddle setup (README):
   - prices for monthly and yearly
   - the default payment link `<APP_URL>/billing/pay`
   - a notification destination `<APP_URL>/billing/paddle/webhook` for `subscription.*` and `transaction.completed`
   - a client-side token
   - sandbox first
3. Deploy with `BILLING_ENABLED` unset, configure Paddle, test in the sandbox, then enable. Existing users fall to free when billing is enabled, so the operator announces it beforehand or raises `PLAN_FREE_*` for a transition period.
4. Rollback: unset `BILLING_ENABLED`; everyone returns to `LIMIT_*`. Tables can stay.
