# Spec Delta

## Purpose

Starred posts are kept per user instead of once for the whole installation.

## ADDED Requirements

### Requirement: Stars are per user
Starring, unstarring and the starred view SHALL apply to the signed-in user only. Every device where the same user is signed in SHALL see the same stars. Browser stars imported from older versions SHALL be added to the signed-in user.

#### Scenario: Same user, two devices
- **WHEN** a user stars a post on their phone and reloads the starred view on their laptop
- **THEN** the post is listed

#### Scenario: Different users
- **WHEN** user A stars a post
- **THEN** the star button on that post is not filled for user B, and user B's starred count is unchanged

#### Scenario: Thumbnails per user
- **WHEN** users A and B star the same post and user A unstars it
- **THEN** user B's starred copy still shows its thumbnail
