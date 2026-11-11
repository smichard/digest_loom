# Spec Delta

## MODIFIED Requirements

### Requirement: Per-user quotas
Each user SHALL be limited to `LIMIT_FEEDS_PER_USER` feeds (default 300), `LIMIT_STARRED_PER_USER` starred posts (default 5000) and `LIMIT_SHARED_PER_USER` share list entries (default 500). When billing is active, the user's plan SHALL set these limits instead. A value of `0` SHALL mean unlimited. An action that would exceed a quota SHALL be refused with a message naming the limit. Nothing already saved SHALL be removed when a limit is lowered or a plan ends.

#### Scenario: Too many feeds
- **WHEN** `LIMIT_FEEDS_PER_USER=3` and a user saves four feed rows
- **THEN** nothing is saved and the Feeds menu shows "You can follow at most 3 feeds."

#### Scenario: Over the limit after lowering it
- **WHEN** a user has 10 feeds, the limit is lowered to 5, and the user saves 8 feed rows
- **THEN** nothing is saved, and saving 5 rows works

#### Scenario: Star limit
- **WHEN** a user has reached `LIMIT_STARRED_PER_USER` and stars another post
- **THEN** the star is refused with "You can star at most 5000 posts. Unstar some to add more."

#### Scenario: Unlimited
- **WHEN** `LIMIT_SHARED_PER_USER=0`
- **THEN** share list entries are never refused for count reasons

### Requirement: AI generations per day
Each user SHALL be limited to `LIMIT_AI_GENERATIONS_PER_DAY` AI generations, including retries, within 24 hours (default 100, `0` = unlimited). When billing is active and the user's plan doesn't include AI, no AI generation SHALL be made. A post added beyond the limit SHALL appear in the share list as failed with the limit message and a Retry button. Retrying beyond the limit SHALL be refused with the same message. Automatic queue retries after transient errors SHALL NOT count.

#### Scenario: Limit reached
- **WHEN** `LIMIT_AI_GENERATIONS_PER_DAY=2`, a user has generated two texts today and adds a third post
- **THEN** the post appears as failed with "You have used today's 2 AI generations. Try again later." and no AI request is sent

#### Scenario: Usage display
- **WHEN** a user with a limit of 100 has used 93 generations today
- **THEN** the share list shows "7 of 100 generations left today"

#### Scenario: Plan without AI
- **WHEN** billing is active and a free user without AI in their plan retries a failed share text
- **THEN** it is refused with "AI share texts are part of Pro." and no AI request is sent

### Requirement: Usage is visible
The Feeds menu SHALL show the user's feed count against the limit, e.g. "42 of 300 feeds", when a limit is set. The share list SHALL show the remaining AI generations for the day when a limit is set. When billing is active, the limits shown SHALL be those of the user's plan.

#### Scenario: Feeds count
- **WHEN** a user with 42 feeds opens the Feeds menu and the limit is 300
- **THEN** it shows "42 of 300 feeds"

#### Scenario: Free plan count
- **WHEN** billing is active and a free user with 1 feed opens the Feeds menu
- **THEN** it shows "1 of 2 feeds"

## ADDED Requirements

### Requirement: Plans set the quotas when billing is active
When billing is active, the feed, star and share list quotas SHALL be those of the user's plan: the `PLAN_FREE_*` values on the free plan, and `PLAN_PAID_FEEDS` or `PLAN_PREMIUM_FEEDS` for feeds with the `LIMIT_*` values otherwise on the paid plans. When billing is not active, only the `LIMIT_*` values SHALL apply.

#### Scenario: Free plan limit
- **WHEN** billing is active, `PLAN_FREE_FEEDS=2` and a free user saves 3 feed rows
- **THEN** nothing is saved and the Feeds menu shows "You can follow at most 2 feeds."

#### Scenario: Plan ends
- **WHEN** a Pro user with 25 feeds goes back to the free plan
- **THEN** their 25 feeds are kept and still shown, and saving more than 2 rows is refused

#### Scenario: Billing off
- **WHEN** billing is not active and `LIMIT_FEEDS_PER_USER=0`
- **THEN** feeds are never refused for count reasons, whatever subscription rows exist
