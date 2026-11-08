# Spec Delta

## Purpose

General settings are saved per user. Environment variables remain the defaults.

## ADDED Requirements

### Requirement: Settings are saved per user
The General and Social Media menus SHALL save their values for the signed-in user only. A value the user hasn't saved SHALL fall back to the environment variable (`APP_THEME`, `APP_DARK_BACKGROUND`) and then to the built-in default.

#### Scenario: Different themes
- **WHEN** user A saves the theme `Dark` and user B has saved nothing, with `APP_THEME=light`
- **THEN** user A gets the dark theme and user B the light theme

#### Scenario: Auto-advance per user
- **WHEN** user A switches on auto-advance at 30 s
- **THEN** flip view turns pages automatically for user A only
