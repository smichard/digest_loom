# Tasks

## 1. Full-width header and footer in the grid layout

- [ ] 1.1 Pass `$wide` from `newsletter/layout.blade.php` to the header and footer partials and swap `max-w-5xl` for `max-w-none` in each when it is set. Verify: a feature test asserts a `grid` favorites page has no `max-w-5xl` in header and footer, while `list`, `cards`, `two-column` pages, the overview and an edition still do.
- [ ] 1.2 Check the result in a browser at 360, 1280 and 1920 px in the `Grid` layout. Verify: the logo and the first card share a left edge, the header controls and the last card of a row share a right edge, the footer starts at the left edge; a `List` page looks as before.

## 2. Author icon spacing

- [ ] 2.1 Halve the visible gap by giving the RSS link in `newsletter/partials/author.blade.php` a negative start margin, only applied when the LinkedIn icon is also shown. Verify: a view test checks the margin class is present with both icons and absent with RSS alone; in a browser the gap is about half of before, both icons stay centred on the name and each remains separately clickable.

## 3. Wrapping layout picker

- [ ] 3.1 In `resources/js/Parts/LayoutPicker.vue` replace `grid max-w-md grid-cols-3` with a wrapping flex row and a fixed width per option. Verify: in the Favorites menu at 1280 px the four options are on one line, and in the Newsletter design menu the three options are on one line.
- [ ] 3.2 Check narrow screens. Verify: at 360 px the options wrap to a second line at the same size as at 1280 px, in both menus; arrow-key navigation and the radio behaviour are unchanged, and any existing picker tests still pass.
