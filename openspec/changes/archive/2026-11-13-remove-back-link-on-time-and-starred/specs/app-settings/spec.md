## MODIFIED Requirements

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
