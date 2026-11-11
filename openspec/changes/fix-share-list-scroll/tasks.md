# Tasks

## 1. Reproduce and fix

- [x] 1.1 Reproduce on `/share` at a desktop width with a long list (starred posts) and record which element scrolls and why in a bead comment; verify: the document scrolls and the sidebar leaves the viewport before the fix
- [x] 1.2 Apply the fix at the root cause: either the local rule, or a shared two-column shell component used by Share, Posts, Newsletter, Settings and Admin (design.md decision 2); verify: on `/share` the sidebar stays put, only the content column scrolls, there is one vertical scrollbar and no horizontal scroll
- [x] 1.3 If a shared shell was introduced, remove the duplicated wrapper and overflow classes from the five pages; verify: `grep -rn "md:flex h-full min-h-0" resources/js/Pages` only matches where intended

## 2. Verify every page

- [ ] 2.1 Visit every route (`/`, `/starred`, flip view, `/share`, `/newsletter` and an edition, `/settings` menus, `/admin`, login) at desktop and mobile widths in the dev server and a production build; verify: sidebar fixed and content scrolling at `md`+, stacked page scroll below `md`, no clipped content, top bar unchanged
- [ ] 2.2 Check "« Back", in-page jumps and flip view focus after the scroll container change; verify: they still work
- [ ] 2.3 Add a regression check that the sidebar stays in the viewport after the content scrolls (headless Playwright check from the scratch setup, or a vitest check of the shared shell's classes if jsdom can't measure layout); verify: it fails without the fix
- [ ] 2.4 Run `npm test` and `npm run build`; verify: both pass
