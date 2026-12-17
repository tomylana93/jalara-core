---
paths:
  - 'app/**'
---

# App

## Layer-first, domain-grouped structure
Keep Laravel's standard layers and group code by owning domain inside each layer (for example `Actions/Identity/User`, `Http/Controllers/Identity`). Do not create a parallel module, `Domain/` or vertical-slice root. Create domain folders only when real code needs them; framework adapters such as `Actions/Fortify` stay where the framework expects them.

## Role-derived authorization
Users may hold multiple roles; effective permissions are the union of the permissions granted by those roles. Do not add direct user permission grants, per-user permission overrides or role-name authorization bypasses. Authorize on the server with Policies or Gates; hiding a UI action is never the authorization check.

## Account status lifecycle and active-only authentication
Use `App\Enums\Identity\UserStatus` for the account lifecycle: `Active` permits authentication, `Deactivated` is voluntary self-deactivation, and `Suspended` is administrative suspension. Use dedicated Actions for status transitions. Only active accounts may authenticate. Every authentication path (password, restored session, remember-me, two-factor challenge, passkey) must enforce the active-account check before login, events or code checks. Never bypass the active-user provider with direct model lookups for authentication. Password reset and email verification never change status. Keep administrative suspension, reactivation and session management in the Identity domain.

## Self-deactivation preserves account data
Preserve the account and its data during self-deactivation. Require the actor's password and never overwrite a concurrent suspension. Keep `status` out of mass assignment.
