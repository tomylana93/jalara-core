---
paths:
  - 'tests/**'
---

# Tests

## Test database safety
Database-backed feature tests run against the dedicated PostgreSQL `DB_TEST_DATABASE` through the established isolation mechanisms (the `Pest.php` binding and the `TestCase` database check); never target the primary database or SQLite. Keep database-free unit tests in `tests/Unit`, independent of application bootstrap and database availability. Preserve the database isolation and bootstrap setup regression tests.

## Regression coverage
Test behavior and business or security invariants, including relevant failure paths. Use bundled Vitest in Node for risk-based frontend tests without a percentage threshold. Completion gates and backend coverage are defined by the Local quality verification rule.
