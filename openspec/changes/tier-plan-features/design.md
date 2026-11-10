# Design

## Context

- `add-paddle-billing` resolves each user's `Plan` in `Entitlements`. A plan has limits and two features, `ai` and `digest`. The free plan takes `PLAN_FREE_*`; Pro and Premium get every feature; without billing (`Plan::SELF_HOSTED`) every account has everything. Refusals throw `QuotaExceeded` (422 with `message` and `limit`), and pages show notes such as `Plan::aiMessage()` with a link to the Plan menu.
- On the free plan the share list exists today, with 20 entries, and its texts fail with "AI share texts are part of Pro."
- Newsletters are an installation switch only. `Newsletters::available()` feeds the shared Inertia prop `newsletter` and the `newsletter.available` middleware, which answers 404. The middleware also guards the public confirmation links; the archive checks availability in its controller.
- The share buttons live in `Parts/ShareButton.vue`, used by `Post.vue` and `FlipTile.vue`. The share list link and the newsletter link are in the `Posts.vue` sidebar. The Newsletter settings menu is hidden by `$page.props.newsletter`.
- The Paddle sandbox catalog already has Pro and Publisher. Motivation and scope: proposal.md. Behaviour: the specs.

## Goals / Non-Goals

**Goals:**
- One place decides which plan has which feature, and every gate asks the user's `Plan`.
- Nothing is deleted or changed when a plan loses a feature. An upgrade brings everything back.
- Self-hosted installations notice nothing.

**Non-Goals:**
- Per-plan limits for newsletter recipients or editions.
- Renaming the internal plan keys (`free`, `pro`, `premium`), the price variables or stored `comp_plan` values.
- Changes to the Paddle catalog.

## Decisions

### 1. Features in `Plan`
`Plan::$features` gains `sharing` and `newsletter` next to `ai` and `digest`:

| Plan | sharing | ai | digest | newsletter |
|---|---|---|---|---|
| free | `billing.free.sharing` (`PLAN_FREE_SHARING`, default false) | `billing.free.ai` | `billing.free.digest` | false |
| pro | true | true | true | false |
| premium | true | true | true | true |
| self_hosted | true | true | true | true |

The free plan's newsletter isn't configurable: the newsletter builds on the share list and is what Publisher sells.

- *Alternative: a feature matrix in config for every plan.* Rejected: the paid plans are what the catalog sells, and a configurable matrix would let the app and the catalog drift apart. Only the free plan keeps its switches, as before.

### 2. Names and defaults
- `Billing::planLabel('free')` reads `billing.free_plan_name` (`BILLING_FREE_PLAN_NAME`, default "Starter"). The default of `BILLING_PREMIUM_PLAN_NAME` becomes "Publisher".
- The feed defaults become 3, 50 and 150. Installations with their own `PLAN_*_FEEDS` keep their values.
- Notes name the cheapest plan with the feature:
  - `Plan::sharingMessage()` gives "The share list is part of Pro."
  - `Plan::newsletterMessage()` gives "The newsletter is part of Publisher."
  - `aiMessage()` and `digestMessage()` stay.

### 3. Sharing gate
- `Quota::ensureFeature(User, string $feature)` throws `QuotaExceeded` with the feature's message and `limit = 'plan'`. It is called by `SharePostController::store`, `update` and `retry`. `destroy` stays open, so a user can still clean up.
- `SharePostController::index` without sharing renders `Share` with no posts and a `plan_required` note, which `Share.vue` shows with the Plan link instead of the list.
- The shared Inertia prop `sharing` (`Entitlements::for($user)->has('sharing')`, true for guests) hides the sidebar's share list link and `ShareButton` in `Post.vue` and `FlipTile.vue`. `PostViewController::sharedUrls()` returns an empty list then.

### 4. Newsletter gate
- `Newsletters::availableFor(User)` is `available() && Entitlements::for($user)->has('newsletter')`. The shared prop `newsletter` uses it for the signed-in user. The sidebar link, the Settings menu entry and the share list's `Add to newsletter` button follow it. `SharePostController::newsletterStates()` runs only then.
- `EnsureNewslettersAvailable` takes an optional `plan` parameter, used as `newsletter.available:plan` on the signed-in routes:
  - The installation offers none: 404, as today.
  - With `plan`, and the user's plan lacks newsletters: a JSON request gets 422 `{message, limit: 'plan'}`, the same shape as `QuotaExceeded`. A page request renders the new Inertia page `PlanRequired` with the note and a link to the Plan menu.
- The public confirmation and unsubscribe links keep `newsletter.available` without `plan`, so recipients can always confirm or leave.
- `SendNewsletterMessageJob` doesn't check the plan: an edition whose send started is delivered. `send` itself is behind the gate.
- `/settings/newsletter` renders the settings page with `newsletter_menu` null and `newsletter_upgrade` set, and the menu shows the note. The section stays out of the menu list because `$page.props.newsletter` is false.
- `NewsletterArchiveController::resolve()` also 404s when the owner's plan lacks newsletters.

- *Alternative: 404 for the newsletter pages, as when the installation has none.* Rejected (user decision): a user who had a newsletter should learn why it is gone and how to get it back.

### 5. Plan menu
Each entry of `plans` gets `features`, a list of labels built from `Entitlements::plan($key)`: "Starring", "Sharing with AI share texts", "Email digest" and "Newsletter", in this order and only those the plan has. `Settings.vue` lists them in place of today's single line "AI share texts and the digest".

## Risks / Trade-offs

- **[Risk]** An operator relied on the old defaults (2, 30 and unlimited feeds). → Marked BREAKING in the proposal and README. Accounts over the new limits keep their feeds, as the existing "Plan ends" rule already says.
- **[Trade-off]** A Starter user who had share list entries can't see them, only the note. → It matches the chosen "keep, hide, refuse" behaviour. `destroy` stays open, and the export still contains them.
- **[Risk]** A downgrade during a newsletter send. → The started send finishes; only new sends are refused. Accepted.
- **[Risk]** The shared props now cost a plan lookup per page. → `Entitlements` memoises the subscription per request, and the props are lazy closures.

## Migration Plan

1. Deploy. No migration: features follow the plan at request time.
2. SaaS operators check their `PLAN_*_FEEDS` and plan names against the Paddle catalog.
3. Rollback: the previous image restores the old features. No data changed.

## Open Questions

None.
