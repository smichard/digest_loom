# Spec Delta

## ADDED Requirements

### Requirement: Export includes the subscription
When the account has a subscription, the export SHALL contain its plan, status, renewal or end date and creation date. It SHALL NOT contain Paddle's customer or subscription IDs.

#### Scenario: Subscription
- **WHEN** a Pro user whose subscription renews on 2027-01-31 downloads their data
- **THEN** the export contains the plan "Pro", status `active` and the renewal date, and no Paddle customer or subscription ID

#### Scenario: No subscription
- **WHEN** a user who never subscribed downloads their data
- **THEN** the export's subscription is empty
