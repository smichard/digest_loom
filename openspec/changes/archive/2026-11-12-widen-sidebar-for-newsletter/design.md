# Design

## Context

`AppShell.vue` renders the desktop sidebar as an `<aside>` with `md:w-72` (18 rem) and `px-6`, so its content is 15 rem wide. The Newsletter page fills the shell's `sidebar` slot with its own blocks inside a `md:max-w-xs` (20 rem) wrapper, which has no effect while the sidebar's content is narrower than that. The past editions are rows of a flex layout: the title and date on the left, the Hide or Publish button on the right (`ui-button`, about 5 rem wide with its gap), leaving roughly 9.5 rem for the text, which is why the titles wrap.

## Goals / Non-Goals

**Goals:**
- The past editions' titles wrap less and the Newsletter sidebar looks less crowded.

**Non-Goals:**
- Changing the sidebar's content or structure, making it resizable, or touching the mobile shell.

## Decisions

**Widen the shared sidebar from `md:w-72` to `md:w-80`.** One class in `AppShell.vue`. Gives 2 rem (about 32 px) more, so the text next to the button grows from about 9.5 rem to 11.5 rem. Alternative: widen only on the Newsletter page, through a prop or a slot class. Rejected: the sidebar would change width when moving between pages, and it adds a prop for one screen. Alternative: reduce the clutter by removing padding or content. Rejected: the request is to extend the menu, and a layout change is a bigger decision than a width.

**The `md:max-w-xs` wrapper on the Newsletter page stays.** At 20 rem sidebar width the content is 17 rem, still below its 20 rem cap, so it still has no effect. Removing it would be a change nobody asked for.

## Risks / Trade-offs

- [Other pages lose 2 rem of reading area] → Accepted: the reading area flexes; the check looks at the posts view and one settings page at a laptop width (1280 px) and a wide one to see that nothing breaks.
- [The sidebar still looks crowded after 2 rem] → The first task looks at the page and may adjust the width by one step before the change is closed; a bigger redesign of the Newsletter sidebar would be a separate change.
- [Between 768 px and about 1024 px the reading area gets narrow] → The check at 768 px shows no overflow: the posts toolbar wraps by whole controls and the settings text wraps cleanly. The width therefore stays on `md`; the reading area is narrower but usable, and `md:w-72 lg:w-80` was not needed.
