## MODIFIED Requirements

### Requirement: Requests are rate-limited
Signed-in users SHALL be limited to `RATE_LIMIT_READ` read requests (default 300) and `RATE_LIMIT_WRITE` changing requests (default 60) per minute. Requests without a session SHALL be limited per client IP. Exceeding a limit SHALL return 429 with a `Retry-After` header, and the UI SHALL show "Too many requests, try again in a moment."

#### Scenario: Write flood
- **WHEN** a user sends 61 star requests within a minute
- **THEN** the 61st gets 429 with `Retry-After`

#### Scenario: Feed reader polling too fast
- **WHEN** a client requests a public `/<id>/favorites.xml` 301 times in a minute from one IP
- **THEN** the 301st request gets 429
