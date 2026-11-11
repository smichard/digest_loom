# Tasks

## 1. Order endpoint

- [x] 1.1 Add `NewsletterEdition::arrange(array $urls)` (order by the given URLs, append the unnamed in their current order, ignore unknown URLs, renumber `position` 1..n in a transaction) and `PUT /newsletter/items/order` in `NewsletterController` (`throttle:write`, current edition of the signed-in user, validation of the list), using the same availability and plan middleware as the other item routes; verify: feature tests for reordering, persistence across a reload, a post added afterwards appended last, an unknown URL ignored, an unnamed item kept at the end, removal leaving the order intact, a sent edition rejected, another user's URLs changing nothing, unauthenticated refused
- [x] 1.2 Check the order in all outputs; verify: a test that an arranged edition lists the same order in the preview, in the stored HTML and text documents of the send, on "View Online" and on the public edition page, that a sent edition keeps its order after the next edition is arranged, and that an edition never rearranged renders exactly as before (existing newsletter tests pass unchanged)

## 2. Sortable list

- [x] 2.1 Time-boxed check of `@dnd-kit/vue` in the editor: handle-only drag, touch press-and-hold, auto-scroll, Escape cancel, keyboard sensor, Vite 8 and Vue 3.5; verify: a short written result in `design.md` (library chosen, or SortableJS with the reason); install the chosen library
- [x] 2.2 Build `SortableItems.vue` with the drag handle, lifted look, drop placeholder, optimistic reorder and `reorder` event, keyed by URL, and use it for the link section in `Newsletter.vue` without changing the `Remove` button or entry content; verify: in the dev server drag with the mouse reorders at once, text selection and `Remove` still work, Escape cancels, and a vitest component test covers the reorder event and cancel
- [x] 2.3 Add touch support (press-and-hold on the handle only, edge auto-scroll, `touch-action` so page scrolling is unaffected); verify: on a phone-sized touch emulation (and a real phone if available) a held handle drags, a short touch does nothing, dragging near the edge scrolls

## 3. Accessibility

- [x] 3.1 Add "Move up" and "Move down" buttons per post (ends disabled) calling the same move as a drop, the keyboard mode on the handle (Space or Enter grab and drop, arrows move, Escape cancels) and the `aria-live` region with "'<title>' moved to position n of total" for moves, drops and cancels; verify: component tests for the keys, the disabled ends and the announcement texts, and a keyboard-only pass in the dev server without a mouse
- [ ] 3.2 Run a screen reader pass on the reorder flow (VoiceOver on macOS) and fix what it misses; verify: handle name, grab, move and drop are announced and the result is noted in a bead comment

## 4. Saving, undo and robustness

- [x] 4.1 Add the debounced (500 ms) save of the final order with one request in flight, the "Order saved" note, the revert to the last saved order with an error message on failure, and "Undo" for the last change (about eight seconds or until the next change); verify: vitest tests with fake timers for three quick moves sending one request, a failing save reverting and showing the error, undo restoring and saving, a move during a pending save joining the next one
- [x] 4.2 Check a 100-post edition; verify: a component test with a render counter shows that a move re-renders only the moved row and those between, and in the dev server dragging in a 100-post edition has no visible jank

## 5. Docs and verification

- [ ] 5.1 Update the README newsletter chapter (arranging posts by drag, buttons and keyboard, auto-save and undo, last write wins); verify: the text matches the specs and names the keys
- [ ] 5.2 Run `php artisan test` (only the known local-env failures), `./vendor/bin/phpstan analyse --memory-limit=1G`, `npm test`, `npm run build`; verify: all clean
- [ ] 5.3 Check in a browser against the local container on desktop (mouse and keyboard) and a touch device or emulation, in the dev server and a production build: arrange, reload, preview, send, "View Online", public page; verify: the order matches everywhere and nothing else in the editor changed

## Workflow follow-up

- Follow-ups from the story: ordering for email digests, a reusable default order per template, sections or headings between posts.
