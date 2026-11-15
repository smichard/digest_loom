# Spec Delta

## Purpose

Provides the curated list of public feeds, grouped by topic, from which onboarding makes its recommendations.

## ADDED Requirements

### Requirement: A curated catalogue of public feeds
The application SHALL ship a catalogue of public RSS or Atom feeds grouped into topics. Each feed SHALL have a name, a feed URL with the `http` or `https` scheme, a one-line description and exactly one topic. Each topic SHALL have a name and at least three feeds.

#### Scenario: Complete entries
- **WHEN** the catalogue is loaded
- **THEN** every feed has a name, an `http` or `https` URL, a description and a known topic

#### Scenario: Thin topic
- **WHEN** a topic has fewer than three feeds
- **THEN** the catalogue is invalid and the validation test fails

### Requirement: The catalogue has no duplicates
A feed URL SHALL appear in the catalogue once, and topic names SHALL be unique.

#### Scenario: Duplicate URL
- **WHEN** two entries share a feed URL
- **THEN** the validation test fails

### Requirement: Catalogue feeds can be checked
A command SHALL fetch every catalogue feed and report the ones that do not answer with a parseable feed, without changing the catalogue or any account, and SHALL exit with a failure status when any feed is broken.

#### Scenario: Broken feed
- **WHEN** one catalogue URL returns 404 and the command runs
- **THEN** the command names that feed and its error and exits with a failure status

#### Scenario: All healthy
- **WHEN** every catalogue feed answers with a valid feed
- **THEN** the command reports success and exits normally

### Requirement: Catalogue requests follow the outbound rules
Fetching catalogue feeds, in the check command or when a followed feed is first refreshed, SHALL go through the same outbound request protections as any user-added feed.

#### Scenario: Blocked address
- **WHEN** a catalogue URL resolves to a private address
- **THEN** it is refused like any other feed URL
