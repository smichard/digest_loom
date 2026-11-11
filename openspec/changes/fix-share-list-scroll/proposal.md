# Proposal

## Why

On the Share List page the whole page can be scrolled, so the left menu scrolls out of view together with the content. The menu should stay in place and only the content column should scroll, on every page.

## What Changes

- Find and fix why `/share` scrolls as a whole page when `Posts`, `Newsletter`, `Settings` and `Admin` do not. Observed in the code: all five pages repeat the same shell (`md:flex h-full min-h-0`, sidebar `md:overflow-auto`, content `md:overflow-auto md:h-full`) inside `html`/`body`/`#app` with `h-full`. There is no shared layout component, so the shell is copied per page. The cause on `/share` is not yet reproduced; the first task is to reproduce it and name it.
- Fix it at the shell level so no page needs its own workaround. Preferred: move the two-column shell into one shared component (or one shared class set) used by all five pages, with a fixed viewport height and a scrolling content column. If the cause is a single stray rule on Share, fix that rule and still check every page.
- Keep the mobile behaviour: below `md` the columns stack and the page scrolls as it does today.
- Add a regression test that the sidebar stays in the viewport after the content scrolls.

No requirement changes, so `skip_specs` is set.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None.

## Impact

- `resources/js/Pages/Share.vue` and, if the shell is shared, `Posts.vue`, `Newsletter.vue`, `Settings.vue`, `Admin.vue` plus a new component under `resources/js/Parts/`. `resources/views/app.blade.php` and `resources/css/app.css` (`#app`) only if the cause is there. No backend change.
