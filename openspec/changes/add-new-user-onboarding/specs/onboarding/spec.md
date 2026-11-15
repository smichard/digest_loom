# Spec Delta

## Purpose

Guides a person through a short, skippable setup when they first sign in: choosing interests, following recommended feeds and seeing the plans, so the app is useful from the first visit.

## ADDED Requirements

### Requirement: Onboarding opens at the first visit
A user who has not completed onboarding SHALL see the onboarding overlay above the app when they open any signed-in page, as long as the feed catalogue has feeds. Accounts that existed before this feature SHALL NOT see it.

#### Scenario: New account
- **WHEN** a person signs in for the first time and their account is created
- **THEN** the overlay opens above the home page on its first step

#### Scenario: Existing account
- **WHEN** the application is updated and a user who signed up earlier opens the app
- **THEN** no overlay is shown

#### Scenario: No catalogue
- **WHEN** the catalogue has no feeds
- **THEN** no overlay is shown for anyone

### Requirement: Onboarding is shown once
The overlay SHALL be shown until it is finished or skipped, and never again. Reloading the page or signing in on another device before that SHALL show it again from the first step.

#### Scenario: Finished
- **WHEN** a user finishes the last step
- **THEN** the overlay closes and does not open at a later visit

#### Scenario: Reload midway
- **WHEN** a user reloads the page on the second step without finishing
- **THEN** the overlay opens again on the first step

### Requirement: Every step can be skipped
Each step SHALL show a "Skip for now" link that moves to the next step without saving that step's choices. On the last step it SHALL close the overlay. The overlay as a whole SHALL be skippable at any time with a "Skip setup" control and with the Escape key, which counts as finishing onboarding.

#### Scenario: Skip a step
- **WHEN** a user chooses "Skip for now" on the interests step
- **THEN** the recommendations step opens without a topic filter

#### Scenario: Skip everything
- **WHEN** a user chooses "Skip setup" on the first step
- **THEN** the overlay closes, the app is usable, and the overlay does not open again

### Requirement: Interests step
The first step SHALL list the catalogue's topics as toggle choices, any number of which the user MAY select. Continuing with none selected SHALL be the same as skipping.

#### Scenario: Pick topics
- **WHEN** a user selects "Technology" and "Science" and continues
- **THEN** the second step opens with recommendations for those two topics

### Requirement: Recommendations step
The second step SHALL show the catalogue's feeds for the selected topics, each with its name and a one-line description, and let the user choose which to follow. With no topic selected it SHALL show a mix of every topic. Feeds the user already follows SHALL be marked and not selectable.

#### Scenario: Matching feeds
- **WHEN** the user selected "Science"
- **THEN** only science feeds are listed, grouped under their topic

#### Scenario: Already followed
- **WHEN** the user already follows a listed feed
- **THEN** it shows as followed and cannot be chosen again

### Requirement: Following respects the plan's feed limit
The recommendations step SHALL show how many feeds the user can still follow on their plan and SHALL NOT allow more choices than that. Chosen feeds SHALL be followed, in the order shown, when the user continues. Following SHALL count toward the plan limit like any feed.

#### Scenario: Limit reached
- **WHEN** a Starter user with a limit of three feeds has chosen three
- **THEN** the other feeds cannot be chosen and a note says the limit is reached

#### Scenario: Unlimited
- **WHEN** the plan has no feed limit
- **THEN** no counter limit is shown and every feed can be chosen

#### Scenario: Chosen feeds appear
- **WHEN** a user chooses two feeds and continues
- **THEN** both are in their feed list, ordinary feeds they can rename, tag, hide or delete, and their first posts are fetched in the background

### Requirement: Plans step
When billing is active the third step SHALL present the plans with the same content and visual style as the website's pricing section: eyebrow, name, tagline, price with the monthly and yearly choice, a call to action, and what is included. The user's current plan SHALL be marked. When billing is not active this step SHALL NOT exist.

#### Scenario: Billing active
- **WHEN** billing is active and a user reaches the third step
- **THEN** the Starter, Pro and Publisher cards are shown with their prices and the recommended plan is highlighted

#### Scenario: Choose a paid plan
- **WHEN** a user with a verified email chooses a paid plan's call to action
- **THEN** they go to that plan's checkout and onboarding counts as finished

#### Scenario: Self-hosted
- **WHEN** billing is not active
- **THEN** the overlay has two steps and the second one ends it

### Requirement: Desktop and phone layout
The overlay SHALL work with keyboard and touch at every screen size: a centred dialog at desktop width and a full-height sheet at phone width, with a visible step indicator, content that scrolls inside the overlay, and controls reachable without scrolling the page behind it. It SHALL be an accessible modal dialog: focus moves into it on opening, stays within it, returns to the page on closing, and the page behind is inert.

#### Scenario: Phone
- **WHEN** the overlay opens on a 375 px wide screen
- **THEN** it fills the screen, the topic choices and feeds are tappable at a comfortable size, and the continue and skip controls stay in view

#### Scenario: Keyboard
- **WHEN** a user tabs through the overlay
- **THEN** focus cycles through its controls only, and Escape skips the setup

### Requirement: A failure never traps the user
If following the chosen feeds or recording the completion fails, the overlay SHALL show the error and let the user retry or skip. Skipping SHALL always close the overlay for the current visit.

#### Scenario: Server error
- **WHEN** saving the chosen feeds fails
- **THEN** the step shows an error, keeps the choices, and "Skip for now" still works
