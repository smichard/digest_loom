## MODIFIED Requirements

### Requirement: Share view at /share
The application SHALL serve the share view at `/share` in the posts views' two-pane layout, also under a proxy sub-path. Each entry SHALL be shown as the list view shows a post, most recently added first. Next to it (below it on narrow screens) SHALL be one tab per selected network, in alphabetical order, each holding that network's text in an editable text box. The left pane SHALL NOT show a `« Back` link; the main navigation leads to the other views.

#### Scenario: Open the share view
- **WHEN** a reader opens `/share` with two posts in the share list
- **THEN** both posts are shown in list view style, each with its network tabs and text box, the most recently added first

#### Scenario: One tab per selected network
- **WHEN** Bluesky, LinkedIn and Threads are selected and a reader opens `/share`
- **THEN** each entry shows the tabs `Bluesky`, `LinkedIn` and `Threads` in that order, the first tab is open, and choosing another tab shows that network's text

#### Scenario: Deselected network
- **WHEN** an entry has a Threads text and the reader deselects Threads
- **THEN** the entry shows no Threads tab, and the Threads text is shown again once Threads is selected again

#### Scenario: Back to the starred view
- **WHEN** a reader opens the share view from the starred view's sidebar
- **THEN** no `« Back` link is shown in the left pane

#### Scenario: Back to the home page
- **WHEN** a reader opens the share view from the home page's sidebar, or directly at `/share`
- **THEN** no `« Back` link is shown in the left pane

#### Scenario: Empty share list
- **WHEN** a reader opens `/share` and the share list is empty
- **THEN** a message explains that posts are added with the share button on starred posts
