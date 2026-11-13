# Tasks

## 1. Setting and generation on add

- [x] 1.1 Add the `share_generate_on_add` setting to `AppSettings` (on by default), expose it as `social.generate_on_add` and save it in `updateSocial`, keeping the saved value when it is not sent; verify with Feature tests in `AppSettingsTest` and `SettingsControllerTest` (default on, save off, per user, absent field keeps value)
- [x] 1.2 Skip text creation and generation in `SharedPosts::add` when the setting is off; verify with `SharePostControllerTest` (entry added, no `ShareText` rows, no job dispatched, no generation counted; on-state tests unchanged)
- [x] 1.3 Verify `POST /share/retry` generates a single network's missing text on an entry added with the toggle off and leaves the other networks missing; add the Feature test

## 2. Settings page

- [x] 2.1 Add an `AI-assisted draft` heading below the Networks list in `Settings.vue` with the `Generate texts when a post is added` toggle (`ui-switch`) under it and send it with `saveSocial`; verify with a JS test in the style of `settingsSwitch.test.js` and in the browser (default on, persists after reload)

## 3. Share page buttons

- [x] 3.1 In `Share.vue` replace the inline `Generate` box with an empty disabled text box and make the per-network button read `Generate for <network>` for a missing text (calls the existing generate), disabled while pending, and `Share on <network>` once ready; verify with a JS test of the label/disabled state per text status, and in the browser that generating switches the label without a reload
- [x] 3.2 Give `Generate for`/`Share on`, `Add to newsletter` and `Remove` one identical fixed width with centred, non-wrapping text; verify with a JS test on the shared class and in the browser at desktop and phone width that no button resizes or moves when a label changes
- [x] 3.3 Update `tests/js/contrast.test.js` and existing share tests affected by the new labels, and run the full PHP and JS test suites green

## Workflow follow-up

- Archive the change after review so the deltas merge into `share-targets` and `share-list`.
