# Spec Delta

## MODIFIED Requirements

### Requirement: View selector has a stable position
The view selector SHALL be shown at the right end of the posts toolbar (desktop), and in the filter control of the mobile header, and its position SHALL be the same for every view (card, grid, list, compact) at a given viewport size.

#### Scenario: Switching views does not move the selector
- **WHEN** the user is on the posts page with the card view and clicks the list, grid and compact buttons in turn
- **THEN** the view selector stays at the same screen position after each click

#### Scenario: Aligned to the posts column edge
- **WHEN** the posts page is shown in any view on a desktop-width viewport
- **THEN** the view selector sits at the right end of the toolbar, aligned with the right edge of the reading area, not with the edge of the post list

#### Scenario: Narrow viewport
- **WHEN** the posts page is shown on a mobile-width viewport and the user switches views
- **THEN** the view selector stays in the same place in the header's filter control and does not move
