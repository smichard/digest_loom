# Design

## Context

See `proposal.md` for the motivation. Today:

- `NewsletterHeaderImage` stores two images per newsletter in the `newsletters` row: the public page's (`header_image*`) and the design's (`design_image*`, folder `newsletter-designs/<public_id>/`). A sent edition keeps its image because its snapshot stores the image's address and `deleteFiles` keeps any file that a sent edition's stored HTML names.
- `NewsletterDesign` holds `design_closing`; `NewsletterRenderer::snapshot()` copies the design (and the design image's sources) into the edition when it is sent. The mail, plain-text and archive views read the snapshot.
- Block labels come from `DESIGN_BLOCKS` in `resources/js/newsletter.js` (`Body text`, `Closing text`) and are used by `NewsletterDesign.vue`. `Newsletter.vue` already shows a note when the body block is off, and receives `body_shown`.
- Public pages (`newsletter/layout.blade.php`) render `data-theme` from the operator's setting and ship no script. The CSP forbids inline scripts. The Tailwind `dark` variant is driven by `[data-theme=dark]`, or by the OS for `[data-theme=system]`.
- The overview page (`archive.blade.php`) shows the author's `LinkedIn` as text. The project has no Font Awesome dependency.

## Goals / Non-Goals

**Goals:**
- Header image and secondary text belong to an edition and are edited where the edition is written.
- No data loss on deploy; sent editions render exactly as before.
- A theme switch on public pages that works under the current CSP.

**Non-Goals:**
- No reuse of an edition's image for the next one (a "copy from last edition" action). Each edition starts empty, as the request asks.
- No change to the public page's own header image, the three templates, the accent colour, the tagline or the footer.
- No server-side or per-account storage of a visitor's theme.
- No theme switch in the mail, and no recolouring of a sent edition's stored HTML.

## Decisions

**1. Store the image and secondary text on `newsletter_editions`.**
Add `secondary_text` (nullable text) and `header_image`, `header_image_ext`, `header_image_width`, `header_image_height` to `newsletter_editions`, and drop `newsletters.design_closing` and `newsletters.design_image*` (decision 7). The edition already owns `free_text`, so this is the same shape. *Alternative:* keep one design image and let an edition override it. Rejected: two sources of truth, and the request says the image is individual per edition.

**2. Generalise `NewsletterHeaderImage` by owner, not by column prefix.**
The class already takes a column name (`HEADER` or `DESIGN`). The `DESIGN` variant now operates on a `NewsletterEdition`: `store`, `remove`, `current` and `sources` accept either model, the storage folder stays `newsletter-designs/<public_id>/` and the random file base keeps names unique per upload. The edition's image is also saved with the edition number in the path (`<public_id>/<number>-<random>`) so account deletion's `deleteDirectory` and a per-edition clean-up stay trivial. `deleteFiles` keeps its "a sent edition's HTML names this file" guard, which also protects a draft image that was copied into a sent edition's HTML. *Alternative:* a new class. Rejected: the checks (size, type, dimensions, re-encoding, metadata) must stay identical, and the whole file is the safe-image code.

**3. Image routes on the newsletter page, draft-only.**
`POST /newsletter/image` and `DELETE /newsletter/image` take `number` like `PUT /newsletter` does, so a stale page can't write into the next edition, and answer with a refusal for a sent edition (`ALREADY_SENT`). The old `settings/newsletter/design/image` routes are removed. The edition page reloads the `edition` prop after a change, as it does after removing a link.

**4. Keep the block keys, change only labels.**
Stored `design_blocks` contain `body` and `closing`. Renaming the keys would need a data migration of every block list and snapshot for no visible gain, so only `DESIGN_BLOCKS` labels, the descriptions, placeholders and notes change. The sentence `Body text`/`Closing text` is removed from every user-visible string, and a test greps the Vue, Blade and spec files for them. *Alternative:* rename keys to `primary`/`secondary`. Rejected for the migration cost and the risk to old snapshots.

**5. The design editor keeps the rows, loses the inputs.**
The `closing` row in `NewsletterDesign.vue` keeps its switch and drag handle but shows an explanation instead of a textarea. The `Header Image` section and its upload code (`uploadImage`, `changeImage`) are deleted. `NewsletterDesign::rules()` loses `closing`; `props()` and `limits()` lose `image`, `image_max_bytes` and `image_min_width`. These limits move to the edition props. `NewsletterDesign::of()` returns no `closing`.

**6. The renderer reads the edition, with a fallback for old snapshots.**
`snapshot()` stores the secondary text and the image sources of the edition (not of the newsletter) in the snapshot's design, under the same keys the views already read (`closing`, `image`), so the mail, text and archive views are unchanged and old snapshots keep rendering. A draft's preview builds the snapshot from the edition on the fly, so it follows edits at once.

**7. One migration per epic, data first.**
Epic 1's migration adds the edition's `header_image*` columns, copies each newsletter's `design_image*` values into those of its current draft edition (the draft with the highest number), then drops `newsletters.design_image*`. Epic 2's migration does the same for `design_closing` into `secondary_text`. Images need no file move because the stored base path is already unique. If a newsletter has no draft edition, there is nothing to hold the values and they are dropped; the owner has not started an edition, and the next draft starts empty. Each `down()` re-adds its dropped columns and copies the draft's values back. Both must run on SQLite (drop columns one at a time, as the earlier design migration does). Two migrations keep the epics independent.

**8. Public theme switch: external script, `localStorage`, two small pieces.**
- A tiny blocking script in `<head>` (`resources/js/public-theme.js`, built by Vite and loaded as a same-origin `<script src>`) reads `localStorage['newsletter-theme']` in a `try/catch` and, when it is `light` or `dark`, sets `data-theme` on `<html>` before first paint. It then wires the toggle button after the DOM is ready.
- The toggle is a `<button>` in the brand header's right side, next to `Get started`, in the layout so every public page (overview, edition, sign-up) has it. It is rendered `hidden` and shown by the script, so it never appears without JavaScript. It has `aria-pressed` and a label `Switch to dark theme` / `Switch to light theme`, a sun/moon inline SVG pair shown with the existing `dark:` variant, and the existing focus-outline classes.
- The current theme for the label is read from `data-theme`, or, for `system`, from `matchMedia('(prefers-color-scheme: dark)')`.
*Alternatives:* a cookie read by the server (needs `Vary: Cookie` and hurts the pages' shared-cache revalidation, which `Public pages revalidate on every request` relies on) and a no-script form POST (needs a route, a redirect and a cookie as well). Rejected for cache effects and size. The cost is that without scripts there is no switch, which the spec states.

**9. The edition's own content keeps its colours in dark.**
The edition page's content is the stored mail HTML with inline light colours in a white box. The box stays white (`bg-white` content frame as today) with the page dark around it; no colour inversion is attempted. The date line and the previous/next links outside the box follow the theme tokens. If the box's frame looks harsh, a subtle border in dark is acceptable. *Alternative:* rewrite the inline colours or `filter: invert`. Rejected: it breaks brand colours and images, and the spec says the content stays as sent.

**10. LinkedIn: inline Font Awesome Free SVG in a Blade partial.**
Add `newsletter/partials/icon-linkedin.blade.php` with the Font Awesome Free `linkedin` brand path (`fill="currentColor"`, `aria-hidden="true"`, `focusable="false"`), and a comment with the icon's licence (Font Awesome Free, CC BY 4.0, https://fontawesome.com/license/free). The anchor keeps its `href`, `target="_blank"` and `rel="noopener"`, gets `aria-label="LinkedIn"`, a padding for a tap target of 44 px and the app's focus outline. *Alternatives:* the `@fortawesome/fontawesome-free` webfont (a 100+ KB font and CSS for one glyph, and the CSP allows only same-origin fonts, so it must be bundled) and the `free-brands-svg-icons` package (a dependency for one path). Rejected for weight.

## Risks / Trade-offs

- [A draft's image or text is lost in the migration] → The migration copies before dropping, `down()` copies back, and a feature test covers a newsletter with an image and a closing text, one without, and one with no draft edition (the values are dropped, which the test documents).
- [Owner expects the old design image to apply to all future editions] → The proposal marks it breaking, and the design editor's block row says the image is set on the newsletter page.
- [An orphaned image file after a draft is deleted or replaced] → `store` and `remove` already delete the old files unless a sent edition's HTML names them; account deletion removes the whole folder.
- [Image files reached through a sent edition's HTML] → Unchanged: the guard in `deleteFiles` stays and a test covers an image replaced after sending.
- [Flash of the wrong theme] → The script in `<head>` runs before the body paints and is not `defer`red. It is tiny and same-origin, so the CSP is satisfied.
- [Stored mail HTML in dark mode looks like a white card] → Accepted (decision 9).
- [Font Awesome licence] → The SVG carries its CC BY 4.0 attribution comment.

## Migration Plan

1. Deploy the code and run the migration (copies the data, then drops the columns).
2. Rollback: `migrate:rollback` re-adds the columns and copies the current draft's values back. Sent editions never depended on the dropped columns, since their snapshot holds the values they were sent with.
3. The three epics are independent and can ship in any order. Epic 3 has no schema change. Epics 1 and 2 each have their own migration but both touch the newsletter page's props and the design editor, so the second to land rebases onto the first.

## Open Questions

- None that change the specs. The sun/moon icon style and the exact place of the toggle in the header are left to the implementer, within the accessibility rules in the spec.
