## MODIFIED Requirements

### Requirement: The owner writes a short description
The Newsletter settings menu SHALL have a multi-line description field, which is the newsletter's introduction, with a live character count against its limit of 1000 characters. It SHALL accept the Markdown subset of `markdown-text` and SHALL be rendered on the public page in the web context. A new save over the limit SHALL be refused with a message naming the limit. A longer text saved before this limit SHALL be kept and shown until it is edited. An empty description SHALL be left out of the page.

#### Scenario: Counter
- **WHEN** the owner has typed 120 characters
- **THEN** the field shows `120 / 1000`

#### Scenario: Between the old and the new limit
- **WHEN** the owner saves a description of 281 to 1000 characters
- **THEN** it is saved and the public page shows it

#### Scenario: Too long
- **WHEN** the owner saves a description of 1001 characters
- **THEN** it is refused with "The description can have at most 1000 characters." and nothing changes

#### Scenario: Earlier long text
- **WHEN** a description of 1500 characters was saved before and the owner saves another setting without editing it
- **THEN** the description is unchanged and the public page shows it

#### Scenario: Empty
- **WHEN** the description is empty
- **THEN** the public page shows no description block

#### Scenario: Markdown
- **WHEN** the description is `Notes on **the cloud**`
- **THEN** the public page shows "the cloud" in bold, and the page's meta description says "Notes on the cloud"
