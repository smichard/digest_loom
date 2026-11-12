# Tasks

## 1. Remove the feature from the code

- [ ] 1.1 Run `git revert --no-commit a5c00bd`, resolve the conflicts in `README.md` and `routes/web.php` keeping later work, and keep the archived epic folder as it is; verify with `git status` showing no leftover conflict markers and the 14 new feature files gone (model, service, `PostLinkController`, the three Vue parts, `customLinks.js`, the six test files, the migration)
- [ ] 1.2 Check `routes/web.php` and the README by reading: only the three `/posts/links` routes and the `PostLinkController` import are gone, the post-ordering routes and the public-page, sign-up and ordering README text remain, and no `custom-links` anchor is left; verify with `php artisan route:list` listing the ordering routes and `grep -n -i "custom link" README.md` printing nothing
- [ ] 1.3 Search for leftovers outside `openspec/`: `grep -rIl -i "customlink\|custom_link\|custom link" app resources routes config database tests`; verify the only hit is `resources/js/Parts/Link.js`, the unrelated Inertia link wrapper, which stays untouched

## 2. Drop the table

- [ ] 2.1 Add migration `2026_11_20_000000_drop_custom_links_table` with `up()` calling `Schema::dropIfExists('custom_links')` and a `down()` that recreates the empty table with the original columns and the `user_id, post_hash` index; verify with a feature test that running it on a database that has the table removes it, running it where the table is absent does nothing, and `down()` brings the empty table back
- [ ] 2.2 Check that the create migration is gone and a fresh `migrate:fresh` on a scratch database ends without a `custom_links` table (set `DB_*` to a scratch SQLite in the same command, never against the real `.env` database); verify with `Schema::hasTable('custom_links')` being false

## 3. Verify

- [ ] 3.1 Run the gates: `php artisan test` (only the two known local `.env` failures expected), `vendor/bin/phpstan analyse --memory-limit=1G`, `npx vitest run` and `npm run build`; verify they pass, with the test count lower by exactly the removed custom-link cases
- [ ] 3.2 Confirm the shared views still behave without the feature by running the digest, newsletter rendering and archive, share list, data export and post view tests; verify they pass without custom-link cases

## 4. Specs, deploy note and wrap-up

- [ ] 4.1 Run `openspec validate revert-post-custom-links --strict`; verify it passes
- [ ] 4.2 Add a note to the local, git-ignored `DEPLOY_GCP.md` that the release containing this revert must be deployed in the reverse order (web and worker first, then the migrate job that drops `custom_links`, after a Cloud SQL backup), and remove the note after that deploy; verify by reading the file
- [ ] 4.3 Archive the change with the sync: verify `openspec/specs/custom-links/` is gone, the four requirements are gone from `share-list`, `email-digest`, `newsletter` and `data-export`, `openspec validate --specs` passes, and the archived `add-post-custom-links` folder is untouched
