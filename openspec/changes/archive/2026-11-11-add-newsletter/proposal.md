# Proposal

## Why

The share list collects posts worth passing on, but the only outlet is a single social media post per article. Readers who curate for a team or an audience want to bundle the best links into a regular newsletter, with a few words of their own, without copying links into a separate mail tool and without accidentally sending the same link twice.

## What Changes

- **Add to newsletter:** each share list entry gets an `Add to newsletter` button that puts the post into the current edition. A link that is already in any edition, current or sent, can't be added again.
- **Editions:**
  - Each user has one newsletter with numbered editions.
  - Only the current edition can be edited.
  - Sending an edition freezes it. It stays viewable in the app but can't be changed, and the next edition starts empty.
- **Newsletter page:** a new page shows the current edition with these parts:
  - a subject
  - a template choice
  - an optional free text field
  - the link section, which lists the added posts with title, source and description, and lets each one be removed
  - `Enhance with AI` below the text field, which rewrites the free text through the user's AI provider and offers `Undo`
  - `Preview`, which opens the edition exactly as recipients will see it
  - `Send`
- **Templates:** up to four templates per user, set up in a form. Each template has these fields:
  - a name
  - a newsletter title
  - a header text and a footer text (for example a greeting and an imprint)
  - an accent colour
  - a link layout: a compact list, or cards with pictures

  The app renders safe, mail-client-friendly HTML and a plain-text part from them.
- **Recipients with double opt-in:** the user enters recipient addresses. Each gets a confirmation mail and only receives editions after confirming. Every edition carries a personal unsubscribe link and one-click unsubscribe headers. An address that unsubscribed can't be invited again by the same user.
- **Sending:** editions go out through the installation's mail setup, one personal message per confirmed recipient. Sending runs in the background, exactly once per recipient, and shows its progress on the edition. Replies go to the user's verified address.
- **Limits:**
  - recipients per user: `NEWSLETTER_MAX_RECIPIENTS`, default 500
  - confirmation mails per user per day: `NEWSLETTER_INVITES_PER_DAY`, default 50
  - newsletters are off unless the operator sets `NEWSLETTER_ENABLED=true`

## Capabilities

### New Capabilities
- `newsletter`: the current and past editions, the link section and the one-edition-per-link rule, the free text and AI enhancement, templates, preview, sending, and the newsletter's place in the account export and deletion.
- `newsletter-recipients`: the recipient list, double opt-in confirmation, unsubscribing, the suppression of unsubscribed addresses, and the recipient limits.

### Modified Capabilities
- `share-list`: entries get an `Add to newsletter` button that shows whether, and in which edition, the post is already included.
- `authentication`: the recipient confirmation and unsubscribe links join the routes that need no session. The delta builds on the version from `add-operational-monitoring`, so this change is archived after it.

## Impact

- **Depends on** `add-email-account-foundation`:
  - its mail setup (`mail.configured`, queued mailables on the shared mail layout, links built from `APP_URL`)
  - verified email addresses, which are needed to send, as the reply address
  - the account export and deletion, which must include the newsletter
- **Shares code with `add-email-digest`:**
  - the signed one-click unsubscribe pattern
  - the provider request code that the digest change extracts from `ShareTextGenerator`

  Whichever change is applied second reuses what the first one built.
- **Code:**
  - New tables: `newsletter_templates`, `newsletter_editions`, `newsletter_items`, `newsletter_recipients`, `newsletter_suppressions`, `newsletter_deliveries`.
  - New pieces: a `Newsletter.vue` page, an `Editions` view, a Newsletter settings menu for templates and recipients, the edition and confirmation mailables, a send job, and a `NewsletterTextEnhancer` on the AI provider code.
- **Configuration:** `NEWSLETTER_ENABLED`, `NEWSLETTER_MAX_RECIPIENTS`, `NEWSLETTER_INVITES_PER_DAY` and `NEWSLETTER_SEND_PER_MINUTE`. The image's queue worker also works a new `newsletter` queue, after the default one.
- **Cost and abuse:**
  - `Enhance with AI` counts as one AI generation.
  - Recipient mails count against the operator's mail provider. Double opt-in, the invitation limit and suppression keep the feature from being usable for spam.
- **Legal:** the content, the imprint in the footer text and consent records are the sending user's responsibility. The app stores when each recipient confirmed or unsubscribed.
- **Billing:** `add-paddle-billing` can later make newsletters a paid feature through its entitlements. That isn't part of this change.
