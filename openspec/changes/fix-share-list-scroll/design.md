# Design

## Context

Every two-column page starts with `<div class="md:flex h-full min-h-0">`, a sidebar `md:overflow-auto` and a content column `md:overflow-auto md:h-full` (Posts line 2/11/106, Newsletter, Settings, Admin, Share). `html` and `body` are `h-full`, `#app` is `@apply h-full`. At `md` and up the intended behaviour is that the shell fills the viewport and each column scrolls itself. The Share page uses the same classes but is reported to scroll as a whole, so the difference is something Share-specific (content that makes a flex child grow past the viewport, a missing `min-h-0`/`min-w-0` on an inner element, or the grid of posts) or a state of the parent chain on that route. Not yet reproduced.

## Decisions

1. **Reproduce first, then fix at the shell.** Open `/share` with enough starred posts in a desktop viewport, inspect which element overflows (document vs. column) and record the cause in the task. The fix goes to the root cause, not to a Share-only patch.
2. **One shared shell if the cause is structural.** Extract the repeated wrapper and column classes into one component with a named slot for the sidebar and one for the content, and use it in the five pages; a page then cannot forget the overflow rules. If the cause is local (for example a missing `min-h-0` on the content), fix that and skip the extraction (smaller diff). Decision is made after step 1; the tasks cover both.
3. **Desktop only.** At `md` and up, one scrollbar on the content column, none on the page shell. Below `md` the stacked layout scrolls the page, which is today's behaviour and what the story's "menu collapses/overlays as designed" means here (this app has no collapsing menu; recorded as an assumption).
4. **Regression test.** A Playwright check is not part of the repo's test setup (vitest + jsdom only, which has no layout). Add a vitest check of the shell's classes if a shared component is introduced; the real scroll check is a manual/Playwright step in the tasks, per the project's scratch browser setup.

## Risks / Trade-offs

- [Anchor/focus scrolling changes when the scroll container moves from document to column] → Check "Back" links, in-page jumps and flip view keyboard focus after the change.
- [Extracting a shell touches five pages for a one-page bug] → Only do it if the reproduction shows a structural cause; otherwise keep the fix local.
