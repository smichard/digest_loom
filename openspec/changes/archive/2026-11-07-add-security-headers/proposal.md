# Proposal

## Why

The application sends none of the usual browser security headers, and two settings around cookies and proxies are left at unsafe defaults:

- **No headers:** no `Content-Security-Policy`, no `Strict-Transport-Security`, no `X-Content-Type-Options`, no `frame-ancestors`/`X-Frame-Options` and no `Referrer-Policy`.
  - **Downloaded files:** thumbnails and favicons are downloaded from third-party sites and served from the application's own origin under `/storage/`. Without `nosniff`, a browser may sniff such a file as something other than an image.
  - **Framing:** without frame protection, the settings and share pages can be framed for clickjacking.
- **Session cookie:** `SESSION_SECURE_COOKIE` is unset, so the session cookie is also sent over plain HTTP, even when the site is reached through HTTPS.
- **Proxy trust:** `App\Http\Middleware\TrustProxies` trusts `X-Forwarded-*` from any address (`$proxies = '*'`). Anyone who can reach the container directly can fake their client IP, scheme and host. That breaks IP-based login throttling (`add-authentication`) and the rate limits in `add-resource-limits`, and it makes log entries unreliable.

These matter more once there is a login (`add-authentication`) and anyone on the internet can reach the site.

## What Changes

- **Headers on every response, set by Caddy** (so static files under `/storage/` and `/build/` get them too):
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `X-Frame-Options: DENY`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`
  - `Cross-Origin-Opener-Policy: same-origin`
- **Content Security Policy, set by Caddy** for all responses:
  `default-src 'self'; script-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`.
  - `style-src-attr 'unsafe-inline'` is needed for the `style="--app-dark-bg: …"` attribute on `<html>`.
  - `CSP_EXTRA` appends sources for deployments that need more.
- **HSTS when served over HTTPS:** a Laravel middleware adds `Strict-Transport-Security: max-age=31536000` to responses for secure requests, as detected through trusted proxies. `HSTS_MAX_AGE=0` switches it off.
- **Secure cookies automatically:** the session and remember cookies get the `Secure` flag whenever the request came in over HTTPS. `SESSION_SECURE_COOKIE=true` or `false` still forces it either way.
- **Trusted proxies configurable, private ranges by default:** `TRUSTED_PROXIES` (comma-separated IPs or CIDR ranges, or `*`) replaces the hard-coded `*`. The default is the private ranges, which fits a container behind Traefik, nginx or an OpenShift router. A service behind a public load balancer or CDN sets its ranges explicitly.
- **README:** a "Security Headers" section listing the headers and the CSP, `CSP_EXTRA`, `HSTS_MAX_AGE`, `SESSION_SECURE_COOKIE` and `TRUSTED_PROXIES`.

## Capabilities

### New Capabilities
- `web-security`: browser security headers, CSP, HSTS, cookie flags and the trusted proxy setting.

## Out of Scope

- `__Host-` cookie name prefixes. They require HTTPS everywhere, which breaks plain-HTTP homelab access.
- Subresource integrity. All scripts are served from the same origin.
- CSP violation reporting (`report-to`). It can be added later through `CSP_EXTRA`.
- TLS itself. The container still serves plain HTTP behind a proxy.

## Impact

- **Changed:**
  - `docker/Caddyfile` (header block).
  - `App\Http\Middleware\TrustProxies` (proxies from config).
  - `bootstrap/app.php` (new middleware `SecureRequestDefaults` before `StartSession`).
  - `config/session.php` (`secure` default `null` = automatic).
  - `.env.example` and `docker/.env.container` (documented variables).
- **Development:** `npm run dev` (Vite dev server on another port) is not served through Caddy, so the CSP doesn't apply there. The production build is the reference.
- **Tests:** feature tests for HSTS, cookie flags and trusted proxies, plus a test that greps the built `public/build` assets for `eval`/`new Function` to make sure `script-src 'self'` holds.
- **Risk of breakage:** a CSP that is too strict breaks the UI. Task 3 checks every page in a browser with the console open.
