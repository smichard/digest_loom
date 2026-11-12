# Tasks

## 1. Scheduled-cancel wording

- [x] 1.1 In `SettingsController::plan()` add `subscription.then_label` (the label of the plan without the subscription, the complimentary plan if any, else Starter); verify with a case in `tests/Feature/Billing/PlanMenuTest.php` for a free fallback and a complimentary fallback
- [x] 1.2 In `resources/js/plan.js` change `currentPlanText` to "Pro until 12 Dec 2026, then Starter. Your subscription won't renew." when `ends_on` is set; verify with updated cases in `tests/js/plan.test.js` (scheduled cancel, renewing, past due unchanged)
- [x] 1.3 In `resources/js/Pages/Settings.vue` show a resume sentence in the "Manage subscription" help text only when `plan.subscription?.ends_on` is set; verify with a component test or, if none exists for the Plan menu, in the browser with a scheduled-cancel subscription

## 2. Ending a plan keeps the data

- [x] 2.1 Add a test in `tests/Feature/Billing/PlanQuotaTest.php`: a user with 10 feeds, 20 stars and 10 share entries whose subscription is `canceled` still lists them all, the Plan menu reports the over-limit usage, and adding a feed, starring and sharing are refused; verify the test passes without app changes (if it fails, fix `Quota` and note it)
- [ ] 2.2 Sync the `billing` delta into `openspec/specs/billing/spec.md` on archive and verify `openspec validate show-scheduled-plan-cancellation --strict` passes

## 3. Integration check

- [ ] 3.1 Run the PHP and JS test suites and view the Plan menu in the browser for a renewing, a scheduled-cancel and a free account
