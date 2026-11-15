# Design

## Context

`StarredFeedController` serves `/favorites?token=…` by looking up `users.feed_token`. The public feed (`FavoritesPageController::feed`, `/<id>/favorites.xml`) already builds its items with the shared `StarredFeedItems` class, so the item format, thumbnails and live updates exist once. The head `<link rel="alternate">` in `app.blade.php` and the Favorites menu both show the token URL. See proposal.md for the reasons.

## Goals / Non-Goals

**Goals:**
- One feed per account: the public one.
- No dead token code, column or setting left behind.

**Non-Goals:**
- No change to the public feed's content, URL, ID or switches.
- No replacement private feed, and no change to the MCP server, which stays the way for agents.

## Decisions

- **404 for the old URL, no redirect or 410.** A redirect would need the token to find the owner and would expose the public ID to anyone with an old token. Removing the route also removes the behaviour entirely. Alternative: 410 Gone. Rejected by the owner.
- **Starter gets no feed.** The public feed stays Pro and above. Alternative: open the feed to Starter. Rejected by the owner.
- **Drop `users.feed_token` in a migration.** Keeping dead secrets is a liability. `down()` re-adds a unique 40-character column and fills each row with a fresh token, since the old values cannot return.
- **Keep `StarredFeedItems`.** It is the public feed's builder; only the controller that used it with a token goes.
- **Remove the head alternate link.** It only existed for the token URL, and the public ID is not known to every page. Pages that have a public feed already show an RSS icon.
- **Remove `RATE_LIMIT_FEED` and the `feed` limiter.** The public feed already runs under `throttle:read`. Operators who set the variable get no error; it is ignored.
- **Keep the redactor rule.** It is harmless and masks old URLs that appear in referers or logs, so `error-reporting` is not touched.
- **Content rules move to the public feed.** Requirements in `starred-feed` that said `GET /favorites` are rewritten for `/<id>/favorites.xml` so item format, thumbnails and live updates stay specified.

## Risks / Trade-offs

- [Subscribers break silently] → state it in the README upgrade notes; it is the requested behaviour.
- [Starter users lose their only feed] → accepted; the upgrade note names Pro.
- [The migration cannot be undone to the same tokens] → `down()` makes new ones; deploy with a database backup as usual.
- [A missed token reference] → tasks end with a repo-wide search for `feed_token` and `favorites?token`.
