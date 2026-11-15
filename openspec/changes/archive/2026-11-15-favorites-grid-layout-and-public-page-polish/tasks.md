# Tasks

## 1. Brand icon and author icons on the public pages

- [x] 1.1 Add the favicon, touch icon and manifest links, with `asset()` URLs, to `newsletter/layout.blade.php`. Verify: a feature test fetching an overview, an edition and a favorites page finds all four links with absolute paths.
- [x] 1.2 Rework `newsletter/partials/author.blade.php` so the name and icons form one centred flex row that wraps, keeping 44 px targets. Verify: a view test checks the container classes, and a browser check at 1280 px and 360 px shows the icon centres on the name's centre line on both pages.

## 2. Heading and layout value

- [x] 2.1 Change the favorites page heading, document title, social title and list `aria-label` to "Recommended Reads" in the view and `FavoritesPageController`. Verify: update the page tests to expect the new text and assert "Favorites" is absent from the heading and title.
- [x] 2.2 Add `FavoritesPage::LAYOUT_GRID = 'grid'` to `LAYOUTS` and a page-size map (list 30, cards 12, two-column 12, grid 24). Verify: the settings test accepts `grid`, still refuses another value, and a saved `cards` still reads back as `cards`.

## 3. Grid layout on the public page

- [x] 3.1 Let the public layout take a wide flag that replaces `max-w-3xl` with a full-width container and header-matched padding, and pass it from the favorites page for `grid`. Verify: feature test asserts the wide container only for `grid`.
- [x] 3.2 Render `grid` as `grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4` cards, with the heading and author block left-aligned at the grid edge. Verify: browser check at 360, 768, 1280 and 1920 px shows 1, 2, 3 and 4 columns and a shared left edge for the avatar, name, icons and first card.
- [x] 3.3 Add the `Grid` icon and name to `LayoutPicker.vue` and `FavoritesSettings.vue` so the picker shows four options. Verify: the component or settings test lists four options, arrow keys move through them, and `Grid` saves and shows on the page.

## 4. Pagination

- [x] 4.1 Use the per-layout page size in `FavoritesPageController::page()` and pass the page-number window (with gaps) to the view. Verify: tests with 45 articles check 30/12/12/24 on page 1, and 404 beyond the last page.
- [x] 4.2 Replace the `Older`/`Newer` links with the `Previous` / numbers / `Next` navigator, `aria-current="page"` on the current number, hidden for one page. Verify: view tests for page 1 of 3, page 8 of 17 (expect `1 … 6 7 8 9 10 … 17`) and a single page.
- [x] 4.3 Check the navigator on each layout in a browser at phone and desktop width, including keyboard focus. Verify: no horizontal scroll at 360 px and every link is reachable with Tab.

## 5. Specs and wrap-up

- [x] 5.1 Run the full test suite and `openspec validate favorites-grid-layout-and-public-page-polish`. Verify: both pass.
