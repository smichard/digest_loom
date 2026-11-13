# Design

## Context

All account mail already renders through one layout, `mail.layout` (HTML) and `mail.layout-text`, which `AccountMail` documents as the base for its subclasses; the newsletter confirmation and the digest use it too. The newsletter edition has its own table layout and is out of scope. Existing rules: no remote or tracking resources, inline styles only, hex colours allowed in mail views (`noHardcodedColours` test). The brand kit ships SVG logos in `resources/images/brand/logos/` and PNG icons in `public/icons/`.

## Goals / Non-Goals

**Goals:** branded header and footer on every `mail.layout` mail, from one place; works with images off; no new dependency.

**Non-Goals:** restyling the body content of each mail, dark-mode variants, branding the newsletter edition, a configurable address (the go-live bead only replaces a constant).

## Decisions

1. **Embed the logo with `cid:` attachments, not a URL or data URI.** `AccountMail` embeds the PNG files (Laravel `Content`/`Attachment::fromPath(...)->as(...)` inline, or `$message->embed()` in the view) and the layout references them by `cid:`. Linking to `APP_URL/...` would break the "no remote content" rule and be blocked by default in many clients; `data:` URIs are stripped by Gmail and Outlook. Cost: a few KB per message.
2. **PNG renders plus live-text wordmark.** Mail clients do not render SVG reliably. The header uses the kit symbol as a 40px PNG (rendered at 2x from `digest-loom-symbol-*.svg`) with "digest" in ink and "loom" in teal as HTML text, as in the example screenshot. This does not touch the byte-identical SVGs in `brand-identity`, which govern the app UI. The footer needs a white symbol for the teal background, so the PNG is rendered from `digest-loom-symbol-white.svg`. The renders are committed under `resources/images/brand/mail/` at 80 px (`magick -background none -density 1200 <svg> -resize 80x80 -strip PNG32:<png>`), so no image tool is needed to build.
3. **Header and footer as two Blade partials** (`mail.partials.header`, `mail.partials.footer`) included by `mail.layout`, with the address and brand URL as constants in the footer/header partials, so the go-live bead edits one line.
4. **Layout styling from the examples, in email-safe HTML:** 600px-wide table, inline styles, warm off-white page and header band, teal (`#167D80`) button with white bold text and a "↗" arrow, teal footer band with white text. Button is a bulletproof `<a>` in a table cell. Exact colours and fonts are taken from the brand tokens; the screenshots are not copied pixel for pixel.
5. **Text part:** `layout-text` appends the address and copyright after the existing reason line.
6. **Embedding point:** because embedding needs the message object, the layout partials take the CIDs through `$message`, which Laravel exposes in mail views; the Fakes test mail uses the same layout, so tests cover it with no extra wiring.

## Risks / Trade-offs

- [Embedded images show as an attachment in some clients] → inline CID with `Content-Disposition: inline` is the standard way; keep images small.
- [Text wordmark differs slightly from the SVG wordmark (font fallback)] → use a bold sans stack close to the brand's; accepted, as the memory note on the kit already accepts the same fallback.
- [Dummy address could ship] → bead `rss-mx9.2` is in the Go-Live epic, and the address string contains "Example" so it is easy to grep.
- [Hard-coded `digestloom.app` is wrong for a self-hosted operator] → accepted for now, since the brand button is a product link; revisit if operators ask for it.
