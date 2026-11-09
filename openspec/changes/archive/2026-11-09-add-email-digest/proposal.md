# Proposal

## Why

A digest that arrives on its own is what turns a feed reader people must remember to open into a service that brings the news to them. It is the core of the "DigestLoom" proposition. Users who read in their inbox stay subscribed. An AI-written overview of the period's headlines lets them see in a few lines what happened before they scan the list.

## What Changes

- **Digest menu:** a new menu on the settings page, shown when the installation enables digests and the user has a verified email. The user turns their digest on and picks:
  - daily or weekly (with a weekday)
  - the hour and time zone it should arrive
  - all their home-page feeds or chosen tags
  - whether to include an AI summary
- **Delivery:** at the chosen time the user gets one email listing up to 30 new posts since their previous digest. Each post has its title (linked), feed name, date and short description, deduplicated across feeds as in the app. Nothing is sent when there is nothing new.
- **AI summary:** optionally, a short overview at the top, written by the user's own AI provider settings from the listed headlines and descriptions. It counts as one AI generation toward the daily limit. If the provider fails or the limit is reached, the digest goes out without the summary.
- **Unsubscribe:** every digest has a one-click unsubscribe link that works without signing in, plus standard `List-Unsubscribe` headers.
- **Opt-in for installations:** digests stay off unless the operator sets `DIGEST_ENABLED=true` and configures mail. Self-hosted installations are unchanged.

## Capabilities

### New Capabilities
- `email-digest`: per-user digest settings, scheduling, content selection, the optional AI summary, delivery and unsubscribing.

### Modified Capabilities
- `authentication`: the digest unsubscribe link joins the routes that need no session. The delta builds on the version from `add-email-account-foundation`, so this change is archived after it.
- `data-export`: the export also lists the user's digest deliveries. The digest settings are saved settings, so they are already in it. (Added during implementation.)

Digest summaries count against the existing "AI generations per day" limit, as that requirement already covers AI generations in general. The Digest menu is defined in `email-digest`.

## Impact

- **Depends on** `add-email-account-foundation`: `transactional-email` for sending, and `account-email` for the verified address.
- **Code:**
  - Digest settings in `AppSettings`, the Digest menu in `Settings.vue`, and a `digest_deliveries` table.
  - A scheduled command that finds due users, a queued per-user job, and a digest mailable.
  - An AI summary generator next to `ShareTextGenerator` (same provider settings, outbound through `SafeHttp`).
  - A signed unsubscribe route.
- **Load:** one query per due user and at most one AI request per digest. Delivery is spread over the scheduler's 15-minute ticks.
- **Later:** `add-paddle-billing` will make the digest a feature of the paid plan when billing is enabled.
