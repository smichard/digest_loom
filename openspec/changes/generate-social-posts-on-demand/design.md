# Design

## Context

Today `SharedPosts::add` creates one pending `ShareText` per selected network and dispatches `GenerateShareTextJob`. A missing text (network selected later) already exists: `Share.vue` shows an inline `Generate` box, and `POST /share/retry` accepts a network with no row, checks it is selected, uses one generation and dispatches the job. Settings are saved per user through `AppSettings` and `SettingsController::updateSocial`; the Settings page already has a `ui-switch` style. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- A per-user setting, default on, that skips generation on add.
- Reuse the existing missing-text path and endpoint for on-demand generation.
- Equal, non-shifting button widths below the text box.

**Non-Goals:**
- No new endpoint, migration or job.
- No change to retry of failed texts, quotas, prompts or the share URLs.
- No bulk "generate all" action.

## Decisions

- **Setting `share_generate_on_add`, true unless saved as `0`.** Stored with the other social settings via `updateSocial`, exposed as `social.generate_on_add`. Like `share_networks`, an absent field in a save request keeps the saved value. Alternative (a column on users) rejected: all social settings already live in `AppSettings`.
- **Off means no rows, not pending rows.** `SharedPosts::add` returns after creating the entry. A missing row is already the "not generated" state, so the share view, the retry endpoint and the upgrade path need no change. Alternative (a new `idle` status) rejected as a migration for no gain.
- **One button per network.** In `Share.vue` the bottom button depends on `textStatus`: `missing` → `Generate for X` calling the existing `generate()`; `pending` → disabled; otherwise `Share on X`. The inline `Generate` box in the panel is replaced by an empty disabled textarea whose placeholder points to the button. `failed` keeps the inline reason and `Retry`.
- **Disabled while busy.** A `Generate for` button uses `entry(post).busy` and the pending status, so double clicks cannot count two generations. The server also rejects generating a non-failed existing text.
- **Fixed width via one shared class.** The bottom buttons get a common width class (a fixed `rem` width that fits the longest label, `Generate for Mastodon` or `Sent in edition 12`, with centred text and `truncate` as a safety net) rather than `min-width`, so no label can widen a button. Alternative (grid with equal columns) rejected: the row wraps freely and buttons depend on the newsletter flag.

## Risks / Trade-offs

- [Fixed width truncates an unexpectedly long label] → size for the longest known label and cover it in a JS test; truncate rather than resize.
- [Users on a plan without AI see `Generate for X` fail] → the failure shows the existing reason and `Retry` in the tab, same as failures on add.
- [Turning the toggle on later does not backfill missing texts] → intended; they are generated with the button.
