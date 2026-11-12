# Design

## Context

`SettingsController::plan()` already sends `subscription.ends_on` (from `scheduled_cancel_at`) and `renews_on`, and `currentPlanText` in `plan.js` renders "Pro until 2027-01-31". `Quota` already refuses only additions and never deletes. Plan labels differ from keys: free is "Starter", premium is "Publisher" (`Billing::planLabel`). See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- Say what happens at the end date and that the user can undo it.
- Prove the over-limit behaviour with tests.

**Non-Goals:**
- No in-app cancel or resume button, no Paddle cancel API call (only the existing `cancelNow` on account deletion).
- No change to webhooks, entitlement rules or quotas.

## Decisions

- **Cancel and resume stay in Paddle's portal.** It already cancels at the end of the period and resumes. An in-app button would duplicate it and need an endpoint, a confirmation and a resume path.
- **The server sends the plan that follows.** `plan()` adds `subscription.then_label`: the label of the plan without the subscription (the complimentary plan if any, else Starter). The client does not guess "Starter", because a complimentary plan can differ. Alternative: hard-code "Starter" in the client, rejected for that case.
- **Dates read as "12 Dec 2026".** Format in `plan.js` from the existing `YYYY-MM-DD` UTC string, with a fixed English month list so output does not depend on the browser locale and tests are stable. `renews_on` keeps its current format to keep the change small.
- **Resume hint keyed on `ends_on`.** The help text in `Settings.vue` switches on `plan.subscription?.ends_on`; no new prop.

## Risks / Trade-offs

- [Two date formats in one menu if `renews_on` stays ISO] → accepted for now; apply the same formatter to it only if review asks.
- [Over-limit usage line reads "10 of 3 feeds"] → matches `usageText` today and is accurate; no copy change.
