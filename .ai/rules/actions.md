---
paths:
  - 'app/Actions/**'
---

# Actions

## Application Actions
Approved architecture contract. An application Action is one named use case (verb + intent, e.g. `CreateUser`) grouped by owning domain, declared `final readonly`, with constructor-injected collaborators and a typed public `handle()` method. Pass a required authenticated actor explicitly as the first argument and accept typed input, never Request objects. Stay transport-neutral: no sessions, redirects, HTTP or Inertia responses, or HTTP control flow. Callers outside HTTP need an explicit authorization strategy. Framework adapters such as `Actions/Fortify` keep their required framework contracts.

## Account Action reference conventions
`App\Actions\Account` is the M2.1 reference. Accept explicit typed scalars (DTOs only for complex or reused input) and return `void` unless callers need a result. Enforce security invariants against the explicit actor, never the guard: verify credentials with `Hash::check($input, $actor->getAuthPassword())` and throw `ValidationException::withMessages()` keyed by the existing form field. Mark passwords `#[SensitiveParameter]`. Canonicalize input the Action depends on (e.g. lowercase email per `fortify.lowercase_usernames`) even if the Form Request already normalized it. Translate only the specific expected unique violation (check `UniqueConstraintViolationException::$columns`) inside a `DB::transaction` savepoint; let other failures propagate. `tests/Architecture` enforces final/readonly/`handle()` and no HTTP, session, Inertia or implicit-auth use.
