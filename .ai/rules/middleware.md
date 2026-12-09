---
paths:
  - app/Http/Middleware/HandleInertiaRequests.php
---

# Middleware

## Explicit shared Inertia props
Shared props are exactly `app.name`, `auth.user` (allowlisted `id`, `name`, `email`, or null for guests) and `preferences.sidebarOpen`, mirrored by `SharedPageProps` in `resources/js/types/shared.ts` with no index signature. Never share the Eloquent model, credentials, account status, timestamps, permissions or page-specific data; page needs such as email verification belong in that page's own props. Flash uses native `Inertia::flash`. Change the PHP share, the TypeScript type and `tests/Feature/SharedPropsTest.php` together.
