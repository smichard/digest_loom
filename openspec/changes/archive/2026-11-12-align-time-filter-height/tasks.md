# Tasks

## 1. One line, same height

- [x] 1.1 Measure first: in a real browser (scratch instance as in the `local-browser-testing` memory, logged in, a few posts) at 1280 px open the posts view, record the heights of the search field, the time filter and the view selector, and take a screenshot; verify it shows the two-line "7 days" / "30 days" and the taller filter from `openspec_screenshot/filter_2.png`
- [x] 1.2 In `resources/js/Parts/PostsToolbar.vue` give the time filter's options `whitespace-nowrap`, the group `shrink-0`, and the base text size instead of `text-sm`; verify that every option is on one line and re-measure the three heights
- [x] 1.3 If the three heights are not identical, give the three controls the same explicit minimum height (touching the search field and the view selector only as far as needed) and record it in `design.md`; verify they are identical in the light and the dark theme
- [x] 1.4 Flip drawer: add the full-width mode to `FormatSelector.vue` and pass it from the drawer in `PostsToolbar.vue`; measure the stacked selector, search field and filter in the open drawer first (it should reproduce `openspec_screenshot/flip_view_filter.png`), then verify the five icons are equal in width with the right edge matching the search field, every filter option is on one line (less padding in the drawer if needed) and the three heights are identical, in light and dark
- [x] 1.5 Check 1024 px and a wide window (the toolbar wraps by whole controls, no option breaks), and the phone sheet (look only; if it wraps the same way, record it and ask before changing it); verify the selected option, hover and the filter's links still work

## 2. Gates

- [x] 2.1 Run `npx vitest run` and `npm run build`; verify they pass (no PHP change, so the PHP gates are not needed)

## 3. Wrap-up

- [x] 3.1 Run `openspec validate align-time-filter-height --strict`, then archive with the spec sync; verify `openspec validate --specs` passes and the "Time filter matches its neighbours" requirement is in `openspec/specs/app-shell/spec.md`
