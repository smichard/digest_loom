# Proposal

## Why

In Settings → Plan, each plan card's buttons read "Upgrade, 4.99 USD / month". The action and the price run together on one line with a comma, which is hard to scan. The action should sit on the first line and the price on the second.

## What Changes

- In `resources/js/Pages/Settings.vue` the checkout links ("Upgrade, {price}") and the plan-change buttons ("Switch, {price}") render the action word on one line and `priceText(...)` on a second line, with no comma. Both share the same plan card block and the same format, so both change (the story names only "Upgrade"; flag in review).
- The price text stays as produced by `priceText` in `resources/js/plan.js` (currency, decimals, "/ month" or "/ year", or "Monthly"/"Yearly" when Paddle's amount is unknown). It stays a separate element from the action word, built from the card's data, with no `<br>` or newline in any string.
- Observed in the code: these two spots are the only places with the "action, price" pattern. The remaining comma in `currentPlanText` ("Pro, renews on …") is about the current plan's renewal, not a price, and is left alone. There are no translation files and no spec or test that contains the old text.

No requirement changes, so `skip_specs` is set.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None.

## Impact

- `resources/js/Pages/Settings.vue` only (markup). `tests/js/billing.test.js` is the nearest frontend test to extend if it covers the plan card.
