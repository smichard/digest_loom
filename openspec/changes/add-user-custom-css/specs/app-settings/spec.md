# Spec Delta

## ADDED Requirements

### Requirement: General settings offer custom CSS
The General menu SHALL offer a "Custom CSS" section with a switch to turn custom CSS on or off, off by default, and a text area for the CSS that is shown while the switch is on. The section SHALL show the saved CSS and switch state, and say that the CSS applies to the user's own signed-in pages but not to the settings page. It SHALL be offered on every plan.

#### Scenario: Nothing saved
- **WHEN** a reader who never saved custom CSS opens the General menu
- **THEN** the "Custom CSS" switch is off and no text area is shown

#### Scenario: Switch on
- **WHEN** a reader turns the "Custom CSS" switch on
- **THEN** an empty text area for CSS appears with the note that it doesn't apply to the settings page

#### Scenario: Starter plan
- **WHEN** billing is active and a Starter user opens the General menu
- **THEN** the "Custom CSS" section is offered like on Pro and Publisher

### Requirement: Custom CSS is saved per user and validated
Saving the General menu SHALL store the custom CSS and its switch state for the signed-in user only. CSS longer than 50,000 characters SHALL be rejected with a validation error, keeping the previous values. Turning the switch off SHALL keep the saved CSS, so turning it on again restores it.

#### Scenario: Save CSS
- **WHEN** a reader turns custom CSS on, enters `.rss-post h3 { font-size: 1.25rem; }` and saves
- **THEN** the General menu shows that CSS after a reload, and another account's General menu shows none

#### Scenario: Too long
- **WHEN** a save request sends 50,001 characters of CSS
- **THEN** the request is rejected with a validation error and the stored CSS is unchanged

#### Scenario: Off keeps the CSS
- **WHEN** a reader with saved CSS turns the switch off, saves, then turns it on again
- **THEN** the text area shows the previously saved CSS
