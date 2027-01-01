# START HERE — NxtPerson Cross-Machine & AI Context Index

Welcome! This is the single entry point for recovering full context on the **NxtPerson Private Limited** repository on any machine without prior conversation history.

## 1. Progressive Reading Order (Do NOT read everything at once)
1. [AGENTS.md](../../AGENTS.md) — Concise rules, safety boundaries, and stack summary.
2. [checkpoint.md](../nxtperson-agent-context/checkpoint.md) — Latest verified task status, test counts, DB hash baseline, and blockers.
3. [project-handover.md](project-handover.md) — What is completed, what is pending, and what must be transferred privately.
4. [master-development-plan.md](../planning/master-development-plan.md) — Authoritative K6–K13 roadmap mapped to historical `REM`/`AUD`/`CF`/`OBS` IDs.
5. [client-feedback-register.md](../nxtperson-agent-context/client-feedback-register.md) — `CF-001`–`CF-008`, `OBS-001`, `OBS-002`, and `NAV`/`DASH`/`UI` statuses.

Read only the targeted architecture doc for the area you are modifying:
- [system-overview.md](../architecture/system-overview.md) — Boundaries, request lifecycle, Mermaid architecture diagram.
- [frontend-architecture.md](../architecture/frontend-architecture.md) — Blade, Tailwind v4, Vite v8, CF-005 vertical order, localization.
- [backend-architecture.md](../architecture/backend-architecture.md) — Routes, controllers, policies, services, roles, scheduled commands.
- [database-architecture.md](../architecture/database-architecture.md) — SQLite schema, pragmas, migrations, triggers, fresh vs dev vs review DBs.
- [authentication-and-authorization.md](../architecture/authentication-and-authorization.md) — Roles, capability matrix, tenant scope, suspension hook.
- [business-and-financial-workflows.md](../architecture/business-and-financial-workflows.md) — Commercial lifecycle, approved Rules #1–#17, `config/agritech.php`, CA gates.
- [api-and-integrations.md](../architecture/api-and-integrations.md) — Route groups, JSON endpoints, inactive external stubs.
- [security-and-deployment.md](../architecture/security-and-deployment.md) — Security controls, deployment NO-GO checklist, migration safety.
- [cross-machine-setup.md](../development/cross-machine-setup.md) — Exact Windows & Linux/macOS setup commands.
- [agent-instructions.md](agent-instructions.md) — All 12 specialist agents in `.agents/agents/`.
- [tools-and-skills.md](tools-and-skills.md) — Project-local skills vs optional external AI tooling.
- [resume-prompt.md](resume-prompt.md) — Copy-paste prompt to start a fresh AI session on a new machine.

## 2. Owner-Executed Verification & Publication Scripts (K27B)
- `scripts/final-preflight.ps1` — Full preflight, DB SHA-256 & isolation check, Vite build, Blade cache, PHPUnit, and optional `-RunBrowser` Playwright run.
- `scripts/verify-portable-release.ps1` — Disposable `%TEMP%` candidate build (`composer install`, `npm ci`, fresh SQLite migrate, integrity check, PHPUnit).
- `scripts/publish-development-branch.ps1` — Manifest-based safe GitHub sync (dry-run by default; pass `-Execute` to commit & push non-force to `handover/k5-portable-development`).
- `scripts/publication-manifest.json` — Explicit 102-path public include list + forbidden regex patterns.

## 3. Non-Negotiable Ground Truth
- **Mandatory Global Vertical Order (`CF-005`):**
  1. **IT & Technology Service**
  2. **Agriculture & Agritech**
  3. **Packaging & Paper Products**
- **Production Readiness:** `NO-GO`
- **Database Safety:** Live `database/database.sqlite` is NOT in Git. Never mutate existing DBs during setup or tests.
- **Independent Tools:** OmniRoute, Sarah, Ollama, and OpenCode are NOT required to run, build, or test NxtPerson.
