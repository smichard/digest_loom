# Tasks

## 1. Administrators

- [x] 1.1 Add `ADMIN_EMAILS` and `OIDC_ADMIN_GROUPS` config, the `users.oidc_admin` column, and setting it in the OIDC callback from the groups claim. Verify `OidcLoginTest` cases for an admin group, no group, and losing the group at the next sign-in
- [x] 1.2 Define the `admin` gate (design §1) and the `EnsureAdmin` middleware returning 404. Verify the "Admin by email", "Unverified email" and "Removed from the list" scenarios, the local account being admin, and the "Regular user" scenario for `/admin` and one action endpoint
- [x] 1.3 Show the `Admin` link in the settings left pane for admins only. Verify the "Link" scenario with Inertia prop tests and `npm test`

## 2. Suspension

- [x] 2.1 Add `users.suspended_at` and `suspension_reason`, and `User::isSuspended()`. Verify that the migration round-trips
- [x] 2.2 Refuse suspended accounts in the local, OIDC and email-link sign-in paths with "This account is suspended.", and include suspension in email-link admission so the request response is unchanged (design §2). Verify the "OIDC" and "Email link request" scenarios and a local login test
- [x] 2.3 Add the `RejectSuspended` middleware to the authenticated group. Verify the "Open session" scenario for a page and a JSON request, and with a remember cookie
- [x] 2.4 Return 404 from `/favorites` for suspended owners, exclude suspended users from digests, and refuse non-deletion mail to them. Verify the "Starred feed" scenario and tests for the digest and mail exclusions
- [x] 2.5 Verify the "Unsuspend" scenario: data unchanged after suspend and unsuspend, and the feeds still followed

## 3. Overrides and complimentary plan

- [x] 3.1 Add `users.comp_plan` (`pro` or `premium`) and the four nullable limit override columns, and apply them in `Entitlements::for()` (design §3). Verify unit tests for "Override a limit", "Clear an override", "Override on the free plan", a complimentary Pro and Premium plan with billing active and inactive, a Premium subscription winning over a complimentary Pro, and `0` as unlimited

## 4. Admin actions and audit log

- [x] 4.1 Add the `admin_audit_log` table and an append-only `AdminAuditEntry` model (design §5). Verify a test that the model has no update path and that entries survive deleting the admin and the target
- [x] 4.2 Extract `AccountDeleter::delete()` from the foundation's deletion controller and use it there. Verify the existing account-deletion tests pass unchanged
- [x] 4.3 Add the admin action endpoints (suspend with reason, unsuspend, comp grant with the plan (Pro or Premium)/remove, limit set/clear, delete with typed name), each writing its audit entry in the same transaction and refusing actions on yourself. Verify feature tests for every action, its audit entry, the "Delete" and "Not on yourself" scenarios, and the "Recorded suspension" and "After deletion" scenarios

## 5. Console UI

- [x] 5.1 Add `GET /admin` with the paginated, searchable account list (metadata and counts only) and the audit log tab. Verify the "Search" and "No content" scenarios by asserting the Inertia props contain no feed names, star titles or share texts
- [x] 5.2 Build `Admin.vue` (accounts table, entry panel with actions and inline confirmations, plan column and comp action only when billing is active, audit log tab). Verify with `npm test` and a browser check of each action

## 6. Backups page

- [x] 6.1 Add `GET /admin/backups`, `GET /admin/backups/stored` and `POST /admin/backups` behind `EnsureAdmin` and `Backups::configured()`, the `backup:requested` flag with its scheduler entry, and the `backup_requested` audit entry without a target (design §7). Verify feature tests for the "Configured", "Not configured", "Storage unreachable", "Already running" and "Audit" scenarios, and that `php artisan schedule:list` shows the entry only when backups are configured
- [x] 6.2 Add the `Backups` tab to `Admin.vue` (runs table, stored backups, `Back up now` with polling, the restore command and the README link). Verify with `npm test`, and with a browser check of the "Request" and "No restore" scenarios plus a real backup against the S3 service of docker-compose.testing.yml

## 7. Documentation and checks

- [ ] 7.1 Document the admin configuration (including that the local account is always admin), the console, suspension effects and the audit log's personal data in README. Document the Backups page too. Verify the variables match the config
- [ ] 7.2 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-admin-console --strict`, and verify all pass

## Workflow follow-up

- Implement after `add-email-account-foundation` and `add-paddle-billing` are applied. `add-offsite-backups` is already implemented.
- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review and verify the new `admin-console` and `account-suspension` main specs.
