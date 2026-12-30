<h1 align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="resources/images/brand/logos/digest-loom-lockup-dark.svg">
    <img src="resources/images/brand/logos/digest-loom-lockup-light.svg" alt="Digest Loom: Curate what matters." width="320">
  </picture>
</h1>

<p align="center">

[![Container Build](https://github.com/smichard/digest_loom/actions/workflows/action.yml/badge.svg?branch=main "Status of the last build")](https://github.com/smichard/digest_loom/actions/workflows/action.yml)<br>
[![Container Registry on Quay](https://img.shields.io/badge/Quay-Container_Registry-46b9e5 "Container Registry on Quay")](https://quay.io/repository/michard/digest_loom)
[![Container Registry on GHCR](https://img.shields.io/badge/GHCR-Container_Registry-2088ff "Container Registry on GitHub")](https://github.com/smichard/digest_loom/pkgs/container/digest_loom)

</p>

Digest Loom weaves your RSS and Atom feeds into one calm, personal reading stream. Duplicate stories are collapsed, the posts worth keeping are starred and synced across your devices, and the best of them can be turned into AI-drafted social posts, email digests or a newsletter. It is a simple, opinionated web application with a clean, social-feed-like UI, and you can run it yourself as a single container.

## About this Fork

This project is a fork of [danb/rss](https://codeberg.org/danb/rss). On top of the original, it adds:

- **Menu selector pinned to the top right corner.** The menu stays in place at the top right instead of moving with the page.
- **Digest Loom design.** A shared design system: a sidebar and toolbar on desktop, a compact header, bottom navigation and filter sheet on phones, serif headings and a light and a dark palette, all built from semantic tokens (see [Customizing the styling](#customizing-the-styling)). The default dark background changed from the earlier grey (`#101828`) to the Digest Loom dark `#101B20`; set `APP_DARK_BACKGROUND="#101828"` to keep the old one.
- **Configurable theme.** Set the UI theme with the `APP_THEME` environment variable. It accepts `system`, `dark` or `light` (see [App Configuration](#app-configuration)).
- **Configurable dark background.** Set the background colour of the dark theme to any hex colour with `APP_DARK_BACKGROUND`, for example pure black for an OLED screen. The sidebar, hovered posts, buttons and flip view use matching lighter or darker shades of it (see [App Configuration](#app-configuration)).
- **Flip view.** An extra layout in the style of a digital newspaper that you can flip through page by page.
- **Flip view auto-advance.** Flip view can turn its pages on its own, for a wall screen or kiosk PC (see [Kiosk / Information Display](#kiosk--information-display)).
- **Feed favicons.** Each feed's website icon is shown on posts without a thumbnail in flip and grid view. The site can be set per feed as its picture origin (see [Feed Configuration](#feed-configuration)).
- **Failing feed marker.** Feeds whose last fetch failed show a warning icon with the reason in the feed list.
- **Cleaner aggregator titles.** For Google News and similar feeds, the publisher is removed from the title and shown as "via …" instead.
- **Duplicate stories collapsed.** The same story from several feeds is shown once, listing all its feeds.
- **Per-user data.** Every user who signs in has their own feeds, stars, share list and settings, including their own AI key.
- **Starred posts.** Posts can be starred and found again under "Starred". Stars are stored on the server, so all of a user's devices see the same list (see [Starred Posts](#starred-posts)).
- **Starred posts RSS feed.** Pro and Publisher accounts can publish their starred posts, with thumbnails, as a public RSS feed at `/<id>/favorites.xml` (see [Starred Posts RSS Feed](#starred-posts-rss-feed)).
- **Public favorites page.** Pro and Publisher accounts can publish their starred articles on an optional public page with an optional public RSS feed (see [Favorites Page](#favorites-page)).
- **Time filter.** Listings can be limited to the last 24 hours, 7 days or 30 days.
- **Settings page.** Theme, dark background, auto-advance, the feed list and the AI provider are set per user in the browser at `/settings`. Changes are kept across container restarts (see [Settings](#settings)).
- **Share list with AI-written social media posts.** Starred posts can be added to a share list, where an AI provider drafts a post for each network you share to (Bluesky, LinkedIn, Mastodon, Threads) that you can edit and hand to that network (see [Share List](#share-list)).
- **Login.** A local account from environment variables and/or single sign-on through any OIDC provider (Authelia, Keycloak, Authentik, …), with group or email allowlists and "Stay signed in" for kiosks (see [Authentication](#authentication)).
- **Container listens on port 8080.** The image serves on the unprivileged port 8080 instead of 80, so it also runs under rootless podman. Existing port mappings need the container side changed from `80` to `8080` (see [Docker Usage](#docker-usage)).

## Features

The following features are built into the application:

- Supports RSS and ATOM formats.
- Regular auto-fetching of RSS feeds.
  - Every hour by default, configurable down to 5 mins. 
- Custom feed names and colors.
- Feed-based tags for categorization.
- Ability to hide feed posts by default.
- 5 different post layout modes (card, grid, list, compact, flip).
- Fetching of page open-graph images.
- Feeds managed per user on the settings page.
- Separate feeds, stars, share list and settings for every user.
- System-based dark/light theme.
- Post title/description search.
- Feed website favicons on posts without a thumbnail (flip and grid view).
- Red dot next to feeds whose last fetch failed, with the reason on hover.
- Duplicate stories across feeds shown once, with all their feed names.
- Publisher suffixes removed from Google News titles and shown as "via <publisher>".
- Time filter (last 24 hours, 7 days or 30 days), combinable with search.
- Flip view auto-advance for kiosk displays (see [Kiosk / Information Display](#kiosk--information-display)).
- Settings page for the theme, dark background, auto-advance, feeds and AI provider, per user (see [Settings](#settings)).
- Starred / read-later posts, stored on the server per user and shared by all of that user's devices. They survive old posts being pruned.
- Public RSS feed of a user's starred posts, on the plans with the favorites page (see [Starred Posts RSS Feed](#starred-posts-rss-feed)).
- Share list for starred posts with AI-drafted, editable posts for Bluesky, LinkedIn, Mastodon and Threads (OpenAI, Anthropic, OpenRouter or any OpenAI compatible API, see [Share List](#share-list)).
- MCP server: ask Claude or any other MCP client about your feeds, search, star posts and manage the share list and digests with a personal token (see [MCP Server](#mcp-server)).
- Optional newsletter: bundle share list posts into numbered editions with your own text and design, and send them to recipients who confirmed by email (see [Newsletter](#newsletter)).
- Login with a local account and/or single sign-on through any OIDC provider (see [Authentication](#authentication)).
- Optional email digests of new posts (see [Email Digest](#email-digest)).
- Admin console for accounts and sign-ins (see [Admin Console](#admin-console)).
- Offsite backups and monitoring: health endpoint, error reporting and heartbeat (see [Offsite Backups](#offsite-backups) and [Monitoring](#monitoring)).
- Ready-to-use docker image.
- Mobile screen compatible.
- Built-in support to prune old post data, on by default after 90 days.
- Per-user quotas and request rate limits (see [Limits](#limits)).
- Optional Starter, Pro and Publisher plans through Paddle for hosted installations, off by default (see [Billing](#billing-saas-only)).

## Limitations

The below possibly expected features are missing from this application.

- No import of full post/article content.
- No user management UI: the local account comes from environment variables and OIDC accounts from the identity provider.
- No customization, extension or plugin system.
- No organisation upon simple feed-level tagging.
- Error handling is limited. Failing feeds are marked in the feed list, but other issues may not be reported clearly.

Upon the above, it's quite likely you'll come across issues. This project was created to meet a personal need while learning some new technologies. Much of the logic is custom written instead of using battle-tested libraries. 

## Screenshots

<table>
    <tbody>
        <tr>
            <td width="50%">
                <strong>Card View</strong>
                <img src="screenshots/card-view.png" alt="Card View">
            </td>
            <td width="50%">
                <strong>List View</strong>
                <img src="screenshots/list-view.png" alt="List View">
            </td>
        </tr>
        <tr>
            <td width="50%">
                <strong>Compact View</strong>
                <img src="screenshots/compact-view.png" alt="Compact View">
            </td>
            <td width="50%">
                <strong>Grid View</strong>
                <img src="screenshots/grid-view.png" alt="Grid View">
            </td>
        </tr>
        <tr>
            <td width="50%">
                <strong>Dark Mode</strong>
                <img src="screenshots/dark-mode.png" alt="Dark Mode">
            </td>
            <td width="50%">
                <strong>Flip View</strong>
                <img src="screenshots/flip-view.jpg" alt="Flip View">
            </td>
        </tr>
    </tbody>
</table>


## Docker Usage

A pre-built docker image is available to run the application. 
Storage data is confined to a single `/app/storage` directory for easy volume mounting.
Port 8080 is exposed by default for application access. This application does not support HTTPS, for that you should instead use a proxy layer such as nginx.

> **Upgrading: a login is now required.** After updating, the site shows only the login page until you configure a way to sign in: `AUTH_USERNAME` with `AUTH_PASSWORD` or `AUTH_PASSWORD_HASH`, and/or the `OIDC_*` variables. The personal starred posts feed moved to the public feed of the favorites page (`/<id>/favorites.xml`); update your feed reader subscriptions. See [Authentication](#authentication).

> **Upgrading: email sign-in was removed.** Sign-in by email link no longer exists, so `AUTH_EMAIL_ENABLED`, `AUTH_EMAIL_ALLOWED`, `AUTH_EMAIL_ALLOW_ALL` and `AUTH_EMAIL_SESSION_DAYS` do nothing and can be deleted from your environment. Unused sign-in links are invalidated by the upgrade. Accounts that were created by email link keep their data but can no longer sign in; their browsers are signed out within 30 days of their last sign-in. Use the local account or single sign-on instead.

> **Upgrading: deleted OIDC accounts leave a cleanup entry.** When single sign-on is configured, the admin console gains a **Sign-ins** tab. It lists the identities whose accounts were deleted here and that you still have to remove at the identity provider, so you can free their seats. Only deletions made after the upgrade are recorded; earlier ones can't be reconstructed from the database, so diff the OIDC subjects of an older backup against the current `users` table once, by hand, if you need them. See [Admin Console](#admin-console).

> **Upgrading: feeds on your LAN or a local Ollama.** The server now only fetches public addresses. Feeds on private addresses and a local AI endpoint stop working (they show "Address not allowed") until you list them in `FETCH_ALLOWED_HOSTS`, see [Outbound Requests](#outbound-requests).

> **Upgrading behind a public load balancer or CDN:** forwarded headers (`X-Forwarded-For`, `-Proto`, `-Host`, `-Port`, `-Prefix`) are now only trusted from private addresses. If your proxy reaches the container from a public address, set `TRUSTED_PROXIES` to its addresses or ranges, otherwise the app sees the proxy's IP as the client and treats HTTPS requests as plain HTTP (no HSTS, no `Secure` cookies). See [Security Headers](#security-headers).

> **Forwarded headers inside the image:** Caddy trusts the same proxies as `TRUSTED_PROXIES`. From any other address it replaces `X-Forwarded-For`, `-Proto` and `-Host` with its own values and drops `X-Forwarded-Port` and `-Prefix`, which it would otherwise pass through to PHP. Keep this in mind when changing `docker/Caddyfile`.

> **Upgrading: data is now per user, and existing data is not carried over.** Stars, the share list, settings and `feeds.txt` are not migrated. After updating, every user starts with no feeds, no stars, an empty share list and default settings, and adds their feeds under Settings → Feeds. Before updating, note your feed URLs (from `feeds.txt`) and copy any share texts you want to keep. `APP_CONFIG_FILE` is no longer used.

> **Upgrading: old posts are now pruned by default.** Posts older than 90 days, and their thumbnails, are deleted daily unless `APP_PRUNE_POSTS_AFTER_DAYS` says otherwise. Set `APP_PRUNE_POSTS_AFTER_DAYS=false` to keep all posts as before. Starred posts and share list entries are copies and stay. Feeds nobody follows any more are deleted 7 days after the last user removed them. Per-user quotas and rate limits now apply, with defaults a single household won't notice, see [Limits](#limits).

> **Upgrading: browsers that used "Stay signed in" with the local account are asked to sign in once more.** The check that signs out browsers after the local account changes now also covers the username, so existing remember cookies of the local account no longer match.

> **Upgrading from an image that listened on port 80:** change the container side of your port mapping from `80` to `8080` (for example `"8080:80"` becomes `"8080:8080"`), or set `SERVER_PORT=80` to keep the old port.

#### Docker Run Command Example

In the below command, the application will be accessible at http://localhost:8080 on the host and the files would be stored in a `/home/barry/digest-loom` directory.

```shell
docker run -d \
    --restart unless-stopped \
    -p 8080:8080 \
    -e AUTH_USERNAME=barry \
    -e AUTH_PASSWORD_HASH='$2y$12$...' \
    -v /home/barry/digest-loom:/app/storage \
    quay.io/michard/digest_loom:latest
```

The same image is also published to the GitHub Container Registry as `ghcr.io/smichard/digest_loom:latest`.

#### Docker Compose Example

In the below `docker-compose.yml` example, the application will be accessible at http://localhost:8080 on the host and the files would be stored in a `./digest-loom-files` directory relative to the docker-compose.yml file.

```yml
---
version: "2"
services:
    digest-loom:
        image: quay.io/michard/digest_loom:latest
        container_name: digest-loom
        environment:
            - APP_NAME=Digest Loom
            - AUTH_USERNAME=barry
            - AUTH_PASSWORD_HASH=$$2y$$12$$...   # "$$" escapes "$" in compose files
        volumes:
            - ./digest-loom-files:/app/storage
        ports:
            - "8080:8080"
        restart: unless-stopped
```

#### Image Tags

The images `quay.io/michard/digest_loom` and `ghcr.io/smichard/digest_loom` are published with the same tags:

- `latest`: the newest build of the `main` branch or the newest release, whichever was published last.
- `sha-<commit>`: one tag per build, for example `sha-9fd2ade`, to pin an exact commit.
- `<version>`: one tag per release, for example `3.0.0`, once releases are tagged.

To stay on a release instead of following `latest`, use its version, for example `quay.io/michard/digest_loom:3.0.0` in the `docker run` command or the `image:` line of the compose file.

To cut a release, tag the commit with `v` and the version and push that one tag. The build publishes the image as `<version>` (without the `v`), `sha-<commit>` and `latest`. Pre-release tags such as `v3.0.0-rc.1` get their version tag but leave `latest` unchanged:

```shell
git tag v3.0.0
git push origin v3.0.0
```

Fork releases start at `v3.0.0`, above the `v2.2.3` inherited from the original project. Push tags one at a time and avoid `git push --tags`, which would also push all inherited upstream tags.


### Building the Docker Image

If you'd like to build the image from scratch, instead of using the pre-built image, you can do so like this:

```shell
docker build -f docker/Dockerfile .
```

### Databases, shared storage and container roles

Without the settings below, the image runs as one container with SQLite and a volume, as described above. They let it run as several containers that share a PostgreSQL database and a bucket, for example on [Google Cloud Run](#google-cloud-run).

| Variable | Default | Meaning |
|---|---|---|
| `DB_CONNECTION` | `sqlite` | `sqlite` (the file in `/app/storage/database`) or `pgsql`. Any other value stops the container |
| `DB_HOST` | `127.0.0.1` | PostgreSQL host. A path starting with `/` is a socket directory, such as Cloud Run's `/cloudsql/<project>:<region>:<instance>` |
| `DB_PORT` | `5432` | PostgreSQL port |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `rss`, `rss`, empty | PostgreSQL database and user |
| `SESSION_DRIVER` | `file` | `database` keeps sign-ins in the database, so every instance knows them |
| `CACHE_DRIVER` | `file` | `database` shares rate limits and the locks that keep a feed from being refreshed twice |
| `PUBLIC_STORAGE_DISK` | `local` | `s3` keeps thumbnails and favicons in an S3-compatible bucket instead of the volume |
| `PUBLIC_STORAGE_BUCKET`, `PUBLIC_STORAGE_KEY`, `PUBLIC_STORAGE_SECRET` | | Bucket and access key, required with `s3` |
| `PUBLIC_STORAGE_ENDPOINT` | `https://storage.googleapis.com` | S3 endpoint of the storage |
| `PUBLIC_STORAGE_URL` | `<endpoint>/<bucket>` | Public address of the bucket, for example `https://img.example.com` for a CDN or own domain |
| `CONTAINER_ROLE` | `all` | `all`, `web`, `worker` or `migrate`, see below |
| `PORT` | empty | Port to listen on; wins over `SERVER_PORT`. Cloud Run sets it |
| `SERVER_PORT` | `8080` | Port to listen on without `PORT`. Not 9000, which php-fpm uses inside the container |

PostgreSQL starts empty: nothing is copied from an existing SQLite file. With `PUBLIC_STORAGE_DISK=s3` the bucket must be readable by everyone, since pages, the starred posts feed and newsletters link the images there directly, and the Content Security Policy allows images from the origin of `PUBLIC_STORAGE_URL`. The images are the same ones the site shows anyway. Don't let everyone list the bucket.

`CONTAINER_ROLE` decides what a container runs:

| Role | Runs | Migrations | `APP_KEY` |
|---|---|---|---|
| `all` | Web server, queue worker and scheduler (cron) | At start | From the environment, or generated into `/app/storage/app.key` |
| `web` | Web server | No | Required |
| `worker` | Queue worker and the scheduler (`schedule:work`), and a web server that answers only `/up` | No | Required |
| `migrate` | The migrations, then exits with their status | Yes | Required |

The split roles have no volume to keep a generated key in, so they stop at start without `APP_KEY`. Run exactly one `worker`, otherwise scheduled tasks run more than once. Run the `migrate` role once per release, before the new `web` and `worker` containers start.

Built-in backups need SQLite. On PostgreSQL, use the database service's backups, see [Offsite Backups](#offsite-backups).

## Google Cloud Run

The image runs on Cloud Run with Cloud SQL for PostgreSQL and a Cloud Storage bucket: a job runs the migrations, one `worker` service works the queue and the schedule, and a `web` service serves the site. The commands below use the region `europe-west1` and the names `rss`, `rss-images` and `rss-app`; replace `PROJECT` with your project ID.

Cloud Run pulls images from Artifact Registry or Docker Hub. Push the image to an Artifact Registry repository, or create a remote repository there that mirrors `ghcr.io/smichard/digest_loom`. Below, `IMAGE` stands for the image in Artifact Registry.

1. **Database.** Create a Cloud SQL instance with automated backups and point-in-time recovery, a database and a user:

   ```shell
   gcloud sql instances create rss --database-version=POSTGRES_17 --edition=ENTERPRISE --tier=db-g1-small \
       --region=europe-west1 --backup-start-time=03:00 --enable-point-in-time-recovery
   gcloud sql databases create rss --instance=rss
   gcloud sql users create rss --instance=rss --password="$(openssl rand -base64 24)"
   ```

   Keep the password for the next step.

2. **Service account.** Create one for the services and the job, and let it connect to Cloud SQL and read the secrets:

   ```shell
   gcloud iam service-accounts create rss-app
   gcloud projects add-iam-policy-binding PROJECT --member=serviceAccount:rss-app@PROJECT.iam.gserviceaccount.com --role=roles/cloudsql.client
   gcloud projects add-iam-policy-binding PROJECT --member=serviceAccount:rss-app@PROJECT.iam.gserviceaccount.com --role=roles/secretmanager.secretAccessor
   ```

3. **Bucket.** Create it with uniform access and versioning, let everyone read the objects, give the service account write access, and create HMAC keys for the S3 API:

   ```shell
   gcloud storage buckets create gs://rss-images --location=europe-west1 --uniform-bucket-level-access
   gcloud storage buckets update gs://rss-images --versioning
   gcloud storage buckets add-iam-policy-binding gs://rss-images --member=allUsers --role=roles/storage.objectViewer
   gcloud storage buckets add-iam-policy-binding gs://rss-images --member=serviceAccount:rss-app@PROJECT.iam.gserviceaccount.com --role=roles/storage.objectAdmin
   gcloud storage hmac create rss-app@PROJECT.iam.gserviceaccount.com
   ```

   The last command prints an access ID and a secret.

4. **Secrets.** Store the application key, the database password and the HMAC secret in Secret Manager. Add the Paddle keys, the mail password and other secrets the same way:

   ```shell
   docker run --rm IMAGE php85 artisan key:generate --show | tr -d '\n' | gcloud secrets create rss-app-key --data-file=-
   printf '%s' '<database password>' | gcloud secrets create rss-db-password --data-file=-
   printf '%s' '<HMAC secret>' | gcloud secrets create rss-images-secret --data-file=-
   ```

5. **Settings.** Put the settings every container shares into `rss.yaml`:

   ```yaml
   DB_CONNECTION: pgsql
   DB_HOST: /cloudsql/PROJECT:europe-west1:rss
   DB_DATABASE: rss
   DB_USERNAME: rss
   SESSION_DRIVER: database
   CACHE_DRIVER: database
   PUBLIC_STORAGE_DISK: s3
   PUBLIC_STORAGE_BUCKET: rss-images
   PUBLIC_STORAGE_KEY: <HMAC access ID>
   # Cloud Run's front end reaches the container from Google's addresses; the port is reachable only through it
   TRUSTED_PROXIES: "*"
   APP_URL: https://rss.example.com
   AUTH_USERNAME: barry
   AUTH_PASSWORD_HASH: "$2y$12$..."
   ```

   Each role gets a copy with its `CONTAINER_ROLE`, since gcloud takes either an env file or single variables:

   ```shell
   for role in migrate worker web; do { cat rss.yaml; echo "CONTAINER_ROLE: $role"; } > rss-$role.yaml; done
   ```

   The services and the job share the image, the service account, the Cloud SQL connection and the secrets:

   ```shell
   COMMON="--image=IMAGE --region=europe-west1 --service-account=rss-app@PROJECT.iam.gserviceaccount.com \
       --set-cloudsql-instances=PROJECT:europe-west1:rss \
       --set-secrets=APP_KEY=rss-app-key:latest,DB_PASSWORD=rss-db-password:latest,PUBLIC_STORAGE_SECRET=rss-images-secret:latest"
   ```

6. **Migrations.** Create the job and run it:

   ```shell
   gcloud run jobs create rss-migrate $COMMON --env-vars-file=rss-migrate.yaml --max-retries=0
   gcloud run jobs execute rss-migrate --region=europe-west1 --wait
   ```

7. **Worker.** Exactly one instance, with the CPU always allocated, so the queue and the schedule keep running between requests. It answers only `/up` and needs no public access:

   ```shell
   gcloud run deploy rss-worker $COMMON --env-vars-file=rss-worker.yaml \
       --min-instances=1 --max-instances=1 --no-cpu-throttling --ingress=internal --no-allow-unauthenticated
   ```

8. **Web.** One instance kept warm avoids cold starts; Cloud Run adds more under load:

   ```shell
   gcloud run deploy rss-web $COMMON --env-vars-file=rss-web.yaml --min-instances=1 --allow-unauthenticated
   ```

   Map your domain to `rss-web` and set `APP_URL` to it.

For each release: update the job's image (`gcloud run jobs update rss-migrate --image=IMAGE --region=europe-west1`) and run it, then deploy the worker and the web service with the new image. To roll back, deploy the previous image.

**Backups.** The built-in backups are off on PostgreSQL. Cloud SQL's automated backups and point-in-time recovery cover the database; restore one with `gcloud sql backups restore <backup id> --restore-instance=rss` or clone the instance to a point in time with `gcloud sql instances clone rss rss-restored --point-in-time=<timestamp>`. Object versioning on the bucket keeps deleted and replaced images. Keep the secrets: without `APP_KEY` the saved AI keys can't be read.

**Health.** The health report's disk check measures the container's own disk, which on Cloud Run is the instance's memory, so it says little there.

## Feed Configuration

Each user manages their own feed list on the settings page under Settings → Feeds (`/settings/feeds`). A new account gets the starter feeds once (see below); without any, the home page links to this menu until the first feed is saved.

Each feed is one row:

- **Title**: the name shown in the sidebar and on posts.
- **Tags**: one or more tags for filtering. Separate several tags with commas: `tag_1,tag_2` and `tag_1, tag_2` both work, and the `#` is added for you.
- **Feed URL**: the RSS or Atom URL.
- **Picture origin** (optional): the website the feed's favicon comes from. By default the favicon comes from the site the posts link to. Google News feeds only link to news.google.com, so without a picture origin they show no favicon. The favicon is shared by everyone who follows the feed: when several users set a picture origin for it, the one of the user who has followed it longest is used.
- **Colour** (optional): any CSS colour value, for example `#0078b9` or `teal`, picked with the colour field or typed in. Empty uses the default colour.
- **Hidden**: posts of a hidden feed are not shown on the home page, but can still be seen through its feed or tag filter.

Title, tags and URL are required. Use "+ Add feed" for a new row and the remove button to delete one, then save. Invalid rows are marked and nothing is saved until they are fixed.

### Starter feeds

When an account is created, which is its first sign-in by any method, a background job adds the starter feeds to it and fetches them straight away. The sign-in is not delayed. By default these are Ars Technica, TechCrunch Artificial Intelligence and MIT News Computers, each tagged `#recommended`, so the whole group can be filtered or deleted. They are ordinary feeds: the user can rename, tag, hide or delete them, and deleted ones never come back. Accounts that existed before this feature are not changed.

`STARTER_FEEDS` replaces the list. It is a JSON list of `title`, `url` and optional `tags` (default `["recommended"]`):

```
STARTER_FEEDS='[{"title":"Hacker News","url":"https://hnrss.org/frontpage","tags":["news","tech"]},{"title":"LWN","url":"https://lwn.net/headlines/rss"}]'
```

Not set keeps the default list; an empty value or `[]` turns seeding off. Invalid entries are skipped with a log line. Seeding adds no more feeds than the user's plan allows, in the listed order, and they count toward the limit: on the Starter plan (3 feeds) the three defaults use the whole allowance, so a user deletes one to add their own.

### Moving Feeds Between Readers (OPML)

- **Export OPML** downloads your saved feed list as an OPML 2.0 file, in its saved order. Unsaved changes in the editor are not included. Feeds are grouped in folders named after their first tag. All tags, the colour, the hidden flag and the picture origin are kept in extra attributes, so importing the file here again gives the same list.
- **Import OPML** reads an OPML file from another reader (Feedly, Inoreader, NetNewsWire, Miniflux, FreshRSS and others) and adds its feeds as new rows. The file is read in your browser and never uploaded, and it can be at most 1 MB.
  - Folder names and categories become tags, with spaces turned into `-`. A feed without folder or category gets the tag `imported`.
  - Feeds already in the list and feeds without an `http` or `https` URL are skipped. A summary such as "Added 8 feeds. Skipped 3 already in your list and 1 invalid." tells you what happened.
  - Nothing is saved until you click "Save", so you can check and change the rows first. Saving applies the usual checks and the feed limit.

Feeds are stored per user in the database within `/app/storage`. When several users follow the same URL, it is fetched once and its posts are stored once, while each user keeps their own title, tags, colour and hidden flag for it. A feed that no user follows any more is no longer fetched.

## Configuration Files

Everything is configured through environment variables. These are the files that carry them, or that shape the container and the look:

| File | Used for |
| --- | --- |
| [`.env.example`](.env.example) | Template for a [manual install](#manual-install): copy it to `.env`. Every setting is listed with a short comment, optional ones commented out. |
| [`docker/.env.container`](docker/.env.container) | The `.env` baked into the image (production, no debug, logs to the container output). You rarely edit it: set variables with `-e`, `environment:` or your platform's secrets instead, which take precedence. |
| [`docker/Caddyfile`](docker/Caddyfile), [`docker/Caddyfile.worker`](docker/Caddyfile.worker) | The web server inside the image: port, trusted proxies, security headers. The worker variant only serves `/up`. See [Security Headers](#security-headers). |
| [`docker/php-fpm.conf`](docker/php-fpm.conf), [`docker/services/`](docker/services), [`docker/cron`](docker/cron), [`docker/run.sh`](docker/run.sh) | The processes of a container and what each [container role](#databases-shared-storage-and-container-roles) starts. |
| [`docker-compose.testing.yml`](docker-compose.testing.yml) | Development only: builds the image and starts an S3-compatible bucket for the backup tests. For running the app, use the [compose example](#docker-compose-example). |
| [`resources/css/custom.css`](resources/css/custom.css), [`resources/css/digest-loom-tokens.css`](resources/css/digest-loom-tokens.css) | Local branding and the design tokens, see [Customizing the styling](#customizing-the-styling). |

Do not commit real secrets. Keep local files such as `smtp.env` out of version control (they are git-ignored here).

## App Configuration

The application allows some configuration through variables.
These can be set via the `.env` file or, when using docker, via environment variables.

```shell
# The name of the application.
# Only really shown in the title/browser-tab.
APP_NAME="Digest Loom"

# Enable or disable the loading of post thumbnails.
# Does not control them within the UI, but controls the fetching
# when posts are fetched.
# This also controls fetching each feed's website favicon (checked at most
# once a week), which flip and grid views show for posts without a thumbnail.
# Defaults to true.
APP_LOAD_POST_THUMBNAILS=true

# The number of minutes before a feed is considered outdated and
# therefore should be updated upon request.
# This effectively has a minimum of 5 minutes in the docker setup.
APP_FEED_UPDATE_FREQUENCY=60

# The number of days to wait before a post should be pruned.
# Uses the post published_at time to determine lifetime.
# Setting this to false disables any auto-pruning.
# If active, pruning will auto-run daily. Starred posts and share list
# entries are copies and are never pruned.
# Defaults to 90.
APP_PRUNE_POSTS_AFTER_DAYS=90

# Per-user quotas and request rate limits, see the Limits section.
# LIMIT_FEEDS_PER_USER=300

# The colour theme of the UI.
# Options: system, dark, light.
# "system" follows the browser/OS preference, while "dark" and "light"
# force that theme. Any other value is treated as "system".
# When using docker, restart the container after changing this.
# A theme saved on the settings page takes precedence over this value.
# Defaults to system.
APP_THEME=system

# The background colour of the dark theme, as a hex colour.
# Accepts "#rgb" or "#rrggbb"; the leading "#" is optional.
# Put the value in quotes in a .env file, since an unquoted "#" starts a
# comment there and the value would be ignored. When passing it to the
# container (eg. -e APP_DARK_BACKGROUND=#000000) no quotes are needed.
# The colour is used for the page background. The sidebar, hovered posts,
# buttons, dividers and the flip view use lighter or darker shades of it,
# calculated automatically. The text stays light grey, so pick a dark
# colour to keep it readable. The light theme is not affected.
# Invalid values are ignored.
# When using docker, restart the container after changing this.
# A colour saved on the settings page takes precedence over this value.
# Defaults to the Digest Loom dark (#101B20).
APP_DARK_BACKGROUND="#101828"

# The proxies whose X-Forwarded-* headers are trusted, as comma-separated
# IPs or CIDR ranges, or "*" for every address (not recommended).
# Defaults to the private ranges.
TRUSTED_PROXIES="10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1/32,::1/128,fc00::/7"

# The max-age in seconds of the Strict-Transport-Security header, which is
# only sent on HTTPS requests. 0 switches it off.
# Defaults to 31536000 (one year).
HSTS_MAX_AGE=31536000

# The local account and single sign-on, see the Authentication section.
# AUTH_USERNAME=admin
# AUTH_PASSWORD_HASH='$2y$12$...'
# OIDC_ISSUER=https://auth.example.com
# OIDC_CLIENT_ID=rss
# OIDC_CLIENT_SECRET=...
# OIDC_ALLOWED_GROUPS=rss

# Sending account email, see the Email section.
# APP_URL=https://rss.example.com
# MAIL_MAILER=smtp
# MAIL_FROM_ADDRESS=rss@example.com

# Email digests of new posts, see the Email Digest section.
# DIGEST_ENABLED=true

# Newsletters curated from the share list, see the Newsletter section.
# NEWSLETTER_ENABLED=true

# The MCP server for AI assistants, see the MCP Server section. On by default;
# false makes /mcp answer 404 and hides the MCP block of the AI menu.
# MCP_ENABLED=true
# MCP_RATE_PER_MINUTE=60

# Selling plans through Paddle (SaaS only), see the Billing section.
# BILLING_ENABLED=true

# Force the Secure flag on the session and XSRF cookies on (true) or off (false).
# When unset, cookies are Secure for HTTPS requests and not for plain HTTP.
# SESSION_SECURE_COOKIE=true
```

The following environment can be used to configure our default docker container image:


```bash
# The port which the server (caddy) will listen on inside the container.
# It defaults to the unprivileged port 8080, which also works in rootless
# environments like podman. If you change it, map that port instead of 8080
# in the docker/podman command/compose-file.
SERVER_PORT=8080

# Where application logs are written.
# The image writes to both the log file in storage/logs and the container
# output, so warnings such as unreachable feeds ("Feed fetch failed" with
# the feed URL and reason) show up in `docker logs`.
# Set to "single" to only log to the file.
LOG_STACK=single,stderr

# The application key that encrypts sessions, "Stay signed in" cookies and
# the saved AI API keys. When unset, a key is generated on the first start and
# kept in /app/storage/app.key, so it survives container updates. Keep that
# file in your backups. Set APP_KEY yourself to supply the key from a secret
# instead. See the Secrets and Backups section, also for rotating the key.
# APP_KEY=base64:...
# Old keys, comma-separated, still used for decryption during a rotation.
# APP_PREVIOUS_KEYS=base64:...

# Directives added to or replacing those of the Content-Security-Policy.
# Must start with "; ". See the Security Headers section.
# CSP_EXTRA="; img-src 'self' data: https://cdn.example.com"
```

## Authentication

Every page needs a signed-in user. The only exceptions are the login page, the OIDC redirect and callback, the health check `/up` and the public favorites pages. Configure at least one way to sign in: the local login or single sign-on. With none, the site shows only a page explaining which variables to set.

### Local login

One local account comes from the environment. The password is never stored in the database.

```bash
AUTH_USERNAME=admin
# Recommended: a bcrypt hash, so the password doesn't show up in `docker inspect`
AUTH_PASSWORD_HASH='$2y$12$...'
# Or, simpler: the plain password (ignored when AUTH_PASSWORD_HASH is set)
# AUTH_PASSWORD=secret
```

Create the hash with the image itself:

```shell
docker run --rm -it quay.io/michard/digest_loom:latest php85 artisan rss:hash-password
```

After 5 failed attempts within a minute for the same username and IP, further attempts are refused for a minute. After 20 failed attempts within 15 minutes for the same username from any address, it is refused for 15 minutes, which also locks out the real user for that time. Changing the password, renaming `AUTH_USERNAME` or removing the local account signs out every browser signed in as it, including those that used "Stay signed in". Its feeds, stars and settings are kept and come back when the same username is configured again.

### Single sign-on (OIDC)

Any standard OpenID Connect provider works (Authelia, Keycloak, Authentik, Entra ID, …). The app uses the authorization code flow with PKCE and validates the ID token against the provider's keys.

```bash
OIDC_ISSUER=https://auth.example.com
OIDC_CLIENT_ID=rss
OIDC_CLIENT_SECRET=...
# Who may sign in: at least one group, or one of the emails, or everyone
OIDC_ALLOWED_GROUPS=rss
# OIDC_ALLOWED_EMAILS=alice@example.com,bob@example.com
# OIDC_ALLOW_ALL=true
# Optional
# OIDC_BUTTON_LABEL="Sign in with Authelia"
# OIDC_SCOPES="openid profile email groups"
# OIDC_GROUPS_CLAIM=groups
# OIDC_REDIRECT_URI=https://rss.example.com/auth/oidc/callback
# OIDC_SESSION_DAYS=30
# Members of these groups are administrators, see Admin Console
# OIDC_ADMIN_GROUPS=rss-admins
```

- Without `OIDC_ALLOWED_GROUPS`, `OIDC_ALLOWED_EMAILS` or `OIDC_ALLOW_ALL=true`, every OIDC sign-in is refused.
- `OIDC_ALLOWED_EMAILS` only admits an email the provider marks as verified (`email_verified` claim in the ID token or userinfo response). Otherwise anyone who can set their own email at the provider could claim an allowed address.
- The allowlist is checked on every sign-in, so removing someone from the group blocks their next one. A "Stay signed in" cookie of an OIDC user is honoured for `OIDC_SESSION_DAYS` after their last sign-in through the provider.
- An account is created on the first allowed sign-in. A local account and an OIDC account are always separate users.
- Set `OIDC_REDIRECT_URI` if the callback URL the app detects behind your proxy is wrong.
- Keycloak has no `groups` scope by default and refuses the sign-in with `invalid_scope`; use `OIDC_SCOPES="openid profile email"` and add a "Group Membership" mapper (claim `groups`, full path off) to the client.
- **Sign out** also ends the session at the identity provider, so the next sign-in asks for credentials again. The browser is sent to the provider's `end_session_endpoint` (from its discovery document) with `id_token_hint`, `client_id` and `post_logout_redirect_uri`, and comes back to the login page. Register the app's login URL, for example `https://rss.example.com/login`, as a post-logout redirect URI in the provider's application. In Zitadel that is Redirect Settings → Post Logout URIs of the application; in Keycloak, "Valid post logout redirect URIs". Without it the provider ends the session but shows its own page instead of returning to the app.
- Providers without an `end_session_endpoint` (Authelia, for example) and a provider that can't be reached only sign the user out of the app; the reason is logged. The provider session is shared with every other app that uses it, so signing out here signs the user out of those too.
- A session restored from a "Stay signed in" cookie no longer holds the ID token, so its sign-out sends `client_id` instead of `id_token_hint`.

An Authelia client for it (`configuration.yml`):

```yaml
identity_providers:
  oidc:
    clients:
      - client_id: rss
        client_name: Digest Loom
        client_secret: '$pbkdf2-sha512$...'   # authelia crypto hash generate pbkdf2
        redirect_uris:
          - https://rss.example.com/auth/oidc/callback
        scopes: [openid, profile, email, groups]
        require_pkce: true
        pkce_challenge_method: S256
        token_endpoint_auth_method: client_secret_basic
```

### Starred posts feed and kiosks

- A published favorites page and feed need no session, so visitors, feed readers and kiosks reach them without signing in. See [Starred Posts RSS Feed](#starred-posts-rss-feed).
- Kiosk displays sign in once with "Stay signed in", see [Kiosk / Information Display](#kiosk--information-display).

### Forward-auth as an extra layer

You can still put forward-auth (for example Traefik with Authelia) in front. With OIDC configured against the same Authelia, people sign in once at Authelia and are signed in to the app automatically. Exclude the feed in Authelia's access rules, or feed readers outside the browser can't reach it:

```yaml
access_control:
  rules:
    - domain: rss.example.com
      resources: ['^/favorites']
      policy: bypass
    - domain: rss.example.com
      policy: one_factor
```

## Email

The app can send account email, such as address confirmations and account notices. It is off until you choose a mailer and a sender and set the public URL of the site. Without these, nothing offers to send email and everything else works as before.

```bash
# The public URL of the site. Links in email always use it, never the host of the request
APP_URL=https://rss.example.com
# Any Laravel mailer: smtp, sendmail, ses, postmark, log, ...
MAIL_MAILER=smtp
MAIL_FROM_ADDRESS=rss@example.com
# Optional, defaults to APP_NAME
# MAIL_FROM_NAME="Digest Loom"
# For smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=rss@example.com
MAIL_PASSWORD=...
# MAIL_ENCRYPTION=tls
```

- Email is sent by the queue worker, not during the request. The Docker image starts the worker automatically. In a manual install, `php artisan queue:work` must be running, otherwise no email leaves.
- Each email has a plain-text and a simple HTML part and loads no images or other remote content.
- A delivery that fails is tried 3 times. After that the log notes "Account email could not be sent" with the type of email, the recipient and the error, without the content or its link. Queued and failed emails are stored encrypted with the application key in the `jobs` and `failed_jobs` tables, so a copy of the database alone doesn't reveal a sign-in link.
- To try it without a mail server, set `MAIL_MAILER=log` (with `MAIL_FROM_ADDRESS` and `APP_URL`): every email is written to the application log instead of being sent.

## Email Digest

Each user can get a regular email of the new posts from their feeds, optionally with a short AI-written overview at the top. Digests are off until you turn them on for the installation and [email](#email) is configured:

```bash
DIGEST_ENABLED=true
```

- Users then find a **Digest** menu in the settings, where they can set up to ten digests, each with its own name, schedule, tags and AI summary choice. Nobody gets a digest until they add one, and only while their account email is verified. All digest times are read in the time zone of the account (Account menu).
- The scheduler checks every 15 minutes which digests are due, so a digest arrives within 15 minutes after the chosen hour. The queue worker sends it (see [Email](#email)). Each digest is sent at most once per day or week, also when the scheduler or the worker runs twice or restarts. A digest missed because the server was down for longer than a whole period is skipped, and the next one covers its posts.
- A digest lists up to 30 posts first seen since the previous send of that digest, newest first and with duplicates collapsed as in the app. Nothing is sent when there is nothing new.
- The AI summary uses the user's own provider and key from the AI menu and counts as one of their [daily AI generations](#limits) for each digest sent. When the provider fails or no generation is left, the digest goes out without it.
- Every digest email has an unsubscribe link that works without signing in and turns off that digest only (the subject and heading carry the digest's name): it opens a page with a "Turn off digest" button, so link scanners that open links don't unsubscribe anyone. The link is signed with the application key and never expires; changing `APP_KEY` makes the links in older digests invalid. Links from emails sent before digests had names turn off all of the user's digests. Each digest also has the `List-Unsubscribe` and `List-Unsubscribe-Post` headers, so mail clients can offer one-click unsubscribing.
- Upgrading from the single digest: the migration turns each saved digest into one digest named "Digest" with the same schedule, tags, summary choice and on/off state, keeps its history so nothing is sent twice or missed, and moves the digest time zone to the account time zone. Users who never saved digest settings get no digest. Run the migration (`rss-migrate`, or `php artisan migrate`) before the worker and web services start, outside a due time, and take a backup first; rolling back restores only each user's first digest.
- Deliverability: send through a proper mail provider (Postmark, SES, Mailgun or your provider's SMTP) with SPF, DKIM and DMARC set up for the `MAIL_FROM_ADDRESS` domain. Bounces and complaints are left to the mail provider's suppression list.

## Newsletter

Users can bundle posts from their share list into a newsletter of numbered editions, add a few words of their own, and send each edition to recipients who confirmed by email. Newsletters are off until you turn them on for the installation and [email](#email) is configured, on hosted and self-hosted installations alike:

```bash
NEWSLETTER_ENABLED=true
# Pending and confirmed recipients per user
NEWSLETTER_MAX_RECIPIENTS=500
# Confirmation mails per user within 24 hours, resends included
NEWSLETTER_INVITES_PER_DAY=50
# Edition messages per minute for the whole installation
NEWSLETTER_SEND_PER_MINUTE=60
# Optional: send each newsletter from <newsletter ID>@<domain> instead of MAIL_FROM_ADDRESS
NEWSLETTER_FROM_DOMAIN=news.example.com
# Optional: an http(s) address the sign-up form's privacy notice links to; anything else is ignored with a warning
NEWSLETTER_PRIVACY_URL=https://example.org/privacy
```

- Users then get a **Newsletter** link in the sidebar, an **Add to newsletter** button on each share list entry and a **Newsletter** settings menu for the newsletter's name, public page, design and recipients. Turning newsletters off hides all of this and keeps the data. With [billing](#billing-saas-only) on, newsletters are part of the Publisher plan only.
- **Name and ID:** each newsletter needs a name (3 to 60 characters) before it can be sent. A name is free text: it needn't be unique, so any number of newsletters can have the same name, and it can be changed at any time. The first save also gives the newsletter a permanent random ID of 12 characters (`a-z` and `0-9`), for example `k3x9m2q7wz4a`, which never changes. The ID is what identifies the newsletter in its sender address and its archive address, so renaming never breaks either. Deleting the account deletes the newsletter and its ID.
- **Design:** one design applies to every edition that is not sent yet. Pick one of three templates, which differ only in how links are shown: **List**, **Cards** (one column, with pictures) or **Two-column cards**. The design consists of the blocks Header image, Title (the newsletter's name, the author and an optional tagline), Primary text (the edition's free text, up to 5000 characters), Links, Secondary text and Footer; every block but Links can be switched off, and the blocks are rearranged like the posts (drag, touch or keyboard). Title, Primary text, Links and Footer are on by default. The tagline and footer are written in the design editor (Markdown, up to 2000 characters); the primary and secondary text, and the header image, belong to one edition and are written on the newsletter page, where each shows only while its block is on (a switched-off block keeps its text). A new edition starts without a secondary text and header image. The accent colour colours the title and link accents. The header image (JPEG, PNG or WebP, at least 400 pixels wide, up to 2 MB, 1200 × 400 recommended) is separate from the public page's; its files stay while a sent edition shows them and go with the account. On upgrade, each newsletter's former design image and closing text move into its current draft edition. Blocks without content are left out of the mail. Before this design, users kept up to four named templates; on upgrade each user's first template becomes the design (its header text the tagline) and the others are removed.
- **Text fields:** the primary and secondary text, the public page's description, the tagline and the footer accept Markdown: paragraphs, line breaks, bold, italic, links, lists, quotes, inline code and headings. Raw HTML is shown as text and images as their alt text, so a field can't inject markup or load a picture, and links open in a new tab. Each field has a **Write** and a **Preview** tab, and the preview is rendered by the server, as the mail or the page will show it. The plain-text part of the mail keeps the text as written. The subject, the newsletter title and the share texts stay plain text.
- Each link is in at most one of a user's editions. Sending freezes an edition: it stays viewable as it was sent, also after the design changes, and the next edition starts empty. **Enhance with AI** rewrites the free text with the user's own provider and counts as one of their [daily AI generations](#limits).
- **Arranging the posts:** each post in the edition has a drag handle. Drag it with the mouse, or press and hold it on a touch screen and drag; the page still scrolls when you drag elsewhere. Each post also has **Move up** and **Move down** (the first cannot move up, the last cannot move down), and the handle works from the keyboard: Space or Enter picks the post up, the arrow keys move it, Space or Enter drops it and Escape puts it back. Every move is announced to screen readers. The order is saved by itself about half a second after the last change, **Order saved** confirms it, and **Undo** takes the last change back for a few seconds. If saving fails, the list returns to the saved order with a message. The preview, the sent email, "View Online" and the public page all use this order, and a sent edition keeps the order it was sent with. When two sessions arrange the same edition, the later save decides, and a post added in the meantime stays at the end.
- **Consent:** recipients are added by the user, or sign up themselves on the public page. Every new address, whoever added it, gets a confirmation mail, and only the button on the linked page confirms, so link scanners don't. Links expire after 7 days. The app stores when each recipient was invited, confirmed and unsubscribed, where a sign-up came from (the overview or an edition) and when it was requested, and these are part of the user's data export and shown in the owner's recipient list. Every edition has a personal unsubscribe link and the `List-Unsubscribe` and `List-Unsubscribe-Post` headers for one-click unsubscribing. An address that unsubscribed stays suppressed for that user's newsletter, also after it is removed and added again, and the owner can't invite it again; only the address itself can subscribe again, by signing up on the public page and confirming. The suppression keeps only a keyed hash of the address. The unsubscribe links keep working while newsletters are turned off, and changing `APP_KEY` makes the links in older editions, the sign-up form's tokens and the suppression hashes invalid.
- **Content and imprint:** the content, and whether an edition needs an imprint, are the sending user's responsibility. Users can put a sign-off and their imprint into the design's footer, which every edition shows above the unsubscribe link while the footer block is on.
- **Sender and deliverability:** editions and confirmation mails are sent from `MAIL_FROM_ADDRESS` with the newsletter name as sender name, and replies go to the user's verified email, which is required to send. With `NEWSLETTER_FROM_DOMAIN` set, each newsletter sends from its own address `<ID>@<NEWSLETTER_FROM_DOMAIN>` instead, for example `Running On Clouds <k3x9m2q7wz4a@news.example.com>`. Two newsletters with the same name send from different addresses, and the address stays the same when the newsletter is renamed. Your mail provider has to accept any sender address at that domain: domain-verified providers such as SES, Postmark and Mailgun do once the domain is verified, with SPF, DKIM and DMARC for it. The app doesn't receive mail at these addresses. Replies still go to the curator, but decide what happens to mail sent to them directly: a catch-all mailbox, or a null MX record so senders get a bounce at once. A value that isn't a hostname is logged as a warning and ignored, and leaving the variable unset keeps sending from `MAIL_FROM_ADDRESS`, which suits self-hosted installations with one mailbox. Each recipient gets their own message. There are no tracking pixels and no rewritten links. Use a proper mail provider (Postmark, SES, Mailgun or your provider's SMTP) with SPF, DKIM and DMARC for the sending domain, check that its terms allow sending newsletters on behalf of your users, and watch its bounce and complaint rates. Double opt-in, the invitation limit and suppression keep the feature from being usable for spam.
- **Public page:** with **Publish public page** turned on in Settings → Newsletter (off by default), `<APP_URL>/newsletter/<ID>/<name>` shows the newsletter to anyone: a header image (or a coloured banner in the first template's accent colour), its name, a description of up to 1000 characters in Markdown (earlier longer texts stay until edited), a sign-up form and the sent editions, newest first, 50 per page with **Newer** and **Older** links. `<APP_URL>/newsletter/<ID>/<name>/edition_<number>` shows each edition as it was sent, without the unsubscribe link, with the send date, links to the previous and next published edition and a subscribe teaser. The page is found by the ID alone; `<name>` is the current name lower-cased, with letters reduced to a-z and every run of other characters turned into one hyphen (`newsletter` when nothing is left), as in `/newsletter/k3x9m2q7wz4a/running-on-clouds`. A link with an outdated or missing name is redirected permanently to the current one while the page is public, and answers 404 like any hidden page otherwise. The Newsletter menu shows the address with a **Copy** button and the sender address, and while the page is on, the newsletter page shows a **View Newsletter Online** link above the past editions. The pages need no account and no script, show nothing else (no recipients, delivery counts or drafts), carry title, description, canonical, Open Graph and Twitter tags, and use the app's stylesheet including `custom.css`, so operators can restyle them. Sent editions are published by default; while the page is on, each past edition on the newsletter page has a **Hide** button (or **Publish** for a hidden one). The pages return 404 while newsletters are turned off, the account is suspended or, with billing on, its plan has no newsletters, and may be cached but are revalidated on every request, so hiding an edition or turning the page off takes effect at once.
- **Header image:** the owner uploads a JPEG, PNG or WebP of up to 2 MB, at least 400 and at most 6000 pixels wide and high (1200 × 400 is recommended). The image is checked by its content, re-encoded without EXIF or other metadata into widths of 400, 800 and 1200 pixels (never enlarged) and stored with the other public images (`PUBLIC_STORAGE_DISK`) under `newsletter-headers/<ID>/`; replacing, removing it and deleting the account delete the files. This needs PHP's GD extension with JPEG, PNG and WebP support, which the Docker image includes; a manual install must provide it.
- **Sign-up and abuse limits:** the form has one email field and a privacy notice that links to `NEWSLETTER_PRIVACY_URL` when it is set. A visitor gets a confirmation mail and counts as a recipient only after confirming; no account is created. Every outcome has the same on-page answer for new, pending, confirmed and unsubscribed addresses, so the form reveals nobody's subscription; only a refused address, a newsletter at its recipient or daily invitation limit and rate limiting have their own messages. An address gets at most one confirmation mail per newsletter per 24 hours. A hidden honeypot field and a signed timestamp (at least 3 seconds after the form was served, valid for a day, bound to the newsletter) quietly stop simple bots, and sign-ups are limited to 5 per minute per IP and 60 per hour per newsletter, answered with status 429. The recipient and daily invitation limits of the owner apply to sign-ups too. There is no CAPTCHA. The IP limits rely on the real client address, so configure `TRUSTED_PROXIES` behind a proxy.
- **Queue:** messages are sent by the queue worker from a separate `newsletter` queue, at most `NEWSLETTER_SEND_PER_MINUTE` per minute. The Docker image's worker runs `queue:work --queue=default,newsletter`, so feed refreshes, share texts and account mail always come first. In a manual install, start the worker with the same `--queue` option, otherwise no edition leaves. Each recipient gets an edition at most once, also when a job runs twice; a message that failed after its retries is shown as failed on the edition and is not sent again.

- **Upgrading from handles:** newsletters used to have a unique handle derived from the name, in the archive address and in the sender address. The upgrade gives every existing newsletter a new ID and removes the handles. **Existing handle-based archive links stop working (404) and the sender address changes to `<ID>@<NEWSLETTER_FROM_DOMAIN>`.** Re-share the new archive link from the Newsletter menu, and tell recipients who filter by sender address. Mail filters and sender reputation start again for the new address; your mail provider needs no change if it already accepts any local part at the domain. Rolling the upgrade back restores handles made from the names, not the old ones.

## Settings

Open `/settings`, for example `https://rss.example.com/settings`, or use the "Settings" link in the sidebar (also in the flip view menu).
The left pane lists the menus and the right side shows the selected one.

- **Feeds**: the feed list, see [Feed Configuration](#feed-configuration).
- **Favorites**: directly below Feeds, for every account. The switch **Publish the favorites page** (off by default) puts your starred articles on a public page, the layout choice (**List**, **Cards** or **Two-column cards**, shown as icons with names; the arrow keys move between them) sets how the page looks, and the switch **Publish the public RSS feed**, independent of the page, serves the feed without a token and, while the page is on too, adds an RSS icon to the page. One Save stores all three. Each address appears with a copy button while its switch is saved on, the page's with an **Open page** link. On Starter the switches and layouts are replaced by "The favorites page is part of Pro."; the saved settings are kept and apply again after an upgrade.
- **Digest**: shown when the installation offers [email digests](#email-digest). A table of up to ten digests, edited in place and saved together with one Save: when a row is invalid nothing is saved and the row is marked. "All times shown in <time zone>." names the time zone of the account. A row has:
  - Name: 1 to 50 characters, unique among your digests regardless of case. It is in the email's subject ("<app name> — <name>: 5 new posts") and heading.
  - When: daily, weekdays (Monday to Friday, Monday covering the weekend) or weekly (with a weekday), and the hour. The digest arrives within 15 minutes after this time; a digest added or changed after today's hour starts with the next one.
  - Tags: the tags of your feeds, shown as chips and chosen from a list, or none for all feeds on your home page (hidden feeds are left out). When a tag no longer belongs to any of your feeds it is removed from the digests, and a digest that had tags and has none left is switched off.
  - AI summary: a short overview of the listed posts, written by your AI provider from their titles, feeds and descriptions. Off for a new row, and only available once an AI provider is set up in AI. It costs one AI generation per digest sent, on your own key.
  - On: on for a new row. A digest can only be turned on with a verified email; until then the menu says "Add and confirm an email address in Account to receive digests." The unsubscribe link in a digest email turns off that digest.
  - Delete, and "Add digest" below the table, which is disabled at ten digests. Zero digests are fine.
- **Social Networks** (`/settings/social`): the networks you share to and the instructions for the posts in the [share list](#share-list). The AI provider that writes the posts is set in the AI menu.
  - Networks: tick the networks you share to: `Bluesky`, `LinkedIn`, `Mastodon` and `Threads`. Only `LinkedIn` is ticked until you change it, and at least one must stay ticked. A text is generated for each ticked network, so every network costs one AI generation per post.
  - Mastodon instance: shown while `Mastodon` is ticked. Enter only the address of your instance, such as `https://mastodon.social`; the app adds the share path itself. Only `https://` addresses without a path are accepted.
  - Instructions: one tab per ticked network with the instructions (system prompt) for that network's posts. The LinkedIn default, written in Markdown sections, asks for a friendly, faithful post from a technology professional's view: at most three short paragraphs of at most three sentences, at most five emojis, no buzzwords or typical AI wording, no em dashes, no "this is not about X, it is about Y" framings, 3 to 4 hashtags and the article link on the last line. The Bluesky, Mastodon and Threads defaults follow the same rules with that network's length limit, link included: 300 characters for Bluesky, 500 for Mastodon and Threads. The post details are sent with the labels of the "Input" section. "Use default" goes back to the tab's default. Instructions saved before there were several networks are the LinkedIn instructions, and the instructions of an unticked network are kept.
- **AI** (`/settings/ai`), on every plan: the [MCP connection](#mcp-server) first, then the AI provider that drafts the posts in the [share list](#share-list) and the summary of a [digest](#email-digest).
  - MCP: the server URL, your personal token, a switch for your own MCP access, Regenerate token, a Claude Desktop snippet with the real URL, and example prompts. It is not shown when the operator turned MCP off with `MCP_ENABLED=false`. See [MCP Server](#mcp-server).
  - Provider: `OpenAI`, `Anthropic`, `OpenRouter` or `OpenAI compatible`. The first three use their official API endpoint (`https://api.openai.com/v1`, `https://api.anthropic.com/v1`, `https://openrouter.ai/api/v1`). For `OpenAI compatible`, enter the base URL of any API that speaks the OpenAI chat completions format, for example `http://ollama:11434/v1`. Such an endpoint may run without a key. An endpoint on a private address, such as a local Ollama, must be listed in `FETCH_ALLOWED_HOSTS` (for example `FETCH_ALLOWED_HOSTS=ollama:11434`, see [Outbound Requests](#outbound-requests)).
  - Model: the model name sent to the provider, for example `gpt-6-luna` or `claude-sonnet-5-5`.
  - API key: stored encrypted in the database and never shown again or sent to the browser. Leave the field empty to keep the saved key, or tick "Remove saved key". The key is bound to the endpoint it was saved for: changing the provider or endpoint removes the saved key unless a new one is entered in the same save, and the menu warns about this before saving. Requests to the provider don't follow redirects, so an endpoint can't pass the key on to another host; a redirect shows up as a provider error.
- **General**
  - Theme: `System`, `Light` or `Dark`.
  - Dark background: the page background of the dark theme, or "Use default".
  - Auto-advance: whether flip view turns its pages automatically, and how often (10 s, 15 s, 30 s, 45 s, 1 min or 2 min).
- **Account**: your name, how you signed in ("Local account" or the OIDC button label; accounts created by the removed email sign-in show "Email link"), your contact email, the author details (only for accounts that have newsletters or the favorites page) and your time zone. The [starred posts feed](#starred-posts-rss-feed) URL is in the Favorites menu. The **author details** are your name (up to 60 characters), a profile picture and a LinkedIn profile address (`https://…linkedin.com/in/…`), all optional and kept on the account, so no newsletter title is needed first. The picture follows the header image's rules (JPEG, PNG or WebP, at least 200 × 200 pixels), is cropped to a square, re-encoded without metadata into 96 and 256 pixels and stored under `author-pictures/<user ID>/`; pictures uploaded before the details moved to the account stay under `newsletter-authors/<newsletter ID>/` until they are replaced, removed or the account is deleted. The public page and each edition mail show them as a byline; an edition's public page shows the byline it was sent with. Account deletion removes the picture files and the data export lists the author fields.
  - Email: the account's contact email, marked "verified" or "not verified". Account email other than confirmations only goes to a verified address. OIDC accounts show the address from the provider with "Managed by" and the OIDC button label; it is verified when the provider says so and changes with the provider. The local account and email accounts can enter an address under "Add email" or "Change email" when [email](#email) is configured: "Send confirmation link" mails a link to the new address that is valid for 24 hours and works once. The email changes only when that link is opened and confirmed while signed in as the same account; entering another address makes the earlier link invalid. For an email account the confirmed address is also the one it signs in with, so an address another email account uses is refused. When a verified address is replaced, the old address is told which address replaced it.
  - Time zone: directly below the email, an IANA time zone such as `Europe/Berlin`, in which all your digest times are read. It starts at your browser's until you save; changing it applies to future due times and never sends a digest for a time that already passed in the old zone.
  - Download my data: downloads `<app-name>-export-<YYYY-MM-DD>.json` with a copy of your own data: the account (name, email and whether it is verified, sign-in method, creation date), the feeds in their order with title, URL, tags, colour, hidden flag and picture origin, the starred posts with their star time, the share list with each network's text and status, your saved settings (including the time zone), your digests (name, frequency, weekday, hour, tags, AI summary choice and on/off state) and your digest history (each delivery's digest name, period, status, number of posts, whether it had a summary and when it was sent). Times are ISO 8601 in UTC. The file starts with `"format": "rss-export"` and `"version": 1`; the version goes up when the layout changes. The AI API key, the MCP token, sign-in and session tokens and images (thumbnails, favicons) are never part of it.
  - Delete account: type your account name exactly as shown and choose "Delete account". This permanently deletes the account with its feeds list, starred posts, share list, settings, digest history, pending email links and its copies of thumbnails; it can't be undone, so download your data first if you want a copy. Feeds that other users follow keep working for them; a feed nobody follows any more is deleted after 7 days, as when its last follower removes it. Every browser signed in as the account, also with "Stay signed in", is sent to the login page on its next request, and its starred posts feed URL returns 404. If the account had a verified email and [email](#email) is configured, that address is told the account was deleted. Deleting the local account removes its data too; signing in again with `AUTH_USERNAME` starts a new, empty account. An OIDC account leaves one cleanup entry for the operator: its provider user ID, name, email, last sign-in and deletion time, kept until the operator removes the user at the identity provider and marks the entry as removed under Admin → Sign-ins; signing in again removes it first. That entry is the only thing kept from the account.

- **Admin**: shown to [administrators](#admin-console) only, links the admin console.

How settings behave:

- Settings belong to the signed-in user and apply on all of their devices and browsers from the next page load. Other users are not affected.
- Settings and feeds are stored in the database within `/app/storage`, so they survive restarting or recreating the container.
- A theme or dark background saved here takes precedence over `APP_THEME` and `APP_DARK_BACKGROUND`. Until you save the General menu, the environment variables apply as before. Choosing "Use default" for the dark background goes back to `APP_DARK_BACKGROUND`, or the built-in Digest Loom dark when that is unset.
- Each user saves their own AI provider and API key, and the share list texts of a user are generated with that user's settings only. A user without AI settings gets "Set up an AI provider" instead of using someone else's key. The key cannot be read back through the site, and it is stored encrypted, so a copy of the database file alone doesn't reveal it (see [Secrets and Backups](#secrets-and-backups)).

## Admin Console

Administrators open `/admin` (or **Admin** at the bottom of the settings menu) to look after the accounts of the installation without opening the database. Everyone else gets a 404 for `/admin` and every admin endpoint, so the console's existence isn't revealed.

**Who is an administrator:**

```bash
# Comma-separated; matched case-insensitively against verified emails only
ADMIN_EMAILS=ops@example.com,alice@example.org
# OIDC accounts whose last OIDC sign-in reported one of these groups (from OIDC_GROUPS_CLAIM)
OIDC_ADMIN_GROUPS=rss-admins
```

- **The local account from `AUTH_USERNAME` is always an administrator**, because it is the operator of a self-hosted installation. A hosted service should run without a local account, or with a strong password.
- An account whose verified email is in `ADMIN_EMAILS`. An unverified address doesn't count. The list is read when the container starts, so after removing an address, restart the container; that person's next request to `/admin` gets 404.
- An OIDC account whose last sign-in through the provider reported a group of `OIDC_ADMIN_GROUPS`. Losing the group takes effect at their next OIDC sign-in, which `OIDC_SESSION_DAYS` bounds. To remove someone at once, suspend the account.

**Accounts** lists the accounts, 50 per page and newest first, searchable by name or email. Each shows the name, email and whether it is verified, the sign-in method, the plan (only with [billing](#billing-saas-only)), when it was created and last signed in, the number of feeds and stars, and the status (active, suspended or admin). The console deliberately shows no feed names, starred posts, share texts or settings. Choosing an account's name opens its actions. They work on every account except your own, and each asks for an inline confirmation:

- **Suspend** with a reason, and **Unsuspend**. A suspended account:
  - can't sign in by any method and sees "This account is suspended."
  - is signed out on its next request in every browser, also with "Stay signed in"
  - has a starred posts feed URL that returns 404
  - gets no digest and no other email except the notice that the account was deleted
  - keeps its feeds, stars, share list and settings, and its feeds stay followed. Unsuspending restores normal access with the data unchanged.
- **Complimentary plan** (only with billing): grant Pro or Publisher without a subscription, or remove it, with the features of that plan. The user's Plan menu shows "Publisher (complimentary)". A subscription to a higher plan wins over a lower complimentary one.
- **Limits:** override the account's feed, star, share list or daily AI generation limit. The override replaces that one limit of its plan, or of the `LIMIT_*` values without billing; `0` means unlimited. Clearing it brings back the plan's limit and never deletes anything.
- **Delete account:** type the account's name. It is deleted exactly as when the user deletes it (see Settings → Account): a subscription is cancelled first, and a verified address is notified.

**Audit log** shows every admin action, newest first: the time, the administrator's name and email, the account's ID, name and email at that time, the action (`suspended`, `unsuspended`, `comp_granted`, `comp_removed`, `limit_set`, `limit_cleared`, `deleted`, `backup_requested`, `sign_in_removed`), the reason or the old and new value, and the administrator's IP address. Entries can't be changed or deleted in the app, and they are kept when the account or the administrator is deleted. **The log holds personal data** (names, email addresses, IP addresses, suspension reasons) for as long as you keep it; the app never removes entries, so delete old rows from the `admin_audit_log` table yourself according to your retention policy, and include them when someone asks for their data.

**Sign-ins** appears when single sign-on is configured. It lists the identities whose account was deleted here and that still need removing at the identity provider, oldest first: name, email, provider user ID, last sign-in, deletion time, who deleted it and how long it has waited. An OIDC sign-in is the only one that costs a seat per user, so this is the list of seats to free. Delete each user in the identity provider's console, then choose **Mark removed** for that row, or **Mark all listed as removed** when you have done them all. Marking deletes the row, including the name and email, and writes a `sign_in_removed` audit entry with only the provider user IDs; it never contacts the provider. **Download CSV** gives the listed rows as CSV (name, email, provider user ID, last sign-in, account deleted, deleted by). A returning sign-in removes that identity's row, and an identity that has an account is never listed.

- The list can't cover everything: users that never signed in here are not listed, because the app never saw them. One provider user may serve other applications, so deleting it affects them too. In Zitadel, deleting a user marks it `deleted` rather than removing the record, so confirm the seat count in your billing view. There is no automation and no provider API call; review the tab regularly.
- Rows stay until you mark them, and their names and emails stay with them until then. Historical deletions can't be reconstructed: accounting starts with the upgrade, so diff the OIDC subjects of an older backup against the current `users` table by hand if you need them.

**Backups** appears when [offsite backups](#offsite-backups) are configured. It lists the newest 50 backup, verification and restore runs with their outcome, size and error, and the stored backups with size and time. When the storage can't be reached, its error is shown in place of the stored backups. **Back up now** starts a backup within about a minute; it is started by the scheduler, so it needs cron, which the image always runs. While one is requested or running, the button is disabled and the tab shows the run's outcome without a reload. Each request is recorded in the audit log. Restoring stays on the command line (`rss:backup:restore`, see [Restore drill](#restore-drill)), because it replaces the whole installation and needs a container restart.

## Starred Posts

Use the star on any post to keep it for later. Starred posts are listed under "Starred" in the sidebar (and in the flip view menu), most recently starred first.

- Stars are stored on the server, in the database within `/app/storage`, together with a copy of the post's title, link, description, feed and thumbnail. They therefore survive old posts and thumbnails being pruned, feeds being removed, and the container being recreated.
- Every user has their own stars. All of a user's devices and browsers see the same list, and changes made on another device show up after a page reload. Other users don't see them.
- Earlier versions kept stars in each browser. When such a browser opens the application after updating, its stars are added once to the stars of the user who is signed in, and then removed from the browser.

Each user's starred posts are also published as an RSS feed, see [Starred Posts RSS Feed](#starred-posts-rss-feed).

## Starred Posts RSS Feed

A user's starred posts are available as an RSS 2.0 feed at `<APP_URL>/<id>/favorites.xml`, where `<id>` is the favorites page's random ID. Turn it on with the switch **Publish the public RSS feed** in Settings → Favorites, which shows the address with a **Copy** button. Subscribe to it in a feed reader, a read-later service or an automation to pick up the posts you star, whether or not the [favorites page](#favorites-page) itself is public.

- The feed is part of Pro and Publisher, and of installations without billing. Starter accounts have no feed.
- The feed contains only the owner's stars, and no other account detail.
- The feed is built on every request, so a post appears as soon as it is starred and disappears as soon as it is unstarred.
- Each item contains the post's title, link, description, thumbnail image (as an enclosure and as `media:content`) and the name of its feed.
- The item date is the time the post was starred, not when it was published, so a starred older article still shows up as new in feed readers.
- Anyone who has the address can read the feed, without signing in.
- **Upgrading:** the personal `/favorites` feed of earlier versions, which carried a `token` parameter, is gone and its old URLs answer 404. Subscribe to the public address in Settings → Favorites instead; Starter accounts have no feed at all.
- Feed readers usually keep items they have already fetched, so an unstarred post may stay in a reader even though it is gone from the feed.

## Favorites Page

Pro and Publisher accounts and installations without billing can publish their starred articles on a public page at `<APP_URL>/<id>/favorites`, and as a public RSS feed at `<APP_URL>/<id>/favorites.xml`. `<id>` is 12 random letters and digits, made the first time the page or the feed is turned on and never changed; the page and the feed share it (the numeric account ID is never in an address). Each is off until the owner turns it on in Settings → Favorites, the two switches are independent, and anyone with the address can read it, so star with that in mind.

- **Look:** the newsletter public pages' styling with the brand header and footer and the light/dark switch (the choice is remembered for all public pages), the heading "Favorites", the author block from Settings → Account (picture, name and a LinkedIn icon link, whichever are set; none when none is) and the articles, newest starred first, 30 per page with `Older` and `Newer` links. The sign-in name and email never appear.
- **Layouts:** List (one line per article), Cards (one column with pictures and descriptions) and Two-column cards. A card without a picture shows a neutral placeholder. Articles link to the original in a new tab with `rel="noopener"`.
- **Public feed:** with the feed switch on, `<APP_URL>/<id>/favorites.xml` serves the RSS 2.0 feed of the owner's starred articles, without a token, whether or not the page is on. Its channel link is the page while the page is public and the site's home otherwise. While both are on, the page shows an RSS icon next to the LinkedIn icon. Updating to this version turns off any feed switch that was left on while its page was off, since such feeds weren't served before.
- **Availability:** unknown IDs, a page or feed that is off, a suspended account and a plan without the page answer 404. Both routes run without a session, so they set no cookie, send `Cache-Control: no-cache` so a turn-off or an unstar is never served stale and are limited by `RATE_LIMIT_READ` per client IP. Put no authentication in front of `/<id>/favorites` and `/<id>/favorites.xml` if you want visitors and feed readers to reach them.
- **Your data:** the account export lists whether the page and the feed are public, the layout and the page's ID; deleting the account deletes them.

## Share List

Starred posts can be collected in a share list, with a post drafted by AI for each one and each network ticked in Settings → Social Networks.

1. Set up an AI provider in Settings → AI (see [Settings](#settings)).
2. Click the share button left of the star on a starred post. The button only appears on starred posts. Clicking it again removes the post from the share list, together with its text.
3. Open the share list with the "Share List" link below "Starred" in the sidebar, or at `/share`. "« Back" returns to the starred view or the home page, depending on where you came from.

In the share list each post is shown as in the list view, with one tab per ticked network next to it, each holding that network's text:

- The texts are generated in the background right after the post is added, one per ticked network, and appear on their own once ready. Each is generated only once. If one fails, for example because no key is saved, its tab shows the reason with a "Retry" button; the other texts are not affected.
- Ticking a network later doesn't generate texts for posts already in the list. Their tab for that network offers "Generate" instead. Unticking a network hides its tab and button but keeps its texts.
- Edit a text in its box. Changes are saved automatically and kept for every device.
- "Share on Bluesky", "Share on LinkedIn", "Share on Mastodon" and "Share on Threads", one per ticked network, copy that network's text to the clipboard and open the network's post composer with the text filled in. If the composer stays empty, paste the text. The networks' own composers show when a text is too long for them. Mastodon opens the `/share` page of your instance, which Mastodon itself provides; other Fediverse servers may not have it, but the text is on the clipboard either way.
- "Remove" deletes the post and its text from the share list. The post stays starred, and adding it again generates a new text.

The share list keeps its own copy of each post, so unstarring a post does not remove it. Like the stars, every user has their own share list, stored in the database within `/app/storage`. Only your own starred posts can be added, and the texts are generated with your own AI settings.
Generation runs in the queue worker, which the Docker image starts automatically. In a manual install, `php artisan queue:work` must be running, otherwise posts stay at "Generating…".

## MCP Server

An MCP server lets an AI assistant such as Claude or any other MCP client work with your feeds: ask "what is new today?", search, star posts, fill the [share list](#share-list) or set up a [digest](#email-digest), without opening the app. It is included on every plan and follows the same rules and limits as the web interface, so a user on a plan without the share list or digests meets the same upgrade message there.

- **Endpoint:** `<APP_URL>/mcp`, the MCP Streamable HTTP transport (POST only). It does not use sessions or cookies: every request carries the personal token as `Authorization: Bearer <token>`.
- **Token:** every user has one token, created the first time they open Settings → AI. It looks like `mcp_dl_` and 43 random characters, is shown in full once and afterwards only as `mcp_dl_••••` and its last four characters. Only a SHA-256 hash is stored, so a lost token can't be shown again: "Regenerate token" (with a confirmation) replaces it and the old one stops working at once. The menu shows when the token was created and last used. Treat it like a password; it gives access to your feeds, stars, share list and digests, and nothing of other users.
- **Switches:**
  - The operator can turn MCP off for the whole installation with `MCP_ENABLED=false` (default `true`). `/mcp` then answers 404 before any token is looked at, the AI menu has no MCP block and no tokens are created. Turning it on again restores everything; existing tokens are kept.
  - Each user can turn their own MCP access off in the AI menu. Their token is then refused with 403 and "MCP access is switched off for this account", but kept, and works again when switched on. Regenerating keeps the switch as it is. A suspended account is refused too.
- **Rate limit:** `MCP_RATE_PER_MINUTE` requests per minute and token (default 60, `0` for unlimited). Over it the server answers 429 with `Retry-After` and the message "Slow down: too many requests. Try again in N seconds." Requests with a wrong token are limited per client IP by the same number, which needs correct forwarded headers behind a proxy (see [Security Headers](#security-headers)); a valid token is never held back by them.
- **Client setup:** the AI menu shows ready-made snippets with the real URL. Claude Desktop reaches a remote server through `mcp-remote`:

  ```json
  {
    "mcpServers": {
      "digest-loom": {
        "command": "npx",
        "args": ["-y", "mcp-remote", "https://rss.example.com/mcp", "--header", "Authorization:${AUTH_HEADER}"],
        "env": {"AUTH_HEADER": "Bearer <your token>"}
      }
    }
  }
  ```

  Other MCP clients take the URL and the `Authorization` header directly.

  Over plain `http://` (a local test) `mcp-remote` needs `--allow-http`, which the menu adds.
- **Tools:** thirteen, all listed for every plan. Posts are identified by the IDs the tools return; days such as "yesterday" or "last friday" are read in the account's time zone (Settings → Account).

  | Tool | What it does | Plan |
  |---|---|---|
  | `get_posts` | The posts of one day (ISO date, `today`, `yesterday`, `N days ago`, `last <weekday>`), newest first, with a 200-character plain-text excerpt; filter by feed, tag or starred only; 20 per page (at most 50) | all |
  | `search_posts` | Up to five words of at least two characters, all of which must appear in the title or description, in any case and matched as plain text; optional first and last day, feed, tag, starred only; paged like `get_posts` | all |
  | `get_post` | One post with its stored description as plain text (up to 2000 characters) and whether it is starred or in the share list; no article is fetched and no AI is used | all |
  | `get_new_count` | The posts that arrived since a time (`N hours ago`, a day or an ISO date-time; default 24 hours), in total and for the ten feeds with the most. The app has no read or unread state, so this is not an unread count | all |
  | `list_feeds`, `list_tags` | The feeds with ID, name, URL, tags and hidden flag; the tags with their number of feeds | all |
  | `mark_posts` | Star or unstar up to 50 posts, with a result for each; repeating changes nothing; the star limit applies | all |
  | `add_to_share_list` | Add starred posts (up to 50) to the share list; each gets an AI text per selected network, which uses your daily AI generations | share list |
  | `list_share_list`, `remove_from_share_list` | The share list with each network's text status and text (up to 1000 characters); remove entries by share ID | share list |
  | `create_digest` | A new digest with the fields of the Digest menu, switched on, under the same rules (name, hour, tags of your feeds, ten digests at most, verified email, AI summary only with the AI plan and a provider) | digest |
  | `list_digests`, `delete_digest` | The digests with the account time zone; delete one with its history | all |

- **Plans and errors:** a tool the plan lacks, or a limit that is used up, comes back as an error result, not a protocol error, that starts with a code and the same message the web interface shows: `PLAN_UPGRADE_REQUIRED` (it names the plan that has the feature), `LIMIT_REACHED`, `NOT_FOUND` (also for an ID of another user's data, so nothing leaks) and `NOT_STARRED`. Tools that handle several IDs answer each ID on its own. The tool descriptions say which plan a tool needs.
- **Isolation and logs:** every request runs as the token's owner and sees only that user's data. Each tool call is logged as one line with the tool name, account ID and outcome, never the token, the arguments or any post text, and tokens are removed from [error reports](#error-reporting).
- **Untrusted text:** an assistant reads feed titles and descriptions, which anyone can write, and could be talked into calling a tool by them (prompt injection). The tools that delete (`mark_posts` with `unstar`, `remove_from_share_list`, `delete_digest`) are marked destructive, so clients ask for confirmation, and none of the tools can read other users' data, change settings or the account, send email to anyone else or reach other servers. Keep the confirmation for destructive tools switched on in your client.
- **Trying it:** `curl -s <APP_URL>/mcp -H 'Authorization: Bearer <token>' -H 'Accept: application/json, text/event-stream' -H 'Content-Type: application/json' -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'` lists the tools.

## Kiosk / Information Display

Flip view can turn its pages automatically, which suits a wall screen or a headless kiosk PC.

Switch it on under Settings → General and choose the interval (10 s, 15 s, 30 s, 45 s, 1 min or 2 min).
This applies to the signed-in user: flip view then turns its pages on all devices signed in as that user, so a kiosk can have its own account. It does not switch other layouts to flip view.
Displays that are already running pick up a change at their next reload.

To use auto-advance on one display only, leave it off in the settings and add `autoplay` to the posts URL instead.
This opens the page in flip view with auto-advance on, and it takes precedence over the settings:

- `?autoplay` turns the page every 30 seconds.
- `?autoplay=45` sets the interval in seconds (5 to 3600).

After the last page it starts again at the first page and reloads the posts, so new posts appear without a manual reload.
Auto-advance pauses while the menu drawer is open, for 60 seconds after someone touches, swipes, scrolls or types, and while the browser tab is hidden.

Sign in once on the kiosk with "Stay signed in" ticked. The browser then stays signed in across restarts and container updates (for OIDC users up to `OIDC_SESSION_DAYS` after their last sign-in through the provider).

For example, to show the `#News` tag on a kiosk PC:

```shell
chromium --kiosk "https://rss.example.com/t/News?autoplay=30"
```

## Outbound Requests

The server fetches URLs on behalf of its users: feed URLs, the article pages behind posts (for their preview images), the images themselves, the favicons of the feeds' websites (or of the picture origin) and the AI endpoint set in Settings → AI.
All of these requests follow the same rules:

- **Public addresses only.** Only `http` and `https` URLs on ports 80 and 443 are fetched, and only when every address the host resolves to is publicly routable. Private networks, loopback, link-local (including the cloud metadata address `169.254.169.254`), carrier-grade NAT, multicast and reserved ranges are refused, also when written as decimal, hexadecimal, IPv4-mapped IPv6 or NAT64 addresses. URLs with a user name or password are refused.
- **Pinned connections.** The connection goes to exactly the address that was checked, so a second DNS answer can't redirect it (DNS rebinding). Redirects are followed at most 5 times, and every hop is checked and pinned the same way.
- **Size and time limits.** Reading stops at 5 MB for feeds and 1 MB for images and AI responses. Article pages are read up to 1 MB, which is enough to find their preview image. A connection times out after 5 seconds and a request after 10 seconds (60 seconds for AI requests). At most 200 items are taken from one feed response.
- **Short error messages.** A failing feed shows "Address not allowed", "Could not connect", "Timed out", "Response too large", "Too many redirects", "HTTP <status>" or "Invalid feed content". Addresses, ports and system error texts only go to the log.

To reach private targets anyway, list them in `FETCH_ALLOWED_HOSTS`, separated by commas:

| Entry | Allows |
|---|---|
| `ollama` | the host `ollama` on any port |
| `ollama:11434` | the host `ollama` on port 11434 only |
| `192.168.1.0/24` or `10.0.0.5` | addresses in that range, on ports 80 and 443 |

```bash
# A local Ollama and the feeds on your home network
FETCH_ALLOWED_HOSTS=ollama:11434,192.168.1.0/24

# Limits (defaults shown)
FETCH_MAX_FEED_BYTES=5000000
FETCH_MAX_PAGE_BYTES=1000000
FETCH_MAX_IMAGE_BYTES=1000000
FETCH_MAX_ITEMS=200
```

Allowlisted requests still follow the pinning, redirect, size and time rules, and a redirect from an allowlisted host to a private address that isn't listed is refused.

If the container uses an HTTP proxy (`HTTP_PROXY`/`HTTPS_PROXY`), the proxy makes the final connection and has to enforce these rules itself.

### Network egress policy

These checks are the application layer. As a second layer, block private ranges and the metadata address at the network level, so a future bug can't reach them either. On Kubernetes:

```yaml
apiVersion: networking.k8s.io/v1
kind: NetworkPolicy
metadata:
  name: rss-egress
spec:
  podSelector:
    matchLabels:
      app: rss
  policyTypes:
    - Egress
  egress:
    # DNS
    - ports:
        - protocol: UDP
          port: 53
        - protocol: TCP
          port: 53
    # Everything public, nothing private or link-local
    - to:
        - ipBlock:
            cidr: 0.0.0.0/0
            except:
              - 10.0.0.0/8
              - 172.16.0.0/12
              - 192.168.0.0/16
              - 169.254.169.254/32
```

On OpenShift with OVN-Kubernetes, an `EgressFirewall` does the same for the whole namespace:

```yaml
apiVersion: k8s.ovn.org/v1
kind: EgressFirewall
metadata:
  name: default
spec:
  egress:
    - type: Deny
      to:
        cidrSelector: 10.0.0.0/8
    - type: Deny
      to:
        cidrSelector: 172.16.0.0/12
    - type: Deny
      to:
        cidrSelector: 192.168.0.0/16
    - type: Deny
      to:
        cidrSelector: 169.254.169.254/32
    - type: Allow
      to:
        cidrSelector: 0.0.0.0/0
```

If you allowlist a private target in `FETCH_ALLOWED_HOSTS`, add a matching exception to the policy as well.

## Usage Behind a Reverse Proxy

When using behind a reverse proxy, ensure common forwarding headers are set so that the application can properly detect the right host and path to use.
The below shows a sub-path proxy config location block for nginx. Note the `X-Forwarded-Prefix` header to make the application aware of sub-path usage.

```nginx
location /rss/ {
    proxy_pass http://container-ip:8080/;
    proxy_set_header Host              $host;
    proxy_set_header X-Real-IP         $remote_addr;
    proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_set_header X-Forwarded-Host  $host;
    proxy_set_header X-Forwarded-Port  $server_port;
    proxy_set_header X-Forwarded-Prefix "/rss/";
    proxy_redirect off;
}
```

## Security Headers

The docker image's Caddy server adds these headers to every response, including thumbnails and other static files:

- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `X-Frame-Options: DENY`
- `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`
- `Cross-Origin-Opener-Policy: same-origin`
- `Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`

The `Server` and `X-Powered-By` headers are removed. With a manual install, set these headers in your own web server.

The billing checkout page `/billing/pay` alone gets a wider policy that also allows Paddle.js: `https://cdn.paddle.com` in `script-src`, `https://buy.paddle.com https://sandbox-buy.paddle.com` in `frame-src` and `https://*.paddle.com` in `connect-src`. They are added after `CSP_EXTRA`, so they stay even when `CSP_EXTRA` replaces one of these directives. Paddle publishes no official list; if a future Paddle.js needs another source, the browser console of the checkout page names it, and `CSP_EXTRA` can add it (it then applies to every page).

With `PUBLIC_STORAGE_DISK=s3`, `img-src` also allows the origin of `PUBLIC_STORAGE_URL`, for example `img-src 'self' data: https://storage.googleapis.com`. It is added before `CSP_EXTRA`, so a `CSP_EXTRA` that replaces `img-src` must name it as well.

**`CSP_EXTRA`** adds directives to the policy, or replaces a directive of the same name. It must start with `; `. For example, to show images from a CDN:

```shell
CSP_EXTRA="; img-src 'self' data: https://cdn.example.com"
```

To embed the app in a dashboard iframe (e.g. Homarr or Homepage), allow the dashboard's origin. `X-Frame-Options` is then no longer sent:

```shell
CSP_EXTRA="; frame-ancestors https://dashboard.example.com"
```

**HTTPS** is detected through the `X-Forwarded-Proto` header of a trusted proxy. Responses to HTTPS requests get `Strict-Transport-Security: max-age=31536000` (set `HSTS_MAX_AGE` to change it, `0` to switch it off), and the session and XSRF cookies get the `Secure` flag. Over plain HTTP, e.g. on your LAN, neither happens. `SESSION_SECURE_COOKIE=true` or `false` forces the cookie flag either way.

**`TRUSTED_PROXIES`** lists the proxies whose `X-Forwarded-*` headers are trusted, as comma-separated IPs or CIDR ranges. It defaults to the private ranges, which fits a container behind Traefik, nginx or an OpenShift router. Headers from other addresses are ignored, so clients outside these ranges can't fake their IP or scheme. Clients inside them can: if the container port is reachable directly on your LAN, every LAN host (and every other container on the same network) counts as a trusted proxy and can set `X-Forwarded-For` freely, e.g. to dodge the per-IP login limit. In that case set `TRUSTED_PROXIES` to the address of your actual proxy, e.g. `TRUSTED_PROXIES=192.168.1.10`. Behind a public load balancer or CDN, set its ranges explicitly. `*` trusts every address and lets anyone who can reach the container directly fake these headers, so avoid it.

## Limits

Each user is limited in how much of the server they can use. The defaults are generous for a household and can be tightened for a hosted service with environment variables. `0` means unlimited.

| Variable | Default | Limits |
|---|---|---|
| `LIMIT_FEEDS_PER_USER` | 300 | Feeds in a user's list |
| `LIMIT_STARRED_PER_USER` | 5000 | Starred posts |
| `LIMIT_SHARED_PER_USER` | 500 | Share list entries |
| `LIMIT_AI_GENERATIONS_PER_DAY` | 100 | AI generations and retries per user within 24 hours |
| `RATE_LIMIT_READ` | 300 | Page and read requests per minute and user |
| `RATE_LIMIT_WRITE` | 60 | Changing requests (POST, PUT, DELETE) per minute and user |
| `MCP_RATE_PER_MINUTE` | 60 | [MCP](#mcp-server) requests per minute per token |
| `APP_PRUNE_POSTS_AFTER_DAYS` | 90 | Age in days after which posts and their thumbnails are deleted, `false` to keep them |

- **Quotas:** an action that would go over a quota is refused with a message naming the limit, for example "You can follow at most 300 feeds." Lowering a limit never deletes anything: a user over the new limit keeps their data and can save at most as many feeds as the limit allows. Settings → Feeds shows "42 of 300 feeds". When an old browser's stars are imported, as many as fit are added.
- **AI generations:** each network's text is one generation, so a post added with three networks ticked uses three. A text beyond the daily limit appears as failed with "You have used today's 100 AI generations. Try again later." and a Retry button. The share list shows how many generations are left and, once none are, when the next one is available. The queue's own retries after a temporary provider error don't count.
- **Rate limits:** requests without a session (the login page, single sign-on) are limited by client IP, which needs correct forwarded headers behind a proxy (see [Security Headers](#security-headers)). Over a limit the server answers 429 with `Retry-After`, and the app shows "Too many requests, try again in a moment."
- **Cleanup:** posts older than `APP_PRUNE_POSTS_AFTER_DAYS` are deleted daily with their thumbnails. Starred posts and share list entries are copies and stay. A feed nobody follows any more is deleted 7 days after the last user removed it, with its posts, thumbnails and favicon; adding it again within those 7 days keeps it.

The AI generation count and the rate limits are kept in the application cache. Clearing the cache resets them.

Recommended values for a hosted service:

```shell
LIMIT_FEEDS_PER_USER=100
LIMIT_STARRED_PER_USER=1000
LIMIT_SHARED_PER_USER=100
LIMIT_AI_GENERATIONS_PER_DAY=20
# The file cache gets slow under many requests; keep the limits in the database instead
CACHE_DRIVER=database
```

## Billing (SaaS only)

Operators who run the reader as a hosted service can sell plans through [Paddle](https://www.paddle.com/), which acts as merchant of record: Paddle sells to the customer and handles VAT, invoices and tax remittance. Billing is **off unless you turn it on**. A self-hosted installation without `BILLING_ENABLED` behaves exactly as without this feature: no Plan menu, no billing routes, no plan limits, and every user has the `LIMIT_*` values and all features (see [Limits](#limits)).

With billing on there are three plans:

| Plan | Feeds | Stars / share list entries | Starring | Sharing (share list with AI share texts) | Email digest | Newsletter |
|---|---|---|---|---|---|---|
| `BILLING_FREE_PLAN_NAME` (Starter) | `PLAN_FREE_FEEDS` (3) | `PLAN_FREE_STARRED` (500) / `PLAN_FREE_SHARED` (20) | Yes | Only with `PLAN_FREE_SHARING=true` (AI texts also need `PLAN_FREE_AI=true`) | Only with `PLAN_FREE_DIGEST=true` | No |
| `BILLING_PLAN_NAME` (Pro) | `PLAN_PAID_FEEDS` (50) | `LIMIT_STARRED_PER_USER` / `LIMIT_SHARED_PER_USER` | Yes | Yes | Yes | No |
| `BILLING_PREMIUM_PLAN_NAME` (Publisher) | `PLAN_PREMIUM_FEEDS` (150) | `LIMIT_STARRED_PER_USER` / `LIMIT_SHARED_PER_USER` | Yes | Yes | Yes | Yes, when [newsletters](#newsletter) are enabled |

Pro and Publisher, like installations without billing, also include the [favorites page](#favorites-page) and its public feed; Starter does not.

`0` as a feed limit means unlimited. The daily AI generation limit is `LIMIT_AI_GENERATIONS_PER_DAY` on every plan with AI. The paid plans' features are fixed, so they match what the Paddle catalog sells; only the free plan has switches.

> **Breaking:** the feed defaults changed from 2, 30 and unlimited to 3, 50 and 150, the free plan is now called "Starter" and the premium plan "Publisher", the free plan no longer has the share list by default, and newsletters need the premium plan while billing is on. Set `PLAN_FREE_FEEDS`, `PLAN_PAID_FEEDS`, `PLAN_PREMIUM_FEEDS`, `PLAN_FREE_SHARING`, `BILLING_FREE_PLAN_NAME` and `BILLING_PREMIUM_PLAN_NAME` to keep the previous limits, names and free share list; newsletters on Pro or Starter have no switch. Self-hosted installations without billing are not affected.

- **Plan menu:** Settings → Plan shows the current plan, the usage against its limits, the renewal or end date and the three plans with their feed limits, what each includes and their Paddle prices. A free user upgrades through Paddle's checkout (a verified account email is required; it is used to create the Paddle customer). A subscriber switches between Pro and Publisher in the menu: the price of the existing subscription is changed at Paddle, prorated, so nobody pays two subscriptions. "Manage subscription" opens Paddle's customer portal for cancelling, payment details and invoices.
- **The plan follows Paddle's webhooks.** It changes when Paddle confirms the subscription or the new price, usually within seconds; the menu shows "Payment received, activating…" meanwhile. Which plan an account has is decided by the price of its subscription. Past-due subscriptions keep their plan while Paddle retries the payment. A subscription cancelled in the portal keeps its plan until the paid period ends ("Pro until 2027-01-31"). Paused and canceled subscriptions fall back to Starter.
- **Downgrading deletes nothing.** Above the new plan's limits, adding more is refused with the limit message ("You can follow at most 3 feeds."), and the digest stops (its settings are kept). A feature the plan lacks is hidden and refused with a note that names the plan with it and links to the Plan menu: "The share list is part of Pro." (the share buttons and the share list link disappear, `/share` shows the note; removing entries still works), "The digest is part of Pro." and "The newsletter is part of Publisher." (the newsletter link, menu and **Add to newsletter** button disappear, the newsletter pages show the note, and the public archive returns 404; recipients' confirmation and unsubscribe links keep working, and an edition whose send started is still delivered). The entries, texts, editions and recipients are kept and are back unchanged after an upgrade.
- **Deleting an account** cancels its Paddle subscription immediately first. If Paddle can't be reached, the deletion is refused with "Your subscription could not be cancelled. Try again in a moment." and nothing is deleted.
- **Data export** contains the subscription's plan, status and dates, without Paddle's IDs.

### Variables

```bash
# Turn billing on. It stays off, and the log names what is missing, unless every
# setting below is set.
BILLING_ENABLED=true
# "sandbox" while testing, "production" when live (default production).
PADDLE_ENVIRONMENT=sandbox
# Paddle > Developer tools > Authentication: a server-side API key (secret) and a
# client-side token (public, used by the checkout page).
PADDLE_API_KEY=pdl_sdbx_apikey_...
PADDLE_CLIENT_TOKEN=test_...
# Paddle > Developer tools > Notifications: the secret key of the destination below.
PADDLE_WEBHOOK_SECRET=pdl_ntfset_...
# The price IDs of the two paid plans.
PADDLE_PRICE_PRO_MONTHLY=pri_...
PADDLE_PRICE_PRO_YEARLY=pri_...
PADDLE_PRICE_PREMIUM_MONTHLY=pri_...
PADDLE_PRICE_PREMIUM_YEARLY=pri_...

# Optional: plan names, limits (0 = unlimited) and the free plan's features.
# BILLING_FREE_PLAN_NAME=Starter
# BILLING_PLAN_NAME=Pro
# BILLING_PREMIUM_PLAN_NAME=Publisher
# PLAN_FREE_FEEDS=3
# PLAN_FREE_STARRED=500
# PLAN_FREE_SHARED=20
# PLAN_FREE_SHARING=false
# PLAN_FREE_AI=false
# PLAN_FREE_DIGEST=false
# PLAN_PAID_FEEDS=50
# PLAN_PREMIUM_FEEDS=150
```

`APP_URL` must be the public HTTPS address, and [email](#email) should be configured so users can verify the address checkout needs.

### Paddle setup

Do everything in Paddle's sandbox (https://sandbox-vendors.paddle.com) first; sandbox and live have separate keys, prices and secrets.

1. **Products and prices:** create a Pro and a Publisher product, each with a monthly and a yearly recurring price. Put the four `pri_…` IDs into the `PADDLE_PRICE_*` variables.
2. **Default payment link:** Checkout → Checkout settings → Default payment link: `<APP_URL>/billing/pay`. Paddle sends customers there with `?_ptxn=…`, and the page opens the checkout. In live accounts, also get the domain approved under Checkout → Website approval.
3. **Notification destination:** Developer tools → Notifications → New destination, URL `<APP_URL>/billing/paddle/webhook`, with the events `subscription.created`, `subscription.updated`, `subscription.activated`, `subscription.past_due`, `subscription.paused`, `subscription.resumed`, `subscription.canceled` and `transaction.completed`. Copy its secret key into `PADDLE_WEBHOOK_SECRET`. The webhook must be reachable from the internet without a login (it checks Paddle's signature instead); for a sandbox test on your machine, use a tunnel.
4. **Keys:** Developer tools → Authentication: an API key (with write access to customers, transactions, subscriptions and customer portal sessions, read access to prices) for `PADDLE_API_KEY`, and a client-side token for `PADDLE_CLIENT_TOKEN`.
5. **Test** with Paddle's test card `4242 4242 4242 4242` (any future expiry, any CVC): upgrade, check that the Plan menu shows Pro, switch to Publisher and back, open the portal and cancel.
6. **Go live:** replace the variables with the live ones and set `PADDLE_ENVIRONMENT=production`.

### Turning it on for existing users

Existing users fall to the Starter plan the moment billing is enabled, including users with more than 3 feeds (they keep them, but can't add more) and users with share list entries or a newsletter (they are kept but hidden until an upgrade). Announce the change beforehand, or raise the `PLAN_FREE_*` values for a transition period. To roll back, unset `BILLING_ENABLED`: everyone returns to the `LIMIT_*` values, and the billing tables can stay. Subscriptions keep running at Paddle until they are cancelled there.

Prices, the Paddle account and its verification, and the terms the checkout links to are the operator's responsibility.

## Secrets and Backups

The AI API keys saved under Settings → AI are stored encrypted with the application key (`APP_KEY`). Other settings, feeds, stars and the share list are stored as plain data. Keys saved by an earlier version are encrypted automatically when the container starts the new version.

What a copy of your data reveals:

| Situation | Keys readable? |
|---|---|
| Copy of `database.sqlite` only (backup, dump, snapshot of the DB file) | No |
| Copy of the whole `/app/storage` volume, with `APP_KEY` in `app.key` | Yes |
| Copy of the volume, with `APP_KEY` from a secret (env) | No |
| Access to the running container | Yes |

For hosted use, supply `APP_KEY` from a Kubernetes or OpenShift Secret, or a Podman secret, instead of letting the container write `/app/storage/app.key`. When `APP_KEY` is set, no `app.key` file is written, so the key isn't on the volume. Create a key with `docker run --rm quay.io/michard/digest_loom:latest php85 artisan key:generate --show`.

Back up `app.key` (or the secret) separately from the database. Without it the saved API keys can't be decrypted: the AI menu then shows "Your saved API key can't be read any more. Enter it again.", and share texts fail with the same hint until each user enters their key again. Sessions and "Stay signed in" cookies also end, so everyone signs in again.

To rotate the application key:

1. Create a new key (see above).
2. Set the new key and keep the old one for decryption:
   - With the `app.key` file: write the new key into `/app/storage/app.key` and set `APP_PREVIOUS_KEYS` to the old key.
   - With the environment variable: set `APP_KEY` to the new key and `APP_PREVIOUS_KEYS` to the old one.
3. Restart the container. Saved keys are read with the old key until they are encrypted again.
4. Run `docker exec <container> php85 artisan rss:reencrypt-secrets`. It reports how many keys it encrypted again, and the user IDs of any it couldn't read (without the values). Those users have to enter their key again.
5. Remove `APP_PREVIOUS_KEYS` and restart.

## Offsite Backups

The container can make encrypted backups to S3-compatible object storage, such as Hetzner Object Storage, Backblaze B2, AWS S3 or a self-hosted S3 service. Backups are off until you set the bucket, its access key and secret, and a passphrase.

They copy the SQLite file, so they are available only with SQLite. With `DB_CONNECTION=pgsql` nothing is scheduled, the admin console shows no Backups tab, and `rss:backup`, `rss:backup:verify` and `rss:backup:restore` stop with "Built-in backups need SQLite. On PostgreSQL, use the database service's backups." `rss:backup:list` still lists the bucket. See [Google Cloud Run](#google-cloud-run) for Cloud SQL's backups.

| Variable | Default | Meaning |
|---|---|---|
| `BACKUP_S3_ENDPOINT` | empty (AWS) | Endpoint of the storage, for example `https://fsn1.your-objectstorage.com` |
| `BACKUP_S3_REGION` | `us-east-1` | Region of the bucket, for example `fsn1` for Hetzner |
| `BACKUP_S3_BUCKET` | | Bucket for the backups. Create it first; the app doesn't create buckets |
| `BACKUP_S3_KEY`, `BACKUP_S3_SECRET` | | Access key with read, write, list and delete rights on the bucket |
| `BACKUP_S3_PREFIX` | empty | Folder inside the bucket, for example `rss-prod` |
| `BACKUP_PASSPHRASE` | | Passphrase the backups are encrypted with |
| `BACKUP_TIME` | `03:30` | Time of the daily backup, in the container's time zone |
| `BACKUP_KEEP_DAILY` | `7` | Newest backups kept |
| `BACKUP_KEEP_WEEKLY` | `8` | Weeks for which the newest backup is kept |
| `BACKUP_KEEP_MONTHLY` | `6` | Months for which the newest backup is kept |

With only some of the four required settings, the daily backup fails and its record names what is missing.

**The passphrase.** Store it in a password manager, away from the server and away from the bucket. Without it no backup can be read, and nobody can recover it. A backup contains `app.key` when the container generated its key, so the passphrase protects the saved AI keys as well. Use a long passphrase, for example five or more random words.

**What a backup contains:**

- a consistent copy of the database, taken while the app keeps running
- the stored thumbnails, thumbnail copies and favicons
- `app.key`, when there is one
- a manifest with the size and SHA-256 of every file

Sessions, caches and logs are not included. The archive is encrypted (Argon2id key from the passphrase, XChaCha20-Poly1305) before it leaves the container, so the storage provider can't read it. Each backup is one object named `<prefix>/rss-backup-<YYYYMMDD-HHMMSS>.tar.gz.enc`, with the time in UTC.

**When:** every day at `BACKUP_TIME`. Every Sunday, an hour after the backup, the newest backup is downloaded, decrypted and checked against its manifest, without touching the live data. After each backup, older backups are deleted by the keep settings. Other objects in the bucket are never touched.

**Commands:**

| Command | What it does |
|---|---|
| `rss:backup` | Make a backup now |
| `rss:backup:list` | List the stored backups, newest first, with size and time |
| `rss:backup:verify [name\|latest]` | Check a backup, `latest` by default |
| `rss:backup:restore <name\|latest> [--force]` | Restore a backup, see below |

Run them as the `www` user, for example `docker exec -u www <container> php85 artisan rss:backup:list`. Administrators can also see the runs and stored backups and start a backup in the [admin console](#admin-console). Every backup, verification and restore is recorded with its outcome in the `backup_runs` table, and failures are also logged.

**Restoring.** `rss:backup:restore` asks for confirmation unless `--force` is given. It takes these steps:

1. It downloads, decrypts and checks the backup completely before changing anything. A wrong passphrase or a damaged backup stops it here, with the live data unchanged.
2. It switches on maintenance mode, so visitors see "Service Unavailable".
3. It moves the current database, stored images and `app.key` into `/app/storage/pre-restore-<time>/`, and the backup's ones into place.
4. It runs pending migrations, so a backup from an older version works.
5. It switches maintenance mode off.

If a step after the switch fails, everything is moved back. Delete the `pre-restore-…` folder once everything works.

The backup's `app.key` replaces the volume's `app.key`. Restart the container afterwards so the app uses it; the command reminds you. If you set `APP_KEY` yourself, the key file is not restored but kept as `pre-restore-…/app.key.from-backup`, and saved AI keys are only readable if your `APP_KEY` is the same key.

### Restore drill

Try a restore before you need one. This drill restores the newest backup into a separate container with an empty volume, and leaves the running installation alone:

1. Start a drill container with an empty volume, the same `BACKUP_*` settings and the same login settings as the real one. Add your `APP_KEY` too, if you set one:

   ```shell
   docker run -d --name rss-restore-drill -p 8099:8080 \
       -v rss-restore-drill:/app/storage \
       -e AUTH_USERNAME=barry -e AUTH_PASSWORD_HASH='$2y$12$...' \
       -e BACKUP_S3_ENDPOINT=https://fsn1.your-objectstorage.com -e BACKUP_S3_REGION=fsn1 \
       -e BACKUP_S3_BUCKET=my-rss-backups -e BACKUP_S3_KEY=... -e BACKUP_S3_SECRET=... \
       -e BACKUP_S3_PREFIX=rss-prod -e BACKUP_PASSPHRASE='...' \
       quay.io/michard/digest_loom:latest
   ```
2. List the backups and restore the newest one:

   ```shell
   docker exec -u www rss-restore-drill php85 artisan rss:backup:list
   docker exec -u www rss-restore-drill php85 artisan rss:backup:restore latest --force
   ```
3. Restart the drill container, so it uses the restored key: `docker restart rss-restore-drill`.
4. Open http://localhost:8099 and sign in. Check that your feeds, stars, share list and settings are there, and that Settings → AI says a key is saved.
5. Remove the drill container and its volume on the same day: `docker rm -f rss-restore-drill && docker volume rm rss-restore-drill`. A drill container left running would make its own daily backups into the same bucket.

To restore the real installation, run step 2 in its own container and restart it.

## Monitoring

Three opt-in parts tell you about problems before your users do. Each is off until its setting is set.

| Variable | Default | Meaning |
|---|---|---|
| `SENTRY_DSN` | | DSN of a Sentry or GlitchTip project. Errors are reported only when it is set |
| `SENTRY_ENVIRONMENT` | `APP_ENV` | Environment shown with each error, for example `production` or `staging` |
| `SENTRY_TRACES_SAMPLE_RATE` | `0` | Share of requests sent as performance traces, `0` = tracing off |
| `HEALTH_TOKEN` | | Token for `GET /health`. Without it `/health` is 404 |
| `HEALTH_QUEUE_MAX_AGE_MINUTES` | `15` | Oldest waiting job: degraded above this age, failing above three times it |
| `HEALTH_DISK_MIN_FREE_PERCENT` | `10` | Free space on `/app/storage`: degraded below this, failing below 2 % |
| `HEARTBEAT_URL` | | URL the scheduler requests every 5 minutes while the installation is not failing |

### Error reporting

With `SENTRY_DSN` set, unexpected exceptions in pages, commands and queue jobs go to [Sentry](https://sentry.io) or a self-hosted [GlitchTip](https://glitchtip.com), with the stack trace, route or command, environment and version. A queue job is reported once, when its last attempt failed, with its class in the `job` tag. Validation errors, 404s, 401s, 429s and refusals shown to users (quotas, failed sign-ins) are not reported. Every error still goes to the container log, as without a DSN.

Reports carry the account ID but no email addresses, names, IP addresses, request bodies, cookies, `Authorization`, `x-api-key` or `Paddle-Signature` headers, or function arguments. Tokens are replaced with `[redacted]` in URLs, headers, breadcrumbs and messages: the `token` parameter of the former personal feed (`?token=`), MCP tokens (`mcp_dl_…`, anywhere in a message), sign-in and email confirmation links, the signature of unsubscribe links, `_ptxn` and the OIDC `code`. **When adding a route with a secret in its path or query, add it to `App\Monitoring\Redactor`.**

Setup: create a PHP (or Laravel) project in Sentry or GlitchTip, copy its DSN into `SENTRY_DSN` and restart the container. `docker exec -u www <container> php85 artisan sentry:test` sends a test event. A GlitchTip DSN looks like `https://<key>@glitchtip.example.com/<project-id>`.

### Health endpoint

`GET /health` reports the state of the installation as JSON to requests with `HEALTH_TOKEN`, preferably as a header (`Authorization: Bearer <token>`), or as `?token=<token>` for monitors that can't send headers. A query string can end up in proxy access logs, so prefer the header, and change `HEALTH_TOKEN` to rotate the token. A missing or wrong token gets 404. `/up` stays the unauthenticated liveness check of the container.

```json
{"status": "degraded", "checks": {"queue": {"status": "degraded", "message": "Oldest job waiting for 20 minutes", "value": 20}, "...": {}}}
```

The overall `status` is the worst check: `ok` and `degraded` answer 200, `failing` answers 503, so a monitor can alert on the status code alone. The report is cached for 30 seconds, is never cached by proxies (`Cache-Control: no-store`), is rate limited per IP by `RATE_LIMIT_READ`, like the other requests without a session, and contains no personal data or settings.

| Check | Degraded | Failing |
|---|---|---|
| `database` | | the database can't be read or written |
| `disk` | free space below `HEALTH_DISK_MIN_FREE_PERCENT` | below 2 % |
| `queue` | the oldest due job has waited longer than `HEALTH_QUEUE_MAX_AGE_MINUTES` | longer than three times that: the queue worker is probably stopped |
| `failed_jobs` | jobs failed for good in the last 24 hours (see `php85 artisan queue:failed`) | |
| `scheduler` | | the scheduler hasn't run for 5 minutes: cron is probably stopped |
| `feed_updates` | | the last finished feed update run is older than 30 minutes |
| `feed_errors` | more than half of the followed feeds failed their last fetch | |
| `mail` | account mails or digests failed for good in the last 24 hours, by class | |
| `backup` | | no successful backup in the last 26 hours (only with backups configured) |
| `backup_verification` | the last verification failed or is older than 8 days | |

**Uptime Kuma:** add an *HTTP(s) - Keyword* or *HTTP(s)* monitor for `https://rss.example.com/health`, with the header `{"Authorization": "Bearer <HEALTH_TOKEN>"}` under *Headers*. Any status other than 2xx raises an alert; with the keyword `"status":"ok"` degraded states alert as well.

### Heartbeat

With `HEARTBEAT_URL` set, the scheduler requests it every 5 minutes, unless the health report is `failing`. A heartbeat monitor alerts when the pings stop: while the installation is failing, and when the container, cron or the host is down, which a monitor polling `/health` from the same host can't see. A failed ping is logged and changes nothing else.

**Healthchecks.io:** create a check with a period of 5 minutes and a grace time of 10 minutes, and set `HEARTBEAT_URL=https://hc-ping.com/<uuid>`. Uptime Kuma *Push* monitors and Better Stack heartbeats work the same way with their push URL. The request is sent directly, not through the outbound request policy, so a monitor on your LAN works too.

## Manual Install

Manually installing the application is not recommended unless you are performing development work on the project.
Instead, use of the docker image is advised.

This project is based upon Laravel so the requirements and install process are much the same.
You will need git, PHP, composer and NodeJS installed. Installation would generally be as follows:

```shell
# Clone down and enter the project
git clone https://github.com/smichard/digest_loom.git
cd digest_loom

# Install PHP dependencies via composer
# This will check you meet the minimum PHP version and extensions required.
composer install

# Create database file
touch storage/database/database.sqlite

# Copy config, generate app key, migrate database & link storage
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link

# Install JS dependencies & build CSS/JS
npm install
npm run build
```

For a production server you'd really want to have a webserver active to serve the `public` directory and handle PHP.
You'd also need a process to run the Laravel queue system in addition to a cron job to run the schedule.

On a development system, these can be done like so:

```shell
# Serve the app
php artisan serve

# Watch the queue
php artisan queue:listen

# Work the schedule
php artisan schedule:work
```

## Development

This project uses [PHPUnit](https://phpunit.de/) for testing. Tests will use their own in-memory SQLite instance. Tests can be run like so:

```shell
./vendor/bin/phpunit
```

The frontend layout logic is tested with [Vitest](https://vitest.dev/). These tests can be run like so:

```shell
npm test
```

[PHP CS Fixer](https://github.com/FriendsOfPHP/PHP-CS-Fixer) is used for formatting. This can be run like so:

```bash
./vendor/bin/php-cs-fixer fix
```

[PHPStan](https://phpstan.org/) (via [Larastan](https://github.com/larastan/larastan)) is used for static analysis. This can be run like so:

```bash
./vendor/bin/phpstan analyse
```

A command is built-in to test RSS feeds where needed. This will just provide a boolean yes/no fetchable status result, but you can run it with debugging with breakpoints for further diagnosis:

```bash
php artisan rss:test-feed https://danb.me/blog/index.xml
```

## Customizing the styling

Use [`resources/css/custom.css`](resources/css/custom.css) for local branding. It is imported at the end of `resources/css/app.css`, after Tailwind and the app's base styles, so its plain CSS rules take precedence. Keep your changes in this file rather than editing Tailwind or other vendor files; those files are generated or replaced when dependencies are updated.

The design is built from semantic tokens defined once in [`resources/css/digest-loom-tokens.css`](resources/css/digest-loom-tokens.css): `page`, `surface`, `ink`, `muted`, `accent`, `accent-soft`, `accent-text`, `line` (dividers), `control` (borders of inputs), `hover`, `raised`, `danger`, `success` and `star`, each with a light and a dark value. They are CSS variables (`--dl-bg`, `--dl-surface`, `--dl-text`, `--dl-primary`, …) that Tailwind exposes as utilities such as `bg-page`, `text-ink`, `border-line` and `ring-accent`. The theme (`system`, `light`, `dark`) switches the variables, so components never write `dark:` pairs. To restyle, override the variables in `custom.css`, which is loaded after the token file and therefore wins:

```css
:root {
    --dl-light-primary: #7c3aed;
}
:root[data-theme="dark"] {
    --dl-dark-primary: #c4b5fd;
}
```

Keep text at 4.5:1 and controls at 3:1 against their background; `npx vitest run` checks every token pairing in both themes. The same `custom.css` also styles the public newsletter pages.

`APP_DARK_BACKGROUND` (or the dark background saved in Settings) replaces the dark page colour and the dark surface, border and hover shades are derived from it. On such a background the muted and accent text colours are raised so they stay readable. Pick a dark colour: text stays light.

Headings use Source Serif 4 and everything else Inter, both served from the application's own origin.

Fonts should be shipped with the app, not loaded from a third-party host. Put the WOFF2 file under `resources/fonts/`, keep its license alongside it, and declare it in `custom.css` with a relative URL and a system fallback:

```css
@font-face {
    font-family: "Inter Variable";
    font-style: normal;
    font-weight: 100 900;
    font-display: swap;
    src: url("../fonts/InterVariable-latin.woff2") format("woff2");
}
```

To change an existing component detail that has no design token, add a short comment and a plain selector after the `@theme` block. For example, the post title spacing is customized like this:

```css
/* Tighten post titles without changing reusable utility classes. */
.rss-post h3 {
    letter-spacing: -0.01em;
}
```

Avoid `!important`; unlayered rules in `custom.css` take precedence over Tailwind's layered utility rules. Do not edit Tailwind source, files under `vendor/` or `node_modules/`, or generated CSS in `public/build/`.

### Brand assets

The Digest Loom logo, icons and social image come from the brand kit and are used as supplied, not redrawn:

- Logos (icon, horizontal and lockup, each for light and dark surfaces, plus symbol variants) in [`resources/images/brand/logos/`](resources/images/brand/logos), and the symbols used in email in `resources/images/brand/mail/`. The interface picks the light or dark variant from the active theme.
- Favicon, touch and app icons, the web app manifest and the 1200×630 social sharing images in [`public/icons/`](public/icons).
- The name comes from `APP_NAME` (default "Digest Loom"). Changing it renames page titles and email, but the logo files stay as they are.

Palette (light / dark): page `#F7F7F2` / `#101B20`, surface `#FFFFFF` / `#1C2B31`, text `#192B30` / `#EDF4F1`, accent `#167D80` / `#71D2C7`. Headings use Source Serif 4, everything else Inter. The tagline is "Curate what matters."

## Attribution

This is primarily built using the following great projects and technologies:

- [Laravel](https://laravel.com/) - [MIT License](https://github.com/laravel/framework/blob/10.x/LICENSE.md)
- [InertiaJS](https://inertiajs.com/) - [MIT License](https://github.com/inertiajs/inertia/blob/master/LICENSE)
- [SQLite](https://www.sqlite.org/index.html) - [Public Domain](https://www.sqlite.org/copyright.html)
- [TailwindCSS](https://tailwindcss.com/) - [MIT License](https://github.com/tailwindlabs/tailwindcss/blob/master/LICENSE)
- [Vue.js](https://vuejs.org/) - [MIT License](https://github.com/vuejs/vue/blob/main/LICENSE)
- [PHPUnit](https://phpunit.de/) - [BSD-3-Clause-Like](https://github.com/sebastianbergmann/phpunit/blob/main/LICENSE)
- [Bootstrap Icons](https://icons.getbootstrap.com/) - [MIT License](https://github.com/twbs/icons/blob/main/LICENSE.md)
