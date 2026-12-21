---
paths:
  - 'tests/**'
---

# Tests

## Test database safety
Database-backed feature tests run against the dedicated PostgreSQL `DB_TEST_DATABASE` through the established isolation mechanisms (the `Pest.php` binding and the `TestCase` database check); never target the primary database or SQLite. Keep database-free unit tests in `tests/Unit`, independent of application bootstrap and database availability. Preserve the database isolation and bootstrap setup regression tests.

## Domain-grouped test folders
Every Pest test file lives in a domain folder under its suite: `tests/Feature/<Domain>/`, `tests/Unit/<Domain>/`, `tests/Architecture/<Domain>/`. Use the same domain names as `app/` (`Account`, `Auth`, `Identity`, …). Use `Foundation` for cross-cutting framework guarantees (bootstrap, database isolation, error handling, security headers, password defaults) and `Shell` for the authenticated shell (dashboard, shared props). Never put a test file directly in a suite root, and create a new domain folder only when real tests need it. Frontend Vitest tests stay next to the code they test (`*.test.ts`). When moving a test, update every rule or document that names its path.

## Regression coverage
Test behavior and business or security invariants, including relevant failure paths. Use bundled Vitest in Node for risk-based frontend tests without a percentage threshold. Completion gates and backend coverage are defined by the Local quality verification rule.
