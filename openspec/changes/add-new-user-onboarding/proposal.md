# Proposal

## Why

A new account lands on the home page with three starter feeds nobody chose and no hint of what the product can do. Signing in for the first time is the best moment to ask what the person cares about, help them follow feeds that fit, and show what the plans offer. The starter feeds are the same for everyone, and on the free plan they use up the whole three-feed allowance.

## What Changes

- A guided overlay opens above the app at a user's first sign-in, on desktop as a centred dialog and on phones as a full-height sheet. It has three steps:
  1. **Interests**: the user picks the topics they care about.
  2. **Recommendations**: feeds from a curated catalogue that match those topics, to follow with one tap.
  3. **Plans**: the plans, in the same style as the pricing on the website (only where billing is active).
- Every step has a "Skip for now" link, and so does the overlay as a whole; Escape also skips. Skipping never blocks the app, and the overlay is shown once.
- A curated catalogue of public RSS feeds, grouped by topic, kept in the repository. There is no authoritative public RSS registry to depend on (see design.md), so the catalogue is our own, checked by a test and a script.
- New accounts no longer get the three starter feeds at once when a catalogue exists. They get them when the overlay ends with no feed followed, so nobody is left with an empty app and the recommendations have room under the free plan's limit.
- Accounts that exist today are marked as onboarded and never see the overlay.

## Capabilities

### New Capabilities
- `onboarding`: the first-sign-in overlay: its steps, skipping, once-only behaviour, desktop and phone layout, and following the chosen feeds within plan limits.
- `feed-catalog`: the curated, topic-grouped catalogue of public feeds that drives the recommendations, and how it is validated.

### Modified Capabilities
- `starter-feeds`: seeding of a new account is deferred to the end of onboarding when a catalogue exists, instead of happening at account creation.

## Impact

- Backend: a nullable `users.onboarded_at` column (existing rows backfilled), an onboarding controller with two routes, a catalogue class and data file, a shared Inertia prop, a change to when `SeedStarterFeedsJob` is dispatched.
- Frontend: an onboarding overlay mounted in the app shell; the plan cards in the Settings Plan menu move into a shared component that the overlay reuses.
- No new dependency. Interests are not stored; only the followed feeds are.
- Out of scope: reopening the overlay later, importing a catalogue from third-party services, personalised ranking, onboarding for the share, newsletter or digest features.
