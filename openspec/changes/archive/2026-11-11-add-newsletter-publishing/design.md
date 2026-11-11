# Design

## Context

- `add-newsletter` built the newsletter: templates with a `title`, editions frozen at send with `snapshot`, `html` and `text` (containing an unsubscribe marker), `NewsletterRenderer`, `NewsletterEditionMail` (From is `MAIL_FROM_ADDRESS` with the template title as name) and `NewsletterConfirmationMail` (an `AccountMail`, from the default sender).
- There is no per-user newsletter row. Template titles are the only names, and they aren't unique.
- The edition view `resources/views/mail/newsletter.blade.php` is a full HTML document with inline styles. The production CSP allows inline style attributes and images from `'self'`, so a stored edition renders as a public page as it is.
- Public routes so far (digest and newsletter unsubscribe, confirmation, `/favorites`) live outside the `auth` group with `throttle:read`. `RouteProtectionTest` lists every route that may skip `auth`.
- Motivation and scope: see proposal.md. Behaviour: see the specs.

## Goals / Non-Goals

**Goals:**
- Uniqueness of handles is enforced by the database, including the 90-day reservation after a rename.
- The public pages serve only stored, published content and never a recipient-specific detail.
- Self-hosted installations without `NEWSLETTER_FROM_DOMAIN` keep sending exactly as before.

**Non-Goals:**
- Receiving mail at `<handle>@<domain>`. Replies go to the curator's address via Reply-To.
- A public sign-up form on the archive, an RSS feed of editions, or search-engine settings per page.
- Custom domains per newsletter, or letting users choose a handle other than the derived one.
- Admin tools to rename or take away a handle.

## Decisions

### 1. Data model
- **`newsletters`:** one row per user, created on first save in the menu.
  - `user_id` (unique, cascade)
  - `name` (60)
  - `introduction` (text, up to 2000 characters)
  - `archive_public` (boolean, default false)
  - timestamps
- **`newsletter_handles`:**
  - `handle` (unique)
  - `newsletter_id` (cascade)
  - `retired_at` (nullable)
  - The current handle has `retired_at = null`, with a partial unique index on `newsletter_id` where `retired_at IS NULL`. Retired handles keep their row for 90 days.
  - One unique index over current and retired handles is the whole uniqueness rule.
- **`newsletter_editions.published`:** boolean, default true. The column is set at send time, so existing sent editions are published too.

- *Alternative: a `newsletter_name` column on `users` with a unique index.* Rejected. The reservation after a rename and the redirect need the retired handles, and the archive settings belong next to the name, not on the account.
- *Alternative: the name on templates.* Rejected (user decision): one newsletter has one name and address, whatever template an edition uses.

### 2. Handles
`NewsletterHandle::from(string $name)`:
1. Convert to ASCII with `Str::ascii`, so "Café" gives `cafe`.
2. Lower-case.
3. Replace every run of characters other than `a-z` and `0-9` with one `_`.
4. Trim `_` from both ends and cut to 40 characters.

A handle shorter than 3 characters is refused. A reserved handle is refused too. The reserved list is a constant: `postmaster`, `abuse`, `admin`, `administrator`, `hostmaster`, `webmaster`, `root`, `mailer_daemon`, `noreply`, `no_reply`, `security`, `support`, `info`, plus the local part of `MAIL_FROM_ADDRESS`.

Saving a name runs in a transaction:
1. Delete this handle's row if it is retired for more than 90 days, or retired by this same newsletter.
2. Retire the newsletter's current handle if it differs.
3. Insert the new handle as current. A unique violation means someone else holds it and is answered with "This name is already taken."

Expired retired rows of other handles are left until someone claims them; the claim deletes them in step 1. No pruning command is needed.

- *Alternative: allow any characters and percent-encode the URL.* Rejected. A handle is also an email local part, and `a-z0-9_` is safe in both.
- *Alternative: forbid renaming after the first send.* Rejected. A name change is legitimate. The reservation stops anyone from taking over a recently used handle together with its old links.

### 3. Sender address
`Newsletters::sender(Newsletter $newsletter)` returns an `Address`:
- With `config('newsletter.from_domain')` set (`NEWSLETTER_FROM_DOMAIN`), it is `"{handle}@{domain}"`.
- Otherwise it is `MAIL_FROM_ADDRESS`.
- The name is the newsletter name in both cases.

Both mailables use it:
- `NewsletterEditionMail` takes the address from the job. The job reads it at send time, so a rename during a long send switches the address for the remaining messages.
- `NewsletterConfirmationMail` overrides `envelope()` with the same From and keeps its `AccountMail` behaviour (queued, encrypted).

The domain is validated as a hostname when the config is read. An invalid value logs a warning and falls back to `MAIL_FROM_ADDRESS`, so a typo can't stop every send.

### 4. Public archive
These routes go outside the `auth` group, with `throttle:read` and `newsletter.available`:
- `GET /n/{handle}`
- `GET /n/{handle}/{number}`

Each request resolves the handle row:
- **Current handle:** the page is served if `archive_public` is true and the user isn't suspended.
- **Handle retired within 90 days:** the request gets a 301 to the same path under the current handle, under the same conditions.
- **Anything else:** 404.

- **Archive page:** a Blade view (`newsletter/archive.blade.php`), not Inertia, so it renders for visitors and crawlers without the app's JavaScript. It has inline styles and the app's CSS-free layout like the mail, and lists published sent editions newest first. The introduction is escaped and split into paragraphs like the free text.
- **Edition page:** returns the stored `html`:
  - The unsubscribe paragraph is removed and a "← All editions" bar is inserted. Both rely on two HTML comment markers that the edition view gains in this change: `<!--archive-nav-->` right after `<body>`, and `<!--unsubscribe-->…<!--/unsubscribe-->` around the unsubscribe paragraph.
  - For editions sent before this change, which lack the markers, the unsubscribe placeholder link (`[[newsletter-unsubscribe]]`) is replaced by `#`. The paragraph stays but leads nowhere, and the back bar is prepended after `<body …>`.

The response carries `Cache-Control: public, no-cache` and an ETag of its content, so caches may store it but revalidate every time (a 304 while unchanged). Hiding an edition, turning the archive off, a suspension or a deletion then takes effect at once, also for cached copies. (A fixed `max-age=300` was the first plan; the browser check showed hidden editions staying visible for cached copies, user decision.) The routes run without the `web` middleware group, like `/health`, so no session starts and no session cookie is set on a response that shared caches may keep. `throttle:read` then limits per client IP.

- *Alternative: render public editions again from the snapshot with a web layout.* Rejected. A later change to the view would make the archive differ from what was sent, which `add-newsletter` ruled out.
- *Alternative: an Inertia page.* Rejected. The page is public and mostly static, and Inertia would load the app bundle and the user-oriented layout.

### 5. Publish / Hide
`PUT /newsletter/editions/{number}/published {published: bool}`, in the auth group:
- It updates only `published`, `WHERE user_id = auth AND number = ? AND status = 'sent'`, and 404s otherwise.
- `GET /newsletter` adds `published` to each past edition and `archive_public` to the page props, so `Newsletter.vue` shows the button only while the archive is public.

### 6. Settings menu
The Newsletter menu gets a first section, "Newsletter":
- the name, with the derived handle, the sender address and the archive URL shown live as the user types (the same slug rules in a small JS function, mirrored and tested in vitest)
- the introduction
- the `Publish past editions online` toggle
- the archive link while it is on

The section saves through `PUT /settings/newsletter/profile`. The menu and the newsletter page show "Choose a newsletter name first" as a send blocker until a name exists.

### 7. The newsletter name heads every edition
Added after the first implementation (user decision): with a newsletter name, the template's `title` made a second name that recipients saw as the edition's heading, defaulting to "Newsletter".
- The migration drops `newsletter_templates.title`. The template form keeps its name field, labelled `Template name`.
- `NewsletterRenderer::snapshot()` stores the newsletter name as the snapshot's `title`, so the views stay as they are and a sent edition keeps the heading it was sent with. Without a name (only the preview, since sending needs one) the heading is "Newsletter".
- A new draft's subject is "<newsletter name> #<number>", or "Newsletter #<number>" without a name.
- The confirmation mail names the newsletter by its name, or "Newsletter" while it has none.

- *Alternative: keep per-template headings and only relabel the fields.* Rejected (user decision): one newsletter has one name, whatever template an edition uses.

### 8. Removing the plain-text links
The `Plain text` links go from `Newsletter.vue` and `NewsletterEdition.vue`. The `?format=text` handling of the preview and edition view routes goes too, since nothing uses it any more. The plain-text part of sent mails is unchanged.

## Risks / Trade-offs

- **[Risk]** A handle is claimed to impersonate a known brand. → First come first served, no public directory of handles, and the archive is off by default. Operators can still delete the account through the admin console. A dispute process stays manual.
- **[Risk]** The operator's mail provider rejects unknown local parts at `NEWSLETTER_FROM_DOMAIN`. → README says to use a domain-verified provider. Failed sends show as failed deliveries, and unsetting the variable falls back to `MAIL_FROM_ADDRESS`.
- **[Risk]** Mail to `<handle>@<domain>` bounces or gets lost. → Reply-To is the curator. README advises a catch-all or a null MX policy decision by the operator.
- **[Trade-off]** Editions sent before this change keep a dead unsubscribe line on the public page. → Only installations that used `add-newsletter` before this change have such editions, and they can hide them.
- **[Risk]** Public pages could leak content a user didn't mean to publish. → The archive is off by default, and only sent editions are ever shown. Hiding is per edition, and the menu shows the link only while the archive is public.

## Migration Plan

1. Deploy the migrations. `published` defaults to true. `newsletters` starts empty, so nothing is public until a user names their newsletter and turns the archive on.
2. Users who already sent editions see the send blocker "Choose a newsletter name first" until they save a name.
3. SaaS operators set `NEWSLETTER_FROM_DOMAIN` once their provider verifies the domain. Self-hosted installations change nothing.
4. Rollback: the migrations drop the two tables and the column. Editions and recipients stay.

## Open Questions

- Should the archive later offer a sign-up form? That would need public double opt-in and spam protection, and belongs in its own change.
