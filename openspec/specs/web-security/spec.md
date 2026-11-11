# web-security Specification

## Purpose
Browsers get the security headers and cookie flags that protect users against content sniffing, framing, script injection and downgrade attacks. Forwarded headers are trusted only from known proxies.

## Requirements

### Requirement: Every response carries security headers
Every response, including static files and downloaded thumbnails, SHALL carry `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: DENY`, a `Permissions-Policy` that disables camera, microphone, geolocation and payment, and `Cross-Origin-Opener-Policy: same-origin`. The `Server` header SHALL NOT reveal the web server version.

#### Scenario: Thumbnail
- **WHEN** a browser requests a stored thumbnail under `/storage/thumbs/`
- **THEN** the response has `X-Content-Type-Options: nosniff` and the other headers

#### Scenario: Page
- **WHEN** a browser requests `/`
- **THEN** the response has all listed headers

### Requirement: A Content Security Policy restricts what pages load
Every response SHALL carry a `Content-Security-Policy` that allows scripts, styles, fonts, connections and images only from the site (images also as `data:` and, with object storage, from the origin of `PUBLIC_STORAGE_URL`). It SHALL allow inline style attributes but no inline scripts, block plugins, restrict `base-uri` and `form-action` to the site, and forbid framing. `CSP_EXTRA` SHALL replace or add directives. Only the billing checkout page SHALL differ.

#### Scenario: Inline script blocked
- **WHEN** a page somehow contains `<script>alert(1)</script>`
- **THEN** the browser doesn't run it

#### Scenario: All views work
- **WHEN** the card, list, compact, grid, flip, starred, share and settings views and the login page are opened in a browser
- **THEN** they work and the console shows no CSP violations

#### Scenario: Extra image source
- **WHEN** `CSP_EXTRA="; img-src 'self' data: https://cdn.example.com"` is set
- **THEN** the policy's `img-src` is `'self' data: https://cdn.example.com`, and `img-src` appears once

#### Scenario: Embedding in a dashboard
- **WHEN** `CSP_EXTRA="; frame-ancestors https://dash.example.com"` is set
- **THEN** the policy allows framing by `https://dash.example.com` and `X-Frame-Options` is not sent

#### Scenario: Images from object storage
- **WHEN** `PUBLIC_STORAGE_DISK=s3` is set with the default Cloud Storage URL
- **THEN** the policy's `img-src` is `'self' data: https://storage.googleapis.com`, and the card view's thumbnails load without CSP violations

### Requirement: HTTPS responses enable HSTS
Responses to requests that arrived over HTTPS (directly or through a trusted proxy) SHALL carry `Strict-Transport-Security` with `max-age` from `HSTS_MAX_AGE` (default one year). Responses over plain HTTP SHALL NOT carry it. `HSTS_MAX_AGE=0` SHALL switch it off.

#### Scenario: Behind an HTTPS proxy
- **WHEN** a request comes from a trusted proxy with `X-Forwarded-Proto: https`
- **THEN** the response has `Strict-Transport-Security: max-age=31536000`

#### Scenario: Plain HTTP in the homelab
- **WHEN** a request arrives over plain HTTP
- **THEN** the response has no `Strict-Transport-Security` header

### Requirement: Cookies are secure over HTTPS
When `SESSION_SECURE_COOKIE` is unset, the session, XSRF and remember cookies SHALL carry the `Secure` flag for requests that arrived over HTTPS and not for plain HTTP. An explicit `SESSION_SECURE_COOKIE=true` or `false` SHALL take precedence.

#### Scenario: HTTPS
- **WHEN** a user signs in through an HTTPS proxy
- **THEN** the session cookie has the `Secure` flag

#### Scenario: Plain HTTP
- **WHEN** a user signs in over plain HTTP on the LAN
- **THEN** the session cookie works and has no `Secure` flag

### Requirement: Forwarded headers are trusted only from known proxies
`X-Forwarded-For`, `-Proto`, `-Host`, `-Port` and `-Prefix` SHALL only be honoured from addresses in `TRUSTED_PROXIES`, which defaults to the private ranges. Requests from other addresses SHALL be handled as if those headers were absent.

#### Scenario: Forged client IP
- **WHEN** a client at a public address sends `X-Forwarded-For: 1.2.3.4` directly to the container
- **THEN** the application sees the client's real address, not `1.2.3.4`

#### Scenario: Behind Traefik
- **WHEN** Traefik at `172.18.0.2` forwards a request with `X-Forwarded-For: 203.0.113.7` and `X-Forwarded-Proto: https`
- **THEN** the application sees client `203.0.113.7` and treats the request as HTTPS

### Requirement: The checkout page allows Paddle's checkout
The billing checkout page's policy SHALL be the policy above, including `CSP_EXTRA`, plus the script, frame and connection sources that Paddle's checkout needs, and nothing else. No other page SHALL allow Paddle's sources.

#### Scenario: Checkout page only
- **WHEN** billing is active and the settings page and the checkout page are requested
- **THEN** only the checkout page's policy allows Paddle's sources, and the settings page's policy is unchanged
