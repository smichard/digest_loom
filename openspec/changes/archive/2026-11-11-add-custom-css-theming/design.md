# Design

## Context

Tailwind v4 is loaded through `@import 'tailwindcss'` at the top of `resources/css/app.css`, compiled by `@tailwindcss/vite`. `app.css` already holds a `@theme inline` block for the dark palette, `@layer base` rules, and unlayered rules (`#app`, `.rss-post:hover img`, the `#nprogress` copy). Components use utilities such as `text-gray-600`, `hover:bg-gray-100`, `text-blue-600`; the dark palette defaults to `var(--color-gray-900/800/700/600/950)`. The post title is an `h3` inside `.rss-post` (`resources/js/Parts/Post.vue`). CSP (`web-security`) allows fonts only from `'self'`. There is no existing font handling and no `resources/fonts/`. Vite is only entered through `resources/css/app.css`, `app.js` and `billing.js`.

## Goals / Non-Goals

**Goals:**
- One file for branding, loaded last, with no edits to vendor code.
- Fonts served from the app origin and compatible with the current CSP.

**Non-Goals:**
- Runtime switching, admin UI, converting utilities to semantic classes.
- Changing `APP_THEME` / `APP_DARK_BACKGROUND` behaviour.

## Decisions

1. **Single `@import './custom.css'` as the last line of `app.css`.** Tailwind's Vite plugin inlines CSS imports. The epic requires it be the last import; the plain rules in `app.css` come after the imports textually, so custom rules are placed after them in the final cascade only if the import is physically last in the file. Put the import at the very end of `app.css`, after the `#nprogress` rules. Note: CSS requires `@import` before other rules, but Tailwind's compiler (Lightning CSS) hoists/inlines imports, so this works; verify in the build output that custom rules come last. If it does not, fall back to `@import` at the top inside `@layer`-free ordering and move the app.css plain rules into custom-adjacent position. Alternative considered: `@layer` ordering. Rejected as more machinery than needed.
2. **`@theme` (not `@theme inline`) for tokens.** Overriding `--color-gray-50` etc. in a normal `@theme` block makes Tailwind emit the new values in `:root`, and utilities reference `var(--color-gray-50)`, so every use updates, including `app.css`'s `var(--color-gray-900)` dark defaults. Alternative: redefine the tokens in plain `:root`. Rejected: the epic specifies `@theme`.
3. **Font: Inter variable `.woff2`, latin subset, committed in `resources/fonts/`.** A single variable file covers weights 400-700 used by the UI. Referenced from `@font-face` with a relative `url()`, so Vite hashes and emits it under `public/build/assets/`. Set `build.assetsInlineLimit` only if needed: files under 4 KB would be inlined as `data:` URIs, which the CSP `font-src 'self'` blocks, but a real Inter subset is far above that. Alternative: the `@fontsource` npm package. Rejected to avoid a dependency and keep the file visible in the repo. The OFL license text is stored next to the font.
4. **Overrides after the `@theme` block, plain selectors.** Rules like `.rss-post h3` are unlayered, so they beat Tailwind's `@layer utilities` rules without `!important`. If a Tailwind utility on the element (for example `tracking-*`) is ever unlayered-competing, the override still wins because layered rules lose to unlayered ones.
5. **Docs in `README.md`**, under a new "Customizing the styling" heading, since there is no `docs/` directory.

## Risks / Trade-offs

- [Reference gray values shift the dark theme too, because `--app-dark-page` defaults to gray 900] → Accepted; check dark and system themes visually and mention it in the guide. `APP_DARK_BACKGROUND` still overrides it.
- [Import ordering not preserved by the build] → Verify in the built CSS that the `custom.css` rules appear after Tailwind's utilities and the `app.css` rules; adjust per Decision 1 if not.
- [Teal accent lowers contrast or clashes with hard-coded colours such as the `#29d` progress bar] → Smoke-test main views; the progress bar colour is left as is.
- [Font adds payload (~50-100 KB)] → Latin subset, `swap`, served with the existing static caching.
- [Fork users pulling updates conflict in `custom.css`] → Intended single place for their changes; documented.

## Migration Plan

No data or config migration. Deploy as a normal frontend build. Rollback: revert the commit. The operator-visible change is the new default palette and font.
