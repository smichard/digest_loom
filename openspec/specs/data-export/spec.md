# data-export Specification

## Purpose
Lets every user download a complete, machine-readable copy of their own data at any time, so they can keep it, inspect what is stored about them, or move to another service.

## Requirements

### Requirement: Download my data
The Account menu SHALL offer "Download my data" on every installation. It SHALL download a JSON file named `<app-name>-export-<YYYY-MM-DD>.json` with only the signed-in user's data.

#### Scenario: Download
- **WHEN** a signed-in user chooses "Download my data" on 2026-12-01
- **THEN** the browser downloads `rss-export-2026-12-01.json` (with the default app name), served as `application/json`

#### Scenario: Only own data
- **WHEN** user A and user B each have stars and user A downloads their data
- **THEN** the file contains user A's stars and none of user B's

#### Scenario: Not signed in
- **WHEN** a request without a session asks for the export
- **THEN** it gets a 401 and no data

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

### Requirement: Secrets stay out of the export
The export SHALL NOT contain the AI API key, the feed token, or any session or sign-in token, and SHALL NOT include image files.

#### Scenario: Saved API key
- **WHEN** a user with a saved AI API key downloads their data
- **THEN** the file contains their AI provider, endpoint, model and prompt, and does not contain the key in any form

### Requirement: Export includes the subscription
When the account has a subscription, the export SHALL contain its plan, status, renewal or end date and creation date. It SHALL NOT contain Paddle's customer or subscription IDs.

#### Scenario: Subscription
- **WHEN** a Pro user whose subscription renews on 2027-01-31 downloads their data
- **THEN** the export contains the plan "Pro", status `active` and the renewal date, and no Paddle customer or subscription ID

#### Scenario: No subscription
- **WHEN** a user who never subscribed downloads their data
- **THEN** the export's subscription is empty

### Requirement: Custom links are exported
The export SHALL contain the user's custom links, each with the post's link, its label, its URL and its place in the order.

#### Scenario: Export with links
- **WHEN** a user with two custom links on one post downloads their data
- **THEN** the file lists both with the post's link, label, URL and order
