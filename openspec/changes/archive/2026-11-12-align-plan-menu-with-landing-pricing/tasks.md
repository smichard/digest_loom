# Tasks

## 1. Plan data

- [x] 1.1 Change `Plan::featureLabels()` to the website wording and add "MCP Server" for all plans and "Public newsletter archive" with the newsletter; verify with an updated `PlanMenuTest` (`php artisan test --filter=PlanMenuTest`).
- [x] 1.2 Serve each plan's eyebrow, tagline, "Up to N feeds" text and "Everything in X, plus" lead-in with the Plan menu payload; verify the same test asserts them for Starter, Pro and Publisher.

## 2. Plan menu UI

- [x] 2.1 Add the Monthly/Yearly toggle (default Monthly) to the Plan section of `Settings.vue` and show one price, "Billed monthly/annually" note and one Upgrade/Switch action per card for the chosen interval; verify in `tests/js/planMenu.test.js` and that checkout links carry the chosen `interval`.
- [x] 2.2 Render the card content (eyebrow, tagline, lead-in, features) and the "Recommended" badge on Pro, with "Free" / "No payment required" on Starter; verify the content and the single-column/three-column layout in `tests/js/planMenu.test.js`, and light/dark through the theme tokens.

## 3. Verification

- [x] 3.1 Run the full PHP and JS test suites and `openspec validate align-plan-menu-with-landing-pricing`; all pass.
