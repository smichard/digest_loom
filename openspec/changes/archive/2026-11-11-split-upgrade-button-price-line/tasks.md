# Tasks

## 1. Two-line plan buttons

- [x] 1.1 In `Settings.vue`, render the "Upgrade" link and the "Switch" button as two block elements (action, then `priceText(...)`) with no comma, keeping the existing `href`/`@click`, classes and disabled handling; verify: `grep -n "Upgrade,\|Switch," resources/js/Pages/Settings.vue` finds nothing and the diff touches only markup
- [x] 1.2 Check the Plan menu with a free account (Upgrade, monthly and yearly), a paid account (Switch) and a price Paddle doesn't report ("Monthly"/"Yearly"), at desktop and mobile widths in the dev server; verify: name over price on every button, equal button height and alignment, no overflow with the longest price, other plan text unchanged
- [x] 1.3 Run `npm test` and `npm run build`; verify: both pass, and a test covering the card (if one exists in `tests/js/billing.test.js`) is updated for the new markup
