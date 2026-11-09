# Design

## Context

- **Feed editor:** the Feeds menu edits rows of title, tags, feed URL, picture origin, colour and hidden in the browser. `PUT /settings/feeds` replaces the whole list in one transaction, after validation (`SettingsController::updateFeeds`) and the feed quota (`Quota::ensureCanSaveFeeds`).
- **Data shape:** tags are stored as an ordered list without `#`. `SettingsController::feedRows()` already produces the saved rows in order.
- **Frontend tests:** frontend modules have Vitest tests under `tests/js`, in Vitest's `node` environment. The OPML tests opt into `jsdom` (a new dev dependency) for `DOMParser`. The browser has `DOMParser` built in, so nothing changes at runtime.

## Goals / Non-Goals

**Goals:**
- A round trip (export, then import into an empty list) reproduces the list exactly.
- Files from common readers (Feedly, Inoreader, NetNewsWire, Miniflux, FreshRSS) import with folders turned into tags.
- No new server-side input surface for import.

**Non-Goals:**
- Importing read state, starred items or subscriptions to non-RSS sources.
- Fetching OPML from a URL. That would be an SSRF-sensitive server request; users download the file instead.
- Syncing with other readers.

## Decisions

### 1. Import parses in the browser
The import button reads the file with `FileReader`, parses it with `DOMParser` (`application/xml`) and maps outlines to rows in a pure module, `resources/js/opml.js`. The rows are appended to the editor state.
- *Alternative: a server endpoint that parses the upload.* Rejected. It would add XML parsing of untrusted files on the server (entity expansion, size) and an upload endpoint, for no gain: the rows have to go back into the browser editor anyway, and saving already validates on the server.

The 1 MB limit is checked on `file.size` before reading. A document whose root is not `<opml>`, or which has a `<parsererror>`, counts as "not OPML".

### 2. Export is server-side from the saved list
`GET /settings/feeds/opml` (authenticated, `throttle:read`) builds the document with `XMLWriter` from the same data as `feedRows()`. It is served as `text/x-opml; charset=UTF-8` with `Content-Disposition: attachment`. A server export guarantees "saved list only" and is testable in PHP.
- *Alternative: export from the editor state in the browser.* Rejected. It would include unsaved edits, which the spec rules out.

Consecutive feeds with the same first tag share a folder outline, and a new folder starts whenever the first tag changes. A tag can therefore appear as several folders, but the document order is always the saved order, which the export spec and the round trip need. Readers that merge folders by name still show one folder.

### 3. Lossless attributes in a private namespace
The `<opml>` element declares `xmlns:rss="urn:rss-reader:opml:1"`. Feed outlines carry:
- `rss:tags="news,tech"`
- `rss:color="#0078b9"`, only when set
- `rss:hidden="true"`, only when hidden

They also get a standard `category="/news,/tech"` for readers that understand categories. Other readers ignore unknown namespaced attributes. On import, `rss:tags` wins over folders and categories, which is what makes a round trip exact.
- *Alternative: plain non-namespaced attributes (`color`, `hidden`).* Rejected. They could collide with attributes other readers write.

### 4. Folder and category mapping
On import, a feed outline's tags are, in order and without duplicates:
1. `rss:tags` if present.
2. Otherwise the `text` (or `title`) of each enclosing folder outline from the outermost in, followed by `category` entries. Each entry is split on `,`, then on `/`, keeping the last non-empty segment.

Each tag has whitespace runs replaced with `-` and `#` removed, and empty tags are dropped. If none remain, the tag is `imported`. Validation on save still rejects anything the editor would reject.

An outline's `htmlUrl` becomes the picture origin only when the outline carries this application's `rss:tags` attribute. Other readers write the website there, and a picture origin overrides the favicon source, so taking it from them would change favicons for no reason.

### 5. Duplicate detection
A URL counts as a duplicate when it is exactly equal, after trimming, to a URL already in the editor or earlier in the file. This matches the server's duplicate check, which compares exact strings. Normalizing (case, trailing slashes) is left out on purpose, because the server would treat those as different feeds.

## Risks / Trade-offs

- **[Risk]** Large imports push a user over the feed limit, and the whole save is refused. → The summary shows the count, the usual limit message names the limit, and the user can remove rows before saving.
- **[Trade-off]** Folder names with spaces become hyphenated tags (`Tech-News`). → Tags can't contain whitespace; hyphens keep them readable.
- **[Risk]** Some OPML files wrap everything in one top-level folder such as "Subscriptions", which then becomes a tag on every feed. → Acceptable and easy to edit before saving. No special-casing.

## Migration Plan

No data migration. The feature is additive and available on all installations after deploy. Rollback removes the buttons and route without data impact.
