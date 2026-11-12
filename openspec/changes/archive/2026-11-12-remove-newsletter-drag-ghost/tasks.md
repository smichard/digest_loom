# Tasks

## 1. Reproduce, then remove the leftover copy

- [ ] 1.1 Write the scratch browser check (scratch database with `DB_*` exported in the same command as every artisan call, local login, a current edition with three posts, page scrolled; drag the third post's handle above the first, sample every 80 ms for 500 ms after the drop); run it before any code change; verify it shows the extra copy of the post with its buttons outside the list
- [ ] 1.2 Give `DragDropProvider` in `SortableItems.vue` the library's default plugins with the feedback plugin configured with `dropAnimation: null`; verify with the same run that no frame shows a copy, exactly one element exists for the post and none is in the top layer after the drop
- [ ] 1.3 If the copy is still there, identify the element with the same frame sampling and fix that instead, recording what it was in the design before continuing

## 2. Check that the rest is unchanged

- [ ] 2.1 Extend the browser run: a keyboard move (Space, arrow, Space), Escape during a drag, the Move up and Move down buttons, and "Order saved" and "Undo" after a drop; verify each behaves as before and shows no extra copy, and that a reload keeps the saved order
- [ ] 2.2 Run `npx vitest run`, `npm run build`, `php artisan test` (only the two known local `.env` failures expected) and `vendor/bin/phpstan analyse --memory-limit=1G`; verify they pass

## 3. Wrap-up

- [ ] 3.1 Run `openspec validate remove-newsletter-drag-ghost --strict`, then archive with the spec sync; verify `openspec validate --specs` passes and the new "Nothing is left behind" scenario is in `openspec/specs/newsletter/spec.md`
