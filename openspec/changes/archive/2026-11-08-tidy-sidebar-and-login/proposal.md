## Why

The posts sidebar repeats account details that already live in Settings → Account, and the login page puts "Stay signed in" above the fields, away from the button it belongs to. The General menu's auto-advance description also mentions the `?autoplay` URL parameter, which is a detail for the README rather than the settings page.

## What Changes

- Settings → General: the auto-advance description drops the sentence "A `?autoplay` URL parameter still overrides it." The parameter keeps working as before.
- Posts sidebar (and therefore the flip view drawer, which shows the same content): remove "Signed in as …" and the "Sign out" button. Both stay in Settings → Account.
- Login page: move the "Stay signed in" checkbox below the password field, directly above the "Sign in" button.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `authentication`: "Sign out" is offered only in the Account menu, no longer in the sidebar; the sidebar no longer shows who is signed in; "Stay signed in" sits between the password field and the sign-in button.

## Impact

- `resources/js/Pages/Posts.vue`, `resources/js/Pages/Login.vue`, `resources/js/Pages/Settings.vue`.
- `PostViewController` no longer needs to send the `user` prop to the posts pages; `tests/Feature/Auth/AccountTest.php` checks that prop and changes with it.
- README, if it mentions signing out from the sidebar.
