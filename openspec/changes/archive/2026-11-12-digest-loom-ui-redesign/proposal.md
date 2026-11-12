# Proposal

## Why

The application still looks and reads like a generic RSS reader: its name defaults to "RSS", its icons are the old RSS glyphs, its colours are stock Tailwind grays with a teal accent patched in, and its layout is a wide left column of mixed navigation, search, filters and feed lists beside the posts. The product is being repositioned as **Digest Loom** ("Curate what matters."), a SaaS for discovering, reading, organizing and sharing information. It needs one coherent identity and a modern, accessible interface, without changing what the application does.

## What Changes

- **Brand.** The name, tagline, logo, favicon, app icons and social image of the supplied Digest Loom Brand Asset Kit replace the RSS branding everywhere the UI shows it. The kit is used as shipped (its SVGs, not recreations), with light and dark logo variants that follow the active theme. The kit is supplied when implementation starts; its first task inspects it and reconciles it with this proposal.
- **Design system.** Semantic design tokens (surface, text, accent, border, radius, shadow, font) defined once and exposed to Tailwind, with the light and dark palettes of the kit. Components use tokens, not raw colours or gray steps, so the `dark:` duplication in 33 files shrinks to a token switch. Source Serif 4 for editorial headings, Inter for the interface, Lucide icons in place of the 28 hand-pasted inline SVGs. WCAG 2.2 AA contrast and visible keyboard focus are requirements with tests.
- **Application shell.** Desktop: a persistent sidebar (logo, navigation, tags, feeds), a top toolbar (search, time filter, view selector) and the reading area. Mobile: a compact branded header and a bottom navigation bar with touch targets of at least 44 × 44 px, not the desktop layout scaled down. The flip view keeps its full-viewport mosaic and drawer.
- **Article presentation.** Cards, grid tiles, list rows, compact rows and flip tiles are restyled on the tokens, with reserved image space so nothing shifts, and keep every existing behavior (starring, sharing, duplicate grouping and source attribution, feed colours, status and error indicators).
- **Secondary screens.** Share list and AI editing panels, settings (all menus), newsletter pages, plan and account, admin, login and the public newsletter pages (which load the same stylesheet) adopt the shell, components and tokens.
- **Existing behavior is preserved.** No route, query parameter, API, database, authentication or business-logic change. Themes (`system`, `light`, `dark`, the saved choice, `APP_THEME`) and the configurable dark background (`APP_DARK_BACKGROUND`, the saved colour) keep working, now on the new palette.
- **BREAKING (appearance):** the default dark page colour changes from `#101828` (Tailwind gray-900) to `#101B20`, and every default dark surface changes with it. Installations that set `APP_DARK_BACKGROUND` or save a dark background keep their colour and get shades derived from it as before. The `APP_NAME` default changes from `RSS` to `Digest Loom`.

Recorded assumptions (change them at review):
- Out of scope: the transactional and newsletter **emails** and the framework **error pages**, which are inline-styled for mail clients and the CSP; only their product name follows `APP_NAME`. The public newsletter pages and the login page are in scope because they load the application stylesheet.
- Lucide is added as the one new dependency, imported per icon so only the used icons are bundled. Fonts and the logo files are self-hosted, as the CSP and the `ui-styling` spec require.
- Mockup features that do not exist today (for example article summaries, collections, reading time) are not built.

Out of scope: any new feature, backend or API change, translations, and changes to the newsletter, digest or billing behavior.

## Capabilities

### New Capabilities
- `brand-identity`: the product's name, tagline, logo variants, icons and social image, and the removal of the RSS branding.
- `design-system`: tokens, palettes, typography, iconography, interaction states, contrast, focus, motion and the shared component set.
- `app-shell`: the desktop sidebar and toolbar, the mobile header and bottom navigation, the flip view's drawer, landmarks and keyboard navigation.
- `article-presentation`: how posts look in the five layouts and their states, without changing what they do.

### Modified Capabilities
- `ui-theme`: the default dark colours become the Digest Loom dark palette, and configured dark backgrounds apply to every screen.
- `ui-styling`: the design tokens and the self-hosted fonts requirements follow the new token set and fonts.
- `post-browsing`: the time filter lives in the toolbar, the mobile filter control and the flip drawer.
- `post-view-format`: the view selector lives in the toolbar.
- `starred-posts`: the starred and share list links live in the navigation.
- `app-settings`: the settings link lives in the navigation.
- `authentication`: the navigation shows no account details.

## Impact

- Frontend: `resources/css/app.css`, a new token stylesheet, `custom.css`, `resources/js/app.js`, `resources/views/app.blade.php`; `TwoColumnPage.vue` is replaced by an application shell; all ten pages in `resources/js/Pages` and most of the 40 parts in `resources/js/Parts`; `package.json` (Lucide).
- Assets: logo, icon and font files under `resources/` and `public/`; the old `public/icons/rss-*.png` go.
- Config: `config/app.php` and `.env.example` default `APP_NAME`.
- Tests: the source-reading shell tests are rewritten, new component, token-contrast and no-hardcoded-colour tests are added, and a scratch browser run covers desktop and mobile in both themes.
- Docs: the README branding, styling guide and screenshots.
- Concurrent changes touching the same files (`Post.vue`, `SortableItems.vue`, `Settings.vue`, `Newsletter.vue`): land or rebase them first, see design.md.
