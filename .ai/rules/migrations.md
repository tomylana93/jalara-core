---
paths:
  - 'database/migrations/**'
---

# Migrations

## Explicit, additive migrations
Apply schema changes only through an explicit migration step in the local, deployment or testing workflow; local setup never migrates the application database, while automated migrations of the isolated test database are allowed. Prefer additive, backward-compatible migrations and never modify a released migration. Destructive schema changes need explicit review plus a backup and recovery strategy.

## UUIDv7 keys and user status migration convention
First-party domain entities use UUIDv7 primary keys: `$table->uuid('id')->primary()` with Laravel's `HasUuids` on the model, and `foreignUuid()` for references to them (including `sessions.user_id`). Framework- and package-owned identifiers (jobs, passkeys.id) stay native; never add a second identifier or a custom UUID generator. The scaffold is unreleased, so existing migrations are edited in place; resetting a database is allowed only on an explicitly confirmed development or test database and never in setup or bootstrap.
`users.status` is a non-null string with `UserStatus::Active` as the default, passed as the enum case: `$table->string('status')->default(UserStatus::Active)`, plus a PostgreSQL check constraint listing the valid values. Avoid hardcoded status strings in application code; use enum cases for casts, factories, comparisons and transitions. Persisted enum values stay stable to preserve historical migration compatibility.
