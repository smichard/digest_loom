# Proposal

## Why

A user who cancelled in Paddle's customer portal sees "Pro until 2027-01-31" in the Plan menu. That line does not say the subscription will not renew, what plan follows, or that cancelling can be undone, so users cannot tell a scheduled cancel from a fixed-term plan. The rule that ending a plan deletes nothing is specified but only tested for the newsletter.

## What Changes

- The Plan menu's current-plan line for a scheduled cancel names the end date, the plan that follows and that the subscription will not renew, e.g. "Pro until 12 Dec 2026, then Starter. Your subscription won't renew."
- While a cancel is scheduled, the help text under "Manage subscription" says the user can resume the subscription there.
- Cancelling and resuming stay in Paddle's customer portal, effective at the end of the billing period. No in-app cancel button.
- Tests prove that when a plan ends, feeds, stars and share list entries above the Starter limits are kept and only adding more is refused.

## Capabilities

### New Capabilities

### Modified Capabilities
- `billing`: the Plan menu requirement (scheduled-cancel wording and resume hint) and the entitlement requirement (over-limit data after the plan ends)

## Impact

- `resources/js/plan.js` (`currentPlanText`), `resources/js/Pages/Settings.vue` (help text), `app/Http/Controllers/SettingsController.php` (`plan()` passes the fallback plan label)
- `tests/js/plan.test.js`, `tests/Feature/Billing/PlanMenuTest.php`, `tests/Feature/Billing/PlanQuotaTest.php`
- No migration, no new Paddle call, no new dependency.
