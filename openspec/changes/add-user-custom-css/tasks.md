# Tasks

## 1. Saving the CSS

- [ ] 1.1 Add failing tests: in `tests/Feature/AppSettingsTest.php`, custom CSS is off and empty by default and `customCssEnabled()` / `savedCustomCss()` return what was saved for that user only; in `tests/Feature/SettingsControllerTest.php`, `PUT` of the General menu stores `custom_css_enabled` and `custom_css`, rejects 50,001 characters with a validation error and keeps the old CSS, keeps the CSS when the switch is turned off, removes the row for empty CSS, and `GET /settings/general` returns both values. Verify: the new tests fail.
- [ ] 1.2 Add `MAX_CUSTOM_CSS_LENGTH = 50000`, `customCssEnabled()`, `savedCustomCss()` and `customCssUrl()` (versioned address or `null`) to `AppSettings`, and the validation, save and show fields to `SettingsController`. Verify: the tests from 1.1 pass, and a test confirms "Download my data" contains `custom_css`.

## 2. Serving the stylesheet

- [ ] 2.1 Add failing tests for `GET /settings/custom.css`: the owner gets their CSS with `text/css`, `nosniff` and `Cache-Control` containing `private`; a second user gets their own (or empty) CSS; switched-off CSS gives an empty body; no session gives 401. Add the route to `tests/Feature/Auth/RouteProtectionTest.php`. Verify: the new tests fail.
- [ ] 2.2 Add the action and the route in the signed-in `throttle:read` group of `routes/web.php`. Verify: the tests from 2.1 and `RouteProtectionTest` pass.

## 3. Linking it on the user's pages

- [ ] 3.1 Share `customCssUrl` from `HandleInertiaRequests::share()` and render `<link rel="stylesheet" id="user-custom-css">` after the `@vite` tags in `app.blade.php` when it is set and the page component isn't `Settings`. Add feature tests: the posts page of a user with CSS on links it with the current hash; with CSS off it doesn't; `/settings/general` never does; a public favorites page and the public newsletter archive never do, even for a user with CSS on. Verify: the tests pass.
- [ ] 3.2 Add `resources/js/customCss.js` with `syncCustomCss(page, document)` and call it from `router.on('navigate')` in `app.js`. Add `tests/js/customCss.test.js` (jsdom): adds the link for a posts page, removes it for `Settings`, updates the `href` when the hash changes, does nothing when `customCssUrl` is `null`. Verify: `npm test` passes.

## 4. Settings section

- [ ] 4.1 Add the "Custom CSS" fieldset to the General menu in `resources/js/Pages/Settings.vue`, after Auto-advance: an `ui-switch` labelled "Use custom CSS", and, while on, a monospace `ui-input` text area with the note "Applies to your pages while you're signed in, but not to this settings page." Show `errors.custom_css`. Verify: `settingsSwitch.test.js` and `noHardcodedColours.test.js` pass, and in the running app the text area appears and disappears with the switch.
- [ ] 4.2 Document it in `README.md`: a "Custom CSS" line under Settings → General, and a paragraph in "Customizing the styling" on how per-user CSS loads after `custom.css`, where it doesn't apply (settings page, public pages, mails), the CSP limits, and that utility classes aren't a stable interface, unlike fixed classes such as `.rss-post` and the tokens. Verify: both places describe it.

## 5. Verification

- [ ] 5.1 Run `vendor/bin/phpunit`, `vendor/bin/phpstan analyse` and `npm test`. Verify: all pass.
- [ ] 5.2 In a production build behind the container's Caddy (default CSP), save `body { font-size: 18px; }` plus an external `@import` and `url()`. Verify: the posts page uses 18px, the console shows no CSP violation for the stylesheet, no request goes to the external host, Settings renders without the CSS, an Inertia visit back to posts restores it, and an edited CSS shows on the next page.
- [ ] 5.3 Commit as `feat(settings): add per-user custom CSS`, with a body that refers to pull request #2 and the footer `Co-authored-by: jamesread <contact@jread.com>`. Verify: `git log -1` shows the trailer.

## Workflow follow-up

- On archive, update the Purpose of `openspec/specs/ui-styling/spec.md` so it covers users' own CSS next to the operator's stylesheet.
- Close pull request #2 with a link to the commit once it is on GitHub.
- Archive the change after review.
