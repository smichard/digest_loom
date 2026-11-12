# Tasks

## 1. Floating dropdown

- [ ] 1.1 In `resources/js/digest.js` add a small pure helper that places the panel from the button's rect and the viewport (left edge, below the button, flipped above when there is less room than the panel needs, with a height cap) and test it in `tests/js/digest.test.js`; verify: `npm test` passes
- [ ] 1.2 In `resources/js/Parts/TagSelect.vue` render the checkbox list as a panel teleported to `body` with `position: fixed` from that placement, styled for light and dark themes with a shadow and a `z-index` above the table; keep the checkboxes, the `aria-expanded`/`aria-controls` button, the chips and the "No tags yet" state; verify: `npm run build` passes
- [ ] 1.3 Make `closeOutside` treat the teleported panel as inside, close the panel on scroll and resize, and keep `Escape` closing it with focus back on the button; verify: manual check in 2.1

## 2. Check

- [ ] 2.1 In the dev server open Settings → Digest with two or more digests and several tags; verify: opening the dropdown moves no row, several tags can be ticked while it stays open, a click outside and `Escape` close it, the last row's dropdown flips or scrolls instead of being clipped, and it looks right in dark mode and at phone width
- [ ] 2.2 Run `npm test` and `php artisan test`; verify: JS tests pass and only the two known local-env PHP failures remain
