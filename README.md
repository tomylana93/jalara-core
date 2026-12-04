# Jalara Core

## Local setup

Use PHP 8.5 with `pdo_pgsql`, Composer 2, PostgreSQL 18, and Node 26 with its bundled npm. Keep `composer.lock` and `package-lock.json` with the source scaffold.

1. Provision two PostgreSQL databases, one for the application and one for tests. Fill in the connection settings in `.env` or supply them through the process environment. `DB_URL` can supply the application connection. Always set `DB_TEST_DATABASE` to a separate database name. If `.env` is missing, setup creates it from `.env.example`. Fill in the settings and rerun setup if validation stops there.
2. Run `composer setup` to install locked dependencies, verify the application connection, initialize a missing application key, and build assets. The build generates the Wayfinder files required by the frontend checks.
3. Run `php artisan migrate` after confirming the target database and reviewing pending migrations. Run `composer dev` to start the local development processes when PHP and Node 26 share the same environment.

Setup runs with `APP_ENV=local`. It preserves valid keys supplied by the process environment or the selected environment file. If setup finds cached configuration, confirm that the existing key is stored in your environment or `.env` before running `php artisan config:clear` and retrying. Use your deployment workflow to provision and migrate production.

### Lerd

Lerd selects Node 26 for host commands from the project configuration. Lerd 1.39.3 runs Composer inside its PHP container, which bundles Node 24. Use the PHP and frontend steps from the host shell so Lerd can select the appropriate runtime for each command.

```sh
composer setup:prepare
npm ci
npm run build
npm run check
npm run types:check
composer test
```

Lerd serves the linked site through PHP-FPM. Run `lerd vite:start` for hot reload through Lerd's host Vite worker.

When PHP and Node 26 are both available in the same execution environment, `composer ci:check` runs the frontend checks and `composer test` together. Run `composer setup:configure` on its own to initialize and validate local configuration after PHP dependencies are installed.
