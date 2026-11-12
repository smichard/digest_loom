# Tasks

## 1. Widen the sidebar

- [x] 1.1 In `resources/js/Parts/AppShell.vue` change the sidebar's `md:w-72` to `md:w-80`; verify with a real-browser look (scratch instance as in the `local-browser-testing` memory, a user with at least three sent editions and the archive public) at 1280 px that the Newsletter page's past editions wrap less and the Hide or Publish buttons no longer crowd the titles, and compare with a screenshot taken before the change
- [x] 1.2 Look at the posts view and a settings page at 1280 px and 1920 px, and at 768 px; verify nothing overflows or breaks; if 768 px is too narrow, apply the wider sidebar from `lg` only and record that in `design.md`
- [x] 1.3 If the Newsletter sidebar still looks crowded, adjust the width by one step (`md:w-72` to `md:w-96` are the steps in use), update the "20 rem" in `design.md` and the spec delta to match, and ask before changing anything beyond the width

## 2. Gates

- [x] 2.1 Run `npx vitest run` and `npm run build`; verify they pass (no PHP change, so the PHP gates are not needed)

## 3. Wrap-up

- [x] 3.1 Run `openspec validate widen-sidebar-for-newsletter --strict`, then archive with the spec sync; verify `openspec validate --specs` passes and the "Newsletter sidebar has room" scenario is in `openspec/specs/app-shell/spec.md`
