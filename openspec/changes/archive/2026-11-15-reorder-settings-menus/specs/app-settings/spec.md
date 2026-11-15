## RENAMED Requirements

- FROM: `### Requirement: Social Media menu below Feeds`
- TO: `### Requirement: Social Networks menu`

- FROM: `### Requirement: AI menu below Social Media`
- TO: `### Requirement: AI menu`

## MODIFIED Requirements

### Requirement: Social Networks menu
The settings page's left pane SHALL list a `Social Networks` menu. Selecting it SHALL show the networks, the Mastodon instance and the instructions per network on the right, mark `Social Networks` as selected, and give it its own URL (`/settings/social`) so a reload shows it again. It SHALL hold no provider, model or API key control.

#### Scenario: Menu order
- **WHEN** a reader opens `/settings`
- **THEN** the `Social Networks` menu is listed where "Menus are listed in a fixed order" places it, and no longer directly below `Feeds`

#### Scenario: Open the Social Media menu
- **WHEN** a reader selects `Social Networks` and then reloads the page
- **THEN** the networks and instructions are shown and `Social Networks` is marked as selected

#### Scenario: Nothing of the AI menu left behind
- **WHEN** a reader opens the Social Networks menu
- **THEN** it shows no provider, model or API key field, and no heading, divider or hint that belonged to them

#### Scenario: Old name gone
- **WHEN** a reader opens the settings page
- **THEN** no menu, title or hint is called `Social Media`

### Requirement: Settings are saved per user
The General and Social Networks menus SHALL save their values for the signed-in user only. A value the user hasn't saved SHALL fall back to the environment variable (`APP_THEME`, `APP_DARK_BACKGROUND`) and then to the built-in default.

#### Scenario: Different themes
- **WHEN** user A saves the theme `Dark` and user B has saved nothing, with `APP_THEME=light`
- **THEN** user A gets the dark theme and user B the light theme

#### Scenario: Auto-advance per user
- **WHEN** user A switches on auto-advance at 30 s
- **THEN** flip view turns pages automatically for user A only

### Requirement: AI menu
The settings page's left pane SHALL list an `AI` menu, on every plan, with its own URL (`/settings/ai`). It SHALL show the MCP server block first, unless the operator switched MCP off, and below it the provider, model and API key of the user's AI provider. A link to the former place of these settings, `/settings/ai` from a bookmark or an older email, SHALL open the AI menu.

#### Scenario: Open the AI menu
- **WHEN** a reader selects `AI` and then reloads the page
- **THEN** the MCP server block is shown above the provider settings and `AI` is marked as selected

#### Scenario: Every plan
- **WHEN** a Starter user opens the settings page
- **THEN** the `AI` menu is listed and opens

#### Scenario: Old link
- **WHEN** a reader opens a bookmark to `/settings/ai`
- **THEN** the AI menu opens and shows the provider, model and key settings

## ADDED Requirements

### Requirement: Menus are listed in a fixed order
The settings page's left pane SHALL list the menus in this order, top to bottom: `Feeds`, `Favorites`, `Digest`, `Social Networks`, `Newsletter`, `AI`, `Plan`, `General`, `Account`, followed by `Admin` for administrators. A menu the installation or plan does not offer SHALL be left out without changing the order of the others. Menu URLs SHALL NOT change, and `/settings` SHALL keep opening `General`.

#### Scenario: Order for an administrator
- **WHEN** an administrator on an installation that offers every menu opens the settings page
- **THEN** the left pane lists `Feeds`, `Favorites`, `Digest`, `Social Networks`, `Newsletter`, `AI`, `Plan`, `General`, `Account` and `Admin`, in that order

#### Scenario: Menu not offered
- **WHEN** a reader opens the settings page on an installation without email digests
- **THEN** `Digest` is not listed and the other menus keep their relative order

#### Scenario: Landing menu unchanged
- **WHEN** a reader opens `/settings`
- **THEN** the `General` menu is shown and marked as selected
