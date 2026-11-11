# Proposal

## Why

The look and feel (font, colours, component details) can only be changed by editing the Tailwind utility classes in the Vue components or the mixed rules in `resources/css/app.css`. Operators and forks who want to brand or white-label the app have no single, safe place to do it. One dedicated stylesheet that loads last gives them that place without touching framework or vendor code.

## What Changes

- Add `resources/css/custom.css`, with a header comment, imported as the last `@import` in `resources/css/app.css` so its rules win.
- Define design tokens in a `@theme` block in `custom.css`: `--font-sans`, `--color-gray-50`, `--color-gray-100`, `--color-gray-900` and `--color-blue-600`, with the values from the epic (Inter, warm grays, teal accent).
- Ship Inter as a self-hosted `.woff2` in `resources/fonts/`, declared with `@font-face` and `font-display: swap`, so no third-party font request is made.
- Add component-level overrides below the `@theme` block, starting with `.rss-post h3 { letter-spacing: -0.01em; }`, without `!important`.
- Add a "Customizing the styling" section to `README.md`: load order, tokens, fonts, fixed-class overrides, and the rule to never edit Tailwind/vendor files.
- The default look changes to the epic's reference values (warm grays, teal accent). This is intended: the file ships with the reference palette.

Out of scope: runtime or per-user theme switching, an admin UI for styles, migrating components off Tailwind utilities. The existing `APP_THEME` / `APP_DARK_BACKGROUND` dark-mode mechanism is unchanged.

## Capabilities

### New Capabilities
- `ui-styling`: how the UI's fonts, colours and component details are customised through one dedicated stylesheet that loads last, with self-hosted fonts and no external requests.

### Modified Capabilities

None. `ui-theme` (light/dark selection) and `web-security` (CSP already limits fonts and styles to the site) keep their requirements.

## Impact

- `resources/css/app.css` (one added import), new `resources/css/custom.css`, new `resources/fonts/*.woff2`, `README.md`.
- Vite build output gains the font file under `public/build/assets/`; no new npm dependency, no PHP change.
- The gray scale and blue-600 are used app-wide, including the dark palette (`--app-dark-*` default to grays 700-950, and the dark page uses gray 900), so the reference `--color-gray-900` also shifts the default dark page colour. Components using blue-600 (links, buttons) turn teal.
- The Inter font license (OFL) must accompany the font file.
