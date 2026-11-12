# Spec Delta

## MODIFIED Requirements

### Requirement: Desktop shell
At desktop width the interface SHALL show a persistent sidebar on the left, 20 rem wide, a toolbar above the reading area, and the reading area as the only scrolling region. The sidebar SHALL hold the Digest Loom logo, the navigation, the tags and the feeds. On the posts views the toolbar SHALL hold the search field, the time filter and the view selector. Other screens (share list, settings, newsletter, admin) SHALL use the same sidebar and show their own page header in place of the posts toolbar.

#### Scenario: Posts view
- **WHEN** a signed-in user opens `/` at desktop width
- **THEN** the sidebar with logo, navigation, tags and feeds is on the left, the toolbar with search, time filter and view selector is above the posts, and only the posts area scrolls

#### Scenario: Other screen
- **WHEN** the user opens the share list or settings
- **THEN** the same sidebar is shown, the posts toolbar is not, and the page has its own header

#### Scenario: Starred view
- **WHEN** the user opens the starred view
- **THEN** the toolbar shows the view selector but no search field or time filter, as before

#### Scenario: Newsletter sidebar has room
- **WHEN** a user with several sent editions opens the Newsletter page at desktop width
- **THEN** the sidebar is 20 rem wide and each past edition's title, date and Hide or Publish button are laid out without the button crowding the title
