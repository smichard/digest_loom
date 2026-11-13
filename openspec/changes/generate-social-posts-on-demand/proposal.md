# Proposal

## Why

Every post added to the share list immediately costs one AI generation per selected network, even for networks the reader never shares to. Readers who want to save generations (or only share to one network per post) need to generate texts when they actually need them.

## What Changes

- Add a toggle below the `Networks` list in Settings → Social Media that chooses whether texts are generated when a post is added. Default on, which is today's behaviour.
- With the toggle off, adding a post creates the entry without any text and without any generation. Each network's text is then generated on demand, independently of the other networks.
- The button below the text box that reads `Share on <network>` reads `Generate for <network>` while that network has no text. Once the text is generated it reads `Share on <network>` and behaves as today. The separate `Generate` button inside the empty tab is replaced by this button.
- All buttons below the text boxes (`Generate for`/`Share on`, `Add to newsletter`, `Remove`) get one identical fixed width, so changing a label or an action never resizes or shifts a button.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `share-targets`: the Social Media menu gets the generate-on-add toggle; the per-network button becomes `Generate for <network>` while the text is missing, and all share-entry buttons have one fixed width.
- `share-list`: texts are generated on add only when the toggle is on; with it off they are generated on request, and the on-request flow for later-selected networks uses the same button.

## Impact

- `app/Config/AppSettings.php`: new saved setting (default on).
- `app/Http/Controllers/SettingsController.php`: expose and save the setting in the Social Media section.
- `app/Share/SharedPosts.php`: skip generation on add when the setting is off.
- `resources/js/Pages/Settings.vue`: toggle under the networks list (existing `ui-switch` style).
- `resources/js/Pages/Share.vue`: combined generate/share button, fixed button width.
- Tests: Feature tests for settings and share list, JS test for the button states.
- No migration: the setting lives in the existing settings store. Existing installations keep the current behaviour (on).

## Assumptions

- The toggle controls automatic generation ("on" = generate when a post is added); its label will say so, since the request names no label.
- It is a per-user setting, like the network selection.
- A failed text keeps its inline reason and `Retry`; only a missing text uses the new button.
