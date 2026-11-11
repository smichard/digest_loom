# Spec Delta

## ADDED Requirements

### Requirement: Custom links are exported
The export SHALL contain the user's custom links, each with the post's link, its label, its URL and its place in the order.

#### Scenario: Export with links
- **WHEN** a user with two custom links on one post downloads their data
- **THEN** the file lists both with the post's link, label, URL and order
