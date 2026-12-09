---
paths:
  - 'tests/**'
---

# Tests

## Test database safety
Database-backed feature tests run against the dedicated PostgreSQL `DB_TEST_DATABASE` through the established isolation mechanisms (the `Pest.php` binding and the `TestCase` database check); never target the primary database or SQLite. Keep database-free unit tests in `tests/Unit`, independent of application bootstrap and database availability. Preserve the database isolation and bootstrap setup regression tests.

## Quality gates
Test behaviour and business or security invariants, including failure paths, not lines for coverage. The completion checks and thresholds are defined in the general Local quality verification rule.
