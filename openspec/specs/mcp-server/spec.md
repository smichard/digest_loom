# mcp-server Specification

## Purpose
Lets a user drive the application from an MCP-capable LLM client with a personal access token: reading, searching and starring posts, managing the share list and creating, listing and deleting digests, always within what the user's plan allows in the web interface.

## Requirements

### Requirement: A personal MCP token
Every user SHALL have at most one active MCP token, created automatically the first time they open the AI menu. A token SHALL be `mcp_dl_` followed by at least 160 bits of randomness and SHALL contain nothing about the user. The server SHALL store only a hash of the token, plus its last four characters for display, when it was issued and last used, and whether the user has switched MCP access on.

#### Scenario: First visit
- **WHEN** a user without a token opens the AI menu
- **THEN** a token is created and shown in full once, starting with `mcp_dl_`, together with the MCP server URL

#### Scenario: Later visits
- **WHEN** the user opens the AI menu again
- **THEN** the token is shown masked as `mcp_dl_••••` followed by its last four characters, with when it was issued and when it was last used, and the full token is not available

#### Scenario: Nothing readable at rest
- **WHEN** the database content is read
- **THEN** it holds no plaintext token and no way to derive one

### Requirement: Token regeneration
The AI menu SHALL offer "Regenerate token". It SHALL ask for confirmation with the words that the current token stops working immediately and that connected clients must be updated. On confirmation the old token SHALL stop working at once and a new one SHALL be shown in full once.

#### Scenario: Regenerate
- **WHEN** a user confirms "Regenerate token"
- **THEN** a request with the old token gets a 401, a request with the new token is accepted, and the new token is shown in full once

#### Scenario: Cancelled
- **WHEN** a user cancels the confirmation
- **THEN** the token is unchanged and still works

### Requirement: MCP server block and instructions
The top of the AI menu SHALL show a block with the headline "Connect an AI assistant - MCP", the MCP server URL and the token, each with a copy button, and brief instructions: what the MCP server is, where to paste the token, a ready-to-paste configuration snippet for Claude Desktop, and a few example prompts. The snippets SHALL contain the real server URL. The block SHALL say that MCP is included on every plan and that actions follow the plan's limits. The block SHALL NOT name or show a configuration for Cursor; it refers to other clients as "any MCP client".

#### Scenario: Copy
- **WHEN** a user presses the copy button next to the URL or the token shown in full
- **THEN** that value is on the clipboard

#### Scenario: Snippet
- **WHEN** a user reads the Claude Desktop snippet
- **THEN** it contains the server URL of this installation and a place for the token

#### Scenario: No Cursor
- **WHEN** a user opens the AI menu
- **THEN** the MCP block shows only the Claude Desktop snippet and the word "Cursor" appears nowhere in it

#### Scenario: Plan note
- **WHEN** a Starter user opens the AI menu
- **THEN** the block says that MCP is included and that sharing and digests need a higher plan

### Requirement: Streamable HTTP endpoint
The application SHALL serve an MCP server at `/mcp` over the Streamable HTTP transport, speaking JSON-RPC, with no session cookie and no CSRF token.

#### Scenario: A client connects
- **WHEN** an MCP client initialises a connection at `/mcp` with a valid token and asks for the list of tools
- **THEN** it gets the server's capabilities and the tool list

### Requirement: Token authentication
Every request to `/mcp` SHALL carry `Authorization: Bearer mcp_dl_…`. A missing, malformed, unknown or regenerated token SHALL get a 401 with an MCP-conform error body, and no tool SHALL run. The token SHALL be compared in constant time, SHALL never be written to a log, and SHALL never be part of an error report.

#### Scenario: No token
- **WHEN** a request without an `Authorization` header is sent to `/mcp`
- **THEN** it gets a 401 and an error saying a bearer token is required

#### Scenario: Unknown token
- **WHEN** a request with a well-formed but unknown token is sent
- **THEN** it gets a 401 and nothing is revealed about whether the token ever existed

#### Scenario: Last used
- **WHEN** a request with a valid token is accepted
- **THEN** the AI menu shows that moment as "last used"

### Requirement: Operator switch for MCP
The operator SHALL be able to switch the MCP server off for the whole installation with `MCP_ENABLED=false`. It SHALL be on by default. While it is off, `/mcp` SHALL answer 404 to every request whatever the token, the AI menu SHALL not show the MCP block, no token SHALL be created, and the AI menu's provider settings SHALL work as before. Tokens already stored SHALL be kept and work again when MCP is switched on.

#### Scenario: Switched off
- **WHEN** `MCP_ENABLED=false` and a client sends a request with a valid token to `/mcp`
- **THEN** it gets a 404 and no tool runs

#### Scenario: AI menu without MCP
- **WHEN** `MCP_ENABLED=false` and a user opens the AI menu
- **THEN** it shows the provider, model and key settings and no MCP block, and no token is created

#### Scenario: Switched on again
- **WHEN** `MCP_ENABLED` is set back to `true`
- **THEN** a token that existed before works again and the MCP block is back

#### Scenario: On by default
- **WHEN** `MCP_ENABLED` is not set
- **THEN** the MCP server is on

### Requirement: User switch for MCP
The AI menu's MCP block SHALL have an on/off switch for the user's own MCP access, on by default. While it is off, requests with the user's token SHALL be refused with a 403 and a message that MCP access is switched off in the user's settings, and no tool SHALL run. The token SHALL be kept, so switching on again makes it work without a new one, and regenerating the token SHALL keep the switch as it is.

#### Scenario: Switch off
- **WHEN** a user switches MCP access off
- **THEN** a request with their token gets a 403 saying so, the token is still shown masked, and other users' tokens are unaffected

#### Scenario: Switch on
- **WHEN** the user switches it on again
- **THEN** the same token is accepted again

#### Scenario: Regenerate while off
- **WHEN** a user with MCP access off regenerates the token
- **THEN** the new token is shown once, the switch is still off, and requests with the new token get the 403

### Requirement: Tools see only the token owner's data
Every request SHALL run as the user who owns the token. A tool SHALL read and change only that user's feeds, posts, stars, share list and digests, and an ID of another user's data SHALL be answered as unknown.

#### Scenario: Another user's post
- **WHEN** user B's token is used to star a post that exists only in user A's feeds
- **THEN** the result for that ID is "not found" and nothing changes for either user

### Requirement: Rate limit per token
Requests SHALL be limited per token, by default to 60 per minute, adjustable by the operator. A request over the limit SHALL be refused with a clear "slow down" error that says when to try again.

#### Scenario: Over the limit
- **WHEN** a client sends 61 requests within a minute with the same token
- **THEN** the 61st is refused with a message to slow down and a retry time, and another user's token is unaffected

### Requirement: Plan limits apply to every tool
A tool SHALL never allow more than the web interface allows for the user's plan. Every tool SHALL be listed for every user. Calling a tool the plan does not include, or hitting a limit, SHALL fail with a structured error with a stable code (such as `PLAN_UPGRADE_REQUIRED` or `LIMIT_REACHED`) and a short message that names the plan that has it and links to the Plan menu, so that an LLM can relay it.

#### Scenario: Share list on Starter
- **WHEN** a Starter user's client calls `add_to_share_list`
- **THEN** it fails with `PLAN_UPGRADE_REQUIRED`, a message that the share list is part of Pro, and nothing is added

#### Scenario: Star limit
- **WHEN** a user at their star limit asks `mark_posts` to star another post
- **THEN** that ID fails with `LIMIT_REACHED` and the message names the limit, and the other IDs of the call are still processed

#### Scenario: Listed for everyone
- **WHEN** a Starter user's client lists the tools
- **THEN** every tool is in the list, including `create_digest`, `add_to_share_list` and `list_share_list`

#### Scenario: Reading the share list on Starter
- **WHEN** a Starter user's client calls `list_share_list`
- **THEN** it fails with `PLAN_UPGRADE_REQUIRED`, as the web interface shows only the upgrade note

#### Scenario: Clearing up after a downgrade
- **WHEN** a Starter user who once had digests calls `list_digests` and `delete_digest`
- **THEN** both work, because they only show and remove what the user already has

### Requirement: Tool get_posts
`get_posts` SHALL return the user's posts of one day, by default today, from the feeds the user follows, with optional filters by feed, by tag and for starred posts only. The day SHALL be an ISO date or one of `today`, `yesterday`, `N days ago` and `last <weekday>`, resolved in the account time zone.

#### Scenario: Yesterday
- **WHEN** a user in `Europe/Berlin` asks for `yesterday` on a Tuesday at 01:00 Berlin time
- **THEN** the posts of Monday, Berlin time, are returned, even though it is still Monday in UTC

#### Scenario: Filters
- **WHEN** a user asks for the tag `news` and starred posts only
- **THEN** only starred posts from feeds tagged `news` are returned

#### Scenario: Unknown day
- **WHEN** a client passes `day: "someday"`
- **THEN** the tool fails with an error that lists the accepted forms

#### Scenario: Read-only
- **WHEN** a client lists the tools
- **THEN** `get_posts` is annotated as read-only

### Requirement: get_posts results are compact and paged
Each post returned by `get_posts` SHALL have its ID, title, source, published time in the account time zone, an excerpt of at most 200 characters, its link and whether it is starred, and SHALL have no full text or markup. Results SHALL be paged with a documented default of 20 and a maximum of 50 per page, and SHALL say whether more follow.

#### Scenario: Paging
- **WHEN** 45 posts match and the page size is 20
- **THEN** the first call returns 20 and says more follow, and page 3 returns 5

#### Scenario: Long description
- **WHEN** a post's description has 2000 characters with HTML
- **THEN** the excerpt has at most 200 characters of plain text

### Requirement: Tool mark_posts
`mark_posts` SHALL star or unstar up to 50 posts by ID, given the action `star` or `unstar`, with the same effects and limits as starring in the web interface. It SHALL return one result per ID, `ok` or an error with a code (`NOT_FOUND`, `LIMIT_REACHED`), and process the other IDs when one fails. Starring a post that is already starred, and unstarring one that is not, SHALL succeed without change.

#### Scenario: Batch with a failure
- **WHEN** a client stars three posts, one of which does not exist
- **THEN** two are starred, the result lists `ok`, `ok` and `NOT_FOUND`, and the call itself succeeds

#### Scenario: Same as the UI
- **WHEN** a post is starred with the tool
- **THEN** it appears in the starred view and counts toward the star limit as if it had been starred there

#### Scenario: Idempotent
- **WHEN** the same post is starred twice
- **THEN** it is starred once and both results are `ok`

### Requirement: Tool add_to_share_list
`add_to_share_list` SHALL add up to 50 starred posts by ID to the user's share list, with the same effects as the web interface, including the generation of a text per selected network. A post that is not starred SHALL fail with `NOT_STARRED` and a message to star it first with `mark_posts`. A post already on the list SHALL succeed without a duplicate. It SHALL return one result per ID and the new size of the list.

#### Scenario: Add
- **WHEN** a Pro user's client adds a starred post
- **THEN** it is on the share list and its texts are generated as when adding it in the web interface

#### Scenario: Not starred
- **WHEN** a client adds a post that is not starred
- **THEN** that ID fails with `NOT_STARRED`, naming `mark_posts`, and the list is unchanged

#### Scenario: Twice
- **WHEN** the same post is added twice
- **THEN** the list holds it once and both results are `ok`

### Requirement: Tool create_digest
`create_digest` SHALL create one digest with the fields of the Digest menu: name, frequency, weekday for weekly, hour, tags and AI summary. The frequency SHALL be `daily`, `weekdays` or `weekly`, and its schema SHALL name all three. Its times SHALL be read in the account time zone. A digest created this way SHALL appear in the Digest menu at once. A failure SHALL name the field or the limit so that the client can correct the call.

#### Scenario: Create
- **WHEN** a Pro user with a verified email creates "Morning Briefing", daily, 07:00, tags `tech` and `news`
- **THEN** the digest exists, switched on, and the Digest menu shows it

#### Scenario: Weekdays
- **WHEN** a Pro user creates "Working week", weekdays, 08:00
- **THEN** the digest exists with frequency `weekdays`, is due Monday to Friday at 08:00 in the account time zone, and `list_digests` returns it with that frequency

#### Scenario: Starter
- **WHEN** a Starter user calls `create_digest`
- **THEN** it fails with `PLAN_UPGRADE_REQUIRED` and the message that the digest is part of Pro, and nothing is created

#### Scenario: Eleventh digest
- **WHEN** a user with ten digests calls `create_digest`
- **THEN** it fails with `LIMIT_REACHED` naming the maximum of ten

#### Scenario: Unknown tag
- **WHEN** a client passes a tag no feed of the user has
- **THEN** it fails naming the tag and listing the user's tags

#### Scenario: Duplicate name
- **WHEN** a client passes the name of an existing digest
- **THEN** it fails with a message that the name is already used

### Requirement: create_digest follows the digest rules
`create_digest` SHALL apply the rules of the Digest menu: a unique name of 1 to 50 characters, an hour from 0 to 23, tags that exist on the user's feeds, at most ten digests, a verified email, the digest in the user's plan, and the AI summary only with the AI plan and a set up provider.

#### Scenario: Unverified email
- **WHEN** a Pro user without a verified email calls `create_digest`
- **THEN** it fails with a message to confirm an email address in Account first

#### Scenario: AI summary without a provider
- **WHEN** a client asks for the AI summary and the user has no AI provider set up
- **THEN** it fails naming the AI menu, and no digest is created

### Requirement: Tool descriptions and annotations
Every tool SHALL have a short description and a strictly typed input schema with documented limits and accepted values. The tools that only read (`get_posts`, `search_posts`, `get_post`, `get_new_count`, `list_feeds`, `list_tags`, `list_share_list`, `list_digests`) SHALL be annotated read-only; the tools that change data SHALL not be, and the ones that delete SHALL be annotated destructive. Errors SHALL be tool results that say what was wrong and how to correct the call, not protocol errors.

#### Scenario: Annotations
- **WHEN** a client lists the tools
- **THEN** the eight reading tools are read-only, `mark_posts`, `add_to_share_list` and `create_digest` are not, and `remove_from_share_list` and `delete_digest` are destructive

#### Scenario: Recoverable error
- **WHEN** a client calls `mark_posts` with an action `read`
- **THEN** the result says that the accepted actions are `star` and `unstar`

### Requirement: Tools list feeds and tags
`list_feeds` SHALL return the feeds the user follows with ID, name, tags and whether the feed is hidden on the home page. `list_tags` SHALL return the tags of those feeds with the number of feeds that have each. Both SHALL return only the user's own data.

#### Scenario: Feeds
- **WHEN** a user following three feeds, one of them hidden, calls `list_feeds`
- **THEN** it returns all three with their tags and marks the hidden one

#### Scenario: Tags
- **WHEN** two feeds have the tag `news` and one has `tech`
- **THEN** `list_tags` returns `news` with 2 and `tech` with 1

### Requirement: Tool search_posts
`search_posts` SHALL find posts of the user's feeds whose title or description contains all of up to five search words of at least two characters each, ignoring case, optionally limited by a first and a last day (accepted forms as for `get_posts`, in the account time zone), by feed, by tag and for starred posts only. It SHALL return newest first, in the compact form and with the paging of `get_posts`. A search word SHALL be matched as plain text, never as a pattern.

#### Scenario: Two words
- **WHEN** a user searches for `rust async`
- **THEN** only posts whose title or description contains both words are returned

#### Scenario: Date range
- **WHEN** a user searches `kubernetes` from `last monday` to `today`
- **THEN** only matching posts of those days, in the account time zone, are returned

#### Scenario: Pattern characters
- **WHEN** a client searches for `100%_`
- **THEN** the characters are matched literally and the search does not return every post

#### Scenario: Too short
- **WHEN** a client searches for a single character
- **THEN** the tool fails with a message that words need at least two characters

### Requirement: Tool get_post
`get_post` SHALL return one post by ID with its title, source, feed, published time in the account time zone, link, whether it is starred and whether it is on the share list, and its description as plain text of at most 2000 characters. It SHALL NOT call the AI provider.

#### Scenario: One post
- **WHEN** a client asks for a post of the user's feeds
- **THEN** the post is returned with its description as plain text of at most 2000 characters

#### Scenario: Not the user's post
- **WHEN** a client asks for an ID that only exists in another user's feeds
- **THEN** the result is `NOT_FOUND`

### Requirement: Tool get_new_count
`get_new_count` SHALL return how many posts of the user's feeds were first seen since a point in time, in total and for each of the ten feeds with the most. The start SHALL be an ISO 8601 date or time, or `today`, `yesterday` (their start in the account time zone), `N hours ago` or `N days ago`, by default 24 hours ago, and the count MAY be limited by tag. It SHALL be cheap: it returns counts, not posts.

#### Scenario: Default
- **WHEN** a client calls `get_new_count` without arguments
- **THEN** it returns the number of posts first seen in the last 24 hours and the feeds with the most

#### Scenario: Since yesterday
- **WHEN** a user in `Europe/Berlin` asks for `yesterday`
- **THEN** posts first seen since yesterday 00:00 Berlin time are counted

#### Scenario: No read state
- **WHEN** a client looks for an unread count
- **THEN** the tool description explains that "new" means first seen since a point in time, because the application does not track what was read

### Requirement: Tools manage the share list
`list_share_list` SHALL return the user's share list, newest first, with a share ID, title, link, source, when it was added and, per network, the status and the text up to 1000 characters. `remove_from_share_list` SHALL remove up to 50 entries by share ID with the effects of the web interface, return one result per ID and succeed without change for an ID that is no longer on the list. Both SHALL need the plan's share list feature.

#### Scenario: List
- **WHEN** a Pro user with three entries calls `list_share_list`
- **THEN** it returns the three with their texts' statuses and texts

#### Scenario: Remove
- **WHEN** a client removes two entries by share ID, one of which is already gone
- **THEN** both results are `ok` and the list has one entry fewer

#### Scenario: Another user's entry
- **WHEN** a client removes a share ID of another user's list
- **THEN** the result is `NOT_FOUND` and that list is unchanged

### Requirement: Tools list and delete digests
`list_digests` SHALL return the user's digests with ID, name, frequency, weekday, hour, tags, AI summary and whether they are switched on, with the account time zone. `delete_digest` SHALL delete one digest by ID, with its delivery history, as the Digest menu does. Both SHALL work on every plan.

#### Scenario: List
- **WHEN** a user with two digests calls `list_digests`
- **THEN** both are returned with their settings and the time zone their hours refer to

#### Scenario: Delete
- **WHEN** a client deletes a digest by ID
- **THEN** it disappears from the Digest menu and is no longer sent

#### Scenario: Unknown digest
- **WHEN** a client deletes an ID that is not the user's
- **THEN** the result is `NOT_FOUND` and nothing is deleted

### Requirement: Tool calls are logged without content
Each tool call SHALL be logged with the tool name, the time, the user's account ID and whether it succeeded. The log SHALL contain no token and no post content.

#### Scenario: Log line
- **WHEN** a client calls `get_posts`
- **THEN** the log has one line with the tool name, account ID, time and outcome, and nothing from the posts
