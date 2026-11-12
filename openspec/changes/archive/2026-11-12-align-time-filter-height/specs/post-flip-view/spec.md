# Spec Delta

## ADDED Requirements

### Requirement: Drawer controls are aligned
In the flip view's drawer the view selector, the search field and the time filter SHALL be stacked at the full width of the drawer and SHALL all be exactly the same height. The view selector's icons SHALL share its width in equal parts. Each time filter option SHALL be shown on a single line.

#### Scenario: Equal height
- **WHEN** a user opens the drawer in flip view and the three controls are measured
- **THEN** the view selector, the search field and the time filter have the same height, in the light and the dark theme

#### Scenario: Icons spread
- **WHEN** a user opens the drawer
- **THEN** the five view icons are equally wide and together fill the width of the drawer, with the selector's right edge in line with the search field's

#### Scenario: One line
- **WHEN** a user opens the drawer
- **THEN** `7 days` and `30 days` are each on one line
