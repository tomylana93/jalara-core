---
paths:
  - 'app/**'
---

# App

## Layer-first, domain-grouped structure
Approved architecture contract. Keep Laravel's standard layers and group code by owning domain inside each layer (for example `Actions/Identity/User`, `Http/Controllers/Identity`). Do not create a parallel module, `Domain/` or vertical-slice root. Create domain folders only when real code needs them; framework adapters such as `Actions/Fortify` stay where the framework expects them.

## Role-derived authorization
Approved architecture contract. Users may hold multiple roles; effective permissions are the union of the permissions granted by those roles. Do not add direct user permission grants, per-user permission overrides or role-name authorization bypasses. Authorize on the server with Policies or Gates; hiding a UI action is never the authorization check.

## Account status lifecycle and active-only authentication
`App\Enums\Identity\UserStatus` (`Active`, `Deactivated`, `Suspended`) is the account lifecycle: `Deactivated` is voluntary self-deactivation, `Suspended` is administrative suspension. Use dedicated Actions for state transitions. Only active accounts may authenticate: the `active-eloquent` user provider (`App\Auth\ActiveUserProvider`) scopes credentials, restored sessions and remember-me; `App\Http\Requests\Auth\TwoFactorLoginRequest` (bound over Fortify's) resolves the pending two-factor user through that provider so a non-active account is rejected before code checks, events or login; `Passkeys::authorizeLoginUsing` guards passkey login before the guard logs in. Do not bypass the provider with direct `User::find()` for authentication. Password reset and email verification never change status. Administrative suspension, reactivation and session management belong to the Identity domain (M3).

## Self-deactivation preserves account data
`Account\DeactivateAccount` verifies the actor’s password and conditionally transitions `Active` to `Deactivated`, preserving the account and protecting against concurrent suspension. Keep `status` out of mass assignment. End the session only after the action succeeds.
