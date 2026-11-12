# Digest Loom brand asset kit

This package contains the revised overlapping-pages logo with its unwanted overhang removed, as clean vector reconstructions **inspired by the user-provided Digest Loom mockup**, not a pixel-perfect extraction of an existing vector logo. SVGs are editable and scale without loss.

## Contents

- `logos/digest-loom-icon-light.svg`, `logos/digest-loom-icon-dark.svg`: colored rounded-square app marks.
- `logos/digest-loom-horizontal-light.svg`, `logos/digest-loom-horizontal-dark.svg`: logo + lowercase wordmark.
- `logos/digest-loom-lockup-light.svg`, `logos/digest-loom-lockup-dark.svg`: logo + wordmark + tagline.
- `logos/digest-loom-symbol-*.svg`: transparent icon outlines for flexible use.
- `icons/`: favicon.ico, SVG favicon, PNG sizes from 16 through 512 pixels, Apple touch icon, and web app manifest.
- `social/`: 1200×630 Open Graph/social sharing images in both themes, as SVG and PNG.
- `styles/`: copy-ready light/dark/system CSS tokens and a JSON token reference.
- `examples/DigestLoomLogo.vue`: simple Vue logo component.

## Integration (Vue + Tailwind CSS v4)

1. Copy `logos/` into `public/brand/logos/` and `icons/` into `public/icons/` (adjust paths as needed).
2. Import `styles/digest-loom-tokens.css` into `resources/css/app.css` **after** Tailwind's `@import 'tailwindcss';`.
3. Keep your existing `data-theme` attribute on `<html>`; it already supports `light`, `dark`, and `system`.
4. Use the wordmark for header branding and the icon for navigation/favicon.

```html
<link rel="icon" type="image/svg+xml" href="/icons/favicon.svg">
<link rel="icon" type="image/x-icon" href="/icons/favicon.ico">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<link rel="manifest" href="/icons/site.webmanifest">
<meta name="theme-color" content="#167D80">
```

```html
<div class="bg-dl-bg text-dl-text min-h-screen">
  <section class="bg-dl-surface border border-dl-border rounded-xl p-6">
    <button class="bg-dl-primary text-[var(--dl-primary-contrast)] rounded-lg px-4 py-2">Explore</button>
  </section>
</div>
```

## Design choices

| Token | Light | Dark |
|---|---|---|
| Page | `#F7F7F2` | `#101B20` |
| Surface | `#FFFFFF` | `#1C2B31` |
| Text | `#192B30` | `#EDF4F1` |
| Accent | `#167D80` | `#71D2C7` |
| Accent soft | `#E0F2EF` | `#244B4B` |

*The SVG wordmark uses live font text (Inter/Arial fallback) to remain editable. For pixel-identical rendering across operating systems, self-host a licensed font or convert type to outlines in a vector editor. The mockup imagery is not included as in-app photography.*
