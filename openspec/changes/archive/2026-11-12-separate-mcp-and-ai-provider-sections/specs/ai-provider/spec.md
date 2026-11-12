# Spec Delta

## ADDED Requirements

### Requirement: The AI provider form is a section of its own
The AI menu SHALL present the MCP block and the AI provider form as two separate sections. The provider form SHALL begin with the headline "Set up AI provider", placed directly above the sentence that says the provider, model and API key write the share list texts and the digest summary, in the same heading style as the MCP block's headline, and SHALL be set off from the MCP block by a visible divider.

#### Scenario: Two headlines
- **WHEN** a user opens the AI menu
- **THEN** "Connect an AI assistant - MCP" heads the MCP block and "Set up AI provider" heads the provider form, with a divider between them

#### Scenario: MCP switched off by the operator
- **WHEN** the operator has turned MCP off and a user opens the AI menu
- **THEN** only the "Set up AI provider" section is shown, without a divider above it
