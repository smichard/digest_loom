## 1. Renderer

- [ ] 1.1 Add `league/commonmark`; create `App\Markdown` with the safe config (HTML escaped, unsafe links blocked, images shown as text, soft break as `<br>`, link `rel`) and `mail` / `web` contexts → verify: unit tests for each scenario in `markdown-text` (raw HTML, `javascript:` link, image, line breaks, old plain text)
- [ ] 1.2 Add inline-style post-processing for the `mail` context → verify: test that `p`, `ul`, `li`, `h2`, `blockquote`, `a` carry inline styles and no `class` or remote resource

## 2. Mail, preview and public pages

- [ ] 2.1 Render primary text, secondary text, tagline and footer through `App\Markdown` in `NewsletterRenderer` and the mail Blade templates (`title`, `body`, `closing`, `footer`) → verify: renderer test with a Markdown edition; empty fields still leave the block out
- [ ] 2.2 Keep the plain-text part (`newsletter-text.blade.php`) as the typed source → verify: test for the plain-text scenario
- [ ] 2.3 Render the description on the public archive page (`newsletter/archive.blade.php`) with the `web` context → verify: feature test for bold, link and `<script>` input
- [ ] 2.4 Check a sent edition keeps its stored HTML and the archive edition page is unchanged → verify: existing archive tests pass

## 3. Editing

- [ ] 3.1 Add `POST newsletter/markdown-preview` (auth, throttle, 5000-character cap, field-to-context mapping) → verify: feature tests for guest, too long, rendered output
- [ ] 3.2 Build `MarkdownField.vue` (textarea, `Write` / `Preview` tabs, hint, empty-preview text, keyboard and ARIA) → verify: component test or browser check by keyboard
- [ ] 3.3 Use it for primary and secondary text in `Pages/Newsletter.vue`, the description in `Parts/NewsletterSettings.vue`, and tagline and footer in `Parts/NewsletterDesign.vue`; update the secondary text label that says "plain text" → verify: autosave, counter and `Enhance with AI` still work; limits count the source
- [ ] 3.4 Update the `NewsletterTextEnhancer` instructions to keep Markdown → verify: test that the prompt contains the instruction

## 4. Wrap-up

- [ ] 4.1 Confirm the Share menu, subject and setup inputs are unchanged → verify: existing Share tests pass
- [ ] 4.2 Update any user-facing help text or README that calls these fields plain text → verify: grep for "plain text" in resources and docs
- [ ] 4.3 Run the full test suite and lint, and check one preview in a real mail client → verify: all green
