# Proposal

## Why

Readers can choose a theme and a dark background, but nothing else about how their app looks: font size, line spacing, the width of the post list, hiding a part they don't use. Pull request #2 by jamesread (23 October 2026) proposed a custom CSS setting for this. It doesn't work in today's app, for two reasons. It injects an inline `<style>` element, which the Content-Security-Policy (`style-src 'self'`) blocks, so in production it would do nothing. And it was written for a single-user installation, while settings are now per account. The archived change `add-custom-css-theming` (11 November 2026) gave operators one stylesheet built into the app, and named "runtime or per-user theme switching" as out of scope. This change takes up the per-user part as its own decision. The operator's stylesheet and its tokens stay as they are, and the user's CSS loads after them.

## What Changes

- The General settings menu gets a "Custom CSS" section: an on/off switch and, when it's on, a text area for CSS of up to 50,000 characters. Turning it off keeps the saved CSS, so it can be switched back on.
- The CSS is served to its owner as a stylesheet from the app's own origin and linked after the app's styles, so it wins over them and needs no change to the Content-Security-Policy.
- It applies only to pages the user views while signed in. Visitors to the user's public pages (the favorites page, the newsletter archive and public page) and other accounts never get it. Newsletter mails are not affected.
- The settings page itself never loads the custom CSS, so a rule that breaks the layout can always be fixed or switched off there.
- The CSS can't load anything from other sites: the existing policy limits stylesheets, images and fonts to the app's own origin.
- The feature is on every plan and needs no plan check. With billing off, it is available as always.
- The CSS is part of the saved settings, so "Download my data" includes it and account deletion removes it, with no extra work.
- The re-implementation credits jamesread as co-author of the original pull request.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `app-settings`: the General menu offers custom CSS, with its switch, size limit and validation.
- `ui-styling`: a signed-in user's own CSS loads after the app's styles on their pages, never on the settings page or other people's views, within the existing Content-Security-Policy.

## Impact

- `app/Config/AppSettings.php` (two settings, a length constant), `app/Http/Controllers/SettingsController.php` (save and show), a new action that serves the stylesheet, `routes/web.php` (route in the signed-in `throttle:read` group).
- `resources/views/app.blade.php` (the `<link>` after the Vite styles, for signed-in users outside the settings page), `resources/js/Pages/Settings.vue` (the section, using `ui-switch` and `ui-input`).
- Tests for saving, validation, serving, caching and where the link appears. `README.md` (Settings → General, and a pointer in "Customizing the styling").
- No migration (settings are key-value rows), no new dependency, no CSP change.
- Pull request #2 can be closed once this is merged, with a link to the commit.
