# Spec Delta

## Purpose

Requests to AI providers follow the same outbound rules as feed fetching.

## ADDED Requirements

### Requirement: AI requests use the outbound rules
Requests to the AI provider SHALL follow the `outbound-requests` rules. An `OpenAI compatible` endpoint on a non-public address SHALL only be reachable when it is allowlisted in `FETCH_ALLOWED_HOSTS`. Otherwise generation SHALL fail with a message that names the variable.

#### Scenario: Private endpoint not allowlisted
- **WHEN** the endpoint is `http://ollama:11434/v1`, `ollama` resolves to a private address, and `FETCH_ALLOWED_HOSTS` is empty
- **THEN** no request is sent, and the share list entry fails with "The AI endpoint's address is not allowed. Add it to FETCH_ALLOWED_HOSTS to use a local server."

#### Scenario: Endpoint pointing at internal services
- **WHEN** a user sets the endpoint to `http://10.0.0.5:6379/v1`
- **THEN** no request is sent
