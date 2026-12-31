# Spec Delta

## ADDED Requirements

### Requirement: A user's custom CSS loads after the app's styles
When a signed-in user has custom CSS switched on and not empty, every page they view while signed in, except the settings page, SHALL load it as a stylesheet from the app's own origin, after the app's stylesheet and the operator's custom stylesheet, so its rules win at equal specificity. With custom CSS off or empty, no such stylesheet SHALL be linked.

#### Scenario: Rule takes effect
- **WHEN** a signed-in user saves `body { font-size: 18px; }` with custom CSS on and opens the posts page
- **THEN** the page text renders at 18px

#### Scenario: Wins over the operator's stylesheet
- **WHEN** the operator's custom stylesheet sets a token and the user's CSS sets the same token to another value
- **THEN** the user's pages use the user's value

#### Scenario: Switched off
- **WHEN** a user with saved CSS turns custom CSS off and opens the posts page
- **THEN** the page links no custom user stylesheet

#### Scenario: Settings page is exempt
- **WHEN** a user's CSS hides every element and they open the settings page
- **THEN** the settings page renders normally and the CSS can be switched off there

### Requirement: Custom CSS is only ever served to its owner
A user's custom CSS SHALL be served only to that user's signed-in session, as `text/css`, and SHALL NOT be cacheable by shared caches. Pages that run without a session, such as a public favorites page, newsletter archive or public newsletter page, and every other account's pages SHALL NOT link or receive it. Newsletter and digest mails SHALL NOT include it.

#### Scenario: Public favorites page
- **WHEN** a visitor without a session opens the public favorites page of a user who has custom CSS on
- **THEN** the page links no custom user stylesheet and renders with the default styles

#### Scenario: Another account
- **WHEN** a second signed-in user requests the custom stylesheet address
- **THEN** they receive their own CSS or none, never the first user's

#### Scenario: Not signed in
- **WHEN** the custom stylesheet address is requested without a session
- **THEN** the request is answered with 401 and no CSS

#### Scenario: Response headers
- **WHEN** a signed-in user's browser loads their custom stylesheet
- **THEN** the response has `Content-Type: text/css`, `X-Content-Type-Options: nosniff` and a `Cache-Control` that includes `private`

### Requirement: Custom CSS stays within the Content-Security-Policy
Custom CSS SHALL work under the default Content-Security-Policy without changing it, and SHALL NOT be able to load stylesheets, images or fonts from other origins. A change to the saved CSS SHALL take effect on the next page load, without clearing the browser cache.

#### Scenario: No CSP violation
- **WHEN** a user with custom CSS on opens the posts page with the default policy
- **THEN** the browser console shows no Content-Security-Policy violation for the custom stylesheet

#### Scenario: External resource blocked
- **WHEN** a user's CSS contains `@import url(https://example.org/x.css)` and `background: url(https://example.org/p.png)`
- **THEN** the browser requests neither URL and the other rules still apply

#### Scenario: Edit shows on next load
- **WHEN** a user changes their CSS, saves, and opens the posts page
- **THEN** the page uses the new CSS, not a cached copy of the old one
