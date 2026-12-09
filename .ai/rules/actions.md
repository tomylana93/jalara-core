---
paths:
  - 'app/Actions/**'
---

# Actions

## Application Actions
Approved architecture contract. An application Action is one named use case (verb + intent, e.g. `CreateUser`) grouped by owning domain, declared `final readonly`, with constructor-injected collaborators and a typed public `handle()` method. Pass a required authenticated actor explicitly as the first argument and accept typed input, never Request objects. Stay transport-neutral: no sessions, redirects, HTTP or Inertia responses, or HTTP control flow. Callers outside HTTP need an explicit authorization strategy. Framework adapters such as `Actions/Fortify` keep their required framework contracts.
