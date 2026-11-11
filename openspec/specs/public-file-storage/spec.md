# public-file-storage Specification

## Purpose
Defines where the application stores the images it fetches or copies (post thumbnails, starred and shared thumbnail copies, newsletter copies and favicons) and how pages, feeds and mails link them.

## Requirements

### Requirement: Local volume or object storage
Stored images SHALL be kept in the storage volume unless `PUBLIC_STORAGE_DISK=s3` is set. With `s3` they SHALL be kept in `PUBLIC_STORAGE_BUCKET` at `PUBLIC_STORAGE_ENDPOINT` (default `https://storage.googleapis.com`), authenticated with `PUBLIC_STORAGE_KEY` and `PUBLIC_STORAGE_SECRET`. Every store, copy and delete SHALL then act on the bucket.

#### Scenario: Self-hosted default
- **WHEN** `PUBLIC_STORAGE_DISK` is unset and a feed refresh stores a thumbnail
- **THEN** it is written to the storage volume and served from `/storage/...` as before

#### Scenario: Cloud Storage
- **WHEN** `PUBLIC_STORAGE_DISK=s3` with a Cloud Storage bucket and HMAC keys, and a user stars a post with a thumbnail
- **THEN** the thumbnail copy is written to the bucket, and unstarring deletes it there

#### Scenario: Incomplete settings
- **WHEN** `PUBLIC_STORAGE_DISK=s3` is set without `PUBLIC_STORAGE_BUCKET`
- **THEN** the container stops at start naming `PUBLIC_STORAGE_BUCKET`

### Requirement: Stored images are linked at their public address
Pages, the starred feed and newsletter mails SHALL link stored images at `PUBLIC_STORAGE_URL` followed by the image's path. Without object storage the address SHALL be the site's `/storage`. With object storage it SHALL default to `<PUBLIC_STORAGE_ENDPOINT>/<PUBLIC_STORAGE_BUCKET>`. The bucket's images SHALL be readable without credentials at that address.

#### Scenario: Thumbnail in the card view
- **WHEN** object storage is used with the default URL and a post's thumbnail is `thumbs/4/812.jpg`
- **THEN** the card's image loads from `https://storage.googleapis.com/<bucket>/thumbs/4/812.jpg`

#### Scenario: Picture in a newsletter
- **WHEN** an edition with a card picture is sent while object storage is used
- **THEN** the mail's picture links the bucket address, not the site

#### Scenario: Own domain
- **WHEN** `PUBLIC_STORAGE_URL=https://img.example.com` is set
- **THEN** stored images are linked at `https://img.example.com/<path>`
