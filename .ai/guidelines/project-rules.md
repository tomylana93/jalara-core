# Project rules hygiene

- Keep only long-term project directives in `.ai/rules`. Do not use rules, AGENTS.md or guidelines as project memory. Exclude milestone status, decision history, temporary state ("until X"), progress notes and inventories of where code lives.
- State what must or must not be done and why. Describe current code only when needed to make the directive actionable.
- Update a rule when it stops being true. Delete it when it is obsolete or fully enforced by tests, static analysis or lint, and regenerate the index with `php artisan boost:index-rules`.
- Keep planning state and decisions in the planning documents.
