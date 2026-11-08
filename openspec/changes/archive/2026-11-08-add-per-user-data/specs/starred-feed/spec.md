# Spec Delta

## Purpose

Each user's `/favorites` feed contains only their own stars.

## ADDED Requirements

### Requirement: The starred feed belongs to the token owner
`/favorites?token=…` SHALL contain only the starred posts of the user who owns the token.

#### Scenario: Two users
- **WHEN** user A has starred two posts, user B one, and user B's token is requested
- **THEN** the feed contains only user B's post
