# Design

## Context

- **Share list:** `shared_posts` holds per-user copies of starred posts, with their own thumbnail copy under `storage/app/public/shared/`. Since `add-share-targets` it has one `share_texts` row per network. `SharePostController::index` builds the Inertia props for `Share.vue`.
- **AI:** `ShareTextGenerator` talks to the user's provider (OpenAI-compatible or Anthropic) through `SafeHttp`, with no redirects and with key redaction. `Quota::useGeneration()` counts generations per user per 24 hours. `add-email-digest` (task 4.1) plans to extract the request code so that a second generator can use it.
- **Mail (from `add-email-account-foundation`):**
  - `mail.configured` decides whether mail can be sent.
  - Mailables are queued and have their own Blade `html` and `text` views without remote assets.
  - Links come from `APP_URL`.
  - `users.email_verified_at` records verified addresses.
  - Account export and deletion are actions that collect the user's data.
- **Unsubscribe pattern (from `add-email-digest`):** a signed route without expiry. `GET` shows a page and `POST` is one-click (RFC 8058), with CSRF excluded for that route only.
- **CSP:** `docker/run.sh` builds `default-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'`. Inline style attributes are allowed, `<style>` blocks and scripts are not, and pages can't be framed.
- **Queue:** one database queue, worked by a single supervised `queue:work` in the image.

## Goals / Non-Goals

**Goals:**
- One-link-per-edition and exactly-once delivery are enforced by the database, not only by UI state.
- A sent edition is a frozen snapshot that later template or data changes can't alter.
- Mail HTML that renders in common clients (Gmail, Outlook, Apple Mail) and contains only escaped user input.
- Recipient handling that holds up to a consent audit: opt-in time, unsubscribe time, and suppression.

**Non-Goals:**
- A public sign-up page, imports from mail tools, or segments or several lists.
- Open or click tracking. There are no tracking pixels and no rewritten links.
- Scheduling a send for later, or A/B subjects.
- Rich-text or Markdown editing of the free text. Line breaks become paragraphs.
- Reordering links. They stay in the order they were added; removing and re-adding moves a link to the end.

## Decisions

### 1. Data model
- **`newsletter_templates`:**
  - `user_id` (cascade)
  - `position`
  - `name` (100)
  - `title` (150)
  - `header` and `footer` (text, up to 2000 characters)
  - `accent_color` (`#rrggbb`)
  - `layout` (`list` or `cards`)
  - timestamps
- **`newsletter_editions`:**
  - `user_id` (cascade)
  - `number`
  - `status` (`draft` or `sent`)
  - `subject` (200)
  - `free_text` (text)
  - `template_id` (nullable, null on delete)
  - `snapshot` (json: the template values and items as sent)
  - `html` and `text` (rendered at send, nullable)
  - `sent_at`
  - timestamps
  - unique `(user_id, number)`
  - a partial unique index on `user_id` where `status = 'draft'` (raw SQL, which SQLite supports), so there is exactly one current edition
- **`newsletter_items`:**
  - `edition_id` (cascade)
  - `user_id`
  - `url` (2048)
  - `title`, `description`, `feed_name`, `thumbnail`
  - `position`
  - timestamps
  - unique `(user_id, url)`. This index *is* the "each link appears in at most one edition" rule.
- **`newsletter_recipients`:**
  - `user_id` (cascade)
  - `email`: normalized, which means trimmed and lower-cased
  - `status` (`pending`, `confirmed` or `unsubscribed`)
  - `token_hash` and `token_expires_at`
  - `last_invited_at`, `confirmed_at`, `unsubscribed_at`
  - timestamps
  - unique `(user_id, email)`
- **`newsletter_suppressions`:**
  - `user_id` (cascade)
  - `email_hash`: an HMAC-SHA256 of the normalized address with `APP_KEY`
  - `created_at`
  - unique `(user_id, email_hash)`
- **`newsletter_deliveries`:**
  - `edition_id` (cascade)
  - `recipient_id` (null on delete)
  - `email`: the address at send time, used for the job only and cleared once sent
  - `status` (`pending`, `sending`, `sent` or `failed`)
  - `error` and `sent_at`
  - unique `(edition_id, recipient_id)`

- *Alternative: a JSON list of URLs per edition.* Rejected. Uniqueness across editions would then live in application code and race between two tabs.
- *Alternative: render each past edition again from its items.* Rejected. A template edit, or a fix to the Blade view, would change what the archive claims was sent.

### 2. Availability
`Newsletters::available()` is `config('newsletter.enabled') && config('mail.configured')`. A `newsletter.available` route middleware aborts with 404, and the Inertia shared props carry the flag for the sidebar, the settings menu and the share list button. The limits live in `config/newsletter.php`: `max_recipients` and `invites_per_day`.

### 3. Current edition and adding links
`Newsletter::current(User)` runs in a transaction. It selects the draft, or inserts one with `number = max(number) + 1` and a subject of `"<title> #<n>"`. On a unique violation it retries the select.

`POST /newsletter/items {url}` works like this:
1. Load the user's share list entry for the URL, so only share list posts can be added.
2. Look up an item with that URL for this user. If it is in a sent edition, refuse with "Already sent in edition N." (422). If it is in the current edition, answer 204.
3. Otherwise insert it. A unique violation from a parallel request also answers 204.
4. Copy the thumbnail to `newsletter/{user_id}-{sha1(url)}.{ext}`, so the edition outlives the share list entry.

`DELETE /newsletter/items {url}` removes the item only if its edition is the draft, and deletes its thumbnail copy.

`SharePostController::index` adds `newsletter: {state: 'current' | 'sent' | null, edition}` to each post from one query over `newsletter_items` joined to the editions.

### 4. Free text and AI enhancement
`PUT /newsletter {subject, free_text, template_id}` saves the draft, which must still be the draft (`WHERE status = 'draft'`). It is debounced from the page, like the share list texts.

`POST /newsletter/enhance {text}` takes these steps:
1. Call `Quota::useGeneration()`.
2. Call `NewsletterTextEnhancer::enhance($user, $text, $titles)` synchronously with a 60-second timeout. It uses the provider request code shared with the share texts: whichever of this change and `add-email-digest` comes first extracts it from `ShareTextGenerator`.
3. Save the result as `free_text` and return it.

The built-in prompt asks the model to improve clarity and flow, keep the language, facts and meaning, add no links, headings or Markdown, and stay roughly as long as the input. The link titles are given as context only.

`Undo` is client-side: the page keeps the previous text and saves it back through `PUT /newsletter`. Errors reuse `ShareTextException` messages and the quota message.

- *Alternative: queue the enhancement like the share texts.* Rejected. The user is waiting at the field and the result only replaces their own text. One synchronous request, with the same timeout as the share texts, keeps the interaction simple.

### 5. Rendering, safety and preview
`NewsletterRenderer::render(Edition $edition, array $snapshot, ?string $unsubscribeUrl)` returns `{html, text}` from `resources/views/mail/newsletter.blade.php` and `newsletter-text.blade.php`.

The HTML follows these rules:
- A 600px table layout with inline `style` attributes only, so there are no `<style>` blocks. This is what mail clients handle best, and it is allowed by the app's `style-src-attr 'unsafe-inline'` for the preview.
- All user input goes through `{{ }}`, so it is escaped:
  - title, header, footer and free text (split into paragraphs on blank lines, with `nl2br` inside)
  - item titles, descriptions and feed names
- The accent colour is validated as `#rrggbb` on save and used only inside style attributes.
- Links are `href`s of the stored item URLs, which are http(s) only, because they came from feeds through the share list.
- In the `cards` layout, pictures are absolute `APP_URL/storage/newsletter/...` URLs. The `list` layout has no pictures.

The two preview routes return the rendered document as a plain HTML response, not through Inertia. The unsubscribe link is replaced by `#` with the label "Unsubscribe (placeholder)":
- `GET /newsletter/preview` renders the draft live from its template and items.
- `GET /newsletter/editions/{number}/view` returns the stored `html` of a sent edition.

The page opens them with `target="_blank"`. Because the app forbids framing, the preview is a tab rather than an iframe, and no CSP change is needed: images on `APP_URL` are `'self'`.

### 6. Sending
`POST /newsletter/send {edition_number}` takes these steps:
1. **Checks:** at least one item, at least one confirmed recipient, and `email_verified_at` set.
2. **Freeze:** in one transaction, run `UPDATE newsletter_editions SET status = 'sent', sent_at = now WHERE id = ? AND status = 'draft'`. Zero rows means the edition was already sent (a double click), and the request answers 409 with "Already sent."
3. **Snapshot:** store the template values and items in `snapshot`, and the rendered `html` and `text` with an `{{unsubscribe}}` marker.
4. **Deliveries:** insert one delivery per confirmed recipient with `INSERT … SELECT`, which the unique index keeps to one per recipient.
5. **After commit:** dispatch one `SendNewsletterMessageJob` per delivery on the `newsletter` queue.

The job takes these steps:
1. **Claim:** run `UPDATE … SET status = 'sending' WHERE id = ? AND status = 'pending'`. Zero rows means another run already took it, so it returns.
2. **Re-check:** confirm that the recipient still exists and is `confirmed`. Otherwise mark the delivery `failed` with "unsubscribed" or "removed".
3. **Send:** build the personal unsubscribe URL, put it in the stored HTML and text, and send `NewsletterEditionMail` synchronously inside the job.
   - From: `config('mail.from.address')`, with the template title as the name.
   - Reply-To: the user's verified email.
   - Headers: `List-Unsubscribe: <url>` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click`.
4. **Finish:** mark it `sent` and clear `email`.

`tries = 3` with backoff. `failed()` marks the delivery `failed` and records the error, cut and without the address.

The job sends at most once:
- A crash after the claim and before sending leaves the delivery at `sending`.
- The edition view counts `sending` deliveries older than one hour as failed.
- Such deliveries are never resent. This is the "at most once" side of exactly-once, which the spec chooses over possible duplicates.

The job also uses Laravel's `RateLimited` middleware with a `newsletter-mail` limiter (`NEWSLETTER_SEND_PER_MINUTE`, default 60), so a large list doesn't trip the operator's mail provider. The supervised worker runs `--queue=default,newsletter`, so feed refreshes and share texts always come first.

### 7. Recipients
`POST /settings/newsletter/recipients {addresses}` takes these steps:
1. Split the input on lines, commas and semicolons, then normalize and validate each address with `email:rfc`.
2. For each new address, in order:
   - Check the suppression list. A suppressed address becomes an `unsubscribed` row and gets no mail.
   - Check the recipient limit and the invitation limit, which uses the `newsletter-invite:{user}` rate limiter over 24 hours.
   - Otherwise insert it as `pending`, with a 32-byte token stored as a hash and an expiry of 7 days.
   - Queue `NewsletterConfirmationMail`, with the user's name, the newsletter title of the first template, and a link to `/newsletter/confirm/{token}`.
3. Return a per-address result list, so the page shows invalid, duplicate, suppressed, over-limit and invited addresses.

The confirmation is public and `throttle:read`:
- `GET` checks the token hash and its expiry, and renders a small Blade page with a "Confirm subscription" form.
- `POST` (CSRF from that page's session) sets the recipient `confirmed` with `confirmed_at`, and clears the token in an `UPDATE … WHERE token_hash = ? AND token_expires_at > now`.

Resending is allowed once `last_invited_at` is older than 24 hours. It issues a new token and counts against the invitation limit.

Unsubscribing uses `URL::signedRoute('newsletter.unsubscribe', ['recipient' => $id])` without expiry. `GET` shows a page with a button. `POST`, either the button or one-click, sets `unsubscribed` and `unsubscribed_at` and inserts the suppression hash. CSRF is excluded for this route only.

Removing a recipient deletes the row. If it was `unsubscribed`, the suppression row stays.

- *Alternative: reuse the foundation's `account_tokens` table.* Rejected. Those tokens are bound to sign-in purposes and user accounts, and recipients aren't users. Keeping the token on the recipient row also makes the "one pending invitation per address" rule structural.

### 8. Past editions
`GET /newsletter` (Inertia `Newsletter.vue`) shows the current edition on the right, and the sent editions in the left pane: number, subject, date, and the count of sent deliveries.

`GET /newsletter/editions/{number}` (Inertia `NewsletterEdition.vue`) shows the subject, the date and the delivery counts (`sent`, `pending`, `failed`). The page polls while anything is pending. It has a "View" link to the stored HTML.

Every mutating route resolves the edition with `status = 'draft'` and `user_id = auth id`, so a sent edition or another user's edition is a 404 or 422, never a write.

### 9. Settings menu, export and deletion
- **Settings menu:** a `Newsletter` settings menu (`section === 'newsletter'`, shown only when newsletters are available) holds the templates (up to four, as a list with an edit form, "New template" disabled at four, and delete) and the recipients (the add box, a table with status and dates, Resend, Remove). Templates are saved through `PUT /settings/newsletter/templates/{id?}` and deleted through `DELETE /settings/newsletter/templates/{id}`.
- **Export:** the foundation's export builder gets a `newsletter` section with the templates, editions (with items and snapshot values, without the rendered HTML) and recipients (email, status, `confirmed_at`, `unsubscribed_at`).
- **Deletion:** the foundation's deletion action deletes the newsletter rows through the user cascade, deletes `newsletter/{user_id}-*` thumbnails after commit, and leaves queued jobs to find nothing. The claim's `WHERE` then matches no row, which satisfies "Deletion during delivery".

## Risks / Trade-offs

- **[Risk]** Users could abuse the installation to send spam under the operator's domain. → Double opt-in, at most 50 invitations a day, suppression, no public sign-up, and the operator has to turn newsletters on with `NEWSLETTER_ENABLED`. README advises a proper mail provider and monitoring its complaint rate.
- **[Risk]** Deliverability. The sender is the operator's address and the content is the user's. → From stays aligned with the operator's SPF and DKIM, and Reply-To carries the user's address. The mails include the one-click unsubscribe headers that Gmail and Yahoo require for bulk senders. There are no tracking pixels.
- **[Risk]** A large send delays other queue work. → A separate `newsletter` queue with lower priority, plus the per-minute limiter.
- **[Trade-off]** At-most-once delivery can drop a message after a crash in the middle of a send. → The edition shows it as failed, and the user can forward it manually. Duplicates to recipients would be worse.
- **[Trade-off]** Snapshots duplicate content. → Editions are small (text and links). The HTML is stored once per edition, not per recipient.
- **[Risk]** Mail clients render differently. → A table layout with inline styles only, and a manual check in Mailpit plus at least Gmail web and Apple Mail before release (tasks).

## Migration Plan

1. Deploy the migrations. Nothing changes until the operator sets `NEWSLETTER_ENABLED=true` with mail configured.
2. Update the image's supervisord program to `queue:work --queue=default,newsletter`.
3. README covers the variables, the consent model, the imprint footer advice and the mail provider advice.
4. Rollback: unset `NEWSLETTER_ENABLED`. The data stays. `migrate:rollback` drops the six tables.

## Open Questions

- Should newsletters become a paid feature once `add-paddle-billing` is applied? That would mean a `newsletter` entitlement checked in the availability middleware. It doesn't change this design.
