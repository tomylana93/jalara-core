---
paths:
  - '.github/workflows/**'
---

# Workflows

## Lightweight CI
Keep mandatory CI as one lightweight job on the supported runtime, with explicitly provisioned PostgreSQL application and test databases, locked installs, dependency caching and cancellation of superseded runs. Test coverage, type coverage and dependency audits stay local; moving them into CI, or adding jobs, runtime matrices, services or scheduled workflows, needs justification and owner approval.
