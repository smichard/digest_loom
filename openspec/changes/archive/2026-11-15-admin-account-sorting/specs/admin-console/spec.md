# Spec Delta

## MODIFIED Requirements

### Requirement: Account list
The console SHALL list accounts, 50 per page, newest first unless another sort is requested, searchable by name or email. Each entry SHALL show:
- name, email and whether it is verified, sign-in method
- plan (when billing is active)
- created and last sign-in dates, and the number of calendar days since the last sign-in
- number of feeds and stars
- status: active, suspended or admin

It SHALL NOT show the content of a user's feeds, stars, share list or settings.

#### Scenario: Search
- **WHEN** an admin searches for `example.org`
- **THEN** only accounts whose name or email contains `example.org` are listed

#### Scenario: No content
- **WHEN** an admin opens an account's entry
- **THEN** they see its counts but not the feed names, starred titles or share texts

#### Scenario: Days since the last sign-in
- **WHEN** an account signed in earlier today, another signed in yesterday and a third never signed in
- **THEN** the `Days ago` column shows `0`, `1` and `Never` for them

#### Scenario: Days are calendar days
- **WHEN** an account signed in just before midnight in the installation's time zone and the console is opened just after it
- **THEN** `Days ago` is `0` until the date changes, not a fraction of 24 hours

## ADDED Requirements

### Requirement: Sortable column headers
Every column header of the account list SHALL sort the whole searched list, not only the rows of the page shown. The first press SHALL sort ascending and each further press on the same header SHALL toggle between descending and ascending. The header of the sorted column SHALL show its direction.

#### Scenario: Toggle
- **WHEN** an admin presses `Name` and presses it again
- **THEN** the accounts are listed by name ascending, then descending

#### Scenario: The whole list
- **WHEN** the accounts span several pages and an admin sorts by last sign-in
- **THEN** the oldest sign-in of every account is on the first page, not only of the accounts that were on the page before

#### Scenario: Other column
- **WHEN** `Name` is sorted descending and an admin presses `Stars`
- **THEN** the accounts are listed by stars ascending, and only `Stars` shows a direction

### Requirement: The sort survives reloading, paging and searching
The sort and its direction SHALL be part of the page's address, so that reloading the page, opening another page of the list or searching keep them.

#### Scenario: Kept while searching and paging
- **WHEN** an admin sorts by stars and then searches or opens the next page
- **THEN** the results stay sorted by stars, and the header still shows the direction

### Requirement: Unknown sort falls back to newest first
A sort the console does not know SHALL be ignored, so the list is newest first as without a sort.

#### Scenario: Unknown sort
- **WHEN** the address asks for a column the console does not sort by
- **THEN** the list is newest first and no header shows a direction

### Requirement: Order of each column
Each column SHALL sort by the value it shows. Name and email sort alphabetically, ignoring case, accounts without an email last. Sign-in sorts by method. Plan sorts from free over Pro to Premium, subscribed or complimentary. Created and last sign-in sort chronologically, days ago from fewest to most days, feeds and stars by number. Status sorts active, admin, then suspended.

#### Scenario: Never signed in
- **WHEN** an admin sorts by last sign-in or by `Days ago`, ascending or descending
- **THEN** the accounts that never signed in are listed after all others

#### Scenario: Plan
- **WHEN** an admin sorts by plan and the accounts have the free plan, a complimentary Pro plan, a Pro subscription and a Premium subscription
- **THEN** the free accounts come first, then the Pro ones, then the Premium ones

#### Scenario: Status
- **WHEN** an admin sorts by status
- **THEN** active accounts come first, then administrators, then suspended accounts
