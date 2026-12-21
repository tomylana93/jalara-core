---
paths:
  - 'resources/js/**'
---

# Js

## Frontend ownership boundaries
Use pages for Inertia entry points, layouts for composition, shell components for shell and identity, shared components for reusable UI, features for domain-private UI and behavior, composables for reusable behavior, and `lib` for utilities and narrow adapters. Keep dependencies directed toward reusable layers and keep private feature imports inside their domain apart from page entry points. Extend the Oxlint domain list with new feature domains. Regenerate `actions/`, `routes/` and `wayfinder/` through Wayfinder and keep them out of Git.

## Typed navigation registry
Sidebar destinations are declared only in `lib/navigation.ts`: groups (non-clickable labels) contain links with a stable `id`, label, Wayfinder GET route and optional icon, or parents that disclose one level of child links (parents are not destinations; no deeper nesting). Use `isActivePath()` for segment-safe matching and set `aria-current="page"` on the active link. List only routes that exist and are available; client visibility is presentation, routes enforce authorization.

## Canonical application shell
Use `layouts/AppLayout.vue` as the only authenticated shell, with an expanded sidebar, icon rail and mobile drawer. Do not add alternative or horizontal-header layouts. Use `layouts/AuthLayout.vue` as the only guest layout, with the identity link and Toaster. Keep account pages under `pages/account/*` in the account sublayout. Keep subcomponents in their owning layer. Render exactly one visible h1 inside a single `main` per page. Use `SectionHeading` h2s to name `section`s and put page actions in PageHeader's `actions` slot. Persist desktop sidebar collapse and close the mobile drawer after every visit.

## Typed Inertia forms
Every Inertia mutation with fields uses native `useForm<T>()` with the payload type declared next to it and `form.submit(<Wayfinder action>(), …)`. Use `<Form>` for bodiless mutations, `useHttp` for standalone 2FA JSON reads and `@laravel/passkeys` for WebAuthn. No custom form engines or client validation libraries; server validation is authoritative. Disable submit while `processing` (with `Spinner`), focus the first invalid field via `focusFirstError` (`lib/forms.ts`), keep non-sensitive input on error. Never remember or prefill passwords, codes or recovery codes; reset them after every attempt (success and failure). Reset dialog forms on dismiss (`resetAndClearErrors`). After saving edited server data, re-baseline with `form.defaults(serverValues)` and disable Save while `!isDirty`.

## Design tokens and accessible components
Use semantic tokens from `resources/css/app.css` (`primary`, `muted-foreground`, `destructive`, `success`, `warning`, `info`, `border`, `input`, `ring`) in app-owned components; no Tailwind palette colors (`text-red-600`, `bg-green-50`) outside `components/ui/**`. Wrap every labelled control in `FormField` (binds `id`, `aria-invalid`, `aria-describedby`; control id = payload key). Never use positive `tabindex`; icon-only buttons need an accessible name that includes the record when the action targets one; decorative icons are `aria-hidden`. Status pairs color with text and icon. Verify changes on the rendered page in light and dark: text ≥4.5:1, focus halo and control boundaries ≥3:1, no page overflow at 320 CSS px. Check native browser zoom at 200% separately for focus, clipping and reachable controls.

## Large-screen breakpoint is xl
"Large screen" layouts (split panels, multi-column desktop arrangements) start at Tailwind `xl` (≥1280px), not `lg`. Below `xl` use the simple single-column/mobile arrangement. Use `xl:` for large-screen-only variants and `xl:hidden` for small-screen-only elements.
