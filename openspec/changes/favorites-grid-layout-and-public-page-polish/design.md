# Design

## Context

See proposal.md. Today `newsletter/layout.blade.php` has no icon links (only `app.blade.php` does), and wraps every public page in `<main class="max-w-3xl">`. The author partial puts the name and both icons in one `<p>`, with `align-middle` icons of `size-11` next to a bold `span`, which leaves them off the name's centre line. The favorites controller paginates a fixed 30 per page with the default simple links.

## Goals / Non-Goals

**Goals:**
- Brand icon on all public pages with the files that already exist in `public/icons`.
- One author partial that aligns the icons for both pages.
- A `grid` layout that fits the existing layout mechanism (string value, picker, controller validation).
- Pagination that reads well for a list and for a gallery.

**Non-Goals:**
- No change to the newsletter overview's paging or its list/gallery choice.
- No new icon files and no change to the web manifest.
- No change to the RSS feed's title or content.

## Decisions

**Favicon links in the shared public layout.** Add the same four links as `app.blade.php` (SVG, ICO, apple-touch-icon, manifest), with `asset()` so they resolve from every public path. A public page lives at `/<id>/favorites` and `/newsletter/<id>/<name>`, so the app's relative `icons/...` hrefs would break there. Alternative: a shared partial included by both layouts. Rejected for now: it would touch the app shell, which has no problem.

**Icon alignment by flex, not `align-middle`.** Make the name and the icons one `flex items-center` row (wrapping allowed) so each icon's centre is on the name's centre whatever the icon size. Keep the 44 px touch target. Alternative: nudge with a margin. Rejected, it breaks with another font size.

**Grid is a layout value `grid`.** Add `LAYOUT_GRID` to `FavoritesPage::LAYOUTS`. The controller's `in:` rule already uses the constant, so validation follows. Markup: `grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4`, same card as `cards`. The public layout takes an optional flag that swaps `max-w-3xl` for a full-width container with the same side padding as the header's gutter; the heading and the author block then sit at its left edge, which is what "shifted left" means here. Alternative: keep the narrow column and only widen the list. Rejected: the request asks for cards covering the whole page width.

**Page size per layout.** `list` 30, `cards` 12, `two-column` 12, `grid` 24. 12 and 24 divide evenly by 1, 2, 3 and 4, so the last row is full at every breakpoint. Held as a map on `FavoritesPage`. Changing the layout changes the page size, so a visitor's `?page=` link may show different articles later. Accepted: the links are not permanent and the layout rarely changes.

**Numbered navigator.** Use Laravel's `LengthAwarePaginator` (the controller already calls `paginate`) and build a window: first page, last page, the current page and two on each side, with `…` in the gaps, plus `Previous` and `Next`. A `<nav aria-label="Pages">` with `aria-current="page"` on the current number, plain links, no script. Hidden when there is one page. Alternative: infinite scroll. Rejected: needs script and breaks the no-session, cacheable page. A page beyond the last stays 404.

**Heading text.** "Recommended Reads" is used for the `h1`, the document title and the list's `aria-label`. The Social/OG title follows the title.

## Risks / Trade-offs

- [A full-width page is hard to read on huge screens] → cap the grid at four columns and keep the side padding.
- [A changed page size moves articles between pages] → accepted, see above.
- [Public pages are served with `no-cache`, so the favicon adds requests] → icons are static files with normal caching.
