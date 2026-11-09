# Tasks

## 1. OPML export

- [x] 1.1 Add `GET /settings/feeds/opml` (authenticated, `throttle:read`) that writes OPML 2.0 with `XMLWriter` from the saved rows: folder per first tag, `type="rss"`, `text`/`title`, `xmlUrl`, `htmlUrl` from the picture origin, `category`, and `rss:tags`/`rss:color`/`rss:hidden` in the `urn:rss-reader:opml:1` namespace (design §2–3). Verify feature tests for the "Download", "Unsaved rows", "Only own feeds", "Folder by first tag" and "Colour and hidden flag" scenarios, parsing the response with SimpleXML
- [x] 1.2 Verify that titles and URLs with `&`, `<` and quotes are escaped, by a feature test that round-trips them through SimpleXML
- [x] 1.3 Add the "Export OPML" link to the Feeds menu of `Settings.vue` and verify with `npm test` and a check that the link targets the export route

## 2. OPML import

- [x] 2.1 Add `resources/js/opml.js` with a pure `parseOpml(text, existingUrls)` returning `{rows, added, duplicates, invalid}` or a not-OPML result, implementing design §1, §4 and §5. Verify Vitest tests for `rss:tags` precedence, nested folders, `category` parsing, whitespace and `#` in tags, the `imported` fallback, the title fallback, duplicate and invalid counting, and not-OPML documents
- [x] 2.2 Add Vitest fixtures for exports from Feedly, Inoreader, NetNewsWire and Miniflux (small hand-written files in their documented shapes) and verify each maps to the expected rows
- [x] 2.3 Add a round-trip test: export from a PHP feature test, saved as a fixture, then imported with `parseOpml` into an empty list. Verify the rows equal the original list, including order, tags, colour, hidden and picture origin
- [x] 2.4 Add the "Import OPML" file picker to the Feeds menu with the 1 MB check, append the rows to the editor without saving, and show the summary notice and error messages from the spec. Verify with `npm test` (component test of the summary text) and a browser check that imported rows appear unsaved and are kept after "Save"

## 3. Documentation and checks

- [x] 3.1 Document export and import (folder mapping, `imported` tag, nothing saved until "Save", 1 MB limit) in README's feeds section and verify the text matches the UI labels
- [x] 3.2 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-opml-import-export --strict`, and verify all pass

## Workflow follow-up

- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review and verify the new `feed-opml` main spec.
