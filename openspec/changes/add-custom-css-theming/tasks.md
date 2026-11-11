# Tasks

## 1. Custom stylesheet and tokens

- [ ] 1.1 Create `resources/css/custom.css` with a header comment and a `@theme` block (`--font-sans`, `--color-gray-50/100/900`, `--color-blue-600`) using the epic's values; verify: file exists and `npm run build` succeeds
- [ ] 1.2 Add `@import './custom.css';` as the last line of `resources/css/app.css`; verify: in `public/build/assets/*.css` the new token values are present and custom rules sit after the Tailwind utilities and `app.css` rules (adjust placement per design.md decision 1 if not)
- [ ] 1.3 Add a temporary distinct token value (for example `--color-blue-600`) and check in dev and the built CSS that all `blue-600` uses change; then restore the reference value

## 2. Self-hosted font

- [ ] 2.1 Add the Inter variable latin `.woff2` and its OFL license to `resources/fonts/`; verify: files committed, size noted
- [ ] 2.2 Add `@font-face` with `font-display: swap` in `custom.css` referencing the file; verify: production build emits the hashed font under `public/build/assets/`
- [ ] 2.3 Verify in a browser (dev and a production build) on the feed and flip views: the font loads from the app origin with 200, no third-party requests, no CSP violations in the console, and the fallback stack applies when the font request is blocked

## 3. Component overrides

- [ ] 3.1 Add the `.rss-post h3 { letter-spacing: -0.01em; }` rule with a comment below the `@theme` block, no `!important`; verify: computed `letter-spacing` on a post title is `-0.01em` at 375px and 1280px widths and the card layout is unchanged

## 4. Regression check

- [ ] 4.1 Smoke-test feed list, flip view, settings and sign-in in light, dark and system themes (the gray 900 shift affects the default dark page); verify: no broken layouts, readable contrast, no console errors
- [ ] 4.2 Run `npm run build` and `npm test`; verify: both pass

## 5. Documentation

- [ ] 5.1 Add a "Customizing the styling" section to `README.md` covering load order, changing tokens, adding or replacing a local font, overriding fixed classes, and never editing Tailwind/vendor files, with a short example each; verify: all five topics present and the shown snippets match `custom.css`
