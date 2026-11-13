# Tasks

## 1. Hide the Back links

- [x] 1.1 In `resources/js/Parts/PostsToolbar.vue`, remove `props.since` and `props.starred` from `filtered()`. Verify: in the browser, `/?since=24h` and `/starred` show no `« Back`, while `/t/<tag>`, a search result and `?page=2` still do, in sidebar and flip drawer.
- [x] 1.2 Remove the `#sidebar` template with the `« Back` link from `resources/js/Pages/Settings.vue`. Verify: `/settings` shows no `« Back` below the left menu, on desktop and phone width, and the page layout is unchanged otherwise.
- [x] 1.3 Remove the `« Back` link block and the `backHref` computed from `resources/js/Pages/Share.vue`. Verify: `/share` shows no `« Back`, and the Share List notes and generation counters still show in the left pane.
- [x] 1.4 Remove the `shareHref` prop from `AppShell.vue`, `AppNav.vue` and `BottomNav.vue`, and the `share-href` bindings in `Posts.vue`. The Share List link always points to `share`. Verify: from `/starred` the link is `share`, and `tests/js/appShell.test.js` is updated and passes.
- [x] 1.5 Update any test that expects the link on a `since` or starred page. Verify: the front-end and feature test suites pass.
