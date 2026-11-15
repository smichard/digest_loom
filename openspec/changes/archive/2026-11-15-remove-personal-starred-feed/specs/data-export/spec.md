## MODIFIED Requirements

### Requirement: Secrets stay out of the export
The export SHALL NOT contain the AI API key or any session or sign-in token, and SHALL NOT include image files.

#### Scenario: Saved API key
- **WHEN** a user with a saved AI API key downloads their data
- **THEN** the file contains their AI provider, endpoint, model and prompt, and does not contain the key in any form
