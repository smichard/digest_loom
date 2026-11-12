# Design

## Context

Observed in the code today:

- **Shell.** `TwoColumnPage.vue` is the only layout: a left column (`md:w-1/3 xl:w-1/4`) and a content column, used by Posts, Share, Newsletter, Settings and Admin. On the posts views the left column holds search, the time filter, `Starred - N`, `Share List - N`, `Newsletter`, `Settings`, tags and feeds; the view selector sits at the top right of the content. On a phone the left column collapses behind a "Toggle filters & options" button. The flip view hides both columns and teleports the sidebar into its own drawer (`#flip-drawer-body`).
- **Theme.** `app.blade.php` writes `data-theme` (`system`, `light`, `dark`) and, for a configured dark background, `data-dark-bg` and `--app-dark-bg` on `<html>` in the first response. `app.css` defines a `dark:` variant on that attribute and `dark-page/surface/raised/line/deep` colours that default to Tailwind grays or are derived from the configured colour with `color-mix`.
- **Tokens.** `custom.css` (imported last) overrides only `--font-sans` (Inter, self-hosted), gray 50/100/900 and blue 600. Components use raw palette utilities: about 230 uses of `gray-300`, 160 each of `gray-400` and `gray-600`, 145 of `gray-500`, and hundreds of `dark:` pairs across 33 files.
- **Icons.** 28 inline Bootstrap-style SVGs in 13 files; no icon library.
- **Constraints.** CSP `script-src 'self'; style-src 'self'; font-src 'self'` (inline style attributes allowed), so fonts and the logo are self-hosted and no third-party CSS or font service can be used. Inertia 3 with Vue 3, Tailwind v4 via the Vite plugin. The public newsletter pages and the login page load the same `app.css`.
- **Tests.** Frontend tests are vitest; several (`twoColumnPage.test.js`) assert on the shell's source text, and the drag, flip, listing and shared-state logic is tested through the components. There is no browser test setup in the repo.
- **Assets.** The brand asset kit is not in the repository or on the development machine yet; it is supplied when implementation starts.

See proposal.md for scope and the recorded assumptions.

## Goals / Non-Goals

**Goals:**
- One token layer that every screen uses, so a theme, a palette change or an operator override is a token edit.
- A shell that is right for each device, not one layout stretched.
- Behavior, routes, requests and stored data unchanged.
- Verifiable acceptance: contrast and no-hardcoded-colour checks as unit tests, and a repeatable browser run over screens, themes and widths.

**Non-Goals:**
- New features suggested by mockups, backend or API changes, translations, redesign of emails and the framework error pages.
- A component library dependency or a rewrite of the pages' logic.

## Decisions

**Semantic tokens on CSS variables, mapped into Tailwind with `@theme inline`.** A token stylesheet (taken from the kit's `digest-loom-tokens.css`, adapted only where Tailwind needs it) defines `--dl-*` variables for the light palette on `:root`, redefines them for dark under `:root[data-theme=dark]` and, for `system`, inside `@media (prefers-color-scheme: dark)` on `:root[data-theme=system]`. `@theme inline` exposes them as utilities (`bg-page`, `bg-surface`, `text-ink`, `text-muted`, `border-line`, `bg-accent-soft`, `ring-accent`, …). Components stop writing `dark:` pairs: the variable flips, the utility stays. Alternative: keep Tailwind's `dark:` variant and add colours to it. Rejected: it keeps every pair duplicated and makes the "no scattered colours" rule unenforceable. The existing `dark:` custom variant stays for the few cases a component really needs a different structure in dark.

**The configured dark background keeps its mechanism.** `data-dark-bg` and `--app-dark-bg` still come from `app.blade.php`. The dark page token becomes `var(--app-dark-bg, #101B20)` and the dark surface, border, hover and deep tokens are `color-mix` shades of it, with ratios tuned so every text pairing keeps AA for any valid colour; the contrast test runs the default and a spread of configured colours (dark teal, near-black, mid gray, saturated). Alternative: drop derived shades. Rejected: the spec and users rely on them, and a plain fixed palette would ignore the setting.

**Migrate incrementally with a compatibility bridge.** Phase 1 adds the tokens and re-points the legacy `dark-page/surface/raised/line/deep` names and the `custom.css` overrides of gray 50/100/900 and blue 600 at the new tokens, so screens not yet migrated already follow the new palette and the configured background. Each phase then replaces raw utilities with tokens in its screens, and the last phase deletes the bridge and the overrides. The no-hardcoded-colour test starts with an allow-list of the screens still to do and shrinks it each phase; at the end it has no screen entries. Alternative: big-bang rewrite of 33 files. Rejected: unreviewable and untestable in between.

**One application shell replaces `TwoColumnPage`.** `AppShell.vue` provides the desktop sidebar (logo, navigation, and a slot for page-specific lists such as tags and feeds), the toolbar slot, the content region and, at phone width, `MobileHeader` and `BottomNav`. Pages pass their parts through slots; the posts page passes tags and feeds to the sidebar slot and `PostsToolbar` to the toolbar slot. `Notice` and the flip overlay keep their slot. The navigation is one component, `AppNav`, rendered as a vertical list in the sidebar and the flip drawer and as the bottom bar on a phone, fed by the same props (counts, `sharing`, `newsletter`), so labels, conditions and counts cannot drift. Alternative: restyle `TwoColumnPage` in place. Rejected: its single left column cannot carry a toolbar and a bottom bar, and its tests encode the old structure (they are rewritten, not deleted).

**Responsive shell by breakpoint, not by scaling.** Below `md` the sidebar is hidden and `MobileHeader` plus `BottomNav` appear; at `md` and above the sidebar and toolbar appear and the bottom bar goes. Search, time filter, view selector, tags and feeds on a phone live in a `FilterSheet` opened from the header; it is the same content as the desktop toolbar and sidebar lists, as slots, so there is one implementation of each control. The bottom bar has at most five items (Posts, Starred, Share List when available, Newsletter when offered, Settings), each with a 44 px minimum hit area. Alternative: a hamburger drawer only. Rejected: the main destinations should be one tap away.

**Flip view keeps its structure.** `FlipView` stays a full-viewport overlay with its drawer; the drawer body is still the sidebar content teleported in, now `AppNav` plus the filter controls on the same tokens. Its paging, auto-advance and safe-area logic and tests are not touched; only classes change. The existing `#flip-drawer-body` contract is preserved.

**Fonts: Source Serif 4 and Inter, both self-hosted woff2.** Inter's variable latin file already ships. Source Serif 4's variable latin file (SIL OFL) is added next to it under `resources/fonts`, declared with `font-display: swap`, with `size-adjust` metrics on the fallback to limit shift. They come from the kit when it includes them, otherwise from the font's official release. Alternative: a fonts CDN. Rejected by the CSP and the `ui-styling` spec.

**Icons: `lucide-vue-next`, imported per icon.** It is the one new dependency; named imports are tree-shaken so only used icons are bundled, and a thin `Icon` convention (size and stroke tokens, `aria-hidden` by default) keeps them consistent. Alternative: copy the needed SVG paths into a local component, no dependency. Rejected for the default because the request prefers Lucide and the set will keep growing, but acceptable if the dependency is refused at review; the tasks say where it would change.

**Brand assets are used as shipped.** Logo SVGs live under `resources/images/brand` and are imported as URLs (not inlined or redrawn); a small `BrandLogo` component picks the light or dark variant. Variant switching uses CSS (`<picture>`-style with two `<img>` and token-driven display, or `prefers-color-scheme` plus `data-theme` rules) so the first paint and a forced theme are right with no script; the kit's `DigestLoomLogo.vue` example is the starting point if it fits. A unit test hashes the shipped files against the kit's. Favicon, touch icon and social image replace `public/icons/rss-*.png` and are referenced from `app.blade.php`, which also gets the Open Graph and Twitter tags.

**Article presentation reuses `Post.vue` and `FlipTile.vue`.** Cards, grid tiles, list rows and compact rows are variations of `Post.vue` on the tokens; only markup that must change for hierarchy changes (title in Source Serif 4, quiet metadata row, action row with Lucide icons). Thumbnails get an aspect-ratio box and `loading="lazy"` below the first screen. Starring, sharing, duplicate grouping and source attribution code paths are untouched.

**Contrast and token hygiene as tests.** A vitest test parses the token stylesheet, resolves each light and dark pairing components use, computes WCAG ratios, and fails below 4.5:1 (text) or 3:1 (components, focus ring), for the default palette and the configured-background spread. A second test scans `resources/js`, `resources/views` and `resources/css` for hex colours and raw palette utilities outside an allow-list. Both run in CI with the rest of vitest.

**Visual verification is a scratch browser run.** A Playwright script (the repo's usual local setup, a scratch database and `AUTH_*` login, never the real database) walks the screens in light and dark, at 1280 and 390 px, takes screenshots, checks for horizontal overflow, console errors and CSP violations, measures touch targets, and exercises keyboard navigation and the five layouts. It is not committed as a test, since the repo has no browser test setup; its screenshots refresh the README images in the last phase.

**Concurrent changes.** `revert-post-custom-links` removes hunks in `Post.vue`, `FlipTile.vue`, `Posts.vue` and `Share.vue`; `remove-newsletter-drag-ghost` edits `SortableItems.vue`; `add-view-newsletter-online-link`, `fix-digest-tag-dropdown` and `raise-newsletter-description-limit` touch `Newsletter.vue`, `Settings.vue` and `NewsletterSettings.vue`. Land them before phase 3 begins, or rebase after each, so the redesign does not restyle code that is about to be deleted.

## Risks / Trade-offs

- [Dark default changes for everyone without a configured background] → Intended by the request; documented as breaking in the proposal and README, and the configured colour keeps working.
- [A derived shade of an arbitrary configured colour fails contrast] → The derivation is tuned and tested over a spread of colours; where a colour cannot be made to pass, the test names it and the derivation clamps lightness.
- [Inertia pages share state with the sidebar (feeds, counts, flip drawer teleport)] → The shell takes slots and the same props; the flip drawer contract and its tests are unchanged, and the flip phase runs the existing flip tests before and after.
- [Restyling 33 files regresses behavior] → Classes and markup change, logic does not; each phase runs the full vitest and PHP suites and the browser run for the screens it touches.
- [Lucide dependency and the kit's fonts or logos are missing or differ from this plan] → Phase 1 begins by inspecting the kit and settling differences (palette values, logo variants, font files) before any code depends on them.
- [Layout shift from web fonts and images] → `font-display: swap` with size-adjusted fallbacks, reserved image boxes, and a check of cumulative layout shift in the browser run.
- [Long single pass makes review hard] → Seven phases, each shippable on its own because of the compatibility bridge.

## Migration Plan

Ship phase by phase to `main`; the app is usable and consistent after each because unmigrated screens ride the bridge. The final phase removes the bridge and the old icons and updates the README. Rollback is a normal revert of the phase's commits; there is no data or configuration migration. Operators who set `APP_DARK_BACKGROUND` or a saved dark background see their colour with the new shades; those who rely on the old gray default see the new dark palette and are told in the release notes. `APP_NAME` defaults to Digest Loom; deployments that set it explicitly are unaffected (production already does).

## Open Questions

These are recorded decisions awaiting review, none of which blocks starting phase 1:
- Is the Lucide dependency acceptable, or should the used icons be copied in as local components?
- Are the emails, framework error pages and the public newsletter header treatments to stay out of scope, as assumed?
- Is a five-item bottom bar the right mobile navigation, or should Newsletter live behind Settings?
- Which of the kit's files are authoritative if its token values differ from the palette in the request (assumed: raise it, then follow the kit for brand and the request for the five named colours)?
