# Design

## Context

See `proposal.md` - Why, and `specs/admin-console/spec.md` for the requirements.

- The Accounts tab is paginated in the database, 50 per page, ordered `created_at desc, id desc`. The page receives the rows of one page and the page metadata; the client keeps its own copy so that an admin action can replace the open account's row without a reload.
- Each row already carries the raw `sign_in` method, the plan label (resolved by `Entitlements`) and suspension fields. The labels of the sign-in method and the status are mapped in `resources/js/admin.js` (`SIGN_IN_METHODS`, `accountStatus`).
- Dates are shown from the ISO strings as they are, without converting to the browser's time zone: the installation's time zone is `UTC`.
- A day count is not sent today; the console has no sort parameter and no state per column.

## Goals / Non-Goals

**Goals:**
- Sorting holds across the whole searched list and across pages, and a page link or a reload reproduces the same order.
- Every sortable column has one defined order, including the columns whose values are derived rather than stored.
- The days value is computed once, on the server, where it can be tested and where it matches the dates shown.

**Non-Goals:**
- Sorting the Audit log or the Backups tables.
- Multi-column sorts, remembered preferences, or sorting by a column that is not shown (Plan without billing).
- Re-ordering the rows already drawn after an admin action; the order is whatever the next request returns.

## Decisions

- **Sorting in the database, from `sort` and `direction` query parameters.** The user chose this over sorting the rows of the current page, so that "sort by last sign-in" finds the oldest account of the installation, not only of page one. The parameters are whitelisted: `direction` is `asc` or `desc` (default `asc` when a sort is given), an unknown or missing `sort` falls back to the default newest first, and the page is always page 1 of the new order. `consoleHref` builds the address and the Pager and the search form pass the sort on, so searching and paging keep it. The Inertia response echoes `sort` and `direction` as props for the header state.

- **One helper holds the column map: `App\Admin\AccountSort`.** A new namespace next to `app/Auth`, for the console's concerns. It exposes the sortable keys, applies the ordering to the accounts query and reports the default. Keeping it out of `AdminController` leaves the controller to pagination and actions, and gives the ordering expressions a place to be read and tested together.

- **Orderings.** Ties are always broken by `users.id` ascending, so pages don't overlap or skip rows. Accounts without an email and accounts that never signed in come last in both directions, with `case when <column> is null then 1 else 0 end` before the column's order.

  | Key | Order |
  | --- | --- |
  | `name` | `lower(users.name)` |
  | `email` | nulls last, then `lower(users.email)` |
  | `sign_in` | `users.auth_provider` - `email`, `local`, `oidc` sort in the same order as the shown labels `Email link`, `Local`, `OIDC` |
  | `plan` | rank `free` < `Pro` < `Premium`, the greater of the complimentary plan and an entitling subscription's price |
  | `created_at` | `users.created_at` |
  | `last_login_at` | nulls last, then `users.last_login_at` |
  | `last_login_days` | the same as `last_login_at`: ascending days are ascending sign-ins |
  | `feeds`, `stars` | `feeds_count`, `starred_posts_count` from `withCount` |
  | `status` | `suspended` last alphabetically: `active`, `admin`, `suspended` |

- **Plan rank in SQL.** The column shows `Entitlements`' label, which is the higher of the complimentary plan (`users.comp_plan`) and the subscription's plan. The subscription is a unique row per account, so the sort left-joins it and builds one `case`: premium when `comp_plan` is premium or an entitling subscription has a Premium price, Pro when `comp_plan` is set or the subscription entitles with any price (an unconfigured price counts as Pro, as `Entitlements` treats it), else free. Entitling means `Subscription::ENTITLING` statuses and no scheduled cancellation in the past, reusing the model's constant and the configured price IDs from `Billing`. The join happens only when sorting by plan, and only when billing is active, since the column is hidden otherwise. Alternative: a subquery per row or a rank column in the database; rejected as more code and a migration for a value that already has a single source.

- **Status rank in SQL.** `suspended` when `users.suspended_at` is set, otherwise `admin` when the account is an administrator, otherwise `active`. The administrator test repeats the `admin` gate in SQL: the local account, an OIDC account with `oidc_admin`, or a verified email in the normalized `ADMIN_EMAILS` list. The list is read through a small getter on `Admins` instead of parsing the config again. This repeats three conditions that `Admins::is()` owns; the two stay checked against each other by the ordering tests.

- **Days computed on the server.** Each account gets `last_login_days`: `null` when it never signed in, otherwise the difference in whole calendar days between the local dates of `last_login_at` and now - `0` today, `1` yesterday - clamped to `0` for a sign-in timestamp in the future. Calendar days, not 24-hour spans, so a sign-in at 23:59 shows `0` a minute later. The same value is displayed and sorted on, so the column and its order can't disagree.

- **Headers are buttons.** Each `<th>` gets `aria-sort` (`ascending`, `descending` or `none`) and holds a real `<button>` with the column label, which keeps keyboard and screen-reader use as it is for the existing header text. The sorted column shows `↑` or `↓` after its label, `aria-hidden`; the label of every header underlines on hover and focus so the affordance is visible. Numeric columns keep their right alignment, and the button fills the cell. Clicking the sorted column toggles the direction, clicking another column sorts it ascending. Alternative: Inertia `<Link>`s; rejected because a header is not a destination, and an `<a>` would suggest opening it elsewhere.

- **The empty-state colspan follows the visible columns.** It is `10` with billing and `9` without, instead of the fixed `9`, which the added column would otherwise overhang in both cases.

## Risks / Trade-offs

- [The SQL repeats what `Entitlements`, `Admins` and the JS label maps decide, and could drift] → The rank expressions live in one helper with a comment naming the PHP counterpart, and the ordering tests build one account per plan and per status and assert the order the labels imply. The test suite runs on SQLite and PostgreSQL, which also checks the expressions' portability.
- [Sorting by counts, `lower()` or a `case` cannot use an index] → The console is for administrators only, the table pages 50 rows, and the sortable columns of large installations are the exception; accepted.
- [`lower()` on SQLite only folds ASCII, so accented names may order unexpectedly] → The same limit exists for the collation of the database; the order is stable and case-insensitive for the names seen in practice.
- [A row updated in place may sit in the wrong place while sorting by status or last sign-in] → Accepted: the action's feedback and the open detail pane are worth more than a reorder, and the next request returns the right order; the same happens today with the newest-first default.
- [A header that sorts a derived column shows no visible cue of what "ascending" means for it] → The direction arrow and the documented order make it predictable; the spec states each column's order.
- [Deep-linking an unknown or stale `sort` value] → The whitelist falls back to newest first rather than failing the request.

## Migration Plan

No schema or data change: the days value is derived and the sort is a query parameter. Release the container as usual; nothing to roll back beyond reverting the release, and old addresses without `sort` keep behaving as today.
