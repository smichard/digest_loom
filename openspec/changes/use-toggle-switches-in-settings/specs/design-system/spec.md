# Spec Delta

## ADDED Requirements

### Requirement: Toggle switch for on/off settings
Every on/off setting on the settings page SHALL use one shared toggle switch instead of a native checkbox. The switch SHALL have rounded ends and a round knob that sits on the left when off and on the right when on. Existing default states SHALL not change.

#### Scenario: Off and on positions
- **WHEN** a setting is off, then switched on
- **THEN** the knob moves from the left end to the right end of the track

#### Scenario: No checkbox left on settings
- **WHEN** the settings page and its sections are inspected
- **THEN** every on/off setting is a toggle switch and no plain checkbox is shown

#### Scenario: Defaults kept
- **WHEN** the settings page opens with saved values
- **THEN** each toggle shows the same state its checkbox showed before

### Requirement: Toggle switch works in both themes
The toggle switch SHALL be built from design tokens. Its track and knob SHALL be told apart from each other and from the page in the light theme, the dark theme and a configured dark background, with a contrast of at least 3:1. It SHALL show the keyboard focus ring, a disabled state, and SHALL stay operable with the keyboard and by clicking its label.

#### Scenario: Light and dark themes
- **WHEN** the theme is switched between light and dark
- **THEN** the on and off states stay clearly visible in both

#### Scenario: Keyboard use
- **WHEN** a keyboard user focuses a toggle and presses Space
- **THEN** it switches and shows the focus ring

#### Scenario: Disabled toggle
- **WHEN** a setting is disabled
- **THEN** its toggle looks dimmed and does not react to clicks
