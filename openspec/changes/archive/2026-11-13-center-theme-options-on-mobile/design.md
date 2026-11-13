## Context

At widths below 768px, `resources/css/app.css` gives every label that directly wraps a radio or checkbox `display: flex; align-items: center; min-height: 2.75rem` for a 44px touch target. The theme options in `Settings.vue` are such labels and also carry `text-center`. Once a label is a flex container, `text-align` no longer positions its text, so the text sits at the start edge. Vertical centring already works.

## Goals / Non-Goals

**Goals:** centre the option text horizontally on phones, keeping the 44px height.

**Non-Goals:** change the global label rule, other radio or checkbox labels, or the desktop look.

## Decisions

Add `justify-center` to the theme option labels in `Settings.vue`. It affects only these labels, is a no-op at desktop width where the label is a block, and leaves the shared touch rule untouched. Adding `justify-content: center` to the global rule was rejected: it would also centre checkbox labels elsewhere.

## Risks / Trade-offs

None significant. Keep `text-center` so a label that wraps to two lines stays centred.
