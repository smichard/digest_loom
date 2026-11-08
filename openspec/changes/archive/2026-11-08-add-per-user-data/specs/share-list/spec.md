# Spec Delta

## Purpose

Each user has their own share list, and their posts are drafted with their own AI settings and key.

## ADDED Requirements

### Requirement: The share list is per user
Adding, editing, retrying and removing share list entries, and the share view, SHALL apply to the signed-in user only. Only the user's own starred posts SHALL be addable.

#### Scenario: Own list only
- **WHEN** user A adds a post to their share list and user B opens `/share`
- **THEN** user B doesn't see it

#### Scenario: Another user's star
- **WHEN** user B sends `POST /share` with the URL of a post only user A has starred
- **THEN** the request is rejected as "not starred" and nothing is added

### Requirement: Generation uses the owner's AI settings
The background generation of a share text SHALL use the provider, endpoint, model, API key and instructions of the user who owns the share list entry.

#### Scenario: Two keys
- **WHEN** user A has an OpenAI key and user B an Anthropic key, and both add a post
- **THEN** user A's text is requested from OpenAI with user A's key, and user B's from Anthropic with user B's key

#### Scenario: Owner without a key
- **WHEN** user B has no AI settings and adds a post, while user A has a saved key
- **THEN** user B's entry fails with "Set up an AI provider in Settings → Social Media." and user A's key is not used
