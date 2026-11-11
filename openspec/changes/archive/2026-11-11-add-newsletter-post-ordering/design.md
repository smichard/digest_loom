# Design

## Context

`newsletter_items` has an integer `position` (default 0, indexed with `edition_id`); `NewsletterController::storeItem` appends with `max(position) + 1`, `NewsletterEdition::items()` orders by `position`, then `id`, and `NewsletterRenderer::snapshot()` reads `$edition->items()` for the preview and the send. Sending stores the rendered documents and the snapshot, which "View Online" and the public edition page return, so they cannot differ from the order at send time. Items are identified by their URL (unique per user). The editor is `Newsletter.vue`: a plain `<ul>` of `edition.items` keyed by URL with a `Remove` button, saved through `requestJson`. The frontend is Vue 3 with Vite; there is no drag library.

## Goals / Non-Goals

**Goals:** drag, touch and keyboard reordering of the current edition's posts, saved automatically, identical in every output, with accessible announcements and no migration.

**Non-Goals:** digest ordering, reusable template order, sections, conflict resolution beyond last write wins.

## Decisions

1. **Reuse `position`; no schema change.** The stored order already drives every output, so parity needs no renderer change. Alternative: a separate order column or fractional keys. Rejected: positions are renumbered in one pass anyway and an edition is small, so a new column adds risk and a migration for no gain.
2. **One endpoint that takes the whole order.** `PUT /newsletter/items/order` with `urls` (ordered list of post URLs, at most the number of items plus a margin), `throttle:write`, current edition of the signed-in user only. The server loads the edition's items, orders them by the given URLs, appends items the list does not name at the end in their current order, ignores URLs that are not in the edition, and renumbers `position` 1..n in one transaction. This deviates from the notes' "send only the moved item" on purpose: with a debounce, several quick moves collapse into one request carrying the final order, the call is idempotent, and it resolves "added or removed in the meantime" and last write wins without extra rules. The payload is a list of URLs for a few dozen to a few hundred posts, one small request. Alternative: a move command (`url`, `to`). Rejected: ordering of queued moves, and a stale index after a concurrent change.
3. **Only draft editions.** The controller uses the same "current edition" lookup as `storeItem`/`destroyItem`, so a sent edition, another user's edition or no session is refused like those routes already do. A sent edition's snapshot is frozen at send time, so its order cannot change.
4. **Library: `@dnd-kit/vue` first, `sortablejs` as fallback.** dnd-kit's Vue package (0.5.x) has pointer, touch and keyboard sensors, drag overlays and announcements, and cancels on Escape. It is pre-1.0, so the first task is a time-boxed check in the real page: handle-only drag, touch press-and-hold, auto-scroll, Escape, keyboard, Vite 8 and Vue 3.5. If it fails any of these, use SortableJS (handle, touch delay, auto-scroll) and add the keyboard layer and Escape handling ourselves; both choices sit behind one `SortableItems.vue` component with the same props and events (`items`, `@reorder`), so nothing else changes.

    **Check result:** `@dnd-kit/vue` 0.5.3 (`sortable` entry) is used. In the editor it met the list: the pointer sensor drags from the handle only, cancels on Escape, and starts nothing on a short touch but drags after the built-in 250 ms press-and-hold; the default plugin set brings the auto-scroller and a keyboard sensor, and it builds with Vite 8 and Vue 3.5. Two things are handled by us: the library moves DOM nodes itself, so the list is re-keyed after every drag to rebuild it from the model (its nodes otherwise outlive a Vue re-render), and its drop animation keeps a clone in the list for a moment, so the list is measured only after the animation ends. Because the library owns the DOM moves, the keyboard and button layers stay in our code, as planned in decision 5.
5. **Buttons, keyboard and announcements are ours either way.** "Move up/down" buttons call the same `moveItem(from, to)` as a drop. The handle's keyboard mode (grab, arrows, drop, Escape) is a small state machine in the component if the library's keyboard sensor does not give the exact keys. A visually hidden `aria-live="polite"` region receives "'<title>' moved to position n of total" for every move, drop and cancel.
6. **Optimistic list, debounced save, one in flight.** The component reorders its local array at once (only the affected rows change position, rows are keyed by URL, so Vue does not re-render the others). Each change schedules a save 500 ms later (resetting while changes keep coming); a save in flight is not overlapped, a newer order waits for it. On success the "Order saved" note shows for a moment and the saved order is remembered; on failure the list returns to the last saved order and an error message shows. A move during a pending save is just part of the next save.
7. **Undo.** The component keeps the order before the last change; "Undo" shows next to "Order saved" for about eight seconds or until the next change, restores that order locally and saves it through the same path. One level only, as specified.
8. **Large editions.** Keys by URL, no per-row watchers or computed copies of the whole list, the placeholder and overlay do not touch other rows. Checked with a 100-post edition and a render counter in a component test.
9. **Documented concurrency.** Last write wins: the order of the later save is stored, with the tolerant handling of added and removed posts from decision 2. No version counters.

## Risks / Trade-offs

- [`@dnd-kit/vue` is 0.x and may change or miss touch behavior] → Time-boxed check first and a SortableJS fallback behind one component.
- [Full-order saves can overwrite another session's arrangement] → Specified last write wins; the other session sees the result on reload.
- [A long list sends a long URL list] → URLs are short next to the rest of the page; still one request after the pause.
- [Drag and scroll conflict on touch] → Press-and-hold on the handle only, and a touch-action rule on the handle so the page scroll still works elsewhere.
- [Screen readers differ] → The live region and button alternatives are the guaranteed path; a keyboard-only and a screen-reader pass are tasks, not assumptions.

## Migration Plan

No migration. Deploy the new route and frontend with the usual release; existing editions keep their positions. Rollback: redeploy the previous image.
