---
paths:
  - 'app/Http/**'
---

# Http

## Thin controllers and Form Requests
Controllers coordinate HTTP authorization, validated input, the application operation and the response. Validate HTTP mutations that accept input with a dedicated Form Request unless a framework-managed endpoint or adapter owns validation. Pass validated, explicitly selected input to Actions (business mutations) or Queries (reads complex enough to extract), never the Request object. Use one primary HTTP authorization point per route without redundant checks. Do not copy inline persistence from starter-kit controllers; refactor them only within approved scope.

## Calling Actions from controllers
Inject Actions by method injection and pass typed values from `$request->safe()` (e.g. `->string('email')->toString()`) plus `$request->user()` as the actor. Form Requests keep structural rules and pre-validation normalization; do not use the guard-bound `current_password` rule where an Action verifies the credential. Controllers own flashes, redirects and session lifecycle. After deactivating the authenticated user, end the local guard session after the Action revokes sessions and cycles the remember token, then invalidate and regenerate the session; the Action must run, and succeed, before the session ends so a failed credential or persistence step keeps the session intact. Account self-service classes live under the `Account` namespace; `Settings` is reserved for instance configuration and `Identity` for administrative user management.
