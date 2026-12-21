# Jalara Core

## Local setup

Use PHP 8.5 with `pdo_pgsql`, Composer 2, PostgreSQL 18, and Node 26 with its bundled npm. Keep `composer.lock` and `package-lock.json` with the source scaffold.

1. Provision two PostgreSQL databases, one for the application and one for tests. Fill in the connection settings in `.env` or supply them through the process environment. `DB_URL` can supply the application connection. Always set `DB_TEST_DATABASE` to a separate database name. If `.env` is missing, setup creates it from `.env.example`. Fill in the settings and rerun setup if validation stops there.
2. Run `composer setup` to install locked dependencies, verify the application connection, initialize a missing application key, and build assets. The build generates the Wayfinder files required by the frontend checks.
3. Run `php artisan migrate` after confirming the target database and reviewing pending migrations.
4. Run `php artisan identity:sync-authorization` to synchronize the permission catalog and administrator role.
5. Run `php artisan identity:create-admin` interactively to create the first administrator.
6. Run `composer dev` to start the local development processes when PHP and Node 26 share the same environment.

Setup runs with `APP_ENV=local`. It preserves valid keys supplied by the process environment or the selected environment file. If setup finds cached configuration, confirm that the existing key is stored in your environment or `.env` before running `php artisan config:clear` and retrying. Use your deployment workflow to provision and migrate production.

### Agent instructions

Project rules live in `.ai/rules/`. Laravel Boost settings live in the tracked `boost.json`: the supported agents, features and skills. Boost regenerates the agent files listed below from them. Those files stay untracked and must not be edited by hand.

After `composer setup` (or `composer setup:prepare` and `npm ci`) has installed both Composer and npm dependencies, run:

```sh
php artisan boost:install --no-interaction
```

This writes `AGENTS.md`, the installed skills under `.claude/skills/` and `.agents/skills/`, and the MCP configuration in `.mcp.json` and `.codex/config.toml`, all from `boost.json`. `composer update` runs `php artisan boost:update`, which refreshes the guidelines and skills but not the MCP configuration.

Run Boost only after `npm ci`. Boost detects frontend packages from the installed npm dependencies, so before `npm ci` it drops skills such as `inertia-vue-development` and rewrites `boost.json`. Run `php artisan boost:install` without `--no-interaction` only when you intend to change the project's selections, and review the resulting `boost.json` diff before committing. `composer update --no-dev` fails because Boost is a development dependency; `composer install --no-dev` is unaffected.

### Lerd

Lerd selects Node 26 for host commands from the project configuration. Lerd runs Composer inside its PHP container. Check the container has Node 26 before running `composer ci:check` there. Use the PHP and frontend steps from the host shell so Lerd can select the appropriate runtime for each command.

```sh
composer setup:prepare
npm ci
npm run build
npm run check
npm run types:check
npm run test
composer test
```

Lerd serves the linked site through PHP-FPM. Run `lerd vite:start` for hot reload through Lerd's host Vite worker.

When PHP and Node 26 are both available in the same execution environment, `composer ci:check` runs the frontend checks and `composer test` together. Run `composer setup:configure` on its own to initialize and validate local configuration after PHP dependencies are installed.

## Quality verification

Final verification always runs the full suite against the dedicated `DB_TEST_DATABASE`. TIA output is only fast local feedback.

| When                                              | Commands                                                                                                                             |
| ------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| Fast feedback while developing                    | `composer test:tia`                                                                                                                  |
| Backend implementation or refactoring is complete | `composer test`, `composer types:coverage`, `composer test:coverage`                                                                 |
| Frontend changes                                  | `npm run build`, `npm run check`, `npm run types:check`, `npm run test` (and `npm run build:ssr` when SSR compatibility is affected) |
| Mandatory CI                                      | `composer ci:check`                                                                                                                  |

`composer test:tia` runs Pest Test Impact Analysis. The first run records a dependency graph and runs every test. Later runs re-run only tests affected by changed source or test files and replay the rest from the cache. Pest ignores comment-only and whitespace-only edits. The cache lives outside the repository, under `~/.pest/tia/`; `vendor/bin/pest --baseline` prints the exact directory. Use `composer test:tia -- --filtered` to run and show only the affected tests. Use `composer test:tia -- --fresh` to discard and rebuild the graph.

`composer test` and `composer test:coverage` pass `--no-tia`, so they never replay cached results. Both backend coverage checks require 100%. Pest test coverage and TIA need PCOV or Xdebug in coverage mode. Type coverage checks source type declarations and needs no coverage driver. CI runs `composer ci:check` without a coverage driver, TIA, coverage checks or dependency audits.

With Lerd, run the Composer commands and the npm commands from the host shell as described in [Lerd](#lerd), so each runs on its own runtime.

### Architecture checks

Pest checks application Action signatures, direct transport dependencies, model and domain rule dependencies, and the Account reference Action and Form Request contracts. Keep behavior such as transaction boundaries, UUIDv7 persistence and account transitions covered by feature tests.

`npm run check` runs the Vite Plus format and Oxlint checks and rejects tracked files under the three generated Wayfinder directories. The import rules match source specifiers in app-owned Vue and TypeScript scripts, including static re-exports. Keep feature domains registered in `vite.config.ts`. These rules cover canonical aliases and normal relative imports. They do not resolve arbitrary alternate aliases, computed imports, or indirect paths with redundant segments. Review those cases, page-only ownership, tokens and accessibility in code and browser checks. Registry primitives and generated files are excluded from Oxlint.

`npm run test` runs bundled Vitest in Node. Add tests for significant client behavior and regressions. There is no frontend percentage threshold. Use a browser for native zoom, keyboard behavior, toast history and WebAuthn ceremonies.

## Production and operations

Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` and an HTTPS `APP_URL`. The app refuses to boot with debug enabled in production. Deploy the built assets with the release and keep `public/hot` out of production. If TLS terminates at a proxy, configure Laravel to trust that proxy and have the proxy replace any client-supplied `X-Request-Id` before forwarding. The short reference on a 500 page matches the beginning of the request ID in application logs.

Run `php artisan migrate` against the confirmed production database, then run `php artisan identity:sync-authorization`. On the first deployment, run `php artisan identity:create-admin` interactively to create the first administrator.

Run the browser smoke suite locally against the dedicated PostgreSQL test database with built assets and the Vite dev server stopped. In an environment with PHP and Node available together, run:

```sh
npx playwright install chromium
composer test:browser
```

For Lerd's Alpine PHP container, use `lerd pest:browser install` to install Chromium in the test runtime.

Playwright is pinned to 1.65.0 because 1.66.0 exits when Pest closes the browser server's standard input.

### Administrator recovery

Use `php artisan identity:create-admin --force` to provision a recovery administrator with a new email address. Another usable administrator can reactivate a suspended or deactivated administrator through user management. Run `php artisan identity:sync-authorization` to restore the protected role and its permission catalog.
