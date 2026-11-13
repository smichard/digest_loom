# Design

## Context

`Settings.vue` has nine checkbox usages across `Settings.vue`, `McpBlock.vue` and `NewsletterSettings.vue`: dark background default, feed "Hidden", social networks (array `v-model`), AI key removal, per-digest "AI summary" and "On", MCP access, and public page. The auto-advance switch is already a hand-built toggle using Tailwind peer classes. Colours are tokens (`ink`, `raised`, `surface`, `ring`) with light and dark values. See proposal.md for scope.

## Goals / Non-Goals

**Goals:** one switch definition; no change to bound data, defaults, labels or validation; works in both themes.

**Non-Goals:** the sign-in and tag filter checkboxes; new settings; changing what any setting does.

## Decisions

- **Style the native input with a `ui-switch` class in `app.css`** (`appearance: none`, track from the element, knob from `::before`). Alternative: a `ToggleSwitch.vue` component. Rejected: array `v-model` (networks), `:value`, `:disabled` and `@change` all work on a native input unchanged, so call sites only change their class.
- **Colours from tokens.** Off track `control`, on track `ink`, knob `surface`. `control` is the token for a control's boundary, so it reaches 3:1 against the page; the first plan, a `raised` track with a `line` border, cannot (both stay near 1.2:1), and a `surface` knob on `raised` cannot reach 3:1 either. The on track and the knob match the existing auto-advance toggle. Knob is placed with `translate`, so only the transform animates; the transition is at most 200 ms and removed under reduced motion, per the design-system spec.
- **Keep the native input in the DOM** so label clicks, Space key, focus and screen readers keep working; the focus ring uses the shared ring token.
- **Tables:** the AI summary and On switches keep their `aria-label`; the disabled opacity classes stay.

## Risks / Trade-offs

- [On track `ink` vs. page in a custom dark background] → extend the contrast test to check track vs. page and knob vs. track in light, dark and custom background.
- [Switches in table cells widen the columns] → fixed small size (`w-9 h-5`), check at phone width.
