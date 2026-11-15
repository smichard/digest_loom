## MODIFIED Requirements

### Requirement: Tool create_digest
`create_digest` SHALL create one digest with the fields of the Digest menu: name, frequency (`daily`, `weekdays` or `weekly`), weekday for weekly, hour, tags and AI summary. Its times SHALL be read in the account time zone. A digest created this way SHALL appear in the Digest menu at once. A failure SHALL name the field or the limit so that the client can correct the call.

#### Scenario: Create
- **WHEN** a Pro user with a verified email creates "Morning Briefing", daily, 07:00, tags `tech` and `news`
- **THEN** the digest exists, switched on, and the Digest menu shows it

#### Scenario: Create weekdays
- **WHEN** a Pro user with a verified email creates "Work Briefing" with the frequency `weekdays`, 07:00, and no weekday
- **THEN** the digest exists, switched on, and the Digest menu shows it as "Weekdays"

#### Scenario: Starter
- **WHEN** a Starter user calls `create_digest`
- **THEN** it fails with `PLAN_UPGRADE_REQUIRED` and the message that the digest is part of Pro, and nothing is created

#### Scenario: Eleventh digest
- **WHEN** a user with ten digests calls `create_digest`
- **THEN** it fails with `LIMIT_REACHED` naming the maximum of ten

#### Scenario: Unknown tag
- **WHEN** a client passes a tag no feed of the user has
- **THEN** it fails naming the tag and listing the user's tags

#### Scenario: Duplicate name
- **WHEN** a client passes the name of an existing digest
- **THEN** it fails with a message that the name is already used
