# Design

## Context

Signed-in pages render inside `AppShell.vue`; global Inertia props are shared in `AppServiceProvider::boot` (`HandleInertiaRequests` is not registered). `StarterFeeds::list()` and `SeedStarterFeedsJob` seed new accounts from the `User::created` hook, once, guarded by `feeds_seeded_at`. `UserFeeds::follow()` adds a feed, and `Quota::limitFor($user, 'feeds')` gives the plan's limit. The Settings Plan menu already builds plan cards (`SettingsController::planCard`) and renders them in `Settings.vue` in the style of the website's pricing section (`landing_page/website`). Billing is optional (`Billing::active()`).

## Goals / Non-Goals

**Goals:**
- A skippable, once-only, three-step overlay that works by touch and keyboard.
- Recommendations that are good out of the box without any external service.
- One implementation of the plan cards, used by Settings and onboarding.

**Non-Goals:**
- Reopening the overlay later, personalised ranking, storing interests, a third-party registry integration, an admin UI for the catalogue.

## Decisions

**Is there a public registry of RSS feeds? Not one to build on.** The web has no authoritative registry. What exists: GitHub "awesome" lists (for example `spians/awesome-RSS-feeds`, with OPML files per category and country), `ooh.directory` (a human-curated blog directory with an OPML export per category), and proprietary indexes (Feedly, Feedspot) whose terms do not allow reuse. The open lists are unevenly maintained, mixed in quality and licence, and full of dead feeds. So the idea is sound with one change: curate our own short list (about 10 topics, 5 to 8 feeds each) using those lists as a source of candidates, and keep it healthy with a check command. A short list is also better for a recommendation screen than thousands of feeds. Alternatives: embed a large imported OPML (noisy, rots, licence questions); live-query a directory API (new dependency, availability and privacy cost at the most fragile moment of the first visit).

**The catalogue is a repository data file, not database rows.** `database/data/feed_catalog.json`: `{topics: [{id, name, feeds: [{title, url, description}]}]}`, read by a small `FeedCatalog` class that validates it. It is deployed with the code, reviewed in pull requests, and needs no migration or admin screen. Unlike `STARTER_FEEDS` it is not configurable per installation; an operator who wants no onboarding can empty the file's topics. Alternative: a table with an admin editor (more surface than a list of about 60 rows deserves).

**Onboarding state is `users.onboarded_at`, nullable.** The migration adds the column and sets it to the migration time for every existing row, so only accounts created afterwards see the overlay. It follows the pattern of `feeds_seeded_at`. Interests are deliberately not stored.

**The overlay is client-driven from one shared prop.** `Inertia::share('onboarding', …)` returns `null` unless the signed-in user has `onboarded_at = null` and the catalogue has feeds; otherwise it returns the topics with their feeds, the user's followed URLs, the remaining feed allowance and whether billing is active. The catalogue is small (a few kilobytes), so topic filtering happens in the browser and step 2 needs no round trip. The prop is lazy, so it costs nothing for onboarded users. The plan cards for step 3 are loaded only when billing is active, via the same builder the Plan menu uses.

**Two small endpoints.** `POST /onboarding/feeds` takes a list of catalogue URLs, ignores any URL not in the catalogue (never follow arbitrary URLs through this route), follows them in order up to the remaining allowance with `UserFeeds::follow`, tags each with its topic's name, and queues a first fetch for new feeds, like the seeding job. `POST /onboarding/complete` sets `onboarded_at` if null and, when the user follows no feed and `feeds_seeded_at` is null, dispatches `SeedStarterFeedsJob`. Both are idempotent and sit behind the existing `auth` and write throttle. Following and completing are separate calls so that a failed follow can be retried without ending onboarding.

**Starter feeds move to the end of onboarding.** With the three-feed free limit, seeding at sign-up would leave no room for recommendations. The `User::created` hook therefore dispatches the job only when the catalogue is empty; `complete` dispatches it for a user who ended with no feeds. Alternative considered: keep seeding at sign-up and let recommendations replace it; this wastes fetches for feeds the user then removes and makes the first feed list flicker.

**The overlay is a native `<dialog>` opened with `showModal()`.** It gives focus trapping, an inert background and Escape handling without a dependency; Escape is mapped to "skip setup". Layout is Tailwind: a `max-w-2xl` centred panel from `md` up, a full-height sheet below it, a scrolling body between a fixed header (step indicator, "Skip setup") and a fixed footer (primary action, "Skip for now"), so controls stay in view on a phone. Lucide icons and the existing tokens (`bg-surface`, `border-line`, `ui-button`) keep it in the app's style. Reduced motion is respected.

**Plan cards become one component.** The card markup in `Settings.vue` moves unchanged into `Parts/PlanCards.vue` (plan list, interval toggle, current plan, call to action). Settings and the overlay both use it, so the "same style as the website" is kept in one place. In onboarding the paid call to action is the existing checkout link, and following it marks onboarding complete first (a `sendBeacon`-free approach: the click handler posts `complete`, then navigates).

**Skipping is state in the component, not on the server.** "Skip for now" only advances the step; only the end of the flow (last step, "Skip setup" or Escape) calls `complete`.

## Risks / Trade-offs

- [Catalogue feeds die or move] → the check command (`php artisan feeds:check-catalog`) is documented and can run in CI on a schedule; a dead feed that slips through shows its error in feed status like any feed.
- [Curation is subjective and slightly US/tech-heavy] → start with broad, well-known publishers, record the source list in the data file's commit message, and invite additions by pull request.
- [A user who closes the tab midway sees the overlay again] → accepted and specified; it is cheap and avoids partial-state bugs.
- [A user who skips all gets starter feeds a moment late] → the job runs in the background and the feeds appear within moments, as today.
- [Hosted checkout navigation could race the `complete` call] → post `complete` first and navigate on its settle, whether it succeeds or fails.
- [Moving plan cards touches working Settings code] → the move is mechanical, covered by the existing Settings plan tests plus a component test.

## Migration Plan

1. Deploy the migration (adds `onboarded_at`, backfills existing users) together with the code. 2. Rollback: dropping the column and reverting the code restores seeding at sign-up; no data depends on the column.
