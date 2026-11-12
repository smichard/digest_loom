# Tasks

Each phase ends with an acceptance task that names its checks. Run a phase's browser checks with the scratch Playwright script against a scratch database (`DB_*` exported in the same command as every artisan call, local login via `AUTH_USERNAME` and `AUTH_PASSWORD`, never the real `.env` database). The Digest Loom Brand Asset Kit is supplied when implementation starts; phase 1 begins with it. Land the pending changes that touch the same components (`revert-post-custom-links`, `remove-newsletter-drag-ghost`, `add-view-newsletter-online-link`, `fix-digest-tag-dropdown`, `raise-newsletter-description-limit`) before phase 3.

## 1. Brand assets and design tokens

- [x] 1.1 Inspect the supplied kit (logos, icons, `styles/digest-loom-tokens.css`, `examples/DigestLoomLogo.vue`, README, fonts if any) and compare its palette, logo variants and token names with this change's specs; verify by a written list of differences and the user's decision on each (nothing is built on an unsettled difference)
- [x] 1.2 Add the logo, favicon, touch icon and social image files unchanged under `resources/images/brand` and `public/icons`, delete `public/icons/rss-32.png` and `rss-128.png`, and add a `BrandLogo` component that shows the light or dark variant by theme without a script; verify with a vitest test that each shipped file is byte-identical to its kit original and with a browser check of the variant in light, dark, forced and system themes
- [x] 1.3 Add the token stylesheet from the kit, imported by `app.css` before `custom.css`, exposed with `@theme inline`, with the dark values under `[data-theme=dark]` and the system media query, the configured dark background deriving the dark page, surface, border, hover and deep tokens, and a bridge that points the legacy `dark-page/surface/raised/line/deep` names and the `custom.css` gray and blue overrides at the new tokens; verify that the app builds, the existing vitest and PHP suites pass, and a browser run shows the posts page, settings and flip view in both themes with and without `APP_DARK_BACKGROUND`
- [x] 1.4 Self-host Source Serif 4 (variable, latin, woff2) beside Inter, declare both with `font-display: swap` and size-adjusted fallbacks, and set the heading and sans font tokens; verify in the browser that both load from the application's origin, no request goes to a third party, the console shows no CSP violation, and text stays readable with the font files blocked
- [x] 1.5 Add `lucide-vue-next` and the icon convention (size and stroke tokens, `aria-hidden` unless labelled); verify by recording the bundle size before and after and that only imported icons are in the build
- [x] 1.6 Add the contrast test (every component token pairing in light and dark, for the default and a spread of configured dark backgrounds, at 4.5:1 text and 3:1 components and focus ring) and the no-hardcoded-colour test with an allow-list of the screens not yet migrated; verify that both run in `npx vitest run` and fail on a deliberately bad value
- [x] 1.7 Default `APP_NAME` to `Digest Loom` in `config/app.php` and `.env.example`, replace the icon links in `app.blade.php` and `billing/pay.blade.php`, and add the Open Graph and Twitter tags and the tagline description to the shell head; verify with a PHP test of the head and title, `php artisan test` (only the two known local `.env` failures expected) and a link-preview check of the tags
- [x] 1.8 Phase 1 acceptance: tokens, bridge, fonts, icons, logo and head are in; verify `npx vitest run`, `npm run build`, `php artisan test`, `vendor/bin/phpstan analyse --memory-limit=1G` pass and the browser run shows no unstyled or broken screen in both themes

## 2. Application shell and navigation

- [x] 2.1 Build `AppNav` (destinations, counts, conditional links, current marker) used as the sidebar list, the flip drawer list and the bottom bar from the same props; verify with component tests for `Starred - 7`, `Share List - 4`, hidden share list and newsletter links, and `aria-current`
- [x] 2.2 Build `AppShell` (sidebar, toolbar slot, content region, skip link, banner, navigation and main landmarks) and rewrite `twoColumnPage.test.js` into shell tests for the new structure; verify that the tests pass and only the content region scrolls on desktop
- [x] 2.3 Move the search field, time filter and view selector out of the sidebar into a `PostsToolbar` on the posts views, with the starred view showing only the view selector; verify with the existing listing tests unchanged and a browser check that the addresses and query strings match the old ones (`?since=7d`, search keeps the filter, page 1 reset)
- [x] 2.4 Put the posts, share, newsletter, settings and admin pages on `AppShell` with page headers, and the settings menus as a secondary navigation inside the content; verify with a browser run that every page shows the same sidebar, `« Back` links behave as before, and no page lost a control
- [x] 2.5 Make the flip drawer render `AppNav` and the filter controls on the new tokens, untouched otherwise; verify that `flipLayout`, `autoplay` and the other flip tests pass unchanged and a browser run shows the drawer, back behavior and no shell chrome in the flip view
- [x] 2.6 Phase 2 acceptance: verify the desktop browser run at 1280 px over posts (all filters), starred, share, settings, newsletter and admin in both themes shows the new shell with no horizontal overflow and no console errors, and `npx vitest run` and `php artisan test` pass

## 3. Article cards and reading layouts

- [x] 3.1 Restyle `Post.vue` as the card layout: serif title, quiet metadata, thumbnail with a reserved aspect ratio and lazy loading below the first screen, Lucide star and share actions, duplicate grouping and source attribution unchanged; verify with component tests of the rendered information and actions and a browser check of the star and share counts changing in the navigation
- [x] 3.2 Restyle the grid, list and compact variants of `Post.vue` on the same tokens with their own densities; verify in the browser that each renders correctly at desktop and phone width with no overlap or overflow, and that the selection persists across a reload
- [x] 3.3 Restyle `FlipTile.vue` and `FlipView.vue` (tiles, placeholders, position indicator, progress, drawer button) without touching paging, auto-advance or safe-area logic; verify that the flip tests pass unchanged and a browser run shows paging by keyboard and touch, auto-advance and reduced motion
- [x] 3.4 Restyle the feed list, tags, filter chips and feed status and error indicators (icon plus text, never colour alone); verify with a browser check of a feed with an error and a reloading feed in both themes
- [x] 3.5 Add the shared empty, loading and error state components and use them for no feeds, no posts, no starred posts, no search results and failed loads, keeping every existing sentence; verify with component tests of the wording and actions
- [x] 3.6 Phase 3 acceptance: verify that all five layouts work with real posts in light and dark at 1280 and 390 px, the layout shift while images load is below 0.1 in the browser run, and `npx vitest run` and `php artisan test` pass

## 4. Share list and AI editing interface

- [x] 4.1 Restyle the share list entries, counts, back link, and the starred and shared states on the tokens and Lucide icons; verify with the share tests unchanged and a browser run of adding, removing and editing entries
- [x] 4.2 Restyle the AI share text panels (per network text, edit, regenerate, status and error messages, the enhance control) with the shared panel, form and button components; verify that the existing shared-state and share-target tests pass unchanged and a browser run of editing a draft and seeing a failed generation
- [x] 4.3 Restyle dialogs, menus and inline confirmations (`InlineConfirm` and its uses) with focus handling intact; verify that Escape and focus return work in the browser and with component tests
- [x] 4.4 Restyle the newsletter editor page and the sortable posts (`Newsletter.vue`, `SortableItems.vue`, `SortableItem.vue`) keeping the drag, keyboard, undo and save behavior; verify that `sortable` and `sortableItems` tests pass unchanged and a browser drag, a keyboard move and an undo work in both themes
- [x] 4.5 Phase 4 acceptance: verify the share list and the newsletter editor browser runs at 1280 and 390 px in both themes show no unmigrated colours (the allow-list no longer lists these screens), and `npx vitest run` and `php artisan test` pass

## 5. Settings and secondary screens

- [x] 5.1 Restyle every settings menu (General, Feeds, Social Media, AI with the MCP block, Digest, Newsletter, Plan, Account) on shared form components with the secondary navigation inside the content; verify that the settings, account, billing, digest, mcp and newsletter-settings tests pass unchanged and a browser run saves a setting in each menu
- [x] 5.2 Restyle the admin page (`Admin.vue`) and the plan, error and email-link pages (`PlanRequired.vue`, `Error.vue`, `EmailLink.vue`); verify with the admin and billing tests unchanged and a browser run in both themes
- [x] 5.3 Restyle the login page with the logo, name and tagline, and keep the OIDC and local sign-in behavior; verify with the authentication tests unchanged and a browser run of sign-in and sign-out in both themes
- [x] 5.4 Apply the tokens and fonts to the public newsletter layout and pages without adding any script; verify with the public page tests (no `<script>`, escaping, metadata) passing and a browser check of a public overview and edition in both themes
- [x] 5.5 Phase 5 acceptance: verify the browser run over every screen at both widths in both themes, the no-hardcoded-colour allow-list has no screen entries except the posts-mobile parts still to do, and all suites pass

## 6. Mobile responsiveness

- [ ] 6.1 Build `MobileHeader` (compact logo, filter control) and `BottomNav` (up to five items from `AppNav`, count badges with accessible names, safe-area padding) shown below `md` only; verify with component tests of the items and badges and a browser check at 390 px that they appear and the desktop sidebar does not
- [ ] 6.2 Build `FilterSheet` (search, time filter, view selector, tags, feeds as the same slots as desktop) with focus moved in on open, Escape to close and focus restored; verify with component tests of the focus behavior and a browser run where each choice applies and closes the sheet
- [ ] 6.3 Make the share list, settings (tab row or select for the menus), newsletter editor and login work at 390 px and 360 px; verify in the browser that no screen scrolls horizontally and every workflow of phases 4 and 5 completes by touch emulation
- [ ] 6.4 Audit touch targets: measure every interactive element's hit area at 390 px with the script and enlarge hit areas (padding, not visuals) below 44 × 44; verify that the audit reports none below the size
- [ ] 6.5 Verify safe areas and landscape: header and bottom bar clear the notch and home indicator, the flip view is unchanged, and landscape at 844 × 390 stays usable; verify with browser emulation screenshots
- [ ] 6.6 Phase 6 acceptance: verify the mobile browser run over every screen in both themes shows the compact header and bottom bar, zero touch targets below 44 px, no horizontal overflow and no console errors, and all suites pass

## 7. Accessibility, testing and polish

- [ ] 7.1 Audit keyboard and screen reader behavior: skip link first, focus order, visible focus on every control, `aria-current`, names for icon-only controls, sheet and drawer focus handling; verify with a keyboard-only browser run over the posts, share, settings and login pages and component tests of names and landmarks
- [ ] 7.2 Apply the interaction states and motion rules (hover, focus, active, disabled; transitions of at most 200 ms; reduced motion); verify in the browser with `prefers-reduced-motion` emulated that transitions are instant or a plain fade and no layout moves
- [ ] 7.3 Remove the compatibility bridge, the legacy `dark-*` colour names, the `custom.css` gray and blue overrides and the unused inline icon markup, and empty the allow-list of the no-hardcoded-colour test; verify that the test passes with no screen entries and the app builds
- [ ] 7.4 Update the README (name, tagline, styling guide for the tokens, the custom stylesheet override order, adding a local font, the `APP_DARK_BACKGROUND` behavior and the dark default change) and replace the screenshots with new ones from the browser run; verify by reading that no RSS-application branding remains in the README and the screenshots show Digest Loom
- [ ] 7.5 Run the gates: `npx vitest run`, `npm run build` (with the eval check), `php artisan test` (only the two known local `.env` failures expected), `vendor/bin/phpstan analyse --memory-limit=1G`; verify they pass
- [ ] 7.6 Run the full visual verification matrix (every screen × light and dark, system theme switching live, `APP_DARK_BACKGROUND` set × 1280 and 390 px) and keep the screenshots; verify no overflow, no console or CSP errors, contrast test green, and the five layouts working
- [ ] 7.7 Run `openspec validate digest-loom-ui-redesign --strict`, then archive with the spec sync; verify `openspec validate --specs` passes and the new capabilities and modified requirements are in `openspec/specs`
