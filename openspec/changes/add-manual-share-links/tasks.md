## 1. Page metadata fetching

- [x] 1.1 Split `PostThumbnailFetcher` so the page head is read once and title (`og:title`, else `<title>`), description (`og:description`, else meta description) and image (`og:image`) are read from it; keep `fetchAndStoreForPost` behaving as before → verify: existing `PostThumbnailFetcher` tests pass unchanged
- [x] 1.2 Add a method that takes a URL and returns title, description and a downloaded image (or none), swallowing `FetchException`, with entities decoded, tags stripped and lengths limited → verify: new unit tests for each fallback, a private address, a failed fetch and an SVG image

## 2. Add by URL on the server

- [x] 2.1 Move the plan, duplicate and quota checks and the per-network text generation loop of `SharedPosts::add` into one shared method → verify: existing `SharedPosts` and share-list tests pass unchanged
- [x] 2.2 Add `SharedPosts::addLink` that builds the entry from the fetched metadata (host name as fallback title and feed name, thumbnail under `shared/`) and starts text generation as `add` does → verify: feature tests for metadata, no-metadata fallback, duplicate, generation on and off, generation limit
- [x] 2.3 Add `POST /share/links` in `SharePostController` and `routes/web.php`, validating an `http`/`https` URL of at most 2048 characters and returning "Already in the share list." for a duplicate → verify: feature tests for invalid scheme, over-long URL, duplicate, Starter plan refusal, missing CSRF token, per-user isolation

## 3. Share view

- [x] 3.1 Add the `Add link` button right-aligned on the `Share List` heading line in `Share.vue`, hidden when `plan_required` is set, with an inline URL form (`Add`, `Cancel`, busy state, error next to the field) → verify: the button appears only on `/share`, and a URL can be added without a reload
- [x] 3.2 Check an added entry end to end: texts or `Generate` buttons, edit, share, `Add to newsletter` and `Remove` (thumbnail file deleted) → verify: feature tests for the newsletter copy and removal of a manual entry, plus a manual check in the browser at narrow and wide widths

## 4. Wrap-up

- [x] 4.1 Run the PHP tests, linters and the front-end build → verify: all pass
