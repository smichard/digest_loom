# Spec Delta

## ADDED Requirements

### Requirement: Digests show custom links
When a post in a digest has custom links of the digest's user, the entry SHALL be followed by a sub-list headed "Links:" with one item per link, each linked with its label or domain, in the order they were added. This SHALL hold in the HTML and the plain-text part. A post without links SHALL look as before.

#### Scenario: Post with links
- **WHEN** a digest lists a post that has two custom links
- **THEN** below that entry the email shows "Links:" with both links, in the HTML part and in the text part

#### Scenario: Other user's links
- **WHEN** two users follow the same feed and only one added a link to a post
- **THEN** only that user's digest shows the link

#### Scenario: Escaped text
- **WHEN** a label contains `<b>x</b>`
- **THEN** the email shows it literally and no markup comes from it
