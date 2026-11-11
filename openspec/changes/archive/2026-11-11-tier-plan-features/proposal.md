# Proposal

## Why

The Paddle catalog now sells two paid plans, Pro and Publisher, next to a free Starter plan, and each plan is defined by what it includes, not only by its feed limit. The app still gives both paid plans every feature, gives the free plan a share list, calls it "Free", and offers newsletters to every account. The plans users see in the app have to match what the catalog sells.

## What Changes

- **Plans and their features** (with billing active):

  | Plan | Feeds | Starring | Sharing | Email digest | Newsletter |
  |---|---|---|---|---|---|
  | Starter (free) | 3 | yes | no | no | no |
  | Pro | 50 | yes | yes | yes | no |
  | Publisher (premium) | 150 | yes | yes | yes | yes |

  - "Sharing" means the share list with its AI share texts.
  - The feed defaults become 3, 50 and 150 (`PLAN_FREE_FEEDS`, `PLAN_PAID_FEEDS`, `PLAN_PREMIUM_FEEDS`). **BREAKING** for installations that relied on the old defaults (2, 30, unlimited) without setting them.
- **Plan names:** the free plan is called "Starter" (`BILLING_FREE_PLAN_NAME`), and the premium plan's default name becomes "Publisher" (`BILLING_PREMIUM_PLAN_NAME`).
- **Sharing needs Pro or Publisher:** on Starter, the share list link and the star's share button are absent, `/share` shows an upgrade note naming Pro, and adding, editing or regenerating a share text is refused. Existing entries are kept untouched and come back on upgrading. `PLAN_FREE_SHARING=true` gives Starter the share list again.
- **Newsletter needs Publisher:** on Starter and Pro, the newsletter link, the Newsletter settings menu and the share list's `Add to newsletter` button are absent, the newsletter pages show an upgrade note naming Publisher, and its actions are refused. The public archive returns 404. Newsletter data is kept untouched; unsubscribe links keep working, and a send already under way finishes.
- **Plan menu:** each plan lists what it includes.
- **Unchanged:** without billing (self-hosted) every account keeps every feature. Complimentary plans get the features of their plan. The digest and AI rules of Pro stay as they are.

## Capabilities

### New Capabilities
<!-- none -->

### Modified Capabilities
- `billing`: the three plans get names, feed defaults and feature sets; features are refused on plans without them; the Plan menu lists each plan's features.
- `share-list`: the share list needs a plan with sharing while billing is active.
- `newsletter`: newsletters need the Publisher plan while billing is active.
- `newsletter-archive`: the archive follows the owner's plan.

## Impact

- **Order:** builds on `add-paddle-billing`, `add-newsletter` and `add-newsletter-publishing`, whose `billing`, `newsletter` and `newsletter-archive` specs this change modifies. It is archived after them.
- **Code:** `config/billing.php`, `App\Billing\Plan`, `Entitlements`, `Billing::planLabel`, `Quota`, `SharePostController`, `PostViewController`, `Newsletters` and `EnsureNewslettersAvailable`, the newsletter archive controller, the shared Inertia props, `Posts.vue`, `Share.vue`, `ShareButton.vue`, `Settings.vue`, and a small upgrade page.
- **Configuration:** new `BILLING_FREE_PLAN_NAME` and `PLAN_FREE_SHARING`; changed defaults of `PLAN_*_FEEDS` and `BILLING_PREMIUM_PLAN_NAME`. README and `.env.example`.
- **Paddle:** none. The sandbox catalog (Pro and Publisher, monthly and yearly, 7-day trial) already matches.
