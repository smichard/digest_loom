# starter-feeds Specification

## Purpose
Gives every newly created account a few ready-made feeds, once, so the application shows real content from the first visit instead of an empty screen, and lets the operator choose which feeds those are.

## Requirements

### Requirement: New accounts get the starter feeds
When an account is created, at its first sign-in by any method, the application SHALL add the installation's starter feeds to it in the background, in the configured order. Seeding SHALL NOT delay or break the sign-in.

#### Scenario: First OIDC sign-in
- **WHEN** a person signs in through OIDC for the first time and their account is created
- **THEN** the sign-in completes at once and the three default feeds appear in their feed list within moments

#### Scenario: First local sign-in
- **WHEN** the local account signs in for the first time
- **THEN** it gets the same three feeds

#### Scenario: Seeding fails
- **WHEN** the background job cannot run or fails
- **THEN** the sign-in and the account work as for any new account with no feeds

### Requirement: The default starter feeds
Unless the operator changes the list, the starter feeds SHALL be Ars Technica (`https://feeds.arstechnica.com/arstechnica/index`), TechCrunch Artificial Intelligence (`https://techcrunch.com/tag/artificial-intelligence/feed/`) and MIT News Computers (`https://news.mit.edu/topic/mitcomputers-rss.xml`), in that order, each with the tag `recommended`.

#### Scenario: Names and tags
- **WHEN** a new account is seeded with the default list
- **THEN** its feeds are named "Ars Technica", "TechCrunch Artificial Intelligence" and "MIT News Computers", each tagged `#recommended`, and a filter on `#recommended` shows all three

### Requirement: Seeding happens once per account
An account SHALL be seeded at most once, whatever the user does afterwards. Feeds the user deletes SHALL NOT be added again at a later sign-in or by any later run. Accounts that existed before this feature SHALL NOT be changed.

#### Scenario: Deleted feeds stay deleted
- **WHEN** a seeded user deletes one or all three feeds and signs in again
- **THEN** no feed is added

#### Scenario: Existing accounts
- **WHEN** the application is updated and a user who signed up earlier, with or without feeds, signs in
- **THEN** their feed list is unchanged and no job is queued for them

#### Scenario: Deleted and recreated account
- **WHEN** a user deletes their account and later signs up again
- **THEN** the new account is seeded, as it is a new account

### Requirement: Seeding is idempotent
Running the seeding more than once for an account, because of a retry, two jobs or two sign-in events, SHALL leave each starter feed in the account once.

#### Scenario: Double run
- **WHEN** the seeding job for one account runs twice at the same time
- **THEN** the account has each starter feed once

#### Scenario: Already followed
- **WHEN** the user already follows one of the starter feed URLs when the job runs
- **THEN** that feed is not added a second time and the others are added

### Requirement: Seeding respects the plan's feed limit
Seeding SHALL add no more feeds than the account's plan allows, counting the feeds the account already follows, and SHALL add them in the configured order. Seeded feeds SHALL count toward the limit like any other.

#### Scenario: Starter plan
- **WHEN** a new account is on a plan that allows three feeds and the list has three
- **THEN** all three are added and the account is at its limit

#### Scenario: Lower limit
- **WHEN** a new account's limit is two feeds
- **THEN** only the first two starter feeds are added

#### Scenario: No limit
- **WHEN** the account's plan has no feed limit
- **THEN** every starter feed is added

### Requirement: Starter feeds are ordinary feeds
A seeded feed SHALL be an ordinary feed of the account: it SHALL appear in the Feeds menu and the home page, and the user SHALL be able to rename, tag, hide and delete it, and its posts SHALL flow through the same views, stars, share list, digests and newsletters as any other feed's posts.

#### Scenario: Edit and delete
- **WHEN** a user renames a seeded feed, changes its tags and deletes another seeded feed
- **THEN** both changes are saved like for any feed

#### Scenario: Shared fetching
- **WHEN** another user already follows one of the starter feed URLs
- **THEN** the new account follows the same feed and no second copy of its posts is fetched

### Requirement: Starter feeds are fetched at once
After seeding, each new feed that was never fetched SHALL be fetched in the background, so its first posts appear soon. A feed that cannot be fetched SHALL show its error through the existing feed status and be retried by the normal feed refresh, and SHALL NOT affect the account or the other feeds.

#### Scenario: First posts
- **WHEN** a new account has been seeded and the publishers answer
- **THEN** the first posts of the feeds appear within moments, without the user doing anything

#### Scenario: Unreachable feed
- **WHEN** one starter feed's server is down at seeding time
- **THEN** the other feeds fetch normally, the failed feed shows its error in the feed status, and it is retried by the regular refresh

### Requirement: The starter list is configurable
The operator SHALL be able to set the starter feeds with the `STARTER_FEEDS` environment variable, a JSON list of objects with `title`, `url` and optional `tags` (default `["recommended"]`). When the variable is not set, the three default feeds SHALL be used. When it is set to an empty value or an empty list, no account SHALL be seeded and no job SHALL be queued. An invalid value SHALL seed nothing and be logged, and an entry whose URL is not `http` or `https` SHALL be skipped and logged.

#### Scenario: Replaced list
- **WHEN** `STARTER_FEEDS` holds two feeds and a new account signs in
- **THEN** it gets exactly those two, with their titles and tags

#### Scenario: Empty list
- **WHEN** `STARTER_FEEDS=""` or `[]` and a new account signs in
- **THEN** no feed is added and no seeding job is queued

#### Scenario: Not set
- **WHEN** `STARTER_FEEDS` is not set
- **THEN** new accounts get the three default feeds

#### Scenario: Invalid value
- **WHEN** `STARTER_FEEDS` is not valid JSON
- **THEN** new accounts get no starter feeds and the log says why

#### Scenario: Bad entry
- **WHEN** one entry has the URL `javascript:alert(1)`
- **THEN** that entry is skipped and logged, and the others are added
