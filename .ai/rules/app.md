---
paths:
  - 'app/**'
---

# App

## Layer-first, domain-grouped structure
Approved architecture contract. Keep Laravel's standard layers and group code by owning domain inside each layer (for example `Actions/Identity/User`, `Http/Controllers/Identity`). Do not create a parallel module, `Domain/` or vertical-slice root. Create domain folders only when real code needs them; framework adapters such as `Actions/Fortify` stay where the framework expects them.

## Role-derived authorization
Approved architecture contract. Users may hold multiple roles; effective permissions are the union of the permissions granted by those roles. Do not add direct user permission grants, per-user permission overrides or role-name authorization bypasses. Authorize on the server with Policies or Gates; hiding a UI action is never the authorization check.
