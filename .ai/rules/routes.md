---
paths:
  - 'routes/**'
---

# Routes

## Account and settings URL namespaces
Personal self-service lives under `/account/*` (`routes/account.php`, Inertia pages `account/*`). `/settings` is reserved for future instance configuration and must not be used for personal pages or legacy redirects.

## Registration entry points follow Fortify
Pages that link to registration (Welcome, Login) receive `canRegister = Features::enabled(Features::registration())` from the server and render the link only when true; never hard-code the link or read the config client-side. Registration stays enabled until M3 provisioning; `RegistrationEntryPointsTest` covers both states.
