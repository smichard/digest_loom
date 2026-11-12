# Spec Delta

## MODIFIED Requirements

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
