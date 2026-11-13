# Design

## Context

`PostsToolbar.vue` shows the `« Back` link when `filtered()` is true. It counts `search`, `since`, `tag`, `feed`, `starred` and `page !== 1`. The component renders both the desktop sidebar toolbar and the flip drawer, so one condition covers both.

`Settings.vue` fills the shell's `#sidebar` slot with only a `« Back` link, rendered below the main navigation.

## Goals / Non-Goals

**Goals:**
- No `« Back` link when `since` or the starred view is the only reason for it.

**Non-Goals:**
- Removing the link for search, tag, feed or paging, which the request did not name.
- Any other change to the Share page's sidebar notes or generation counters.

## Decisions

Drop `props.since` and `props.starred` from `filtered()`. A reader on a tag page who adds a time filter still sees the link, because the tag keeps `filtered()` true. The alternative, removing the link everywhere, was rejected as beyond the request and it would break the flip drawer's "Back keeps the drawer open" behaviour.

Remove the whole `#sidebar` template from `Settings.vue`, since the link is its only content and the slot is optional in `AppShell`. Leaving an empty wrapper would keep stray spacing.

Remove only the `« Back` link block from the Share page's `#sidebar` template and its `backHref` computed; the notes and counters below it stay. The `shareHref` prop and the `share?from=starred` value passed by `Posts.vue` existed only so that link could return to the starred view, so they are removed too, with the matching expectation in `tests/js/appShell.test.js`. Keeping them would leave dead code that this change created.

## Risks / Trade-offs

[Reader loses a one-click way out of the starred view] → The sidebar `Posts` item and the mobile bottom bar already lead home, from Settings too.
