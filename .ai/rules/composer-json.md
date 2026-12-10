---
paths:
  - composer.json
---

# Composer Json

## Setup script responsibilities
Keep the setup scripts' responsibilities stable: `setup` runs `setup:prepare`, `npm ci` and the asset build; `setup:prepare` requires `composer.lock`, installs locked PHP dependencies and runs `setup:configure`; `setup:configure` runs `bootstrap/setup.php` and never migrates. Production provisioning stays outside these scripts.

## Test script responsibilities
Keep `ci:check` as the frontend check, TypeScript check, Node-based Vitest suite and `@test`. `test` clears config and runs Pint, Rector, PHPStan and Pest. `test` and `test:coverage` pass `--no-tia`. Use the explicit `test:tia` script for optional local feedback and leave TIA disabled in the global test configuration.
