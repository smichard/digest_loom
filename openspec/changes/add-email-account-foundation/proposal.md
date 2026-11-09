# Proposal

## Why

A public hosted service needs people to sign up without an operator creating accounts. They also need a verified address the service can reach, and a way to take their data and leave. Today the only ways in are one local account from the environment and an OIDC provider the operator runs, and nothing records whether an address is verified. The planned SaaS features (email digest, billing, account notices) all depend on reachable users, so this foundation comes first.

## What Changes

- **Email sign-in with magic links:** a visitor enters an email address and receives a single-use sign-in link. Using the link creates the account on first use and signs the person in, with no password. Who may create an account is controlled the same way as for OIDC: closed by default, opened with an allowlist of addresses or domains, or opened to everyone.
- **Verified contact email per user:** each account records whether its email is verified and when.
  - Email-link users are verified by signing in.
  - OIDC users are verified when the provider marks the email as verified.
  - The local account can add an address and confirm it with a link.
  - Changing the address takes effect only after the new one is confirmed, and the old address is told about the change.
- **Transactional email:** sign-in links, confirmations and account notices go out through the configured Laravel mailer, from the queue, as plain text plus simple HTML. Without a configured mailer, the features that need email stay off.
- **Data export:** the Account menu offers "Download my data", a JSON file with the user's profile, feeds, starred posts, share list and settings. Secrets such as the AI API key are left out.
- **Account deletion:** the Account menu offers "Delete account". After the user confirms by typing their account name, all their data and stored thumbnail copies are removed and the session ends. If the account has a verified email, the user is notified there. For the environment's local account, this deletes the data, and the next sign-in starts empty.
- **Opt-in for SaaS:** without the new configuration, a self-hosted installation behaves exactly as today. This covers the login page, the Account menu (apart from export and deletion, which every installation gets), and which routes are public.

### Roadmap (separate later changes, not part of this one)

1. **OPML import/export** of the feed list. It needs no new infrastructure and can go next.
2. **Email digest** (daily or weekly), built on transactional email and the verified contact email.
3. **Billing through a merchant of record** (Paddle or Lemon Squeezy), which handles EU VAT and invoices. Plans would map onto the existing per-user quotas.
4. **Basic admin controls:** a user list, suspension, and per-user quota overrides.
5. **Backups** of the SQLite database and storage volume, with tested restores.
6. **Monitoring:** health detail, error reporting, queue and mail failure alerts.

## Capabilities

### New Capabilities
- `email-sign-in`: passwordless sign-in and sign-up by single-use email link, its allowlist, link expiry and throttling.
- `account-email`: the verified contact address of each account: how it becomes verified, how it is changed, and notices to the old address.
- `transactional-email`: how the application sends account email: configuration, queueing, sender, content rules, and behaviour when no mailer is configured.
- `data-export`: the downloadable copy of a user's own data and its format.
- `account-deletion`: removing an account and everything that belongs to it.

### Modified Capabilities
- `authentication`:
  - The routes reachable without a session gain the email-link pages.
  - Email sign-in counts as a login method for the fail-closed rule.
  - The login page offers the email form when it is enabled.
  - The Account menu shows the "Email link" sign-in method, the contact email, "Download my data" and "Delete account".

## Impact

- **Code:**
  - New controllers and routes: request a link, confirm a link, confirm an email change, export, delete.
  - A table of hashed single-use tokens.
  - `email_verified_at` on `users`.
  - The OIDC callback stores verification.
  - Mailables and their templates.
  - `Login.vue` and the Account section of `Settings.vue`.
- **Configuration:** new `AUTH_EMAIL_*` variables and the standard `MAIL_*` variables, documented in README and `.env.example`. Nothing changes for installations that don't set them.
- **Dependencies:** none new. Laravel mail and the existing database queue are enough.
- **Security:**
  - New public endpoints that send mail need throttling.
  - Responses must not reveal which addresses have accounts.
  - Link confirmation must survive mail scanners that open links automatically.
  - Deletion must be irreversible and complete.
