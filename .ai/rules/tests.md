---
paths:
  - 'tests/**'
---

# Tests

## Test database safety
Database-backed feature tests run against the dedicated PostgreSQL `DB_TEST_DATABASE` through the established isolation mechanisms (the `Pest.php` binding and the `TestCase` database check); never target the primary database or SQLite. Keep database-free unit tests in `tests/Unit`, independent of application bootstrap and database availability. Preserve the database isolation and bootstrap setup regression tests.

## Quality gates
Test behaviour and business or security invariants, including failure paths, not lines for coverage. `composer test` and `composer ci:check` are the quality gate; `composer test:coverage` and `composer types:coverage` are separate local-only checks at 100%. Do not lower thresholds, skip checks or weaken assertions to save time.
