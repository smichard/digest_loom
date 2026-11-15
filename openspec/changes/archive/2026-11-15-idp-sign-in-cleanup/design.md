# Design

## Context

See `proposal.md` — Why. The relevant current state:

- An OIDC account's identity is `users.auth_subject` = `"{issuer}|{sub}"`, built in `OidcController::callback()`. `sub` is the identity provider's user ID, which is what the operator needs in the provider's console.
- `AccountDeleter::delete()` is the single deletion path for both the user's and an administrator's deletion, and already takes an `$alongside` callback that runs inside the deletion transaction, used for the audit entry.
- `AdminAuditEntry` is append-only: the model refuses updates and deletes, and the spec says entries are kept forever. It is a record of administrator actions, not a work queue.
- `users` has a unique index on `(auth_provider, auth_subject)`.
- The console's tabs are conditional already: `Backups` is shown only when backups are configured, and its endpoints answer 404 otherwise.
- `OidcClient::isConfigured()` decides whether OIDC is offered.

## Goals / Non-Goals

**Goals:**

- Record the identity of every deleted OIDC account exactly once, at deletion, in the same transaction.
- Give the operator a list that is safe to act on: never shows an identity that still has an account, and clears itself when the person signs in again.
- Keep the record's life bounded by the operator's "done" action, so deletion leaves no permanent archive.

**Non-Goals:**

- Calling Zitadel's management API, deleting provider users, or any automatic workflow. The operator stays the actor.
- Blocking re-registration, or any "ban" semantics. Deleting the provider user is the operator's decision; the app does not model it.
- Listing provider users that never signed in here, or nudging about stale accounts that still exist. Both are noted in the README as out of reach or out of scope.
- Backfilling already-deleted accounts: their identities are gone from the database.

## Decisions

### A small `sign_in_cleanups` table, not the audit log and not a users tombstone

`sign_in_cleanups` holds one row per deleted OIDC account:

| column | notes |
|---|---|
| `auth_subject` | the app's identity key, `unique`, ties the row to the same identity the login path uses |
| `provider_user_id` | the provider's `sub`, for looking the user up |
| `name`, `email` | as they were at deletion, nullable |
| `last_signed_in_at` | the account's last sign-in |
| `deleted_by` | `user` or `admin` |
| `created_at` | the deletion time; the row's whole life starts there |

Alternatives:

- **Audit log**: tempting, but it is append-only by design and by spec, so the "mark as removed" purge would contradict it, and self-deletion is not an administrator action. Mixing a work queue into an audit trail also forces nullable-admin semantics.
- **`users.deleted_at`**: collides with the unique `(auth_provider, auth_subject)` index — a trashed row would make the same identity's next registration fail — and would need `withoutTrashed`-style filtering in the account list, counts, billing, limits and starter feeds. A separate table keeps every existing query untouched.

The provider user ID is derived as `Str::afterLast($auth_subject, '|')`. The key is built by this application in exactly that shape; provider IDs contain no `|`. A helper on the model keeps the derivation in one place and is covered by a test with a realistic issuer and a numeric ID.

### Record in `AccountDeleter`, inside the transaction

`AccountDeleter::delete()` gains a third parameter, `string $deletedBy = SignInCleanup::BY_USER`, defaulted so the existing direct call sites in tests keep working; `AdminController::destroy()` passes `BY_ADMIN`. The insert happens before `$user->delete()`, so the name, email and last sign-in are still readable. `Billing::beforeAccountDeletion()` runs before the transaction, so a refused cancellation records nothing. Non-OIDC providers (the local account, legacy email accounts) record nothing, since none of them is a provider seat.

### Clear on admitted sign-in

`OidcController::callback()` deletes any row for the computed `auth_subject` once the allowlist has admitted the login and before the account is created. A refused login does not clear it: that person never got back in. This is one indexed delete per login.

### Safety is enforced twice

The list query excludes identities that have an account (`whereNotIn('auth_subject', User::query()->select('auth_subject'))`). The marking endpoint applies the same condition inside the delete, so a stale page or a re-registration between render and POST cannot remove an entry for a live account. Marking all applies the condition to the whole table.

### Marking is a purge plus a pseudonymous audit entry

One `DELETE /admin/sign-ins` (all listed) and `DELETE /admin/sign-ins/{cleanup}` (one), both `throttle:write`, both answering JSON like the other console actions. Each marking writes one `AdminAuditEntry` with action `sign_in_removed`, no target account, and `details = {count, provider_user_ids}` — the provider IDs only, never the name or email. That keeps a trace of the cleanup after the personal data is gone, and fits the audit log's target-less precedent set by `backup_requested`.

### CSV built in memory, with formula neutralisation

`GET /admin/sign-ins/export`, `throttle:read`, `Content-Disposition: attachment`, `Cache-Control: no-store`. Header row: name, email, provider user ID, last sign-in, account deleted, deleted by. Cells are quoted by `fputcsv`, and any value starting with `=`, `+`, `-` or `@` gets a leading apostrophe so a spreadsheet does not treat an email or display name as a formula. The list is bounded by deleted accounts, so streaming is unnecessary.

### Console tab, conditional like Backups

`AdminController::render()` gains an `oidc` boolean; `Admin.vue` adds the menu item and a `Sign-ins` block between `Audit log` and `Backups`, with the count, the table, a CSV link (plain `<a>`, not Inertia), a per-row mark button and "Mark all listed". Actions use the existing `requestJson` helper. The tab's help text states the three limits from the spec: never-signed-in users are not listed, a provider user may serve other apps, and the provider's delete marks the user `deleted` rather than removing the record, so the seat must be checked in billing. A new Vue part under `resources/js/Parts/` mirrors the Audit tab's table; helpers that deserve tests go into `resources/js/admin.js` like the existing ones.

### No automatic expiry

Rows stay until marked. A daily prune would silently lose the seat list just before the operator needs it, which is the one thing this feature exists to prevent. The README tells the operator to review the tab regularly, and the tab shows how long each entry has waited. If an installation never cleans up, the rows accumulate; that is visible in the count and fixable with "Mark all listed" once the provider work is done.

## Risks / Trade-offs

- **Personal data outlives the deletion until the operator acts.** → Bounded by an explicit, one-click purge; only the fields the cleanup needs; README states the retention rule; the audit entry after marking holds only the pseudonymous provider ID.
- **A mis-marked entry loses the pointer to a paid seat.** → Marking only deletes local rows; it never touches the provider. The README says to delete at the provider first and mark afterwards.
- **`Str::afterLast` mis-splits if the subject format ever changes.** → The key is built in one place; a unit test pins the derivation, and the row also keeps the full `auth_subject`.
- **Bulk marking races with a re-registration.** → The delete's `whereNotIn` guard skips live identities; the response returns the remaining count and the tab reloads.
- **Deleting a provider user affects other applications.** → Stated in the tab and README; the app cannot know which other apps share the provider user.
- **Zitadel's delete may not free a seat on every plan.** → The README tells the operator to confirm the seat count in billing; the app's job ends at "which identity".
- **An operator who removes OIDC from the config keeps a hidden tab and unreachable rows.** → The tab appears again when OIDC is configured; the rows are still in the database and a `bd`-tracked follow-up can add a command if this ever bites.

## Migration Plan

A single new table; no change to `users`, no backfill and no behaviour change for existing accounts. Deployment is the usual migration, and rollback is dropping the table — the only loss is the pending cleanup list, and the provider users are untouched either way. Historical deletions cannot be reconstructed from the database; the README notes that an operator who wants the historical set can diff an older backup's OIDC subjects against the current table once, by hand.

## Open Questions

- Should the tab later also show accounts that still exist but have not signed in for a long time, clearly marked as "do not delete before the account is deleted"? It is the other half of per-seat waste, but it needs a different warning and is not safe by default, so it does not belong in this change.