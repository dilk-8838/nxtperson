# Workspace Specialist Agent Instructions

All 12 specialist agent definitions are committed under `.agents/agents/`. Rules are under `.agents/rules/` and project-specific skills are under `.agents/skills/`.

| # | Agent | Primary Responsibility |
| --- | --- | --- |
| 1 | `context-manager` | Recover historical context, checkpoints, and conflicting evidence |
| 2 | `orchestrator` | Coordinate approved tasks, reconcile specialist findings, request owner decisions |
| 3 | `system-architect` | Application boundaries, lifecycle design, architecture consistency |
| 4 | `frontend-engineer` | Blade, Tailwind v4, Vite, responsive design, accessibility, localization |
| 5 | `backend-engineer` | Controllers, routes, services, policies, validation, APIs |
| 6 | `database-engineer` | SQLite migrations, FK actions, indexes, triggers, safe rehearsals |
| 7 | `business-logic-auditor` | Finance, inventory, GRN, refunds, disputes, distributor rules |
| 8 | `security-auditor` | IDOR, tenant isolation, RBAC, SoD, tokens, secret hygiene |
| 9 | `performance-engineer` | Query plans, N+1 risks, indexes, assets, Vite bundle, caching |
| 10 | `qa-engineer` | Focused & full PHPUnit isolation, assertions, regression reconciliation |
| 11 | `documentation-agent` | Evidence-based status, handover, and matrix maintenance |
| 12 | `devops-engineer` | Git hygiene, backup/restore runbooks, portability, deployment gates |

## Invocation Conventions
- Run specialists **sequentially** for read-only analysis and independent verification.
- The **parent agent** owns file modifications and commits.
- Record actual invocation IDs; never fabricate results or claim a skipped agent ran.
