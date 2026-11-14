# Proposal

## Why

The app sends all mail through Laravel's `MAIL_*` settings and the README names Mailgun, Postmark and SES as acceptable providers, but none is the documented default and none has a native setup. Hosted Digest Loom needs one provider that accepts a different sender per newsletter (`<public_id>@news.digestloom.app`) once a single sending domain is verified, keeps List-Unsubscribe headers, can run without tracking, and has an EU region. Mailgun fits all of that and has webhooks for bounces and complaints, which the app currently leaves entirely to the provider.

## What Changes

- Mailgun becomes the documented default provider. The README Email and Newsletter sections get a Mailgun setup: verifying the sending subdomain (SPF, DKIM, return-path CNAME, DMARC), the EU region, switching open/click tracking off, and what happens to replies sent to a newsletter's sender address (null MX or catch-all).
- The native `mailgun` mailer is added next to the existing SMTP route: `symfony/mailgun-mailer` and `symfony/http-client` as dependencies, a `mailgun` entry in `config/mail.php`, and a new `config/services.php` with domain, secret and endpoint (`api.eu.mailgun.net` for the EU region). SMTP keeps working unchanged.
- Mailgun's signed webhook is received and its permanent-failure and complaint events add the address to the suppression of the affected users' newsletters, so a bounced or complaining address is not sent editions again.
- The README mentions Brevo as the low-cost SMTP alternative for small self-hosted installs.
- `mail_provider_research.md` is corrected: the native driver is not zero-code, and prices come from the providers' official pages.
- **Not changed:** the sender scheme stays `<public_id>@NEWSLETTER_FROM_DOMAIN` with random IDs; handles do not come back. No tracking is added. Brevo and SendGrid get no code support.

## Capabilities

### New Capabilities
- `mail-delivery-feedback`: provider bounce and complaint events received by a signed webhook, and their effect on newsletter suppression.

### Modified Capabilities
- `transactional-email`: Mailgun is a supported mailer through its native driver, including the EU endpoint, and a provider configured for the app sends no tracking.
- `newsletter-recipients`: an address that bounced permanently or complained stays suppressed like an unsubscribed one.

## Impact

- `composer.json` and `composer.lock`: two dependencies.
- `config/mail.php`, new `config/services.php`, `.env.example`.
- New webhook route and controller next to `BillingWebhookController`, a signature check modelled on `app/Billing/WebhookSignature.php`, and a table recording processed events so retries are harmless.
- `NewsletterRecipients`, `NewsletterSuppression` and the recipient list in Newsletter settings (a bounced address needs a visible state).
- `README.md`, `mail_provider_research.md`, tests for mailer config, the webhook and suppression.
- Operations: a Mailgun account, a verified `news.digestloom.app`, and a webhook signing key. Prices ($15/month for 10k on Basic) must be re-checked on mailgun.com before signing up.
