# Proposal

## Why

The button that opens a sent newsletter edition's web version is labelled "View as sent". Users don't understand it. "View Online" says what it does and matches the wording in newsletter emails.

## What Changes

- Change the label of that button from "View as sent" to "View Online" in `resources/js/Pages/NewsletterEdition.vue`. Link, target (`_blank`) and styling stay as they are.
- Observed in the code: this is the only occurrence. A search for `view as sent`, `view_as_sent` and `view-as-sent` (case-insensitive) over `app`, `resources`, `routes`, `tests`, `openspec/specs` and `README.md` finds just this one button; it has no `title` or `aria-label`, there are no translation files, and no spec or test mentions the label. The story's "several places" does not apply today.

No requirement changes: no spec describes the label, so this change sets `skip_specs`.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None.

## Impact

- `resources/js/Pages/NewsletterEdition.vue` (one string). No backend, route, dependency or data change.
