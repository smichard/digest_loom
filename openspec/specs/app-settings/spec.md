# app-settings Specification

## Purpose
Lets an operator change how the installation looks and behaves from a settings page in the app, instead of editing environment variables or files on the host, with changes kept across container restarts.

## Requirements

### Requirement: Settings page at /settings
The application SHALL serve a settings page at `/settings`. Its layout SHALL match the list, card, compact and grid views. A left pane holds a menu. The content of the selected menu is shown to the right of it, or below the menu on narrow screens. The page SHALL offer the menus `General` and `Feeds`, with `General` selected on first open. The page SHALL work under a proxy sub-path like the other pages. The page SHALL NOT show a `« Back` link; the main navigation leads back to the posts.

#### Scenario: Open settings
- **WHEN** a reader opens `/settings`
- **THEN** the left pane lists `General` and `Feeds` and the right side shows the General settings

#### Scenario: Switch menu
- **WHEN** a reader selects `Feeds` in the left pane
- **THEN** the right side shows the feed list, `Feeds` is marked as selected, and the URL identifies the menu so a reload shows it again

#### Scenario: Back to the posts
- **WHEN** a reader is on the settings page
- **THEN** no `« Back` link is shown, and the `Posts` item of the main navigation leads to the posts home page

### Requirement: Settings page is reachable from the posts views
The navigation of the list, card, compact and grid views (the sidebar on desktop, the bottom bar on a phone) and the flip view drawer SHALL each contain a link to the settings page.

#### Scenario: From the sidebar
- **WHEN** a reader clicks `Settings` in the sidebar of the list view
- **THEN** the settings page opens

#### Scenario: From the bottom bar
- **WHEN** a reader taps `Settings` in the bottom bar at phone width
- **THEN** the settings page opens

#### Scenario: From the flip drawer
- **WHEN** a reader opens the flip view drawer and clicks `Settings`
- **THEN** the settings page opens

### Requirement: General settings offer theme, dark background and auto-advance
The General menu SHALL offer these settings, each showing its current effective value:
- The theme, as a choice of `System`, `Light` and `Dark`. Each option's label SHALL be centred, horizontally and vertically, inside its box at every screen width.
- The dark background colour, as a colour picker plus an option to use the default.
- Auto-advance on or off.
- The auto-advance interval, as a choice of 10 s, 15 s, 30 s, 45 s, 1 min and 2 min, with 30 s as the default.

#### Scenario: Current values shown
- **WHEN** `APP_THEME=dark` is set, nothing is saved, and a reader opens the General menu
- **THEN** the theme choice shows `Dark`, auto-advance shows off and the interval shows 30 s

#### Scenario: Interval choices
- **WHEN** a reader opens the interval choice
- **THEN** exactly the options 10 s, 15 s, 30 s, 45 s, 1 min and 2 min are offered

#### Scenario: Theme labels centred on a phone
- **WHEN** a reader opens the General menu at phone width
- **THEN** the labels `System`, `Light` and `Dark` are each centred inside their box

### Requirement: General settings are saved on the server
Saving the General menu SHALL store the values on the server and apply them to every page and every device from the next page load. The settings page itself SHALL show the new theme and background right after saving. The server SHALL reject values outside the offered choices, or a colour that is not `#rgb` or `#rrggbb`, and keep the previous values. Choosing the default dark background SHALL remove the saved colour.

#### Scenario: Save theme
- **WHEN** a reader selects `Light` and saves
- **THEN** the settings page and every page loaded afterwards, on any device, use the light theme

#### Scenario: Invalid interval rejected
- **WHEN** a save request sends an auto-advance interval of 7 seconds
- **THEN** the request is rejected with a validation error and the stored interval is unchanged

#### Scenario: Back to default background
- **WHEN** a dark background was saved and a reader chooses the default and saves
- **THEN** the dark background falls back to `APP_DARK_BACKGROUND`, or to the built-in default when that is unset

### Requirement: Saved settings survive a container restart
General settings SHALL be stored in the application database within the storage directory, and feeds in the feeds file. Restarting or recreating the container with the same storage volume SHALL keep all saved settings and feeds.

#### Scenario: Container recreated
- **WHEN** the theme was saved as `Dark`, the interval as 45 s and a feed was added, and the container is recreated with the same `/app/storage` volume
- **THEN** the theme is dark, the interval is 45 s and the added feed is listed

### Requirement: Settings changes are protected against cross-site requests
Requests that change settings or feeds SHALL require the site's CSRF token. A request without it SHALL be rejected and change nothing. The settings page SHALL have no login, like the rest of the application.

#### Scenario: Forged request
- **WHEN** a request to save settings arrives without the CSRF token
- **THEN** it is rejected and the stored settings are unchanged

### Requirement: Social Networks menu
The settings page's left pane SHALL list a `Social Networks` menu. Selecting it SHALL show the networks, the Mastodon instance and the instructions per network on the right, mark `Social Networks` as selected, and give it its own URL (`/settings/social`) so a reload shows it again. It SHALL hold no provider, model or API key control.

#### Scenario: Menu order
- **WHEN** a reader opens `/settings`
- **THEN** the `Social Networks` menu is listed where "Menus are listed in a fixed order" places it, and no longer directly below `Feeds`

#### Scenario: Open the Social Networks menu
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
