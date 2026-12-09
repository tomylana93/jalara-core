---
paths:
  - app/Providers/AppServiceProvider.php
---

# Providers

## Database isolation guards
This provider forces the single `pgsql` connection and, under tests, swaps in `DB_TEST_DATABASE`, rejecting cached configuration, non-PostgreSQL URLs, routing overrides and collisions with the primary or parallel test databases. Preserve every guard; tighten rather than relax them, and extend `DatabaseIsolationTest` with any change.
