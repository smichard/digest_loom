## MODIFIED Requirements

### Requirement: The page looks like the newsletter overview
The page SHALL use the newsletter public pages' styling, with the brand header at the top and the brand footer at the bottom. Below the header it SHALL show the heading "Recommended Reads", the author block with the picture, the name and a LinkedIn icon link, whichever the owner has set in the Account menu, and the starred articles. The browser title SHALL be "Recommended Reads". With no author details set it SHALL show no author block and no name. No other account detail, such as the sign-in name or email, SHALL appear.

#### Scenario: Full page
- **WHEN** the owner has set a name, a picture and a LinkedIn profile and the page is public
- **THEN** the page shows the brand header, "Recommended Reads", the picture and name, a LinkedIn icon linking to the profile, the articles and the brand footer

#### Scenario: Title
- **WHEN** a visitor opens the page
- **THEN** the heading and the browser title say "Recommended Reads" and neither says "Favorites"

#### Scenario: No author details
- **WHEN** the owner has set none of them
- **THEN** the page shows no author block and no name

#### Scenario: Private account name
- **WHEN** the account's sign-in name is `jane@corp.example` and no author name is set
- **THEN** that name appears nowhere on the page

### Requirement: The page lists the starred articles
The page SHALL list the owner's starred articles, most recently starred first, in pages whose size depends on the layout: 30 for `List`, 12 for `Cards`, 12 for `Two-column cards` and 24 for `Grid`. Each article SHALL show its title as a link to the original, the source feed's name and the date it was starred, and the picture and description where the layout shows them. Links SHALL open the original article with `rel="noopener"`. An owner with no starred article SHALL get a short empty-state text.

#### Scenario: Newest first
- **WHEN** the owner starred article A yesterday and article B today
- **THEN** B is listed above A

#### Scenario: Paging
- **WHEN** the owner has 45 starred articles
- **THEN** the first page shows 30 in `List`, 12 in `Cards`, 12 in `Two-column cards` and 24 in `Grid`

#### Scenario: Unstarring
- **WHEN** the owner unstars an article
- **THEN** it is gone from the page on the next request

#### Scenario: Nothing starred
- **WHEN** the page is public and the owner has starred nothing
- **THEN** the page shows an empty-state text and no list

### Requirement: The owner chooses the layout
The Favorites menu SHALL offer the layouts `List` (one line per article), `Cards` (one column of cards with pictures), `Two-column cards` (cards with pictures in two columns) and `Grid` (cards with pictures in a grid that fills the width of the page), each as an icon with a visible name, chosen like radio buttons, `List` by default. Exactly one SHALL be chosen, the choice SHALL be saved with the other page settings and applied to the page at once, and the arrow keys SHALL move between the options. A card without a picture SHALL show a neutral placeholder. A layout saved earlier SHALL stay as it was.

#### Scenario: Default
- **WHEN** an owner who never chose a layout opens the Favorites menu
- **THEN** `List` is chosen and the four icons are shown with their names

#### Scenario: Choose
- **WHEN** the owner chooses `Two-column cards` and saves
- **THEN** the page shows the articles as cards with pictures, two per row

#### Scenario: Choose grid
- **WHEN** the owner chooses `Grid` and saves
- **THEN** the page shows the articles as cards that fill the full width of the page, in one column on a phone and up to four columns on a wide screen

#### Scenario: Keyboard
- **WHEN** the owner moves between the options with the arrow keys
- **THEN** the focused layout is chosen and announced by its name

#### Scenario: Invalid value
- **WHEN** a request sends a layout other than `list`, `cards`, `two-column` or `grid`
- **THEN** it is refused and the saved layout is unchanged

#### Scenario: Earlier choice
- **WHEN** an owner saved `cards` before the grid existed
- **THEN** the menu still shows `Cards` and the page still shows one column of cards

## ADDED Requirements

### Requirement: The grid layout starts at the left edge
In the `Grid` layout the page content SHALL use the full width of the page with the same side margins as the header, and the heading and the author block (picture, name and icons) SHALL start at the left edge of the grid, not in a narrower centred column. The other layouts SHALL keep their narrow column.

#### Scenario: Grid alignment
- **WHEN** a page with an author picture, a name and icons is shown in `Grid`
- **THEN** the heading, the picture, the name and the icons start at the same left edge as the first card

#### Scenario: Other layouts
- **WHEN** the same page is shown in `List`
- **THEN** the content stays in the narrow centred column

### Requirement: The articles are paged with a page navigator
When the articles take more than one page, the page SHALL show a navigator below them with `Previous` and `Next` links and page numbers: the first and last page, the current page and two pages on each side, with a gap mark between numbers that are not adjacent. `Previous` is left out on the first page and `Next` on the last. The current page SHALL be marked as current for assistive technology and not be a link. The navigator SHALL work without script, be left out when there is one page, and a page number beyond the last SHALL answer 404.

#### Scenario: Many pages
- **WHEN** the owner has 400 starred articles in `Grid` (17 pages) and a visitor is on page 8
- **THEN** the navigator shows `Previous`, 1, a gap, 6, 7, 8, 9, 10, a gap, 17 and `Next`

#### Scenario: First page
- **WHEN** a visitor is on page 1 of 3
- **THEN** the navigator shows 1 as the current page, 2, 3 and `Next`, and no `Previous`

#### Scenario: One page
- **WHEN** all articles fit on one page
- **THEN** no navigator is shown

#### Scenario: Beyond the end
- **WHEN** a visitor requests `?page=99` and there are 3 pages
- **THEN** the response is 404

#### Scenario: Keyboard and screen reader
- **WHEN** a visitor reaches the navigator with the keyboard
- **THEN** it is a landmark named "Pages", every number is a focusable link and the current number is announced as the current page
