# Proposal

## Why

The public favorites page has a `Grid` layout that fills the page width, but the brand header and footer above and below it stay in the narrow `max-w-5xl` column, so the chrome looks inset against the grid. In the author block the LinkedIn and RSS icons sit far apart, because each is a 44 by 44 pixel touch target around a 24 pixel mark. And the layout picker in the Favorites and Newsletter design menus is a three-column grid, so the fourth Favorites option wraps onto a second line while the options shrink on narrow screens.

## What Changes

- In the `Grid` layout of the public favorites page, the brand header and footer span the full width of the page: the logo at the left edge, the theme switch and "Get started" at the right edge. The other layouts keep the narrow column.
- The RSS icon moves closer to the LinkedIn icon, about half the visible gap, and only when both are shown.
- The layout picker keeps its options at a fixed size on one line and wraps them on narrow screens instead of shrinking: four on one line in the Favorites menu, three in the Newsletter design menu.

## Capabilities

### New Capabilities

### Modified Capabilities
- `favorites-page`: the grid layout's header and footer span the full page width.
- `newsletter-public-page`: the RSS icon sits closer to the LinkedIn icon in the author block.
- `newsletter-design`: the template picker keeps its options on one line and wraps them on narrow screens.

## Impact

- `resources/views/newsletter/layout.blade.php`: passes `$wide` to the header and footer partials.
- `resources/views/newsletter/partials/header.blade.php`, `footer.blade.php`: `max-w-5xl` becomes `max-w-none` when `$wide` is set.
- `resources/views/newsletter/partials/author.blade.php`: a negative start margin on the RSS link when the LinkedIn link is shown too.
- `resources/js/Parts/LayoutPicker.vue`: a wrapping row of fixed-width options instead of a three-column grid.
- Tests: the favorites page and newsletter public page feature tests, and the layout picker's JS test.
- No backend, data, API or dependency change.
