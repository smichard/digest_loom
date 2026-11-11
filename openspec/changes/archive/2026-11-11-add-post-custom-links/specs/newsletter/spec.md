# Spec Delta

## ADDED Requirements

### Requirement: Editions show custom links
When a post in a newsletter edition has custom links of the newsletter's owner, its item SHALL be followed by a sub-list headed "Links:" with one item per link, linked with its label or domain, in the order they were added. This SHALL hold in the preview, the sent email, the "View Online" page and the public edition page, which show the same stored content. A sent edition SHALL keep the links it was sent with, whatever the owner changes later.

#### Scenario: Preview and send
- **WHEN** an edition holds a post with two custom links
- **THEN** the preview and the sent email show "Links:" with both links under that item

#### Scenario: View Online and public page
- **WHEN** a recipient opens "View Online", or a visitor opens the public page of that sent edition
- **THEN** both show the same "Links:" sub-list

#### Scenario: Changed after sending
- **WHEN** the owner deletes a custom link after the edition was sent
- **THEN** the sent edition, its "View Online" page and its public page still show it

#### Scenario: Item without links
- **WHEN** an item's post has no custom link
- **THEN** the item shows no "Links:" heading

#### Scenario: Every template
- **WHEN** an edition uses the cards layout or the list layout
- **THEN** the links appear in both
