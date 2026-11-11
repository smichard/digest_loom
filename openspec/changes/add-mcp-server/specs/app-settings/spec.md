# Spec Delta

## MODIFIED Requirements

### Requirement: Social Media menu below Feeds
The settings page's left pane SHALL list a `Social Media` menu directly below `Feeds`. Selecting it SHALL show the networks, the Mastodon instance and the instructions per network on the right, mark `Social Media` as selected, and give it its own URL (`/settings/social`) so a reload shows it again. It SHALL hold no provider, model or API key control.

#### Scenario: Menu order
- **WHEN** a reader opens `/settings`
- **THEN** the left pane lists `General`, `Feeds`, `Social Media` and `AI`, in that order, followed by the other menus the installation offers

#### Scenario: Open the Social Media menu
- **WHEN** a reader selects `Social Media` and then reloads the page
- **THEN** the networks and instructions are shown and `Social Media` is marked as selected

#### Scenario: Nothing of the AI menu left behind
- **WHEN** a reader opens the Social Media menu
- **THEN** it shows no provider, model or API key field, and no heading, divider or hint that belonged to them

## ADDED Requirements

### Requirement: AI menu below Social Media
The settings page's left pane SHALL list an `AI` menu directly below `Social Media`, on every plan, with its own URL (`/settings/ai`). It SHALL show the MCP server block first, unless the operator switched MCP off, and below it the provider, model and API key of the user's AI provider. A link to the former place of these settings, `/settings/ai` from a bookmark or an older email, SHALL open the AI menu.

#### Scenario: Open the AI menu
- **WHEN** a reader selects `AI` and then reloads the page
- **THEN** the MCP server block is shown above the provider settings and `AI` is marked as selected

#### Scenario: Every plan
- **WHEN** a Starter user opens the settings page
- **THEN** the `AI` menu is listed and opens

#### Scenario: Old link
- **WHEN** a reader opens a bookmark to `/settings/ai`
- **THEN** the AI menu opens and shows the provider, model and key settings
