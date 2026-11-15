# Proposal

## Why

On the public Favorites page the `Grid` layout runs the content the full width of the screen, but the brand header and footer stay in the narrow centred column, so the page chrome and the content don't line up. The author block's LinkedIn and RSS icons also sit further apart than they need to. In the settings, the layout picker puts three icons in a fixed three-column grid, so the fourth option (`Grid`) drops to a second line, and on a small screen the icons only shrink instead of flowing onto the next line.

## What Changes

- On the public favorites page, only when the layout is `Grid`, the brand header and the brand footer span the full page width with the same side padding as the grid. The logo sits at the left edge and the header's theme switch and `Get started` link at the right edge. In the footer the logo and tagline sit at the left edge and the copyright line spans the full width. With any other layout, and on every other public page, header and footer are unchanged.
- The space between the LinkedIn icon and the RSS icon in the author block is halved, so the RSS icon moves left, towards the LinkedIn icon. The icons keep their tap targets and their vertical alignment.
- The layout picker in the Favorites menu shows all four options on one line when the width allows it. The options have a fixed size and wrap to the next line when the row is too narrow, instead of shrinking. The Newsletter design menu's template picker uses the same picker and wraps the same way.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `favorites-page`: the header and footer follow the page width in the `Grid` layout; the layout picker keeps its options on one line and wraps them on narrow screens.
- `newsletter-public-page`: the spacing between the author block's LinkedIn and RSS icons.
- `newsletter-design`: the template picker wraps its options on narrow screens instead of shrinking them.

## Impact

- `resources/views/newsletter/layout.blade.php`, `partials/header.blade.php`, `partials/footer.blade.php`: pass the existing `$wide` flag to the header and footer, which then drop their `max-w-5xl` cap.
- `resources/views/newsletter/partials/author.blade.php`: spacing of the RSS icon.
- `resources/js/Parts/LayoutPicker.vue`: wrapping flex row with fixed-size options in place of the three-column grid.
- Tests for the public layout, the author block and the picker.
- No schema, route or settings-value change.

## Assumptions

- "Logos left and right" is read as: header logo at the left edge, header controls (theme switch, `Get started`) at the right edge; footer content starts at the left edge. If a second logo at the right of the footer is wanted, say so.
- The icon spacing applies wherever the author block shows (newsletter overview and favorites page), since both use the same partial.
