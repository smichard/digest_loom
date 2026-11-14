## Context

`SharedPosts::add` builds an entry from one of the user's stars, copies the star's thumbnail into `shared/` and starts one `GenerateShareTextJob` per selected network. Entries have no link to the star afterwards, so the rest of the share view (texts, share buttons, newsletter button, removal) already works for any `shared_posts` row. `PostThumbnailFetcher` already fetches a page through `SafeHttp` (public addresses only, size-limited, redirects checked) and reads `og:image`, but only for feed posts and without title or description.

## Goals / Non-Goals

**Goals:**
- Add a link by URL from `/share` and get an entry indistinguishable from a starred one.
- Reuse the safe fetch, the generation quota and the existing entry behavior.

**Non-Goals:**
- Editing title or description, bulk import, changing the MCP `AddToShareList` tool.

## Decisions

- **New endpoint `POST /share/links`** with `url`, next to `POST /share`. The existing endpoint keeps its "only starred posts" rule and its spec, so nothing about it changes. Both routes go through `SharedPosts`, which gets `addLink(User, string $url, AppSettings)`. The sharing-plan check, the duplicate check, the generation-quota check and the text-generation loop move into one shared protected method that both `add` and `addLink` call, so the two paths can't drift.
- **Fetch inside the request, not in a job.** The page is requested once with `SafeHttp` (already bounded in bytes and time), and the image once more. The entry then appears complete, and the AI texts, which need the description, are dispatched afterwards as today. A queued fetch would need a pending state for the entry and a second hop before text generation. Cost: the request waits up to the fetch timeouts; accepted for a rare, user-initiated action.
- **Extend `PostThumbnailFetcher` instead of a second page parser.** Split its page read into a method that returns the page head, with small accessors for `og:title`/`<title>`, `og:description`/meta description and `og:image`. `fetchAndStoreForPost` keeps working on top of it. `downloadImageFromUrl` is reused for the image. Relative `og:image` values stay unsupported, as for feed posts. Decode entities and strip tags from title and description, and cut them to the column limits (title 1000, description 500 as for stars).
- **Fetch failure still adds the entry.** The reader chose the link on purpose, and the texts can still be generated from the URL and host name. The title falls back to the host name, since `title` is required and the list needs something to show. The alternative, refusing the add, would make a flaky site block sharing.
- **URL normalisation.** Accept `http`/`https` with a host, no user info, at most 2048 characters. Trim whitespace. Store the URL as entered, so the duplicate check against stars (exact match on `url`) stays consistent with the existing unique `(user_id, url)` behavior. Notation variants such as a trailing slash are not merged; the scenario in the spec covers only the identical string.
- **Entry fields.** `source` is empty, `feed` is `{name: host, tags: [], favicon: ''}` shaped like `Stars::feedSummary` output, `feeds` is `[]`, `published_at` is 0, `shared_at` is now. Thumbnails are stored as `shared/{user_id}-{sha1(url)}.{ext}`, the pattern `remove()` and the newsletter's `copyThumbnail` already handle.
- **UI.** `Share.vue`'s `AppShell` title is "Share List", and the heading sits in the sidebar slot, so the button goes on that heading's line, right-aligned, using the existing `ui-button` classes. Clicking it reveals an inline form (URL field, `Add`, `Cancel`) under the heading, posts with `requestJson` and reloads the page props with Inertia on success, as the other buttons here do. Errors show next to the field. The button is hidden when `plan_required` is set.
- **Duplicates.** `addLink` returns the existing `AddResult::AlreadyShared`; the controller turns it into a validation message "Already in the share list." so the reader sees why nothing changed. (`POST /share` keeps treating it as success.)

## Risks / Trade-offs

- Slow or hanging sites hold the request for the fetch timeout -> `SafeHttp` limits apply; the form shows a busy state and disables `Add` meanwhile.
- SSRF via the new URL input -> same `SafeHttp` address policy as feeds and thumbnails; no new fetch path is created.
- Page metadata is untrusted text that goes into an AI prompt and the newsletter -> it is stored as plain text with tags stripped and length limited, and the views already render it as text; prompt content is the same kind of input as feed descriptions today.
- Stored URL not normalised -> the same article can be added twice under different notations; accepted, as removal is one click.
