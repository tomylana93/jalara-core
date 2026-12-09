---
paths:
  - composer.json
---

# Composer Json

## Setup script responsibilities
Keep the setup scripts' responsibilities stable: `setup` runs `setup:prepare`, `npm ci` and the asset build; `setup:prepare` requires `composer.lock`, installs locked PHP dependencies and runs `setup:configure`; `setup:configure` runs `bootstrap/setup.php` and never migrates. Production provisioning stays outside these scripts.

## Test script responsibilities
`test` runs config clearing, Pint, Rector, PHPStan and the full Pest suite; `test` and `test:coverage` pass `--no-tia` so they always run the full suite. TIA runs only through the explicit `test:tia` script; never enable it globally in `tests/Pest.php` or `phpunit.xml`. `ci:check` keeps the frontend checks plus `@test`.
