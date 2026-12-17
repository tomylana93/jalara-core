---
paths:
  - '**'
---

# General

## Independent source scaffold
This repository is a source scaffold, not a shared runtime. Each derived application owns its code, database, secrets, branding and release lifecycle. Do not add runtime dependencies on the foundation repository or assume access to it or to untracked planning documents. Adopt foundation changes as reviewed, focused source ports; dependency updates must never replace application-owned source.

## Supported runtime baseline
Supported stack: Laravel 13, PHP 8.5, PostgreSQL 18 and Node 26 with npm. Keep `composer.json`, the `package.json` engines, `.php-version`, `.node-version` and CI aligned when the baseline changes. Do not add SQLite, MySQL or other database support, and do not introduce pnpm, Yarn or Bun files or commands.

## Deterministic dependencies
Install with `composer install` and `npm ci`, and commit `composer.lock` and `package-lock.json` with every dependency change. Approved implementation work may include the dependency changes its scope requires; unrelated upgrades, new infrastructure dependencies, `overrides` and forced resolutions need separate review. Keep build-only frontend tooling in `devDependencies`.

## Dependency security review
Review production advisories (`npm audit --omit=dev`, `composer audit --locked --no-dev`) separately from development-tooling advisories, prioritising code reachable at runtime or during builds. Treat unresolved development-tooling advisories as reviewed, temporary exceptions recorded in the review, not in rules. Never run `npm audit fix --force` or force incompatible transitive overrides without approval. Audits run locally, outside mandatory CI.

## Portable project instructions
`.ai/rules` is the version-controlled authority for project rules; record them with Boost's `record-rule` and keep them understandable without untracked planning documents. Do not hand-edit Boost-generated agent instructions (`AGENTS.md`, `CLAUDE.md`) or Boost-installed skills; keep project-owned skills separate from Boost output. Never put credentials, personal paths or temporary notes in rules. Keep operational setup instructions in `README.md`.

## Local quality verification
Before declaring backend implementation or refactoring complete, run `composer test`, `composer types:coverage` and `composer test:coverage`; both coverage thresholds stay at 100%. For frontend changes, run the applicable build, formatting, linting, TypeScript and frontend tests (`npm run build`, `npm run check`, `npm run types:check`, `npm run test`, plus the SSR build when SSR compatibility is affected), using the README's split workflow when PHP and Node run in different environments. `composer test:tia` (Pest TIA) is for fast local feedback only; its results never replace final full-suite verification. Mandatory CI remains `composer ci:check`, without TIA, coverage thresholds or dependency audits. Do not lower thresholds, bypass checks, weaken assertions or report unexecuted checks as passing; report unavailable runtimes or coverage drivers explicitly.

## Branch only on explicit request
Create a new branch only when the developer explicitly asks for one. Otherwise do the work, commit and push directly on `main`, so the history stays linear and no unrequested branches or pull requests accumulate. Commit and push still require the developer's request.
