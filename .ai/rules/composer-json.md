---
paths:
  - composer.json
---

# Composer Json

## Setup script responsibilities
Keep the setup scripts' responsibilities stable: `setup` runs `setup:prepare`, `npm ci` and the asset build; `setup:prepare` requires `composer.lock`, installs locked PHP dependencies and runs `setup:configure`; `setup:configure` runs `bootstrap/setup.php` and never migrates. Production provisioning stays outside these scripts.
