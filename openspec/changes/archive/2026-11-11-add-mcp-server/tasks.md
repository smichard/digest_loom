# Tasks

## 1. Extract the services the tools will call

- [x] 1.1 Move the star and unstar rules (quota, snapshot, thumbnail) from `StarredPostController` into `App\Stars\Stars`, keeping the controller a thin wrapper; verify: the existing starred-post tests pass unchanged
- [x] 1.2 Move the share-list add (`ensureFeature('sharing')`, starred check, quota, thumbnail copy, text generation) from `SharePostController::store` into `App\Share\SharedPosts::add()`, and the removal from `destroy` into `SharedPosts::remove()`, each returning a result the controller and a tool can both use; verify: the existing share-list tests pass unchanged

## 2. Split the AI menu from Social Media

- [x] 2.1 Split `SettingsController`'s `ai` values and saving into `ai` (provider, endpoint, model, key, with `PUT /settings/ai`) and `social` (networks, Mastodon instance, instructions, with `PUT /settings/social` and `GET /settings/social`), without changing stored keys; verify: feature tests that each save keeps the other's values, that a user's pre-update values show in the right menu, and that validation messages are unchanged
- [x] 2.2 Split the form in `Settings.vue`, add the `AI` menu below `Social Media` for every plan, re-point in-app links about the provider (Digest menu, share list hints) to `settings/ai` and say "AI"; verify: in the dev server both menus render, `/settings/ai` shows provider settings, no AI control or leftover heading remains in Social Media, `npm test` passes

## 3. MCP foundation and switches

- [x] 3.1 Install `laravel/mcp`, confirm it works on Laravel 13 and PHP 8.5 and serves the Streamable HTTP transport (initialize, tools/list, tools/call); verify: a scripted MCP client session works against a throwaway tool, otherwise switch to the PHP MCP SDK and note it in design.md
- [x] 3.2 Add the `mcp_tokens` table (with `enabled`) and model, token creation, hashing, one-time reveal and `regenerate` keeping `enabled` (design decision 2); verify: tests for the `mcp_dl_` format and length, only a hash and the last four characters stored, regenerate killing the old token, one token per user
- [x] 3.3 Add `config/mcp.php` with `MCP_ENABLED` (default true) and the `/mcp` route group with the `mcp.token` middleware: 404 when switched off before any token check, constant-time hashed lookup, the MCP-conform 401, the 403 for a user who switched MCP off, `last_used_at`, the per-token `mcp` rate limiter (`MCP_RATE_PER_MINUTE`, default 60) with a "slow down" error and retry time, and no session/CSRF (decisions 3 and 4); verify: tests for no token, malformed, unknown, regenerated, valid, user switch off (403, token kept, works again when on), operator switch off (404 even with a valid token, works again when on), the 61st request in a minute, another token unaffected; `RouteProtectionTest` knows `/mcp`
- [x] 3.4 Redact `mcp_dl_` tokens from error reports and logs and add the tool-call log line (name, time, account ID, outcome; no token, no content); verify: `RedactorTest` and `ErrorReportingTest` cases for the token, a test that a tool call logs one line without post content

## 4. Core tools

- [x] 4.1 Add the tool plumbing: structured error results with the codes `PLAN_UPGRADE_REQUIRED`, `LIMIT_REACHED`, `NOT_FOUND`, `NOT_STARRED`, the plan messages from `Plan`, typed input schemas and annotations (read-only for the reading tools, destructive for the deleting ones); verify: tests for each code and the `tools/list` content for a Starter and a Pro user (every tool listed for both)
- [x] 4.2 Add the shared `DayExpression` parser (ISO date, `today`, `yesterday`, `N days ago`, `last <weekday>`, in the account time zone) and implement `get_posts` with filters, `starred_only`, 200-character plain-text excerpts and paging 20/50; verify: tests for `yesterday` across the UTC boundary, `last friday`, an invalid day, tag and feed filters, starred-only, paging, HTML stripped
- [x] 4.3 Implement `mark_posts` (star/unstar up to 50 IDs, per-ID results, idempotent, star limit) over `Stars`; verify: tests for a batch with an unknown ID, the star limit, double starring, same effect as the UI, and another user's ID answered `NOT_FOUND` with nothing changed
- [x] 4.4 Implement `add_to_share_list` over `SharedPosts` (starred posts only, idempotent, per-ID results, new list size, plan gate); verify: tests for Starter refused with `PLAN_UPGRADE_REQUIRED`, Pro adding with texts generated, `NOT_STARRED`, twice adding once

## 5. Further read tools

- [x] 5.1 Implement `list_feeds` and `list_tags`; verify: tests for a user with hidden and tagged feeds, tag counts, and another user's feeds not listed
- [x] 5.2 Implement `search_posts` (up to five words of two or more characters, case-insensitive, escaped literal matching, day range via `DayExpression`, feed/tag/starred filters, paging); verify: tests for two words, the date range in the account time zone, `100%_` matched literally, a one-character word refused, filters, paging, another user's posts never returned
- [x] 5.3 Implement `get_post` (plain-text description up to 2000 characters, starred and shared flags, no provider call); verify: tests for a post of the user, another user's ID giving `NOT_FOUND`, HTML stripped, no AI request made (`Http::assertNothingSent`)
- [x] 5.4 Implement `get_new_count` (since a time via `DayExpression` plus `N hours ago` and ISO date-times, default 24 hours, per-feed top ten, optional tag, count queries only); verify: tests for the default, `yesterday` in `Europe/Berlin`, a tag filter, counts per feed, and a description that explains why there is no unread count

## 6. Share list management tools

- [x] 6.1 Implement `list_share_list` (share ID, title, link, source, added time, per-network status and text up to 1000 characters) and `remove_from_share_list` (up to 50 share IDs, per-ID results, idempotent, `NOT_FOUND` for another user's entry) over `SharedPosts`, both needing the `sharing` feature; verify: tests for a Pro list with texts, Starter refused with `PLAN_UPGRADE_REQUIRED`, removing one present and one gone entry, and another user's list untouched
- [x] 6.2 Add a UI-versus-MCP parity test for each gated feature (share list tools, digest creation) and a tenant-isolation test across all tools with two users; verify: they pass and fail when a gate or a user scope is removed

## 7. AI menu: switch, token and instructions

- [x] 7.1 Add the AI menu's MCP props and actions: create-on-first-visit (not when `MCP_ENABLED=false`), one-time full token, `POST /settings/ai/mcp-token` to regenerate, `POST /settings/ai/mcp-enabled` for the user's switch, issued and last-used times; verify: feature tests for first visit, masked second visit, regeneration, the user switch, no MCP props and no token creation when the operator switched MCP off, auth required
- [x] 7.2 Build `McpBlock.vue` above the provider form: user on/off switch, URL and token with copy buttons, masked or one-time token, regenerate with the confirmation text, instructions, Claude Desktop and Cursor snippets with the real URL, example prompts, plan note; hidden entirely when the operator switched MCP off; verify: vitest for the snippet builder and masking, and in the dev server copy, regenerate-confirm and cancel, the switch, and the operator-off case all work, light and dark theme, phone width

## 8. Digest tools (after `add-multiple-digests`)

- [x] 8.1 Implement `create_digest` over the digest service from `add-multiple-digests` (fields, validation, ten-digest limit, plan, email and AI checks, account time zone); verify: tests for success shown in the Digest menu, Starter `PLAN_UPGRADE_REQUIRED`, eleventh digest `LIMIT_REACHED`, unknown tag, duplicate name, unverified email, AI summary without provider
- [x] 8.2 Implement `list_digests` and `delete_digest` over the same service, open on every plan; verify: tests for listing with the time zone, deleting with history, `NOT_FOUND` for another user's digest, and both working on Starter

## 9. Verification and docs

- [x] 9.1 Update the README: AI menu, MCP chapter (URL, token, user and operator switches, `MCP_ENABLED`, `MCP_RATE_PER_MINUTE`, tool list, plan behaviour, snippets), Social Media menu; verify: `grep -n "Social Media" README.md` only names networks and instructions, and the MCP chapter matches the snippets in the menu
- [x] 9.2 Run `php artisan test` (only the known local-env failures), `./vendor/bin/phpstan analyse --memory-limit=1G`, `npm test`, `npm run build`; verify: all clean
- [x] 9.3 End-to-end from a real MCP client against the local container: connect, list tools, read, search, star, share and remove, digest tools, plan-gated errors on Starter, the user switch and the operator switch each cutting access and restoring it, token regeneration cutting the old token off; verify: each step succeeds as specified and a short recording or transcript is kept
- [x] 9.4 Security review: token storage, transport, tenant isolation across all thirteen tools, rate limiting, redaction, search input handling, the switches; verify: findings listed in a bead comment and none open

## Workflow follow-up

- After this change and `add-multiple-digests` are both archived, replace "Social Media menu" with "AI menu" in the `email-digest` spec's AI-summary wording.
- Candidates for later epics: a read/unread state (then `mark_all_read` and an unread count), AI summaries in `get_post`, named tokens, OAuth, a "send me a preview" flag.
