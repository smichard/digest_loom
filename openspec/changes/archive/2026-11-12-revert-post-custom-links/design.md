# Design

## Context

Commit `a5c00bd` added the whole feature in one go: 36 files outside `openspec/`, of which 14 are new (model, service, controller, three Vue parts, a client store, migration, six test files) and the rest are small hunks in shared files. The archive move and the main-spec sync followed in `d81f0a7`. Since then only two of those files changed: `README.md` (later work on the public page and post ordering) and `routes/web.php` (the post-ordering routes of `5057f26`). Production runs the feature and its table since the deploy of `cd01056`; the table was created by migration `2026_11_19_000000`. See proposal.md for motivation and scope.

## Goals / Non-Goals

**Goals:**
- After the change, the code, tests, docs, specs and database schema read as if the feature had never been added, while later work stays intact.
- The revert can be deployed to production without an error window.

**Non-Goals:**
- Keeping parts of the implementation for reuse. The later attempt starts from new specs; `a5c00bd` and the archived change stay in history as reference.
- Changing anything the epic did not introduce.

## Decisions

**Revert with `git revert --no-commit a5c00bd`, then resolve by hand.** The code files have no later commits, so they revert cleanly. Expected conflicts: `README.md` and `routes/web.php` (later edits next to the removed lines; keep the later work), and the epic's `tasks.md` edit under `openspec/changes/add-post-custom-links/`, which has since moved to the archive (keep the archive as it is, do not recreate the old folder). Alternative: delete files by hand from the list. Rejected: more error-prone than a computed revert, and it would miss the small hunks in shared files.

**Do not touch `resources/js/Parts/Link.js`.** It is the app's Inertia link wrapper and its component is named `CustomLink`, so a search for the feature's name finds it. It is not part of the epic.

**Drop the table with a new migration; delete the create migration.** The create migration has already run in production and locally, so it cannot simply be removed from the history those databases know. A new migration `2026_11_20_000000_drop_custom_links_table` runs `Schema::dropIfExists('custom_links')` and its `down()` recreates the table empty with the original columns and index. The create migration is deleted, so a fresh install runs the drop as a no-op and never has the table. The leftover row for the deleted migration in an existing `migrations` table is harmless to Laravel. Alternative: keep both migrations. Rejected by the owner's choice: the table has no use until the new specs exist, and keeping it would leave every installation with an unused table. Alternative: leave the table and only remove code. Offered and not chosen.

**Specs are restored by REMOVED deltas, not by editing main specs.** At archive time the sync removes the seven `custom-links` requirements and, since `.openspec.yaml` declares `retire_capabilities: true`, deletes `openspec/specs/custom-links/spec.md`, and removes the one requirement each in `share-list`, `email-digest`, `newsletter` and `data-export`. The archived `add-post-custom-links` stays as the record of what was built and why it was removed.

**Deploy order for this release is the reverse of the usual one.** The running production code reads `custom_links` on post pages, the share list, digests and newsletters. Dropping the table while that code is live would break those pages until the new revision serves. So: deploy the worker and web with the new image first (the new code does not need the table), then run the migrate job that drops it. This is the exact opposite of the usual "migrate, then deploy" in the deployment runbook; the runbook should say so for this release. Take a Cloud SQL backup first as always: the drop is irreversible for saved links.

**No new UI, so no browser check.** The change removes an icon, a form and a link group; the post, share list and mail views are covered by their existing tests, which lose their custom-link cases and must still pass.

## Risks / Trade-offs

- [Saved custom links are lost] → Accepted by the owner; a backup is taken before the drop, and the feature was only in production since 2026-11-11.
- [Deploying in the usual order breaks pages] → The tasks and the runbook note state the reverse order for this release.
- [Sent editions and digests already mailed carry a "Links:" list] → Editions store their rendered HTML, so sent editions and their public pages keep showing it; mailed digests cannot be changed. Nothing re-renders them, so this is expected.
- [A revert conflict resolved wrongly removes later work] → The only shared files with later edits are `README.md` and `routes/web.php`; after resolving, check that the post-ordering routes and the public-page README text are still there.
