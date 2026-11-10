# Spec Delta

## MODIFIED Requirements

### Requirement: The archive follows the newsletter's availability
The archive pages SHALL return 404 while the installation offers no newsletters, while the user's account is suspended, or while billing is active and the user's plan doesn't include newsletters. The archive's settings and each edition's published state SHALL be kept, so the archive is back unchanged after an upgrade. Deleting the account SHALL remove the archive.

#### Scenario: Suspended account
- **WHEN** the account of a newsletter with a public archive is suspended
- **THEN** its archive pages return 404

#### Scenario: Plan without newsletters
- **WHEN** a Publisher user with a public archive goes back to Pro
- **THEN** the archive pages return 404, and after upgrading to Publisher again they show the same published editions
