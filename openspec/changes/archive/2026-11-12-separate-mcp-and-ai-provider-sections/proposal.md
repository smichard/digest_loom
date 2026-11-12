# Proposal

## Why

The AI menu holds two unrelated things one under the other: the MCP block (lets an outside AI assistant work with your feeds) and the AI provider form (the provider, model and API key the app itself uses to write share texts and the digest summary). Today only the MCP block has a heading ("Connect an AI assistant (MCP)"); the provider form starts with a plain grey sentence, so it reads as a continuation of the MCP block. The MCP block also names Cursor in its text and shows a Cursor configuration snippet, which the user does not want.

## What Changes

- **Two headlines, one per part.** The MCP block keeps its headline, reworded to "Connect an AI assistant - MCP". The provider form gets its own headline, "Set up AI provider", placed directly above the sentence "The provider, model and API key that write the share list texts and the digest summary." Both headlines use the same, clearly visible heading style, and the second part starts with a visible divider so the two read as separate sections.
- **No Cursor.** The Cursor snippet is removed from the MCP block (and its helper `cursorSnippet` and tests, which nothing else uses). The Claude Desktop snippet stays. Text that names Cursor says "any MCP client" instead: the MCP block intro, the README (feature list, Settings description, MCP Server section including the `mcp.json` example) and the `mcp-server` spec.
- **Nothing else changes.** Token, URL, switch, regenerate, example prompts, the provider form fields and saving all stay as they are.

Out of scope: other clients' snippets, the MCP tools, and the provider form itself.

## Capabilities

### New Capabilities
<!-- None -->

### Modified Capabilities
- `mcp-server`: the MCP block shows a Claude Desktop snippet only and does not name Cursor; it has the headline "Connect an AI assistant - MCP".
- `ai-provider`: the provider form has the headline "Set up AI provider" above its description, visibly separate from the MCP block.

## Impact

- Frontend: `resources/js/Parts/McpBlock.vue` (headline, intro, snippets list), `resources/js/mcp.js` (remove `cursorSnippet`), `resources/js/Pages/Settings.vue` (new headline and divider above the provider form).
- Tests: `tests/js/mcp.test.js` loses the `cursorSnippet` tests.
- Docs: `README.md` mentions of Cursor.
- No backend, data or mail change.
