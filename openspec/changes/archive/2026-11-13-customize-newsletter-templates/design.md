# Design

## Context

Today a user has up to four `newsletter_templates` rows (name, header, footer, accent colour, `list`/`cards`), each draft has a `template_id`, and `NewsletterRenderer::snapshot()` freezes the template values into the edition when it is sent. `mail/newsletter.blade.php` has a fixed block order (title, author line, template header, free text, links, footer). The newsletter row (`newsletters`) already holds the public page's header image (`header_image*` columns) handled by `NewsletterHeaderImage`, with an upload, resize and re-encode pipeline and three widths. Link ordering in the edition page uses `SortableItems` (pointer, touch and keyboard). See proposal.md for the motivation.

The author line (name, LinkedIn, picture) is rendered after the title today and stays part of the title block.

## Goals / Non-Goals

**Goals:**
- One design per newsletter: a preset, an ordered list of enabled blocks, a few texts, an accent colour and a design image.
- A block editor that reuses the existing sorting behaviour, and mail output that follows it exactly.
- Sent editions never change, including their header image.

**Non-Goals:**
- No per-edition design, no more than three presets, no custom fonts, colours per block, or HTML in texts.
- No change to the public archive pages, the public page's header image, or the body text's AI enhancement.
- No responsive stacking of the two-column cards beyond what inline-styled mail tables allow.

## Decisions

**Design lives on `newsletters`, not in a new table.** One row per user already exists, is created on the first profile save and is exported with the account. New columns: `design_template` (`list` default, `cards`, `grid`), `design_blocks` (JSON ordered list of enabled keys, default `["title","body","links","footer"]`), `design_tagline`, `design_closing`, `design_footer`, `design_accent` and `design_image{,_ext,_width,_height}`. Alternative: keep `newsletter_templates` as a single row; rejected because it keeps an id, a name and a CRUD surface that no longer exist. Until a newsletter row exists the renderer uses constants (`NewsletterDesign::DEFAULT`), and design saves need a newsletter name like the header image upload does.

**Block keys are a closed set validated on save.** `header_image`, `title`, `body`, `links`, `closing`, `footer`; the list must contain `links`, no duplicates, no unknown keys. Off blocks are simply absent, which keeps "order of enabled blocks" the single source of truth for the editor, the mail and the text part. Alternative: store all six with an `enabled` flag; rejected as more state to keep consistent.

**Presets are code, not data.** A `NewsletterDesign` class holds the three preset keys, the defaults, validation rules and the values passed to the renderer. The preset only selects the links partial (`list`, `cards`, `grid`). The mail view loops over the blocks and includes one partial per block; links include a partial per preset. Alternative: one view per preset; rejected as it triplicates the block markup.

**Two-column cards use a two-cell table row per pair** with fixed 50% cell widths, inline styles only, so Outlook-safe and without media queries; an odd last card fills the left cell and leaves the right one empty. Card images use the 600px mail width halved.

**Design header image generalises `NewsletterHeaderImage`.** The class gets a column prefix and storage folder (`header_image` + `newsletter-headers/`, `design_image` + `newsletter-designs/`) instead of being copied; limits, checks and sizes stay the same. Replacing or removing the image deletes the old files only when no sent edition's stored HTML references that base name; otherwise they stay (a few MB per replaced image) so sent mails and archive pages keep working. Account deletion removes all files of the newsletter's folder. Alternative: copy the image per sent edition; rejected as it duplicates files for every send.

**Snapshot gains the design.** `snapshot()['template']` becomes `design` values (preset, blocks, texts, accent, image sources as absolute URLs). `render()` reads the new shape and falls back to the old keys (`layout`, `header`, `footer`) for snapshots stored before this change, so a re-render of an old edition (and the public archive, which uses stored HTML) stays as it was.

**Editor UI.** The Templates section in `NewsletterSettings.vue` becomes `Design`: a radio group of three SVG icons with names (arrow-key and focus behaviour of native radios), the accent colour, the tagline, then the `Header Image` section (only while the `header_image` block is on), then the block list with its on/off switches and per-block text fields where a block has text, then `Save design`. The `Header Image` section sits directly above the block list because `Links` is a block in it. Reordering reuses `SortableItems`/`SortableItem` through a slot or a thin generalisation so pointer, touch and keyboard behave identically; it does not use the server-side autosave of link order. The edition page drops its `Template` select and the free-text label no longer says "above the links"; when `body` is off, the page shows a one-line note.

**Migration.** One migration adds the columns, copies the first template per user (by `position`) into the newsletter row if the newsletter exists, and then drops `newsletter_editions.template_id` and `newsletter_templates`. Users without a newsletter row had no way to hold templates that matter: templates were only usable with the settings menu, so for them the defaults apply. `down()` re-creates the table and column empty (data loss accepted for rollback, noted in the migration).

## Risks / Trade-offs

- [Dropped templates beyond the first] → documented as BREAKING; the first (default) one is kept; the export taken before deploy still has them.
- [Old header text as tagline changes the position: it was below the author line, now part of the title block] → the tagline sits where the header text did, after the author line; verify in the render test.
- [Retained design images for sent editions use disk] → bounded by 2 MB per upload; deleted with the account.
- [Two columns do not stack on phones in clients without media-query support] → cards stay readable at half width; images use `width: 100%`.
- [Reusing the sorter couples it to design blocks] → generalise by props/slot only if the current component's contract needs it, and keep its tests green.

## Migration Plan

Deploy runs `php artisan migrate`; no manual steps. Rollback runs the `down()` and restores the schema without data. Sent editions are unaffected either way because they store their HTML.
