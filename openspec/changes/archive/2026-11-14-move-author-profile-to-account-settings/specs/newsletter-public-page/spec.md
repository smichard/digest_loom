# Spec Delta

## MODIFIED Requirements

### Requirement: The owner gives their name
The Account menu SHALL have an optional text field "Your name" for accounts that have newsletters, directly below the email, of at most 60 characters. A longer name SHALL be refused with a message naming the limit. An empty field SHALL clear the name. The Newsletter settings menu SHALL NOT have this field.

#### Scenario: Position
- **WHEN** the owner opens the Account menu
- **THEN** below the email are, in this order, the name field, the profile picture and the LinkedIn profile field, followed by the time zone

#### Scenario: Save and clear
- **WHEN** the owner saves "Jane Doe" and later saves an empty name
- **THEN** the name is shown after the first save and gone after the second

#### Scenario: Too long
- **WHEN** the owner saves a name of 61 characters
- **THEN** it is refused with "The name can have at most 60 characters." and nothing changes

#### Scenario: Gone from the Newsletter menu
- **WHEN** the owner opens the Newsletter settings menu
- **THEN** it shows no name, profile picture or LinkedIn field

### Requirement: The owner uploads a profile picture
Below the name field, the Account menu SHALL let the owner upload a profile picture in JPEG, PNG or WebP of at most 2 MB, with a preview and `Replace` and `Remove` actions. The picture SHALL be at least 200 pixels wide and high, shown cropped to a square, and stored without its photo metadata. Other types, larger files, files whose content is not the declared image type and smaller images SHALL be refused with a message. Only the account's owner SHALL be able to change it. It SHALL NOT need a saved newsletter title.

#### Scenario: Upload
- **WHEN** the owner uploads a 600×800 JPEG of 300 KB
- **THEN** the menu shows a square preview and the public page shows the picture

#### Scenario: Wrong type
- **WHEN** the owner uploads a GIF or a text file named `x.jpg`
- **THEN** it is refused with a message and the earlier picture stays

#### Scenario: Too small
- **WHEN** the owner uploads a 150×150 PNG
- **THEN** it is refused with "The picture must be at least 200 pixels wide and high." and nothing changes

#### Scenario: Remove
- **WHEN** the owner presses `Remove`
- **THEN** the picture and its files are gone and the public page shows no picture

#### Scenario: Before a title
- **WHEN** the owner has not saved a newsletter title yet and uploads a picture in the Account menu
- **THEN** the picture is saved and appears on the public page once the newsletter has one

### Requirement: The owner gives a LinkedIn profile
Below the profile picture, the Account menu SHALL have an optional field for a LinkedIn profile address. Only an `https://` address on `linkedin.com` or one of its subdomains, with a path starting `/in/`, SHALL be accepted, up to 200 characters; anything else SHALL be refused with "Enter your LinkedIn profile address, like https://www.linkedin.com/in/your-name." An empty field SHALL clear it.

#### Scenario: Valid profile
- **WHEN** the owner saves `https://www.linkedin.com/in/jane-doe`
- **THEN** it is saved and shown as a link on the public page

#### Scenario: Other site
- **WHEN** the owner saves `https://example.com/in/jane` or `javascript:alert(1)`
- **THEN** it is refused with the message and nothing changes
