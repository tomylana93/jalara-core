---
paths:
  - 'app/Http/**'
---

# Http

## Thin controllers and Form Requests
Approved architecture contract. Controllers coordinate HTTP authorization, validated input, the application operation and the response. Validate HTTP mutations that accept input with a dedicated Form Request unless a framework-managed endpoint or adapter owns validation. Pass validated, explicitly selected input to Actions (business mutations) or Queries (reads complex enough to extract), never the Request object. Use one primary HTTP authorization point per route without redundant checks. Do not copy inline persistence from starter-kit controllers; refactor them only within approved scope.
