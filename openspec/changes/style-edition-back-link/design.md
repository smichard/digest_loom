## Context

`NewsletterEdition.vue` renders `<Link href="newsletter" class="font-bold text-ink ">&laquo; Newsletter</Link>` in the left pane. `AppNav.vue` renders its list items as a `Link` with the classes `flex min-h-11 items-center gap-3 rounded-button px-3 py-2 font-medium text-muted hover:bg-hover hover:text-ink focus-visible:outline-2 focus-visible:outline-ring`, an icon component and the label; the current item adds an accent-soft background.

## Goals / Non-Goals

**Goals:** make the back link look like the navigation item, with the envelope at the left.

**Non-Goals:** changing the navigation, other back links (`« Back`, `« Previous`), or the page layout.

## Decisions

- **Copy the item's idle classes into the page, with the `Mail` icon**, rather than extracting a shared component. Only one more place uses them, and the project keeps such classes inline. The accent-soft "current" background is not used: the link is a control, not the current destination, and the sidebar's own `Newsletter` item already shows as current on this page.
- **Drop the `«`.** The request describes the envelope as the marker next to the label; keeping both would double the cue. Assumption to confirm if the arrow is wanted.
- Same `Link href="newsletter"`, so the behaviour (including under a proxy sub-path) is unchanged.

## Risks / Trade-offs

- Two copies of the item classes can drift apart; accepted for one extra use.
