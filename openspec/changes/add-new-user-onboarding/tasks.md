# Tasks

## 1. Data model and catalogue

- [ ] 1.1 Add a migration for nullable `users.onboarded_at` that backfills existing users with the current time; cast it on `User`. Verify with a migration test: old rows are onboarded, a user created afterwards is not.
- [ ] 1.2 Create `database/data/feed_catalog.json` with about 10 topics and 5 to 8 feeds each (name, URL, one-line description), choosing candidates from public lists such as spians/awesome-RSS-feeds and ooh.directory. Verify each URL answers with a feed using curl, and drop the ones that do not.
- [ ] 1.3 Add a `FeedCatalog` class that loads and validates the file (required fields, `http`/`https` URLs, at least three feeds per topic, unique URLs and topic names). Verify with unit tests for valid data and for each rule's failure, plus a test that the shipped file is valid.
- [ ] 1.4 Add `php artisan feeds:check-catalog`, fetching feeds through the outbound-request layer and exiting non-zero when one fails. Verify with a feature test using faked responses for a broken and a healthy catalogue, and document the command in the README.

## 2. Backend flow

- [ ] 2.1 Change the `User::created` hook to dispatch `SeedStarterFeedsJob` only when the catalogue is empty. Verify that a new user queues no job with a catalogue, and still does with an empty one; update `SeedStarterFeedsTest` and `OidcLoginTest` accordingly.
- [ ] 2.2 Add `POST /onboarding/feeds`: follow listed catalogue URLs in order within the remaining feed allowance, tag with the topic name, ignore unknown URLs, queue first fetches. Verify with feature tests for the limit, unknown URL, already followed, unlimited plan and idempotency.
- [ ] 2.3 Add `POST /onboarding/complete`: set `onboarded_at`, and dispatch the starter seeding when the user follows no feed and was never seeded. Verify with feature tests for finish with feeds, skip with none, and a repeated call.
- [ ] 2.4 Share the lazy `onboarding` Inertia prop (topics, feeds, followed URLs, allowance, billing flag; `null` when onboarded or the catalogue is empty). Verify with feature tests for new, existing and empty-catalogue users.

## 3. Plan cards component

- [ ] 3.1 Move the plan card markup from the Settings Plan menu into `Parts/PlanCards.vue` with its interval toggle, and use it in `Settings.vue`. Verify the existing Settings plan tests pass and the Plan menu looks unchanged in a browser.
- [ ] 3.2 Expose the plan-card data builder so the onboarding prop can use it when billing is active. Verify with a feature test that the prop carries the three cards only with billing active.

## 4. Onboarding overlay

- [ ] 4.1 Build `Parts/OnboardingDialog.vue` on a native `<dialog>`: step indicator, "Skip setup", per-step "Skip for now", Escape to skip, desktop dialog and phone sheet layout, focus return. Mount it in `AppShell.vue` when the prop is set. Verify with a component test of step navigation and skipping, and by driving it in a browser at 1280 px and 375 px.
- [ ] 4.2 Interests step: toggle chips from the catalogue topics; none selected equals skip. Verify with a component test.
- [ ] 4.3 Recommendations step: feeds for the chosen topics grouped by topic (all topics when none chosen), followed feeds marked, allowance counter that blocks extra choices, and error state with retry. Verify with component tests for filtering, limit and failure, and that "Skip for now" still works after an error.
- [ ] 4.4 Plans step with `PlanCards`, skipped entirely when billing is inactive; the paid call to action posts `complete` then goes to checkout. Verify with a component test for both billing states and by a sandbox checkout click in the browser.
- [ ] 4.5 Wire the flow: post chosen feeds on leaving step 2, post `complete` at the end, close, and reload the feed list. Verify end to end with a fresh account in the browser: chosen feeds appear, the overlay does not return, and a skip-all account gets the starter feeds.

## 5. Docs and checks

- [ ] 5.1 Update the README (onboarding, catalogue file and check command, the `STARTER_FEEDS` change) and verify the documented commands run as written.
- [ ] 5.2 Run the full test suite, linters and `openspec validate add-new-user-onboarding --strict`; verify all pass.

## Workflow follow-up

- Archive the change after review.
