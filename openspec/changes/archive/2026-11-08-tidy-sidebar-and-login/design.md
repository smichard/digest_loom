## Context

All three changes are in Vue pages. The sidebar in `Posts.vue` is teleported into the flip drawer in flip view, so one removal covers both. The sidebar's "Signed in as" line is the only consumer of the `user` prop that `PostViewController::userProps()` sends to the posts pages. "Sign out" in the sidebar and in the Account menu both use `signOut` from `resources/js/account.js`.

On the login page the "Stay signed in" label sits above the local form today and applies to both ways of signing in: the local form sends `remember`, the OIDC link adds `?remember=1`.

## Goals / Non-Goals

**Goals:**
- Sidebar and drawer show no account details; Settings → Account keeps name, sign-in method and "Sign out".
- "Stay signed in" directly above the sign-in button.

**Non-Goals:**
- No change to how `?autoplay` or the saved auto-advance setting behave.
- No change to the remember cookie or OIDC session lifetime.

## Decisions

- **Remove the `user` prop from the posts pages.** With the line gone, the prop has no reader. Dropping it from `PostViewController` (and the test that asserts it) avoids sending data the page never uses. Alternative: keep it for later use; rejected as speculative.
- **Checkbox inside the local form, before the submit button.** That matches the request literally and keeps keyboard order username → password → checkbox → button. When local and OIDC are both configured, the checkbox stays in the local form, above the "or" divider, and still applies to the OIDC button below via the shared `form.remember` value.
- **OIDC-only: checkbox directly above the OIDC button.** There is no password field then, so "just above the button" is the nearest equivalent.

## Risks / Trade-offs

- [With both methods configured, the checkbox now looks like part of the local form, so OIDC users may not notice it applies to them] → Keep the existing behaviour (it applies to both). If this proves confusing, a follow-up could show it once more above the OIDC button.
- [Users who are used to signing out from the sidebar have to go through Settings] → Requested; "Settings" stays in the sidebar and the drawer.
