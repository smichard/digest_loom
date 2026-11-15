# Tasks

## 1. Weekdays schedule

- [x] 1.1 Add the weekdays cases to `tests/Unit/Digest/DigestScheduleTest.php` first: a Wednesday after and before the hour, a Monday before the hour giving Friday, a Saturday and a Sunday giving Friday, the spring-forward and fall-back nights, and `previous` from a Monday giving Friday and from a Tuesday giving Monday. Verify: the new tests fail against the current `DigestSchedule`.
- [x] 1.2 Teach `app/Digest/DigestSchedule.php` the `weekdays` frequency: `latestDue` walks back over Saturday and Sunday to the latest working day at the hour, and `previous` steps from Monday to Friday and otherwise one day back. Verify: `php artisan test --filter=DigestScheduleTest` passes.
- [x] 1.3 Add a `SendDigestsCommandTest` case: a weekdays digest is queued on Friday and Monday, not on Saturday or Sunday, and one saved on a Saturday starts on the next Monday. Verify: `php artisan test --filter=SendDigestsCommandTest` passes.

## 2. Weekdays in the menu and the MCP tools

- [x] 2.1 Add `weekdays` between `daily` and `weekly` in `AppSettings::DIGEST_FREQUENCIES`, and the "Weekdays" option between Daily and Weekly in `resources/js/Pages/Settings.vue`; the weekday select stays for weekly only. Update the `Digest` and `DigestMail` docblocks. Verify: in the browser, a row offers Daily, Weekdays, Weekly, and choosing Weekdays hides the weekday select.
- [x] 2.2 Update `CreateDigest`'s schema and description and `ListDigests`' description to name `weekdays`. Verify: `php artisan test --filter=DigestToolsTest` passes, including a new case that creates a weekdays digest and reads it back.
- [x] 2.3 Add a `DigestSettingsTest` case that saves a weekdays row and reads it back with `weekday` stored as 1. Verify: `php artisan test --filter=DigestSettingsTest` passes.

## 3. Verify

- [x] 3.1 Run `php artisan test` and `npm test`. Verify: all tests pass.
- [x] 3.2 In the running app, set a digest row to Weekdays, save and reload. Verify: the row still shows Weekdays, and the digest's next due time is a working day at the chosen hour.
