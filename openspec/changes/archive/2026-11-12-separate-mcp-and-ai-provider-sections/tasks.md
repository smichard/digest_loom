# Tasks

## 1. Remove Cursor

- [x] 1.1 Delete `cursorSnippet` from `resources/js/mcp.js`, its tests from `tests/js/mcp.test.js` and its import and entry in `McpBlock.vue`; reword the intro to "Ask Claude or any other MCP client ..."; verify `grep -rni cursor resources tests` finds nothing about the client (CSS `cursor-pointer` and similar are fine) and `npx vitest run` passes
- [x] 1.2 Remove the Cursor mentions from `README.md` (feature list, Settings description, MCP Server section including the `mcp.json` example and "Cursor takes the URL ..." sentence); verify `grep -n Cursor README.md` finds nothing

## 2. Two headlines

- [x] 2.1 In `McpBlock.vue` change the headline to "Connect an AI assistant - MCP" in the shared heading style; verify it renders as the section's `aria-labelledby` target
- [x] 2.2 In `Settings.vue` add `<h2>` "Set up AI provider" in the same style directly above the "The provider, model and API key ..." sentence, link it with `aria-labelledby`, and add the divider (`border-t`, spacing) to the form only when `mcp` is set; verify with the local browser (see `local-browser-testing` memory) that both headlines are visible and equal in weight, the divider shows between them, and with `MCP_ENABLED=false` only the provider section shows, with no divider, in light, dark and at phone width

## 3. Checks and wrap-up

- [x] 3.1 Run `npx vitest run`, `npm run build`, `php artisan test` (only the two known local `.env` failures expected) and `vendor/bin/phpstan analyse --memory-limit=1G`; verify they pass
- [x] 3.2 Run `openspec validate separate-mcp-and-ai-provider-sections --strict`, then archive with the spec sync; verify `openspec validate --specs` passes, the `mcp-server` spec has no Cursor and the `ai-provider` spec has the new requirement
