# Proposal

## Why

On the Newsletter page the left sidebar looks cluttered. Besides the navigation it holds the "« Share List" link, the Newsletter help text, "View Newsletter Online" and the list of past editions, each with its own Hide or Publish button. The sidebar is 18 rem wide with 1.5 rem padding on both sides, so the content is 15 rem wide. The past editions' titles and dates are squeezed next to the buttons and wrap onto two or three lines ("#3 This week in AI" / "#3"), as seen in the screenshot of the Newsletter page. A somewhat wider sidebar gives these rows room.

## What Changes

- **A slightly wider desktop sidebar.** The sidebar grows from 18 rem to 20 rem (+2 rem, about 11 %), so the past editions' titles wrap less and the buttons no longer crowd them.
- **Nothing else changes.** No new content, no change to the sidebar's layout, the navigation, the mobile shell or the Newsletter page itself.

Recorded assumptions (not asked, to keep the change small):
- "Left ribbon menu" is the persistent desktop sidebar of the app shell.
- The width is changed for the whole shell, not only for the Newsletter page, so the sidebar does not change width when moving between screens. The other pages (posts, share list, settings) get 2 rem more sidebar and 2 rem less reading area.
- 20 rem is the "slightly" wider width; the first task checks it in a browser and may adjust it by a step (for example 19 or 21 rem) if the past editions still look crowded.

Out of scope: reorganising what the Newsletter sidebar contains, a user-resizable sidebar, and phone width.

## Capabilities

### New Capabilities
<!-- None -->

### Modified Capabilities
- `app-shell`: the desktop sidebar is 20 rem wide.

## Impact

- Frontend: `resources/js/Parts/AppShell.vue` (the sidebar's width class). No backend, data, mail or documentation change.
- Tests: no test refers to the width; the check is a real-browser look at the Newsletter page and one other page.
