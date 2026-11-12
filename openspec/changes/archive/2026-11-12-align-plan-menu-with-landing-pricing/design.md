# Design

## Context

The Plan menu is rendered in `Settings.vue` from `plan.plans`, built server-side from `Plan::featureLabels()` and Paddle prices (`{monthly, yearly}` per paid plan). Feed limits come from config (`PLAN_*_FEEDS`), so "Up to N" is generated, not typed. The website is static HTML with `data-monthly-price` attributes and a small toggle script (`main.js`).

## Goals / Non-Goals

**Goals:**
- Same wording, order and emphasis as the website's pricing cards, within the app's own styling.

**Non-Goals:**
- Copying the website's CSS, amounts or "saved" figures.
- Changing limits, gating, checkout or switching behaviour.

## Decisions

- **Taglines and eyebrows live in the app, not config.** They are fixed copy, held beside the plan keys in `Plan.php`/the plans payload. Alternative: env-configurable text; rejected as unrequested flexibility (plan names are configurable, so taglines stay generic and don't name plans).
- **Feature labels change in `featureLabels()`**, and gain "MCP Server" for every plan and "Public newsletter archive" with the newsletter. "Everything in X, plus" is a lead-in sent as a separate field, so the label list stays a plain list. Alternative: build it in the template; rejected, since it needs the lower plan's name, which the server knows.
- **Toggle is client state in `Settings.vue`**, default Monthly, no persistence. The existing `planIntervals` loop becomes one button/link bound to the chosen interval.
- **Prices stay Paddle's.** The website's 4.99/9.99 EUR are placeholders relative to the app's Paddle values.
- **No "saved" amount.** Paddle prices reach the page as formatted strings; computing a saving would need the raw amounts. The note reads "Billed annually". Open for later if wanted.
- **MCP Server listed on all plans** matches the website and its FAQ; the app does not gate MCP by plan, so this is wording only.

## Risks / Trade-offs

- [Existing tests assert old labels] → update `PlanMenuTest` and `billing.test.js` in the same change.
- [Both this change and `show-scheduled-plan-cancellation` modify "Plan menu"] → this delta is written on top of that change's text; apply and archive it first.
- [Website copy drifts later] → accepted; the app is not wired to the website.
