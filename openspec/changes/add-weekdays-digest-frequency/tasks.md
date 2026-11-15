# Tasks

## 1. Schedule

- [ ] 1.1 Add failing cases to `tests/Unit/Digest/DigestScheduleTest.php`: weekdays `latestDue` on Wednesday after the hour, Wednesday before the hour, Monday before the hour (gives Friday), Saturday and Sunday (give Friday), across a DST change; `previous` for Monday gives Friday. Verify: the new cases fail.
- [ ] 1.2 Teach `DigestSchedule::latestDue` and `previous` the frequency `weekdays`. Verify: `php artisan test tests/Unit/Digest/DigestScheduleTest.php` passes.
- [ ] 1.3 Add a case to `tests/Feature/Digest/SendDigestsCommandTest.php`: a weekdays digest is sent on Friday and Monday at its hour and not on Saturday or Sunday, and Monday's digest covers posts since Friday. Verify: the test passes.

## 2. Settings and MCP

- [ ] 2.1 Add `weekdays` between `daily` and `weekly` in `AppSettings::DIGEST_FREQUENCIES`, and add a `<option value="weekdays">Weekdays</option>` between Daily and Weekly in `resources/js/Pages/Settings.vue`. Verify: the dropdown shows Daily, Weekdays, Weekly and no weekday select for Weekdays.
- [ ] 2.2 Update the `frequency` description in `CreateDigest.php` and the docblocks in `Digest.php` and `DigestMail.php` to name weekdays. Verify: `grep -rn "daily or weekly" app` finds nothing.
- [ ] 2.3 Add a test to `tests/Feature/Digest/DigestSettingsTest.php` that saving a weekdays digest stores `frequency = weekdays` and weekday 1, and one to `tests/Feature/Mcp/DigestToolsTest.php` that `create_digest` with `weekdays` and no weekday succeeds and `list_digests` returns it with a null weekday. Verify: both pass.

## 3. Verification

- [ ] 3.1 Run `php artisan test` and the JS tests (`npm test`). Verify: all pass.
- [ ] 3.2 In the running app, set a row to Weekdays, save, reload. Verify: the row still shows Weekdays.
