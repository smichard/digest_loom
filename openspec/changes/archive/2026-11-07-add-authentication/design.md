# Design

## Context

- **Framework:** Laravel 13 on PHP 8.5, Inertia 3 with Vue. `bootstrap/app.php` registers `TrustProxies` (trusting `*`) globally and uses the default `web` middleware group, which already has sessions and CSRF. The session driver is `file` (`config/session.php`).
- **Routes:** all routes in `routes/web.php` are open. `health: '/up'` is registered in `bootstrap/app.php` but not used. The Docker `HEALTHCHECK` calls `/`.
- **APP_KEY:** `docker/Dockerfile` runs `php85 artisan key:generate` at build time and copies `docker/.env.container` (with an empty `APP_KEY=`) to `/app/.env`. Every pull of an image shares one key, and every new build has a different one.
- **Starred feed:** `StarredFeedController` serves `/favorites` to anyone. `app.blade.php` announces it with `<link rel="alternate">`.
- **No user model:** stars, share list and settings are installation-wide.

## Goals / Non-Goals

**Goals:**
- A single person with `docker run` sets two variables and has a working login.
- A homelab with Authelia (or any OIDC provider) logs in through it, with group-based access.
- Kiosk displays and feed consumers keep working.
- Secure defaults: fail closed, deny OIDC users unless allowed, no password in the database.

**Non-Goals:**
- Per-user data (next change).
- A user management UI, password changes in the UI, or local 2FA.
- Single logout at the identity provider.

## Decisions

### 1. `users` table without passwords

Columns:
- `id`, `name`, `email` (nullable).
- `auth_provider`: `local` or `oidc`.
- `auth_subject`: the username for `local`, `<issuer>|<sub>` for `oidc`.
- `feed_token`: 40 random characters, unique.
- `remember_token`, `last_login_at`, timestamps.

There is a unique index on (`auth_provider`, `auth_subject`).

The local password lives only in the environment. `User::getAuthPassword()` returns a fingerprint: for local users, a SHA-256 of the configured hash or password, and for OIDC users an empty string. Laravel puts this into the remember cookie, so changing `AUTH_PASSWORD` invalidates remember cookies for the local account.

A local account and an OIDC account are always separate users, even when the names match. No account linking.

### 2. Local login

`POST /login` with `username`, `password` and `remember`.

- If `AUTH_PASSWORD_HASH` is set, it is checked with `Hash::check()`.
- Otherwise `AUTH_PASSWORD` is compared with `hash_equals()`.
- On success the `users` row for `local|AUTH_USERNAME` is found or created, and `Auth::login($user, $remember)` runs.
- The local form is only shown if `AUTH_USERNAME` and one of the two password variables are set.
- `php artisan rss:hash-password` prints a bcrypt hash for `AUTH_PASSWORD_HASH`, so people don't need `htpasswd`.

Login attempts are throttled per username and IP with Laravel's `RateLimiter`: 5 per minute, then a "Too many attempts" message.

### 3. OIDC login

- `GET /auth/oidc/redirect` starts the authorization code flow with PKCE, `state` and `nonce`.
- `GET /auth/oidc/callback` exchanges the code and validates the ID token: issuer, audience, signature against the provider's JWKS, expiry and nonce. It then reads `sub`, `email`, `name` / `preferred_username` and `groups` from the ID token, or from the userinfo endpoint if they are missing there.

Configuration:

| Variable | Default | Meaning |
|---|---|---|
| `OIDC_ISSUER` | none | Issuer URL, used for discovery (`/.well-known/openid-configuration`) |
| `OIDC_CLIENT_ID` / `OIDC_CLIENT_SECRET` | none | Client credentials |
| `OIDC_SCOPES` | `openid profile email groups` | Requested scopes |
| `OIDC_GROUPS_CLAIM` | `groups` | Claim that holds the groups |
| `OIDC_ALLOWED_GROUPS` | empty | Comma-separated; the user needs at least one |
| `OIDC_ALLOWED_EMAILS` | empty | Comma-separated; case-insensitive match |
| `OIDC_ALLOW_ALL` | `false` | Allow every user the provider authenticates |
| `OIDC_BUTTON_LABEL` | `Sign in with SSO` | Button text |
| `OIDC_REDIRECT_URI` | `<app url>/auth/oidc/callback` | Override when the detected URL is wrong behind a proxy |

A user is allowed if they match a group or an email, or if `OIDC_ALLOW_ALL` is true. With no allowlist and no `OIDC_ALLOW_ALL`, every OIDC login is refused with a message naming the variables. Refused logins create no `users` row.

The allowlist is checked on every OIDC login, not only the first. Removing someone from the Authelia group blocks their next login. Existing sessions run until they expire or the user signs out. Remember cookies of OIDC users are only accepted for `OIDC_SESSION_DAYS` (default 30) after the last OIDC login. After that, the user goes through the provider again and the allowlist is checked.

**Library:** chosen in task 1.1. The candidates on Packagist on 2026-11-05:
- `kovah/laravel-socialite-oidc`: generic OIDC driver for Socialite, v0.8.0 from 2026-04, still before 1.0.
- `jumbojett/openid-connect-php`: framework-independent, last release v1.0.2 from 2024-09.
- A small own client on Laravel `Http` plus a JWT library.

Criteria:
- Discovery.
- PKCE.
- ID token validation against JWKS, including key rotation.
- Nonce support.
- Maintenance activity.
- Compatibility with PHP 8.5 and Laravel 13.

The per-provider Socialite packages (`socialiteproviders/authelia`, `…/keycloak`, `…/authentik`) are rejected because each covers only one provider.

**Decision (task 1.1, 2026-11-07): own small client on Laravel `Http` plus `firebase/php-jwt` (`^7.2`).** `App\Auth\OidcClient` does discovery, the authorization code flow with PKCE (S256), `state` and `nonce` in the Laravel session, and validates the ID token: signature against the JWKS (key set cached for an hour and fetched again once when a token's key is unknown, which covers rotation), `exp`/`nbf`/`iat` with 60 s leeway, `iss` against the discovery issuer, `aud` contains the client ID, `azp` when there are several audiences, and an exact `nonce` match. Missing `email` or groups are filled from the userinfo endpoint. Reasons:
- `kovah/laravel-socialite-oidc` v0.8.0 does not verify the ID token signature unless `verify_jwt` is set, never checks `iss` or `aud`, refuses users without an email, and pulls in Socialite and `socialiteproviders/manager`.
- `jumbojett/openid-connect-php` v1.0.2 checks `iss` and `aud`, but accepts an ID token without a `nonce`, uses PHP's native session and `exit` for redirects (needs subclassing to work with Laravel's session), and has had no release since 2024-09.
- The own client is about 200 lines, uses the maintained `firebase/php-jwt` for the cryptography, and keeps every check visible and tested.

Verified against Keycloak 26.0.7 in dev mode (realm with group mapper): a throwaway route completed logins for two users and returned the validated claims (`iss`, `aud`, `sub`, `email`, `name`, `preferred_username`, `groups`); a replayed callback was refused (single-use state); after adding a new, higher-priority signing key, the next login validated through the refetched key set. Findings: Keycloak rejects the scope `groups` (`invalid_scope`), so with Keycloak `OIDC_SCOPES` must be `openid profile email` (its group mapper adds the claim anyway); Authelia does offer a `groups` scope. The issuer is operator-configured, so these requests use `Http` directly rather than `SafeHttp` (an issuer on the LAN must stay reachable without `FETCH_ALLOWED_HOSTS`).

### 4. Route protection

All routes move into a group with the `auth` middleware. Unauthenticated requests are handled as follows:
- Inertia and HTML requests are redirected to `/login`, keeping the intended URL so a kiosk link with `?autoplay=30` lands back on it.
- JSON requests get a 401.

Outside the group:
- `GET /login` and `POST /login`.
- `GET /auth/oidc/redirect` and `GET /auth/oidc/callback`.
- `POST /logout`. It is inside `web` for CSRF and requires auth itself.
- `GET /favorites`, which checks the token itself (decision 6).
- `/up`, which is registered by the framework.

Static assets under `public/build` and storage links are served by Caddy and never reach Laravel, so they stay public. The asset names carry content hashes and hold no private data. Thumbnails under `/storage/` are also public. They are copies of public article images.

### 5. Fail-closed state

If neither local login nor OIDC is configured, `/login` shows a short page listing `AUTH_USERNAME` and `AUTH_PASSWORD`, or the `OIDC_*` variables, and a link to the README. All other routes redirect there as usual. Nothing is served without a login.

### 6. `/favorites` token

`GET /favorites?token=<feed_token>`:
- A valid token returns the feed.
- A missing or unknown token returns 404, not 401, so the URL doesn't reveal that it exists.

Comparison uses a lookup on the unique column. The Account menu shows the full URL and offers "Regenerate", which writes a new random token. `app.blade.php` and `starred-feed.blade.php` use the tokenised URL of the signed-in user, and the feed's own `atom:link` uses the token from the request.

In this change, any valid token returns the installation-wide stars. `add-per-user-data` scopes it to the token's user.

### 7. APP_KEY per installation

- **Dockerfile:** remove `php85 artisan key:generate`.
- **`run.sh`:** before `config:cache`:
  - If `APP_KEY` is set in the environment, use it.
  - Else, if `/app/storage/app.key` exists, export its content as `APP_KEY`.
  - Else, generate a key with `php85 artisan key:generate --show`, write it to `/app/storage/app.key` with mode 600 and export it.

`config:cache` then picks up the environment value. Because `/app/storage` is the persistent volume, the key survives image updates. Sessions and remember cookies stay valid across updates, so kiosks stay logged in.

### 8. UI

- **`Login.vue`:**
  - The local form (username, password, "Stay signed in"), shown when it is configured.
  - The OIDC button, shown when it is configured.
  - Error messages, or the fail-closed notice.
  - The same dark/light styling as the rest of the app.
- **Sidebar:** the user's name above "Settings", and a "Sign out" link that posts to `/logout`.
- **Settings:** an `Account` menu after the existing menus, with name, sign-in method, `/favorites` URL with a copy button, "Regenerate feed URL", and "Sign out".

### 9. Forward-auth stays possible

Nothing stops someone from also putting Traefik forward-auth with Authelia in front. With OIDC configured against the same Authelia, that means one Authelia login and an automatic app login. The README describes forward-auth as optional. It also says that `/favorites` must be excluded in the Authelia access rules (e.g. `policy: bypass` for `^/favorites`) if feed readers outside the browser need it.

## Risks / Trade-offs

- **Lockout on update:** existing installations are unreachable until they set the new variables. The README upgrade note and the fail-closed page say what to do.
- **Trusted proxies `*`:** the OIDC callback URL is derived from forwarded headers, which any client can set. The provider only accepts registered redirect URIs, so a forged host can't receive codes. `OIDC_REDIRECT_URI` pins it if needed.
- **Plain `AUTH_PASSWORD` in the environment:** easy to set up, visible in `docker inspect`. `AUTH_PASSWORD_HASH` is offered and recommended in the README.
- **Library maturity:** the generic OIDC libraries are small projects. Task 1.1 checks them against the criteria. Writing a small own client is the fallback.
- **Session lifetime vs allowlist changes:** a removed OIDC user keeps access until their session ends or `OIDC_SESSION_DAYS` runs out. Lowering it trades convenience for faster revocation.
