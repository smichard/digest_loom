# Tasks

## 1. Caddy headers and CSP

- [x] 1.1 Add the `header` block to `docker/Caddyfile` (design decision 1), and add the `CSP_HEADER` builder for `CSP_EXTRA` to `docker/run.sh`. It replaces existing directives and drops `X-Frame-Options` when `frame-ancestors` is overridden.

  Verify: in a built container, `curl -sI http://localhost:8080/` and `curl -sI http://localhost:8080/storage/<some thumb>` both show every header from the `web-security` spec and no `Server` version. With `CSP_EXTRA="; img-src 'self' data: https://cdn.example.com"`, `img-src` appears once with the extra source.
- [x] 1.2 Check that the build complies with `script-src 'self'`.

  Verify: a test or CI step runs `npm run build` and fails if `public/build/**/*.js` contains `eval(` or `new Function(`.

## 2. Laravel

- [x] 2.1 Add the `SecureRequestDefaults` middleware (HSTS and automatic secure cookies, decisions 2 and 3) and register it in `bootstrap/app.php` so it runs before `StartSession`.

  Verify: feature tests cover:
  - A request with `X-Forwarded-Proto: https` from `127.0.0.1` gets HSTS and a `Secure` session cookie.
  - A plain request gets neither.
  - `HSTS_MAX_AGE=0` sends no HSTS.
  - `SESSION_SECURE_COOKIE=false` over HTTPS gives no `Secure` flag.
- [x] 2.2 `TrustProxies` reads `TRUSTED_PROXIES` with the private-range default (decision 4).

  Verify: feature tests cover a request from `REMOTE_ADDR=8.8.8.8` with `X-Forwarded-For: 1.2.3.4` (`$request->ip()` is `8.8.8.8`, and `isSecure()` is false despite `X-Forwarded-Proto: https`) and a request from `172.18.0.2` (both honoured). `TRUSTED_PROXIES=*` restores the old behaviour.
- [x] 2.3 Check Caddy's handling of forwarded headers from outside the private ranges (design decision 4, "Caddy's part"). Run the container on a host reachable from a public address, or simulate it by changing Caddy's `trusted_proxies` to an empty list. Send `X-Forwarded-For` with curl and log what PHP sees in `REMOTE_ADDR` and `HTTP_X_FORWARDED_FOR`. If the header passes through, add the `request_header -X-Forwarded-*` rule for non-private `remote_ip`.

  Verify: write the result into design decision 4, and add a regression note to the README's Docker section.

## 3. Browser check

- [ ] 3.1 With the production build in the container, open with the console open:
  - Card, list, compact, grid and flip views, with and without a dark background.
  - The starred, share and settings views (every menu).
  - Login, local and OIDC (`add-authentication`), and "Share on LinkedIn".

  Verify: no CSP violations in the console, and everything works. If anything needs a source, add it to the base policy with a comment in the Caddyfile and a scenario here.

## 4. Documentation

- [x] 4.1 README:
  - A "Security Headers" section listing the headers, the CSP, `CSP_EXTRA` (with the dashboard iframe example), `HSTS_MAX_AGE`, `SESSION_SECURE_COOKIE` and `TRUSTED_PROXIES`.
  - An upgrade note for deployments behind public load balancers.
  - Add the variables to the App Configuration and Docker blocks.
- [x] 4.2 Run `./vendor/bin/phpunit`, `npm test`, `./vendor/bin/phpstan analyse` and `./vendor/bin/php-cs-fixer fix --dry-run`. All pass.
