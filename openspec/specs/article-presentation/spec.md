# article-presentation Specification

## Purpose
Defines how posts are presented in the card, grid, list, compact and flip layouts and in their empty, loading and error states, so that reading is comfortable and information-dense without changing what a post offers.

## Requirements

### Requirement: All five layouts are restyled and keep working
The card, grid, list, compact and flip layouts SHALL each be presented with the design system's tokens, typography and icons, and each SHALL stay selectable from the view selector, keep its own density, and keep the behavior described by the existing specs (selection and persistence, paging, flip paging by touch, keyboard and mouse, auto-advance, drawer, safe areas and reduced motion).

#### Scenario: Every layout renders
- **WHEN** the user switches through card, grid, list, compact and flip in the light and the dark theme
- **THEN** each layout renders correctly, the selection persists across a reload, and nothing overlaps or overflows at desktop and phone width

#### Scenario: Flip behavior
- **WHEN** the flip layout is used with touch, keyboard and auto-advance
- **THEN** paging, the position indicator, pausing on interaction and the progress indicator behave as before

### Requirement: Posts keep their information and actions
A post SHALL show the same information as before in every layout (title linking to the article, source feed with its colour, tags where shown, publication time, description where the layout shows one, thumbnail where there is one) with a clear hierarchy: the title is the most prominent element and metadata is quieter. The star and share actions, the duplicate-story grouping with its source attribution, and the read and unread cues SHALL remain where they were available, with unchanged behavior.

#### Scenario: Information present
- **WHEN** a post with a thumbnail, a description and two sources of the same story is shown in the card layout
- **THEN** its title, feed, time, description, thumbnail, the star and share actions and the other sources are shown

#### Scenario: Actions work
- **WHEN** the user stars a post and adds it to the share list
- **THEN** the counts in the navigation change and the post shows the starred and shared state, as before

### Requirement: Images do not shift the layout
Space for a post's thumbnail SHALL be reserved before it loads, using the image's known or a fixed aspect ratio, images SHALL load lazily below the first screen, and a post without a thumbnail SHALL show the existing placeholder treatment, so that loading images does not move the text around them.

#### Scenario: Slow image
- **WHEN** a thumbnail loads slowly
- **THEN** its space is already reserved and the text below and beside it does not move when it appears

#### Scenario: No thumbnail
- **WHEN** a post has no thumbnail
- **THEN** the layout shows its existing placeholder or text-only treatment without a gap

### Requirement: Feed status and errors stay visible
The feed status indicators in the feed list (reload in progress, last result, feed error with its message) and the reload status in the flip view SHALL stay visible and keep their wording, restyled with the status tokens and never relying on colour alone.

#### Scenario: Feed error
- **WHEN** a feed's last refresh failed
- **THEN** the feed list shows the error indicator with its message, with an icon and text and not only a colour

### Requirement: Empty, loading and error states
Views SHALL show the design system's shared states: no feeds (with the link to add feeds), no posts, no starred posts and no search results SHALL keep their existing wording; loading SHALL not blank the page or move content; a failed load SHALL show the shared error state with the message that exists today.

#### Scenario: No feeds
- **WHEN** a user without feeds opens the posts page
- **THEN** the shared empty state says there are no feeds yet and links to adding them in Settings

#### Scenario: Search without results
- **WHEN** a search matches nothing
- **THEN** the shared empty state says so and keeps the search term visible
