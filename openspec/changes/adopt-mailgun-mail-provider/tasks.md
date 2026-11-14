# Tasks

## 1. Native Mailgun mailer

- [ ] 1.1 Run `composer require symfony/mailgun-mailer symfony/http-client`; verify both appear in `composer.json` and `composer.lock` and `composer install` is clean
- [ ] 1.2 Add the `mailgun` mailer to `config/mail.php` and a new `config/services.php` (`MAILGUN_DOMAIN`, `MAILGUN_SECRET`, `MAILGUN_ENDPOINT`), and list the variables in `.env.example`; verify a feature test sets `MAIL_MAILER=mailgun` with the EU endpoint and resolves the Mailgun transport for it
- [ ] 1.3 Verify mail still counts as configured and queues as before with the Mailgun mailer, and that a missing key fails the delivery and logs without body or token (test in the existing mail test file)

## 2. Operator documentation

- [ ] 2.1 Document Mailgun in the README Email section: SMTP and native routes, the `MAILGUN_*` variables, EU endpoint and the plan needed for a 500-recipient edition; verify the example env block runs with `MAIL_MAILER=log` swapped for `mailgun` in a local check
- [ ] 2.2 Document the sending subdomain in the README Newsletter section: SPF, DKIM, return-path CNAME, DMARC, tracking off, and the null MX or catch-all for replies to sender addresses; mention Brevo as the low-cost SMTP option for small self-hosted installs; verify by reading it against `openspec/specs/transactional-email/spec.md`
- [ ] 2.3 Correct `mail_provider_research.md`: the native driver needs the package and a services entry, and prices come from official pages; verify no "no code changes" claim is left for the native driver

## 3. Suppression reason and bounced status

- [ ] 3.1 Add a migration with a `reason` column on `newsletter_suppressions` (default `unsubscribed`) and the `bounced` recipient status; verify `php artisan migrate` and a rollback run on SQLite and the other supported databases
- [ ] 3.2 Make re-adding a suppressed address restore the stored reason, exclude `bounced` rows from the recipient limit, and skip them when sending; verify with tests for remove and re-add, the limit at 499 and an edition sent with one bounced recipient
- [ ] 3.3 Show `Bounced` in the recipient list in Newsletter settings with the "can't be invited again" message, and verify with a feature test and a look in the browser

## 4. Mailgun webhook

- [ ] 4.1 Add the signature check (HMAC-SHA256 over timestamp and token, 5 minute window, constant-time compare) modelled on `app/Billing/WebhookSignature.php`; verify unit tests for valid, wrong key, stale timestamp and malformed input
- [ ] 4.2 Add the `mailgun_events` table, the invokable controller and the route outside session and CSRF middleware, answering 404 without `MAILGUN_WEBHOOK_SIGNING_KEY`, 401 on a bad signature and 200 on a repeat; verify with feature tests including the retry and the 500-on-failure case
- [ ] 4.3 Apply permanent `failed` events (every user's recipient rows to `Bounced`, one suppression each) and `complained` events (every user's rows to `Unsubscribed`, suppressed), ignore temporary failures, unknown addresses and other event types without logging the address; verify with tests for each scenario in `specs/mail-delivery-feedback/spec.md`
- [ ] 4.4 Document the webhook in the README (signing key variable, URL, the two events to enable) and add `MAILGUN_WEBHOOK_SIGNING_KEY` to `.env.example`; verify the URL and variable names match the route and config

## 5. Integration

- [ ] 5.1 Run the full PHP test suite, the JS tests and `openspec validate adopt-mailgun-mail-provider --strict`; verify all pass
- [ ] 5.2 In a Mailgun sandbox or test domain, send a newsletter edition to a test address and post a signed test event to the webhook; verify the sender is `<public_id>@<subdomain>`, headers `List-Unsubscribe` and one-click are intact, no tracking is added and the event changes the recipient

## Workflow follow-up

- Operator, outside the code: create the Mailgun account, verify `news.digestloom.app`, and re-check prices on mailgun.com before choosing a plan.
- Archive the change after the project's review requirements are satisfied.
