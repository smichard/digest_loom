# Tasks

## 1. Plans, names and defaults

- [x] 1.1 Add the `sharing` and `newsletter` features to `Plan` and `Entitlements::plan()`, `PLAN_FREE_SHARING`, the feed defaults 3/50/150, `BILLING_FREE_PLAN_NAME` (default "Starter") and the premium default "Publisher", and `Plan::sharingMessage()` / `newsletterMessage()` (design §1, §2). Verify with unit and feature tests the `billing` scenarios "Free plan limits", "New account", "Paid account", "Premium account" and "Complimentary Publisher", and that a self-hosted plan has every feature

## 2. Sharing

- [x] 2.1 Add `Quota::ensureFeature()` and gate `SharePostController::store`, `update` and `retry`; render `/share` without sharing as the upgrade note with no entries; add the shared prop `sharing` and hide the share list link and `ShareButton`; empty `sharedUrls` (design §3). Verify the `share-list` scenarios "Starter", "Share view on Starter", "Refused request", "Pro" and "Self-hosted", the "Removing still works" scenario, the `billing` scenario "Share on Starter", and the "Back after an upgrade" scenario with feature tests

## 3. Newsletter

- [x] 3.1 Add `Newsletters::availableFor()`, use it for the shared prop `newsletter` and the share list's newsletter states, give `EnsureNewslettersAvailable` the `plan` parameter on the signed-in routes with the `PlanRequired` page and the 422 JSON refusal, show the note in `/settings/newsletter`, and 404 the archive on a plan without newsletters (design §4). Verify the `newsletter` scenarios "Pro account", "Refused action", "Downgrade keeps the data", "Unsubscribe after a downgrade" and "Self-hosted", the `newsletter-archive` scenario "Plan without newsletters", that confirmation links keep working, and that a started send finishes after a downgrade

## 4. Plan menu and documentation

- [x] 4.1 Add each plan's `features` to the Plan menu props and list them in `Settings.vue` (design §5). Verify the `billing` scenarios "Free account" and "Features per plan" with Inertia prop tests, and `npm run build`
- [x] 4.2 Document the three plans and their features, `BILLING_FREE_PLAN_NAME`, `PLAN_FREE_SHARING` and the changed defaults (marked as breaking) in README and `.env.example`. Verify that the variables match `config/billing.php`

## 5. Checks

- [x] 5.1 Browser check on a container with billing active against the Paddle sandbox catalog: as Starter, no share button, share list or newsletter link and the notes on `/share` and `/newsletter`; the Plan menu lists the features; a complimentary Pro shows sharing without the newsletter, and a complimentary Publisher shows the newsletter
- [x] 5.2 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate tier-plan-features --strict`, and verify all pass

## Workflow follow-up

- Archive after `add-paddle-billing`, `add-newsletter` and `add-newsletter-publishing`: this change modifies their `billing`, `newsletter` and `newsletter-archive` deltas.
- Track the work in beads (`bd`), one bead per task group.
