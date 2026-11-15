## Why

The Accounts tab of the admin console lists accounts newest first, so an operator who wants to find dormant accounts has to read every `Last sign-in` date and guess how long ago that was. Sorting only by creation date also makes the list awkward to scan by name, plan or usage.

## What Changes

- The Accounts table gets a `Days ago` column right after `Last sign-in`: the number of calendar days since the account's last sign-in, where `0` is today and `1` is yesterday. Accounts that never signed in show `Never`, as the `Last sign-in` column does.
- Every column header of the Accounts table becomes a sort control. Clicking the header of another column sorts the whole list by that column in ascending order; clicking the same header again toggles between ascending and descending.
- The sort is kept in the URL (`sort` and `direction` query parameters), so it survives reloads, search and paging, and the page's pager and search keep it. Account and admin actions still update the open account's row in place; the order refreshes on the next request.
- The default, with no `sort` parameter, stays newest first, as today.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `admin-console`: the account list requirement gains the `Days ago` value for each entry and the sortable headers, with their order for every column and direction.

## Impact

- `app/Http/Controllers/AdminController.php`: the accounts query sorts by the requested column and the account payload gains the days value.
- A small helper for the sortable columns (column, ascending/descending expression, and how derived columns such as plan and status are ordered) next to the controller's other console concerns.
- `resources/js/Pages/Admin.vue`: the `Days ago` cell and the clickable, `aria-sort`-carrying column headers.
- `resources/js/admin.js`: `consoleHref` carries the sort and direction.
- `tests/Feature/Admin/ConsoleTest.php` and `tests/js/admin.test.js`: ordering and days coverage.
- No route, migration, dependency or configuration changes.
