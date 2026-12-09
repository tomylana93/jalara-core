---
paths:
  - 'database/migrations/**'
---

# Migrations

## Explicit, additive migrations
Apply schema changes only through an explicit migration step in the local, deployment or testing workflow; local setup never migrates the application database, while automated migrations of the isolated test database are allowed. Prefer additive, backward-compatible migrations and never modify a released migration. Destructive schema changes need explicit review plus a backup and recovery strategy.
