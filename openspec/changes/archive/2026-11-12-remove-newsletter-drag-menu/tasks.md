# Tasks

## 1. Reproduce, then remove the menu

- [x] 1.1 Write the scratch browser check (follow the `local-browser-testing` memory: scratch database with `DB_*` exported in the same command as every artisan call, local login, a current edition with three posts; start dragging the third post's handle, sample every 80 ms for 500 ms and then at rest mid-drag, with the page scrolled and not scrolled); run it before any code change; verify it shows the copy at the top-left of the viewport as in `openspec_screenshot/newsletter.png` and record in `design.md` which element it is (tag, classes, position, size, top layer or not), whether it follows the pointer, and why it is misplaced (try the app shell's scroll container and the `isDragging` classes)
- [x] 1.2 Fix the cause in the narrowest place (`SortableItems.vue` or `SortableItem.vue`, as the observation shows), without hiding the element with CSS; verify with the same run that, during the drag, no menu or copy of the post's buttons is drawn outside the list, the lifted post is still raised and follows the pointer, and the placeholder is in the list
- [x] 1.3 If the menu is still there, or turns out not to be part of the drag (for example a page header), stop, record what it is in the design and ask before continuing

## 2. Check that the rest is unchanged

- [x] 2.1 Extend the browser run: a drop (no copy after it, as in rss-9qo), a keyboard move (Space, arrow, Space), Escape during a drag, the Move up and Move down buttons, and "Order saved" and "Undo" after a drop; verify each behaves as before and shows no menu or extra copy, and that a reload keeps the saved order
- [x] 2.2 Run `npx vitest run`, `npm run build`, `php artisan test` (only the two known local `.env` failures expected) and `vendor/bin/phpstan analyse --memory-limit=1G`; verify they pass

## 3. Wrap-up

- [x] 3.1 Run `openspec validate remove-newsletter-drag-menu --strict`, then archive with the spec sync; verify `openspec validate --specs` passes and the new "No menu while dragging" scenario is in `openspec/specs/newsletter/spec.md`
