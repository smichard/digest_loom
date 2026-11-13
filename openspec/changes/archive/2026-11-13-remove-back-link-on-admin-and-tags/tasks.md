# Tasks

## 1. Hide the links

- [x] 1.1 Remove the `#sidebar` template with the `« Settings` link from `resources/js/Pages/Admin.vue`. Verify: `/admin` shows no `« Settings` below the left menu, on desktop and phone width, and the page layout is otherwise unchanged.
- [x] 1.2 In `resources/js/Parts/PostsToolbar.vue`, remove `props.tag` and `props.search` from `filtered()`. Verify: in the browser, `/t/<tag>` and a search result show no `« Back` in sidebar or flip drawer, while a feed page and `?page=2` still do.
- [x] 1.3 Update `tests/js/postsToolbar.test.js` so the tag and search cases expect no link and the other cases still expect it. Verify: the front-end test suite passes.
