---
paths:
  - boost.json
---

# Boost Json

## Project-owned Boost configuration
`boost.json` is version-controlled project configuration: it selects the supported agents, Boost features and installed skills that every checkout regenerates. Change it through `php artisan boost:install` (or a reviewed edit) and commit the result; agent selection is a project decision, not a personal preference. Keep it free of credentials and machine-specific paths. Its generated outputs (`AGENTS.md`, `CLAUDE.md`, `.mcp.json`, `.codex/`, `.claude/skills/`, `.agents/skills/`) stay untracked and are regenerated locally; project-owned skills belong in `.ai/skills/`.
