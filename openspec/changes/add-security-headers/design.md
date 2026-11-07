# Design

## Context

- **`docker/Caddyfile`:**
  - Serves `/app/public` on `SERVER_PORT` and passes PHP to `php_fastcgi localhost:9000`.
  - Sets `Cache-Control` for static files.
  - Trusts `private_ranges` for its own `X-Forwarded-*` handling (`servers { trusted_proxies static private_ranges }` and `php_fastcgi { trusted_proxies private_ranges }`).
  - Sets no security headers.
- **`app.blade.php`:**
  - No inline scripts.
  - One inline `style` attribute on `<html>` (`--app-dark-bg`) when a dark background is set.
  - Loads Vite assets from `/build/`.
  - `@inertia` renders the page data in the markup, not as an executable script.
- **Vue:** dynamic `:style` bindings are applied through the CSSOM (`element.style`), which `style-src` doesn't restrict.
- **Share page:** opens LinkedIn with `window.open(url, '_blank', 'noopener')`. That's a navigation, not covered by `connect-src` or `form-action`.
- **OIDC (`add-authentication`):** the sign-in button must be a link to `/auth/oidc/redirect`, not a form posting there, because `form-action 'self'` would block a form submission that redirects to the identity provider in some browsers.
- **Images:** thumbnails and favicons are stored locally under `/storage/` and shown from there. No remote image URLs are rendered.
- **Laravel:**
  - `TrustProxies` has `$proxies = '*'`.
  - `config/session.php` has `'secure' => env('SESSION_SECURE_COOKIE')`, which is `null` → no `Secure` flag.

## Goals / Non-Goals

**Goals:**
- Every response, static or dynamic, carries `nosniff`, the CSP, frame protection and a referrer policy.
- HTTPS deployments get HSTS and secure cookies without configuration. Plain-HTTP homelab access keeps working.
- Forwarded headers are trusted only from known proxies.

**Non-Goals:**
- CSP reporting, SRI, cookie prefixes and TLS termination in the container.

## Decisions

### 1. Static headers in Caddy

A `header` block applies to every response Caddy sends, including files served by `file_server`, which never reach Laravel:

```caddyfile
header {
    X-Content-Type-Options "nosniff"
    Referrer-Policy "strict-origin-when-cross-origin"
    X-Frame-Options "DENY"
    Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=()"
    Cross-Origin-Opener-Policy "same-origin"
    Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'{$CSP_EXTRA}"
    -Server
}
```

- `CSP_EXTRA` defaults to an empty string. When set, it must start with `; `, e.g. `CSP_EXTRA="; img-src 'self' data: https://cdn.example.com"`. A repeated directive is ignored by browsers in favour of the first one, so `run.sh` builds the final value instead. If `CSP_EXTRA` contains a directive that is already in the base policy, `run.sh` replaces that directive. Implemented in `run.sh` as a small shell function that exports `CSP_HEADER`, which the Caddyfile uses as `{$CSP_HEADER}`.
- `-Server` removes Caddy's version banner.

**Why Caddy and not Laravel middleware:** files under `/storage/` (the downloaded third-party images) are served by Caddy directly. `nosniff` and the CSP matter most exactly there.

**Why no nonce:** there are no inline scripts. A nonce would need the CSP in Laravel, which static files wouldn't get.

### 2. HSTS in Laravel

Caddy in the container only sees plain HTTP from the proxy, and doesn't know whether the client used HTTPS. Laravel does, through `X-Forwarded-Proto` from a trusted proxy. The new middleware `SecureRequestDefaults` (decision 3) adds `Strict-Transport-Security: max-age=<HSTS_MAX_AGE>` when `$request->isSecure()` and `HSTS_MAX_AGE > 0` (default `31536000`). No `includeSubDomains` and no `preload`, because the app usually shares a parent domain with other homelab services.

Static files don't get HSTS from this. That's enough: the browser remembers HSTS per host from any response, and every visit starts with a Laravel page.

### 3. Secure cookies automatically

`config/session.php`: `'secure' => env('SESSION_SECURE_COOKIE')`. It stays `null` when unset.

`SecureRequestDefaults` runs before `StartSession`. When `config('session.secure')` is `null`, it sets `config(['session.secure' => $request->isSecure()])` for the request. Session, XSRF and remember cookies then get `Secure` over HTTPS and not over plain HTTP. An explicit `true` or `false` is left alone.

### 4. Trusted proxies from config

`TrustProxies::$proxies` is replaced by `proxies()` returning `config('trustedproxy.proxies')`. That is read from `TRUSTED_PROXIES` with the default `10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1/32,::1/128,fc00::/7`. `*` is still accepted for setups that need it, and the README warns against it.

**Caddy's part:** Caddy sits between the outer proxy and PHP-FPM. Task 2.3 tested how `php_fastcgi` handles client-supplied `X-Forwarded-*` headers from an untrusted address (Caddy v2.11.4 in the image, peer outside Caddy's `trusted_proxies`):

- `X-Forwarded-For`, `-Proto` and `-Host` are replaced with Caddy's own view (the peer IP, `http`, the request host).
- `X-Forwarded-Port` and `X-Forwarded-Prefix` are passed through to PHP unchanged.
- `REMOTE_ADDR` in PHP is always the direct peer, not `127.0.0.1`, so Laravel's `TRUSTED_PROXIES` check applies to the outer proxy.

The test also showed that Caddy's hard-coded `private_ranges` would break `TRUSTED_PROXIES` for a public load balancer: Caddy wouldn't trust it and would overwrite `X-Forwarded-Proto` with `http`, so Laravel would never see HTTPS. Therefore:

- `run.sh` exports `CADDY_TRUSTED_PROXIES` from `TRUSTED_PROXIES` (unset → `private_ranges`, `*` → `0.0.0.0/0 ::/0`, otherwise the list with commas replaced by spaces). The Caddyfile uses it for `servers { trusted_proxies static … }` and `php_fastcgi { trusted_proxies … }`, so Caddy and Laravel trust the same proxies.
- The Caddyfile removes `X-Forwarded-Port` and `X-Forwarded-Prefix` for requests whose `remote_ip` is not in `CADDY_TRUSTED_PROXIES` (`request_header @untrusted_proxy -X-Forwarded-Port` / `-X-Forwarded-Prefix`). `-For`, `-Proto` and `-Host` need no rule, because Caddy already replaces them.

Verified in the container: with the default, a private-range peer gets all headers honoured, HSTS and `Secure` cookies. With `TRUSTED_PROXIES=192.0.2.1`, the same peer gets `X-Forwarded-For` set to its own IP, `Proto=http`, Port and Prefix removed, and no HSTS or `Secure`. With `TRUSTED_PROXIES="10.88.0.0/16, 192.0.2.1"`, the headers are honoured again.

## Risks / Trade-offs

- **CSP breaks something:**
  - A dependency that uses `eval`.
  - A future feature that loads remote images (e.g. hotlinked thumbnails, which the legal note in the security review suggested).

  Task 1.2 checks the build for `eval`. A switch to hotlinking must extend `img-src`.
- **`X-Frame-Options: DENY`:** the app can't be embedded in a homelab dashboard iframe (e.g. Homarr, Homepage). People who want that set `CSP_EXTRA="; frame-ancestors https://dashboard.example.com"`. Caddy then also drops `X-Frame-Options`, which `run.sh` handles in the same function.
- **Private-range default for `TRUSTED_PROXIES`:** a deployment behind a public load balancer that forwards from public IPs loses correct client IPs and HTTPS detection until it sets `TRUSTED_PROXIES`. The HSTS and secure-cookie logic then also sees plain HTTP. Documented in the README upgrade note.
- **HSTS lock-in:** once a browser has seen HSTS, plain HTTP to that host is refused for a year. That only happens for hosts already served over HTTPS, which is intended.
