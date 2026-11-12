# Proposal

## Why

The landing page (`landing_page/website`, section `#pricing`) presents Starter, Pro and Publisher with taglines, a monthly/yearly toggle, a recommended badge and a fuller feature list. The Plan menu in Settings shows the same three plans as plain boxes with different feature wording ("Email digest", "Newsletter") and no MCP Server or archive entry. A visitor who picks a plan on the website sees a different offer after signing in.

## What Changes

- Plan menu cards take over the website's pricing content: eyebrow, tagline and "Everything in Starter/Pro, plus" lead-in per plan.
- Feature lists use the website's wording and add the entries the app lacks: "Up to N feeds", "MCP Server", "Article starring", "Sharing with AI-generated texts", "Personal email digest", "Newsletter editions to recipients", "Public newsletter archive".
- A Monthly/Yearly toggle replaces the two price buttons per card; the card shows the price of the chosen interval, a "Billed monthly" / "Billed annually" note, and one Upgrade or Switch button for that interval.
- Pro carries the "Recommended" badge.
- Prices stay the ones Paddle returns; the website's hard-coded amounts are not copied.

## Capabilities

### New Capabilities

### Modified Capabilities
- `billing`: the Plan menu requirement changes how the plans, their features and their prices are presented; the plan features table gains MCP Server and the public newsletter archive as listed features.

## Impact

- `resources/js/Pages/Settings.vue` (Plan section), `resources/js/plan.js`, `resources/css/` if the badge needs a style.
- `app/Billing/Plan.php` (`featureLabels()`), plus the plan descriptions served to the Plan menu from `SettingsController`.
- Tests: `tests/Feature/Billing/PlanMenuTest.php`, `tests/js/billing.test.js`.
- Overlaps `show-scheduled-plan-cancellation`, which also modifies the "Plan menu" requirement; apply and archive that change first.
- Out of scope: the landing page itself, Paddle prices, plan limits and gating, checkout/switch flows.
