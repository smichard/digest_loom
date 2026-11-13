# Tasks

## 1. Shared switch style

- [x] 1.1 Add the `ui-switch` class to `resources/css/app.css` (rounded track, knob left when off and right when on, token colours, focus ring, disabled state, reduced-motion). Verify with `npm run build` and the contrast test covering track and knob in light, dark and custom dark background.
- [x] 1.2 Add a JS test that fails if a settings file contains `type="checkbox"` without `ui-switch`. Verify it fails before 2.x and passes after.

## 2. Replace checkboxes

- [x] 2.1 `Settings.vue`: convert the dark background default, feed Hidden, networks, forget key, AI summary and On checkboxes, and move the auto-advance toggle onto `ui-switch`. Verify the existing settings tests pass and the saved values are unchanged.
- [x] 2.2 `McpBlock.vue` and `NewsletterSettings.vue`: convert Allow MCP access and Publish public page. Verify the MCP and newsletter tests pass.
- [x] 2.3 Check in the browser at desktop and phone width, light and dark theme: off left, on right, defaults as before, keyboard Space toggles, disabled ones dimmed. Run the full JS test suite.
