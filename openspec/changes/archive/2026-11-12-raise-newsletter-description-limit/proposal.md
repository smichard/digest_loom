# Proposal

## Why

The newsletter description (the introduction on the public page) is limited to 280 characters, which is too short for owners who want to say more than a tagline about their newsletter.

## What Changes

- Raise the description limit from 280 to 1000 characters. Observed in the code, the limit lives in four places:
  - `Newsletter::MAX_INTRODUCTION` (`app/Models/Newsletter.php`), which drives the server validation and its message ("The description can have at most N characters.").
  - `MAX_DESCRIPTION` in `resources/js/newsletter.js`, which drives the live counter.
  - The hard-coded `maxlength="280"` on the textarea in `resources/js/Parts/NewsletterSettings.vue`.
  - The README's public-page paragraph ("up to 280 characters").
- Update the tests that pin 280 (`tests/Feature/Newsletter/NewsletterProfileTest.php`, `tests/js/newsletter.test.js`).
- No migration: the `introduction` column is `text`. Existing descriptions stay valid, and the "saved before the limit" rule is unchanged.
- Assumption: 1000 counts characters, as 280 does today (`mb_strlen` / code points), not bytes.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `newsletter-public-page`: the requirement "The owner writes a short description" changes its limit from 280 to 1000 characters; its scenarios use the new numbers.

## Impact

`app/Models/Newsletter.php`, `resources/js/newsletter.js`, `resources/js/Parts/NewsletterSettings.vue`, the two test files above, `README.md`. No route, dependency or data change. Longer descriptions also appear in the page's meta description and Open Graph tags; this change does not truncate them (out of scope).
