# Spec Delta

## MODIFIED Requirements

### Requirement: Export contents
The export SHALL contain a format version, the export time, and the following:

- the account: name, email, whether the email is verified, sign-in method and creation date
- the feeds in their order, with title, URL, tags, colour, hidden flag and picture origin
- the starred posts, with their star time
- the share list, with its texts and statuses
- the saved settings, including the account time zone
- the digests, with name, frequency, weekday, hour, tags, AI summary choice and on/off state
- the digest deliveries, with their digest name, period, status, number of posts, whether a summary was included and send time

#### Scenario: Feeds and stars
- **WHEN** a user follows two feeds and has starred one post, then downloads their data
- **THEN** the file lists both feeds in their configured order with their tags, and the starred post with its URL, title and star time

#### Scenario: Share text
- **WHEN** a user's share list holds a post with a generated text
- **THEN** the export contains that post's URL, title, text and status

#### Scenario: Digest history
- **WHEN** a user with a weekly digest got one digest of 12 posts, then downloads their data
- **THEN** the export contains the digest and that delivery with its period, status `sent`, 12 posts and send time

#### Scenario: Several digests
- **WHEN** a user with two digests downloads their data
- **THEN** the export lists both digests with their settings
