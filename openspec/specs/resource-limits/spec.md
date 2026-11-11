# resource-limits Specification

## Purpose
No single user can use storage, the queue, AI requests or request capacity without bound. The limits are configurable per installation.

## Requirements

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

### Requirement: Requests are rate-limited
Signed-in users SHALL be limited to `RATE_LIMIT_READ` read requests (default 300) and `RATE_LIMIT_WRITE` changing requests (default 60) per minute. `/favorites` SHALL be limited to `RATE_LIMIT_FEED` requests per minute (default 60) per token and IP. Requests without a session SHALL be limited per client IP. Exceeding a limit SHALL return 429 with a `Retry-After` header, and the UI SHALL show "Too many requests, try again in a moment."

#### Scenario: Write flood
- **WHEN** a user sends 61 star requests within a minute
- **THEN** the 61st gets 429 with `Retry-After`

#### Scenario: Feed reader polling too fast
- **WHEN** a client requests `/favorites?token=…` 61 times in a minute
- **THEN** the 61st request gets 429

### Requirement: Old posts are pruned by default
Posts older than `APP_PRUNE_POSTS_AFTER_DAYS` days SHALL be deleted daily together with their thumbnails, with a default of 90 days. `false` SHALL disable pruning. Starred posts and share list entries SHALL NOT be affected.

#### Scenario: Default pruning
- **WHEN** no `APP_PRUNE_POSTS_AFTER_DAYS` is set and a post was published 100 days ago
- **THEN** the daily prune deletes it and its thumbnail, while a starred copy of it remains

#### Scenario: Pruning disabled
- **WHEN** `APP_PRUNE_POSTS_AFTER_DAYS=false`
- **THEN** no posts are pruned

### Requirement: Unfollowed feeds are removed
A feed that has had no followers for more than 7 days SHALL be deleted daily, together with its posts, thumbnails and favicon. A feed that gets a follower again within the 7 days SHALL be kept.

#### Scenario: Removed by the last follower
- **WHEN** the only user following a feed removes it, and 8 days pass
- **THEN** the feed, its posts and its files are gone

#### Scenario: Re-added in time
- **WHEN** the only follower removes a feed and adds it again 2 days later
- **THEN** the feed and its posts are kept

### Requirement: Refused star and share clicks show the reason
When starring, unstarring, adding to or removing from the share list is refused, the posts views (list, card, compact, grid, flip and the starred view) SHALL revert the button and show the server's message in a notice that announces itself to screen readers and disappears after a few seconds. A refusal without a message SHALL show "Couldn't save the change. Try again."

#### Scenario: Star limit reached
- **WHEN** a user at the star limit stars another post in the list view
- **THEN** the star reverts and a notice shows "You can star at most 5000 posts. Unstar some to add more."

#### Scenario: Rate limited in flip view
- **WHEN** a user in flip view adds a post to the share list and the request gets 429
- **THEN** the button reverts and a notice shows "Too many requests, try again in a moment." above the flip view

#### Scenario: Network failure
- **WHEN** the star request fails because the server can't be reached
- **THEN** the star reverts and a notice shows "Couldn't save the change. Try again."

#### Scenario: Notice goes away
- **WHEN** a notice is shown and a few seconds pass
- **THEN** the notice disappears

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
