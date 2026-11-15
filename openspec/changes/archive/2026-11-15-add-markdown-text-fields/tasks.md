# Tasks

## 1. The Markdown converter

- [x] 1.1 Add `league/commonmark` to `composer.json` and write `app/Markdown.php`: one converter with raw HTML escaped, unsafe links refused, images rendered as their alt text, soft breaks as `<br>` and links with `rel="noopener noreferrer"`. Verify: unit tests cover bold, italic, a link, a list, a quote, a heading, a raw `<script>`, a `javascript:` link, an image and a single newline.
- [x] 1.2 Add the two contexts: `Markdown::mail()` with inline styles on every rendered tag, `Markdown::web()` with the app's classes, and `Markdown::plain()` for a meta description. Verify: unit tests show the same content in both contexts, the mail's tags carry `style` and the web's carry `class`, and `plain()` returns the text without syntax.

## 2. Render the fields

- [x] 2.1 Render the primary and secondary text through `Markdown::mail()` in `NewsletterRenderer` and the mail views. Verify: the renderer test shows a bold word, a link and a list in the HTML part.
- [x] 2.2 Render the tagline and the footer the same way. Verify: the renderer test shows Markdown in both blocks.
- [x] 2.3 Keep the source text in the plain-text part. Verify: the text part of the same edition still shows the Markdown syntax.
- [x] 2.4 Render the public page's description in the web context and cut its meta description from the plain text. Verify: the archive test shows the rendered description and a meta description without syntax, and a sent edition's stored HTML is unchanged.

## 3. The fields and the preview

- [x] 3.1 Add `POST /newsletter/markdown-preview` with the field-to-context mapping, the 5000-character cap and the write throttle. Verify: feature tests cover a guest, a too long text and the rendered output of a mail field and the description.
- [x] 3.2 Add `resources/js/Parts/MarkdownField.vue`: the textarea with `Write` and `Preview` tabs, the hint, the empty-preview text and the keyboard and ARIA behaviour. Verify: JS tests cover the tabs, the empty preview and the arrow keys.
- [x] 3.3 Use it for the primary text, the secondary text, the description, the tagline and the footer, and update the `plain text` labels. Verify: autosave, the character counters and `Enhance with AI` still work, and the fields are reachable by keyboard.
- [x] 3.4 Change `NewsletterTextEnhancer`'s instructions to keep the Markdown the text already uses. Verify: the prompt test asserts the instruction.

## 4. Wrap-up

- [x] 4.1 Confirm the share menu, the subject and the setup inputs stay plain text. Verify: no Markdown field is used there and their tests are unchanged.
- [x] 4.2 Update the help text and the README. Verify: the README describes the Markdown subset and the Write/Preview tabs.
- [x] 4.3 Run `php artisan test`, `npm test`, PHPStan and PHP CS Fixer, and send one preview to a real mail client. Verify: all pass, and the mail shows the formatting.
