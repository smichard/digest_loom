# Design

## Context

`Settings.vue` renders the AI menu as `<McpBlock v-if="section === 'ai' && mcp">` followed by the provider `<form>`. `McpBlock.vue` has an `<h2 class="font-bold">` and sits in a `max-w-2xl` section; the form starts with a plain `text-sm text-muted` sentence and no heading. `McpBlock` is hidden when the operator sets `MCP_ENABLED=false` (`mcp` is null). The Cursor snippet comes from `cursorSnippet` in `resources/js/mcp.js`, used only by `McpBlock.vue` and `tests/js/mcp.test.js`. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- Two equal-weight headlines that make MCP and the AI provider read as separate things.
- No Cursor anywhere in the UI, README or spec text.

**Non-Goals:**
- A new component, tabs or a redesign of the AI menu.
- Changing any field, request or saved value.

## Decisions

- **Headline wording:** "Connect an AI assistant - MCP" (the user's wording, replacing the parenthesis) and "Set up AI provider". A plain hyphen, as written in the request.
- **Style:** both are `<h2>` with the same classes, a step larger than the current `font-bold` body-size heading (for example `text-lg font-bold`, using the existing heading font token if the other pages' `h2` use one; match them). The provider form gets `id` + `aria-labelledby` like the MCP section does.
- **Divider:** a top border with spacing on the provider form (`border-t border-line pt-8`), applied only when the MCP block is shown (`mcp` is set), so the operator-off case has no stray line at the top. The existing colour token for lines is used, no new hex values (the `noHardcodedColours` test).
- **Placement:** the headline goes inside the form, directly above the existing "The provider, model and API key ..." sentence, which is kept word for word.
- **Cursor removal:** delete the `cursorSnippet` export and its tests, drop the entry from `snippets`. With one snippet, the "Set up your client" block keeps its label "Claude Desktop". The intro becomes "Ask Claude or any other MCP client about your feeds ...". README and the `mcp-server` spec say "any MCP client" and the `mcp.json` example for Cursor is deleted.

## Risks / Trade-offs

- Users of Cursor lose a ready snippet; they can still adapt the URL and `Authorization` header shown in the block. Accepted by the request.
- The exact heading classes depend on what the other settings pages use; the implementation should look at neighbouring `h2`s before choosing.
