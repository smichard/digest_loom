# Design

## Context

`PostsToolbar.vue` shows the `« Back` link when `filtered()` is true, which today counts `search`, `tag`, `feed` and `page !== 1`. The component renders both the sidebar toolbar and the flip drawer, so one condition covers both.

`Admin.vue` fills the shell's `#sidebar` slot with only a `« Settings` link.

## Goals / Non-Goals

**Goals:**
- No `« Settings` link in the Admin console.
- No `« Back` link on a tag page or a search result.

**Non-Goals:**
- Removing the link for feed pages or paging, which the request did not name.
- Changing the tag's own filtering, the `#tag` heading or the flip view's tag label.

## Decisions

Drop `props.tag` and `props.search` from `filtered()`, leaving `props.feed` and `page !== 1`. A reader on a feed page who searches still sees the link, because the feed keeps `filtered()` true. Removing the link everywhere was rejected as beyond the request.

Remove the whole `#sidebar` template from `Admin.vue`, since the link is its only content and the slot is optional in `AppShell`, as in `Settings.vue`. Leaving an empty wrapper would keep stray spacing.

## Risks / Trade-offs

[Reader loses a one-click way out of a tag page, a search result or the console] → The sidebar `Posts` and `Settings` items and the mobile bottom bar already lead there. In flip view the drawer's tag list stays, so another filter is one tap away.
