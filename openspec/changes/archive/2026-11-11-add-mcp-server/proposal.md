# Proposal

## Why

People increasingly work in LLM chat clients. An MCP server lets them ask "what is new today?", star posts, fill the share list or set up a digest without opening the app. It is included on every plan, with the same limits as the web interface, so free users also meet the upgrade points (share list and digest). The AI settings currently live in the "Social Media" menu next to the networks; a clearer home called "AI" also gives the token and connection instructions a place.

## What Changes

- **AI menu.** A new `AI` entry in the settings navigation, below `Social Media`, on every plan. It shows the MCP block first: server URL and personal token (created on first visit, shown in full once, masked afterwards, last-used time), "Regenerate token" with confirmation, copy buttons, short instructions, config snippets for Claude Desktop and Cursor and example prompts. Below it sit the provider, model and API key that move out of Social Media.
- **Social Media menu** keeps the networks, the Mastodon instance and the instructions per network, now at `/settings/social`. `/settings/ai` becomes the AI menu, so old bookmarks open the AI settings. Saved values stay; only the form is split.
- **MCP endpoint** at `/mcp` (Streamable HTTP), bearer-token authentication, constant-time hashed lookup, per-token rate limit (60 per minute by default), per-user data isolation, structured errors.
- **Two switches.** `MCP_ENABLED` (default on) lets the operator switch the MCP server off for the whole installation: `/mcp` answers 404 and the AI menu has no MCP block. Each user also gets an on/off switch for their own MCP access in the AI menu; while off, their token is refused with a 403 but kept.
- **Tools** (thirteen, all listed for every plan; a tool the plan lacks returns a structured upgrade error):
  - read: `get_posts` (a day, filters, paging), `search_posts` (words, date range), `get_post`, `get_new_count`, `list_feeds`, `list_tags`
  - posts: `mark_posts` (star or unstar), `add_to_share_list`
  - share list: `list_share_list`, `remove_from_share_list`
  - digests: `create_digest`, `list_digests`, `delete_digest`

  Handlers are thin wrappers over services extracted from the existing controllers, so the UI and MCP share one rule set.
- Tokens stored as SHA-256 hashes; MCP tokens are redacted from error reports and never logged; tool calls are logged without content.

Decisions taken in refinement (confirmed with the product owner): "mark" means star/unstar, because the app has stars and no read state; `get_unread_count` becomes `get_new_count` (posts first seen since a point in time) and `mark_all_read` is dropped, for the same reason; restricted tools are advertised and gated rather than hidden; the MCP switch exists both for the operator and for each user. Assumptions recorded: one token per user, shown once; Streamable HTTP only; no OAuth (a later epic); no "preview now" option for `create_digest`; `get_post` returns the stored description and does not generate an AI summary; `list_digests` and `delete_digest` work on every plan because they only show and remove what the user has; menu order is General, Feeds, Social Media, AI.

**Depends on** the `add-multiple-digests` change: the three digest tools use its digests and its account time zone. Everything else can ship without it; the digest tools and their tests are the last part of the work.

Out of scope: a read/unread state and with it `mark_all_read` and an unread count, AI summaries of a single post, named or multiple tokens, OAuth, a "send me a preview" flag for `create_digest`.

## Capabilities

### New Capabilities
- `mcp-server`: the personal MCP token and its management, the operator and user switches, the AI menu's MCP block, the `/mcp` endpoint, authentication, rate limit, plan gating and the thirteen tools.

### Modified Capabilities
- `app-settings`: the Social Media menu loses the provider settings and moves to `/settings/social`; a new AI menu below it on `/settings/ai`.
- `ai-provider`: provider, model and API key belong to the AI menu; saving each menu keeps the other's values.
- `share-list`: hints that name the menu now say Settings → AI.
- `authentication`: `/mcp` is reachable with an MCP token instead of a session.
- `error-reporting`: MCP tokens are never in reports.

## Impact

- New: a `mcp_tokens` table (with the user's `enabled` switch), MCP package (`laravel/mcp`, to be confirmed against Laravel 13 and PHP 8.5, otherwise the PHP MCP SDK), `McpServer` with thirteen tools, a day-expression parser shared by the date-based tools, `config/mcp.php` (`MCP_ENABLED`), token middleware and rate limiter, an AI settings controller, services extracted from `StarredPostController` and `SharePostController`, `Redactor` rule for `mcp_dl_`.
- Changed: `SettingsController` (split `ai` into `ai` and `social`), `Settings.vue` (new AI form, MCP block, menu), routes, README (AI menu and MCP chapter), tests for the settings split.
- Operations: one new route that bypasses sessions and CSRF; `limits.rate` gets an `mcp` entry (`MCP_RATE_PER_MINUTE`, default 60), and `MCP_ENABLED` (default true) is new. No new secrets.
- Wording of the digest AI-summary link ("Social Media menu") in the `email-digest` spec is updated after both this change and `add-multiple-digests` are archived.
