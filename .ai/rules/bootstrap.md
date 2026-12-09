---
paths:
  - bootstrap/setup.php
---

# Bootstrap

## Local bootstrap safety
Setup is local-only, repeatable and non-destructive. Create `.env` only when missing. Generate `APP_KEY` only when the effective key is missing or blank and no external key takes precedence; preserve valid existing and environment-provided keys. Reject malformed keys, explicitly blank external keys and cached configuration. Validate the intended PostgreSQL database without migrating, seeding, creating SQLite files or provisioning production. Extend `BootstrapSetupTest` with any change.
