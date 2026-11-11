# Spec Delta

## MODIFIED Requirements

### Requirement: A Content Security Policy restricts what pages load
Every response SHALL carry a `Content-Security-Policy` that allows scripts, styles, fonts, connections and images only from the site itself (images also as `data:` and, with object storage, from the origin of `PUBLIC_STORAGE_URL`). It SHALL allow inline style attributes but no inline scripts, block plugins, restrict `base-uri` and `form-action` to the site, and forbid framing. `CSP_EXTRA` SHALL be able to replace or add directives. The UI SHALL work under this policy without console errors. The billing checkout page SHALL be the only exception.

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

## ADDED Requirements

### Requirement: The checkout page allows Paddle's checkout
The billing checkout page's policy SHALL be the policy above, including `CSP_EXTRA`, plus the script, frame and connection sources that Paddle's checkout needs, and nothing else. No other page SHALL allow Paddle's sources.

#### Scenario: Checkout page only
- **WHEN** billing is active and the settings page and the checkout page are requested
- **THEN** only the checkout page's policy allows Paddle's sources, and the settings page's policy is unchanged
