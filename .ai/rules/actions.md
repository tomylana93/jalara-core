---
paths:
  - 'app/Actions/**'
---

# Actions

## Application Actions
Place each use case in its owning domain under `app/Actions`. Declare concrete Actions `final readonly` with a public, non-static `handle()` defined on the class and native parameter and return types. Inject collaborators and pass any required actor explicitly. Keep Actions independent of HTTP, sessions, Inertia and implicit authentication. Fortify adapters follow Fortify contracts.

## Account Action reference conventions
`App\Actions\Account` is the M2.1 reference. Accept explicit typed scalars (DTOs only for complex or reused input) and return `void` unless callers need a result. Enforce security invariants against the explicit actor, never the guard: verify credentials with `Hash::check($input, $actor->getAuthPassword())` and throw `ValidationException::withMessages()` keyed by the existing form field. Mark passwords `#[SensitiveParameter]`. Canonicalize input the Action depends on (e.g. lowercase email per `fortify.lowercase_usernames`) even if the Form Request already normalized it. Translate only the specific expected unique violation (check `UniqueConstraintViolationException::$columns`) inside a `DB::transaction` savepoint; let other failures propagate. `tests/Architecture` checks the exact Account signatures, including required actor, scalar inputs, `void` returns and sensitive parameter attributes.
