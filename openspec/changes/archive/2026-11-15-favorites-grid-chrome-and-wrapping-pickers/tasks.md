# Tasks

## 1. Full-width chrome in the grid layout

- [x] 1.1 Pass `$wide` from `resources/views/newsletter/layout.blade.php` to the header and footer partials, and swap `max-w-5xl` for `max-w-none` in `partials/header.blade.php` and `partials/footer.blade.php` when it is set. Verify: a feature test shows `max-w-none` in the header and footer of a `Grid` favorites page and `max-w-5xl` in a `List` one, and the overview and an edition keep `max-w-5xl`.
- [x] 1.2 Check the page in a browser at 360, 1280 and 1920 pixels wide. Verify: in `Grid` the logo sits at the left edge and the controls at the right edge, in line with the grid, and in `List` the chrome stays in the narrow column.

## 2. Closer author icons

- [x] 2.1 Add a negative start margin to the RSS link in `resources/views/newsletter/partials/author.blade.php`, only when the LinkedIn link is shown too. Verify: a view test shows the margin class when both icons are rendered and its absence when the RSS icon is alone; in the browser the two marks are about half as far apart, centred on the name line, and each is still separately clickable.

## 3. Wrapping layout picker

- [x] 3.1 Replace `grid max-w-md grid-cols-3` in `resources/js/Parts/LayoutPicker.vue` with a `flex flex-wrap` row of fixed-width options. Verify: in the Favorites menu the four options sit on one line, in the Newsletter design menu the three do, and at 360 pixels wide they wrap at the same size.
- [x] 3.2 Run `npm test`. Verify: the layout picker's tests pass and the arrow keys still move between the options.
