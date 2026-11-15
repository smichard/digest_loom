# Design

## Context

`Settings.vue` renders the left pane from one `MENU` array, and each entry carries its section id, label and URL. The array order is the display order, and the page title is looked up from the same array. The order is also written into specs as relative placements (`below Feeds`, `directly below Social Media`, `after Newsletter`). See proposal.md for the motivation.

## Goals / Non-Goals

**Goals:**
- One place (the `MENU` array) defines order and labels.
- The specs describe the order once instead of as a chain of relative placements.

**Non-Goals:**
- No change to section ids, URLs, the default section of `/settings`, or what any menu contains.
- The `Admin` entry stays last: it is the admin console, not a settings menu.

## Decisions

- **Reorder the array and change one label.** This is enough, because the pane and the title both read it. Alternative: sort by an `order` field. Rejected: a second source of truth for a ten-item list.
- **`/settings` keeps opening `General`**, although `Feeds` is now first. Changing the landing menu would alter bookmarks and the reload behaviour that the specs describe, and was not asked for. Alternative: redirect to `settings/feeds`. Easy to add later if wanted.
- **Keep the section id `social` and the URL `/settings/social`.** Only the visible name changes, so old links keep working.
- **State the order in one requirement** (`Menus are listed in a fixed order`) and make the others independent of neighbours. The `Social Media menu below Feeds` and `AI menu below Social Media` requirements are renamed to `Social Networks menu` and `AI menu`, keeping their other content.
- **Rename the label everywhere users read it**, including the error message and the MCP tool description, so no text points to a menu that no longer exists. Specs outside `app-settings` (`share-targets`, `ai-provider`) get their `Social Media menu` wording updated by MODIFIED deltas only where listed in the tasks; the apply step finds them with a search.

## Risks / Trade-offs

- [Muscle memory: users look for `General` first] → accepted, requested explicitly.
- [Both open changes touch the Favorites requirement] → this change's delta is written on top of `decouple-favorites-page-and-feed` and must be archived after it; if the order flips, redo the delta from the then-current main spec.
- [A missed `Social Media` text] → a repo-wide search for `Social Media` is a task check and must return only the unchanged archive and brand-neutral uses.
