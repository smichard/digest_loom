# Design

## Context

- The CSP comes from `docker/run.sh` and is set by Caddy as one static header: `style-src 'self'; style-src-attr 'unsafe-inline'`. Inline `<style>` elements are blocked, which is why PR #2 can't work as written, and why `app.js` already turns off Inertia's injected progress CSS. Per-request nonces or hashes aren't possible with a static header.
- `resources/views/app.blade.php` is rendered once per full page load. It reads the theme and dark background from `AppSettings` when a user is signed in and from the environment otherwise. After that, Inertia swaps pages without re-rendering `<head>`.
- Settings are key-value rows per user (`settings.value` is `text`; SQLite and PostgreSQL are the supported backends). `AppSettings::exportable()` exports every unencrypted setting, and account deletion removes them.
- The General menu (`Settings.vue`, `SettingsController::update`) saves theme, dark background and auto-advance in one request, and uses the `ui-switch` and `ui-input` classes.
- Public favorites pages and the newsletter archive run `withoutMiddleware('web')`, so they never have a user. Mails are rendered from their own templates.
- `HandleInertiaRequests::share()` shares nothing yet.

## Goals / Non-Goals

**Goals:**
- Custom CSS that works under the unchanged CSP and can't break the settings page.
- No flash of unstyled content on a full load, and correct behaviour across Inertia visits.

**Non-Goals:**
- Parsing, linting or previewing the CSS, or a list of supported selectors. The README warns that utility classes can change between releases.
- Custom CSS on public pages, in mails or in the newsletter design.
- An operator switch to turn the feature off.

## Decisions

### Served as a same-origin stylesheet at `GET /settings/custom.css`
A controller action returns the signed-in user's CSS with `Content-Type: text/css; charset=utf-8` and `Cache-Control: private, max-age=31536000, immutable`. When custom CSS is off or empty, it returns an empty body. The route sits in the signed-in `throttle:read` group, so a request without a session gets 401 like other JSON or asset requests there. The `nosniff` header already comes with every response. Because the CSS never goes into the HTML, nothing needs escaping or sanitizing. A `</style>` or `<script>` in it is just invalid CSS, which the browser skips.
- Alternative: inline `<style>` (PR #2). Blocked by the CSP.
- Alternative: `style-src 'unsafe-inline'` or per-request nonces. The first weakens the policy for every page and user. The second needs a dynamic header, which the static Caddy setup can't produce.
- `/settings/custom.css` doesn't collide with `/settings/{section?}`, whose sections are whitelisted.

### Cache busting by content hash
The link's address is `settings/custom.css?v=<first 16 hex of sha256(css)>`. A saved change produces a new address, so the next page uses it right away, while unchanged CSS stays cached for the user. The server ignores `v` and always returns the current CSS.
- Alternative: `no-cache` with an ETag. Correct, but costs a revalidation request on every full load.

### One shared prop, and the link kept in step on every Inertia visit
`HandleInertiaRequests::share()` adds `customCssUrl`: the versioned address when a signed-in user has custom CSS on and not empty, otherwise `null`.
- On a full load, `app.blade.php` renders `<link rel="stylesheet" id="user-custom-css" href="…">` after the `@vite` tags when `customCssUrl` is set and the page component isn't `Settings`, so there is no flash.
- A small module, for example `resources/js/customCss.js`, exports `syncCustomCss(page, document)`. It adds, updates or removes that same element, based on `page.props.customCssUrl` and whether `page.component` is `Settings`. `app.js` calls it from `router.on('navigate')`.
- So the CSS disappears when you move into Settings, comes back when you leave, and picks up a new address after a save without a full reload. A pure function with a document argument can be tested with Vitest under jsdom.
- Alternative: Inertia's `<Head>` in each page. Without SSR it only adds the link after the app mounts, which flashes on every full load. It would also have to be repeated in every page, because there is no persistent layout.

### The settings page is exempt
A rule like `* { display: none }` would otherwise lock the user out of the place where it can be undone. The note in the section says so. The admin console is not exempt: admins reach Settings like everyone else.

### Storage and validation
- Two keys: `custom_css_enabled` (`'1'`/`'0'`) and `custom_css`, with an empty value saved as `null` (row removed).
- Validation: `custom_css_enabled` required boolean, `custom_css` nullable string `max:50000` (`AppSettings::MAX_CUSTOM_CSS_LENGTH`). No trimming beyond what the form sends, so the text area shows exactly what was saved.
- Both fields are part of the existing General save request, so one Save button stores everything.

### Credit for the original pull request
The implementation commit carries `Co-authored-by: jamesread <contact@jread.com>`, the author line of the PR commit `fa7e437`, and its body refers to pull request #2.

## Risks / Trade-offs

- [A user makes their own pages unusable] → Settings is exempt, and switching off or clearing the CSS fixes it.
- [Selectors break when components change in a release] → The README says utility classes aren't a stable interface and points to fixed classes such as `.rss-post` and to the design tokens, which are the stable hooks.
- [CSS tricks with attribute selectors and `url()` to leak page content] → `img-src`, `font-src` and `style-src` only allow the app's own origin, so nothing can reach another site. It only runs on the author's own pages anyway.
- [Large CSS on every page] → Up to 50 KB, cached per version.
- [Kiosk displays with a shared account get the account's CSS] → Intended. Kiosk users can use it to adjust the flip view.

## Migration Plan

No migration. Deploy as usual. To roll back, revert the commit. The saved `custom_css*` rows stay and are ignored. They still show up in "Download my data" until they're deleted.

## Open Questions

None. Scope (own signed-in pages), plans (all) and the CSP approach were settled before this design.
