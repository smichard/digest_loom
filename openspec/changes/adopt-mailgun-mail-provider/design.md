# Design

## Context

Mail leaves through Laravel mailers chosen by `MAIL_MAILER`; `config/mail.php` has smtp, ses and postmark but no mailgun, and `composer.json` has no Mailgun transport. There is no `config/services.php`. Newsletter senders come from `Newsletters::sender()` as `<public_id>@NEWSLETTER_FROM_DOMAIN`. Unsubscribed addresses are kept per user as keyed hashes in `newsletter_suppressions`; recipient statuses are `pending`, `confirmed`, `unsubscribed`. Paddle's webhook (`BillingWebhookController`, `WebhookSignature`, `paddle_events`) already shows the house pattern for a signed, idempotent webhook outside session and CSRF. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- Mailgun works by SMTP (no change) and by its native mailer, in the US or EU region.
- A bounced or complaining address stops receiving newsletter mail.

**Non-Goals:**
- No support code for Brevo or SendGrid, no provider abstraction, no provider switching UI.
- No delivery statistics, open or click data, or inbound mail handling in the app.
- No change to the sender scheme or to digest and account mail logic.

## Decisions

**Native mailer next to SMTP, SMTP stays documented.** Add `symfony/mailgun-mailer` and `symfony/http-client`, a `mailgun` mailer in `config/mail.php`, and `config/services.php` with `MAILGUN_DOMAIN`, `MAILGUN_SECRET`, `MAILGUN_ENDPOINT` (default `api.mailgun.net`, EU `api.eu.mailgun.net`). Alternative: SMTP only, no dependencies. Rejected as the default because the API reports errors per message and is faster than one SMTP session per message, but SMTP stays as the zero-dependency route for self-hosters.

**Tracking is a domain setting, not application code.** Mailgun tracking is configured per domain in the dashboard and is on by default; the app sends no `o:tracking*` options. The README tells operators to turn it off. Alternative: send `o:tracking=no` on every message. Rejected: it would silently make the app's guarantee depend on the mailer, and SMTP and other providers would still need the manual step.

**Reuse the Paddle webhook pattern.** A new invokable controller outside the session and CSRF middleware, a signature class that checks `HMAC-SHA256(timestamp . token)` against Mailgun's signature with a 5 minute timestamp window and `hash_equals`, and a `mailgun_events` table keyed by event ID, written in the same transaction as the effect. The route answers 404 without a configured signing key, as the billing one does when billing is off.

**Webhook effects apply to all users with the address.** A permanent bounce means the mailbox is gone for everyone. A complaint makes Mailgun itself suppress the address for the whole sending domain, so keeping one user subscribed would only produce silent failures. Both therefore update every user's recipient rows and add a suppression row per user.

**`bounced` is a new recipient status, complaints reuse `unsubscribed`.** A user should see why an address got nothing, and a bounce is not the recipient's choice. A complaint is, so it behaves exactly like the unsubscribe link. Bounced rows don't count toward the recipient limit, so a dead address never costs a slot. Alternative: reuse `unsubscribed` for both. Rejected because it tells the user the recipient chose to leave when the mailbox is simply broken.

**Suppression table gets a reason.** `newsletter_suppressions` gains a `reason` column (`unsubscribed`, `bounced`) so that re-adding an address restores the right status. Existing rows default to `unsubscribed`. Lifting works as today: only a self-requested public-page confirmation deletes the row.

**Matching by address, no event details stored.** The event's recipient is lower-cased and matched to `newsletter_recipients.email`. The event store keeps only ID, type and time, not the address, and the address is not logged, in line with the recipient privacy rule.

**Operator documentation covers the DNS and inbound side.** Verify `news.digestloom.app` (SPF, DKIM, return-path CNAME), add DMARC, and publish a null MX (`0 .`) so replies to a sender address bounce at once, or a catch-all if the operator wants them. Use a subdomain so a user's complaints don't touch the reputation of the root domain.

## Risks / Trade-offs

- [Mailgun free plan is 100/day, one 500-recipient edition won't finish] → document that the Basic plan is needed for hosted use; the send throttle and queue retries already spread load. Re-check prices on mailgun.com before purchase.
- [A forged webhook could suppress a victim's address] → signature and timestamp window, constant-time compare, event ID dedupe.
- [Mailgun sends many event types] → only `failed` (permanent) and `complained` act; everything else is acknowledged. Configure only those two in the dashboard to cut traffic.
- [One complaint removes the address from all users' lists] → matches Mailgun's own domain-wide suppression; the address can opt back in on a public page.
- [A permanent bounce for a mistyped address stays suppressed] → the owner can remove it; re-subscribing is possible through the public page.
- [Schema change on `newsletter_suppressions` and a new status] → additive column with a default, no data migration beyond that.

## Migration Plan

1. Merge dependencies, config, README and the webhook; nothing changes for installs that don't set `MAIL_MAILER=mailgun` or the signing key.
2. Run migrations (`mailgun_events`, suppression `reason`).
3. Operator: create the Mailgun account, verify the sending subdomain, switch tracking off, set `MAILGUN_*`, add the webhook for `failed` and `complained`, then set `NEWSLETTER_FROM_DOMAIN` and `MAIL_MAILER=mailgun`.
4. Rollback: set `MAIL_MAILER` back to the previous mailer; the webhook and tables stay inert.
