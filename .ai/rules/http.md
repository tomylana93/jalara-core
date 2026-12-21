---
paths:
  - 'app/Http/**'
---

# Http

## Thin controllers and Form Requests
Controllers coordinate HTTP authorization, validated input, the application operation and the response, and nothing else. Every business mutation runs in an Action; reads that need more than a simple model load or Table call run in a Query or Table. Validate HTTP mutations that accept input with a dedicated Form Request unless a framework-managed endpoint or adapter owns validation. Pass validated, explicitly selected input to Actions or Queries, never the Request object. Controllers declare only public route actions: no private or protected helper methods. Move shared logic into an Action, Query, Form Request or Resource, and keep the flash and redirect inline in each route action so a duplicated business rule cannot hide in a helper. Use one primary HTTP authorization point per route without redundant checks. Do not copy inline persistence from starter-kit controllers; refactor them only within approved scope.

## Calling Actions from controllers
Inject Actions by method injection and pass typed values from `$request->safe()` (e.g. `->string('email')->toString()`) plus `$request->user()` as the actor. Form Requests keep structural rules and pre-validation normalization; do not use the guard-bound `current_password` rule where an Action verifies the credential. Controllers own flashes, redirects and session lifecycle. After deactivating the authenticated user, end the local guard session after the Action revokes sessions and cycles the remember token, then invalidate and regenerate the session; the Action must run, and succeed, before the session ends so a failed credential or persistence step keeps the session intact. Account self-service classes live under the `Account` namespace; `Settings` is reserved for instance configuration and `Identity` for administrative user management.
