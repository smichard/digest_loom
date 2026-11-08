## 1. Notice

- [x] 1.1 Add a notice store (`resources/js/notice.js`) holding one message that clears itself after a few seconds, with a vitest test. Verify: `npm test` passes the new test.
- [x] 1.2 Add a notice component with `role="status"` and render it in `Posts.vue` above all views including flip. Verify: `npm run build` succeeds.

## 2. Stores report refusals

- [x] 2.1 Make the starred and shared stores pass the server's message (or the generic fallback) to the notice when a toggle is refused, keeping the revert. Extend `tests/js/starred.test.js` and `tests/js/shared.test.js`. Verify: `npm test` passes.

## 3. Verification

- [x] 3.1 Browser check on a scratch server with `LIMIT_STARRED_PER_USER=1`: star two posts in the list view and in flip view and see the limit message; force a 429 with `RATE_LIMIT_WRITE=1` for the share button. Verify: notices observed, no JS errors.
- [x] 3.2 Run `npm test`, `php artisan test`, phpstan and php-cs-fixer. Verify: all pass.
