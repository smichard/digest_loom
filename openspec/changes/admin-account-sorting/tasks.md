# Tasks

## 1. Days since the last sign-in

- [x] 1.1 Send `last_login_days` with every account of the console: `null` when `last_login_at` is null, otherwise the whole calendar days between the UTC dates of the sign-in and of now, clamped to `0` for a future timestamp. Verify with `ConsoleTest` cases for a sign-in today (`0`), yesterday (`1`), 40 days ago (`40`), never (`null`) and a timestamp in the future (`0`), and by running `./vendor/bin/phpunit --filter ConsoleTest`.

## 2. Ordering the accounts in the query

- [x] 2.1 Add `App\Admin\AccountSort` with the sortable keys, the direction default (`asc`), the tie-break on `users.id`, the nulls-last rule for `email` and `last_login_at`/`last_login_days`, and the expressions of design.md for `name`, `sign_in`, `plan` (left join on `subscriptions`, ranks from `Entitlements`' rule and `Billing`'s price IDs) and `status` (suspended, then the `admin` gate's conditions in SQL, then active). Add the normalized address getter to `Admins` for the status expression. Verify with `ConsoleTest` ordering cases per column in both directions, including one account per plan and per status, and `./vendor/bin/phpstan analyse`.
- [x] 2.2 Read `sort` and `direction` in `AdminController::index`, refuse unknown keys by falling back to newest first, apply the ordering next to the search and counts, and pass `sort` and `direction` back to the page as props. Verify with `ConsoleTest` cases for an unknown sort, a missing direction, sorting combined with the search, and a sort held on page 2, then run `./vendor/bin/phpunit --filter ConsoleTest`.

## 3. Sortable headers and the new column

- [x] 3.1 Extend `consoleHref` with `sort` and `direction`, add a tested `nextDirection(sort, direction, key)` toggle to `admin.js`, and pass the sort through the search and the `Pager` links, so both keep it. Verify with `tests/js/admin.test.js` cases for the parameters, the paging/search URLs and the toggle (new column ascending, same column descending, other column restarting ascending), and run `npm test`.
- [x] 3.2 In `Admin.vue`, add the `Days ago` cell after `Last sign-in` (`Never` without a sign-in, right-aligned like the counts) and turn every header into an `aria-sort` `<th>` with a label button, a `↑`/`↓` on the sorted column and a hover/focus underline. Make the empty-state colspan follow the visible columns (10 with billing, 9 without). Verify with `npm test`, and in the browser at desktop and phone width in light and dark: each header sorts and toggles with the mouse and the keyboard, the arrow and `aria-sort` follow, the sort survives search and paging, and the row still updates in place after an action.

## 4. Integration

- [ ] 4.1 Run the whole suite and the static checks: `./vendor/bin/phpunit`, `npm test`, `npm run build`, `./vendor/bin/phpstan analyse`, `./vendor/bin/php-cs-fixer fix --dry-run --diff`, and `openspec validate admin-account-sorting --strict`. Verify the new ordering cases also pass on PostgreSQL as the `phpunit-pgsql` job of `.github/workflows/tests.yml` runs them.

## Workflow follow-up

- Archive the change once the review requirements are met and the suite is green.
