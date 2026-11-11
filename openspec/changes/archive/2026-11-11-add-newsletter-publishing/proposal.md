# Proposal

## Why

A newsletter has no identity of its own yet. Every edition comes from the installation's one sender address, so recipients can't tell newsletters apart, and the editions can only be read in the mailbox they were sent to. Curators want a recognisable name and sender address, and a public page that shows their past editions to readers who aren't subscribed yet.

## What Changes

- **Newsletter name:**
  - Each user gives their newsletter one name in Settings → Newsletter, for example "Running On Clouds".
  - A handle is derived from the name: lower-cased, with spaces as underscores, so "Running On Clouds" gives `running_on_clouds`.
  - Handles are unique across the installation, first come first served. A name whose handle is taken, reserved (such as `postmaster`, `abuse` or `admin`) or recently given up by another newsletter is refused, and the menu says why.
  - Renaming is allowed. The previous handle stays reserved for the same newsletter for 90 days, and its archive links redirect to the new handle.
  - Sending needs a name.
- **Sender address:**
  - When the operator sets `NEWSLETTER_FROM_DOMAIN` (the SaaS domain), editions come from `<handle>@<domain>`, with the newsletter name as sender name. Confirmation mails come from the same address.
  - Without it, mail keeps coming from `MAIL_FROM_ADDRESS`, so self-hosted installations with a single mailbox keep working.
  - Replies still go to the curator's verified email.
- **Public archive at `<domain>/n/<handle>`:**
  - A toggle in Settings → Newsletter, off by default, publishes the archive. When it's on, the menu shows the link.
  - The page shows the newsletter name, an introduction text the user writes in the menu, and the published sent editions, newest first. Each edition links to `/n/<handle>/<number>`, which shows that edition as it was sent, without the personal unsubscribe link, and links back to the list.
  - The pages need no account.
- **Publish / Hide per edition:**
  - While the archive is public, each past edition on the newsletter page has a button. It reads `Hide` for a published edition and `Publish` for a hidden one.
  - Sent editions are published by default. Hiding an edition removes it from the public archive and changes nothing else.
- **One heading per newsletter:** editions are headed with the newsletter name. Templates lose their `Newsletter title` field and keep a template name, which only tells them apart in the menu and is labelled `Template name`. Sent editions keep the heading they were sent with.
- **Plain-text links removed:** the newsletter page and the past edition page no longer offer a `Plain text` link. Sent mails keep their plain-text part.
- **Opt-in unchanged:** newsletters stay off unless the operator sets `NEWSLETTER_ENABLED=true`, also on self-hosted installations. This change adds no new default.

## Capabilities

### New Capabilities
- `newsletter-archive`: the public archive of a newsletter's published editions at `/n/<handle>`, the introduction text, the public toggle, and publishing or hiding single editions.

### Modified Capabilities
- `newsletter`: each newsletter gets a unique name and handle; editions are headed with that name and templates no longer have a title; edition mails come from the newsletter's own address when a newsletter domain is configured; sending needs a name; the preview offers no plain-text link; past editions stay read-only apart from their published state; the export includes the name, introduction, public toggle and published states.
- `newsletter-recipients`: the confirmation mail names the newsletter by its name and comes from the newsletter's address.
- `authentication`: the public newsletter archive joins the pages that need no session.

## Impact

- **Order:** builds on `add-newsletter`, whose `newsletter`, `newsletter-recipients` and `authentication` deltas this change modifies. It is applied and archived after `add-newsletter`.
- **Code:**
  - New tables `newsletters` (one per user: name, introduction, public toggle) and `newsletter_handles` (current and retired handles), and a `published` column on `newsletter_editions`.
  - The newsletter settings menu, `Newsletter.vue`, `NewsletterEdition.vue`, the edition and confirmation mailables, the renderer's edition view, new public Blade pages, routes and the export.
- **Configuration:** a new `NEWSLETTER_FROM_DOMAIN`. The operator's mail provider has to accept any local part at that domain, which domain-verified providers (SES, Postmark, Mailgun) do. Mail sent to those addresses isn't received by the app.
- **Privacy:** the public pages show only what the user published: the name, the introduction and the published editions' content. They never show recipients, delivery counts or drafts.
