---
paths:
  - 'resources/js/**'
---

# Js

## Frontend ownership boundaries
Use pages for Inertia entry points, layouts for composition, shell components for shell and identity, shared components for reusable UI, features for domain-private UI and behavior, composables for reusable behavior, and `lib` for utilities and narrow adapters. Keep dependencies directed toward reusable layers and keep private feature imports inside their domain apart from page entry points. Extend the Oxlint domain list with new feature domains. Regenerate `actions/`, `routes/` and `wayfinder/` through Wayfinder and keep them out of Git.

## Typed navigation registry
Sidebar destinations are declared only in `lib/navigation.ts`: groups (non-clickable labels) contain links with a stable `id`, label, Wayfinder GET route and optional icon, or parents that disclose one level of child links (parents are not destinations; no deeper nesting). Use `isActivePath()` for segment-safe matching and set `aria-current="page"` on the active link. List only routes that exist and are available; client visibility is presentation, routes enforce authorization. Labels stay English until the localization ADR.

## Canonical application shell
`layouts/AppLayout.vue` is the only authenticated shell (sidebar: expanded, icon rail, mobile drawer); do not add alternative or horizontal-header layouts. `layouts/AuthLayout.vue` is the only guest layout (Welcome and `auth/*`), with the identity link, `main`, one h1 and the Toaster. Account pages are `pages/account/*` and resolve to `[AppLayout, account/Layout]` in `app.ts`. The page resolver loads every `.vue` file under `pages/`. Keep subcomponents in their owning layer. Each page renders exactly one visible h1 (PageHeader, the account layout's active section, or AuthLayout) inside a single `main`, with `SectionHeading` h2s naming `section`s; page actions go in PageHeader's `actions` slot. Desktop collapse persists through the primitive's `sidebar_state` cookie (seeded by `preferences.sidebarOpen`); the mobile drawer closes after every visit.

## Typed Inertia forms
Every Inertia mutation with fields uses native `useForm<T>()` with the payload type declared next to it and `form.submit(<Wayfinder action>(), …)`. Use `<Form>` for bodiless mutations, `useHttp` for standalone 2FA JSON reads and `@laravel/passkeys` for WebAuthn. No custom form engines or client validation libraries; server validation is authoritative. Disable submit while `processing` (with `Spinner`), focus the first invalid field via `focusFirstError` (`lib/forms.ts`), keep non-sensitive input on error. Never remember or prefill passwords, codes or recovery codes; reset them after every attempt (success and failure). Reset dialog forms on dismiss (`resetAndClearErrors`). After saving edited server data, re-baseline with `form.defaults(serverValues)` and disable Save while `!isDirty`.

## Design tokens and accessible components
Use semantic tokens from `resources/css/app.css` (`primary`, `muted-foreground`, `destructive`, `success`, `warning`, `info`, `border`, `input`, `ring`) in app-owned components; no Tailwind palette colors (`text-red-600`, `bg-green-50`) outside `components/ui/**`. Wrap every labelled control in `FormField` (binds `id`, `aria-invalid`, `aria-describedby`; control id = payload key). Never use positive `tabindex`; icon-only buttons need an accessible name that includes the record when the action targets one; decorative icons are `aria-hidden`. Status pairs color with text and icon. Verify changes on the rendered page in light and dark: text ≥4.5:1, focus halo and control boundaries ≥3:1, no page overflow at 320 CSS px. Check native browser zoom at 200% separately for focus, clipping and reachable controls.
