---
paths:
  - 'database/migrations/**'
---

# Migrations

## Explicit, additive migrations
Apply schema changes only through an explicit migration step in the local, deployment or testing workflow; local setup never migrates the application database, while automated migrations of the isolated test database are allowed. Prefer additive, backward-compatible migrations and never modify a released migration. Destructive schema changes need explicit review plus a backup and recovery strategy.

## UUIDv7 keys and user status migration convention
First-party domain entities use UUIDv7 primary keys: `$table->uuid('id')->primary()` with Laravel's `HasUuids` on the model, and `foreignUuid()` for references to them (including `sessions.user_id`). Framework- and package-owned identifiers (jobs, passkeys.id) stay native; never add a second identifier or a custom UUID generator. Until the first tagged release, edit existing migrations in place; after it, never modify a released migration. Remove this sentence at the first release. Resetting a database is allowed only on an explicitly confirmed development or test database and never in setup or bootstrap.
`users.status` is a non-null string defaulting to the enum case (`$table->string('status')->default(UserStatus::Active)`) with an explicit PostgreSQL `users_status_check` constraint whose values are written literally in the migration (`'active', 'deactivated', 'suspended'`), never generated from `UserStatus::cases()`, so a migration's schema never changes after it runs. After release, adding or changing a status requires a new migration that replaces the constraint. Avoid hardcoded status strings in application code; use enum cases for casts, factories, comparisons and transitions. Persisted enum values stay stable.
