# Spec Delta

## ADDED Requirements

### Requirement: The share list needs a plan with sharing
While billing is active, the share list SHALL be available only on a plan that includes sharing. On another plan, the share list link and the starred posts' share buttons SHALL be absent, and `/share` SHALL show the upgrade note "The share list is part of <paid plan name>." with a link to the Plan menu instead of the entries. Without billing, every account SHALL have the share list.

#### Scenario: Starter
- **WHEN** billing is active and a Starter user opens the starred view
- **THEN** no share button and no share list link is shown

#### Scenario: Share view on Starter
- **WHEN** a Starter user opens `/share`
- **THEN** the page shows "The share list is part of Pro." with a link to the Plan menu, and no entries

#### Scenario: Pro
- **WHEN** a Pro user opens the starred view
- **THEN** each starred post has its share button and the share list link is shown

#### Scenario: Self-hosted
- **WHEN** billing is not active
- **THEN** every account has the share list

### Requirement: Share list changes are refused without sharing
On a plan without sharing, adding an entry, editing a text and generating or retrying a text SHALL be refused with the upgrade note, and nothing SHALL change. Removing an entry SHALL still be allowed. The entries and their texts SHALL be kept untouched.

#### Scenario: Refused request
- **WHEN** a Starter user sends a request to add a starred post, edit a text or retry a text
- **THEN** it is refused with "The share list is part of Pro." and nothing changes

#### Scenario: Removing still works
- **WHEN** a Starter user who kept entries from Pro sends a request to remove one
- **THEN** the entry is removed
