## ADDED Requirements

### Requirement: No link back to the settings
The admin console SHALL NOT show a `« Settings` link in its left pane; the main navigation leads to the settings.

#### Scenario: Open the console
- **WHEN** an admin opens `/admin`
- **THEN** the left pane shows no `« Settings` link, and the `Settings` item of the main navigation leads to the settings page
