## Why

On a past edition's page the way back to the list is a bold plain-text link, `« Newsletter`, which looks unlike the rest of the interface. The sidebar's `Newsletter` item, with its envelope, is the recognisable control for that destination, so the back link should look like it.

## What Changes

- The `« Newsletter` link at the top of the left pane of a past edition becomes a button in the style of the main navigation's list item: the envelope icon at its left, then the label `Newsletter`, the same size, padding, rounded shape, hover and focus styles.
- The `«` is dropped, since the envelope now marks the link.
- The link still leads to the newsletter page; nothing else on the page changes.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `newsletter`: the past-edition page gets a requirement for its back link.

## Impact

- `resources/js/Pages/NewsletterEdition.vue` only; the icon is the one `AppNav.vue` already uses (`Mail` from `lucide-vue-next`).
- No route, request, data or setting changes.
