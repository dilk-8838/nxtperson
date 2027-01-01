# NxTPerson Private Limited

**Technology for Progress. Innovation for Impact. Sustainability for the Future.**

NxTPerson Private Limited is a multi-vertical enterprise web platform built with **Laravel 13**, **PHP 8.3**, **Blade**, **Tailwind CSS v4**, **Vite v8**, and **SQLite**.

> **Status:** Active Development (`K27B` Handover Checkpoint — **49 migrations, 112 tables, 543/543 PHPUnit tests, 5,834 assertions [Batch 3; Batch 2 was 5,842, Batch 1 was 5,836]**) · **Production Readiness:** `NO-GO` · **Deployment:** Not Authorized.

---

## Business Verticals (Approved Global Order — `CF-005`)

1. **IT & Technology Service** — Consulting, web/e-commerce development, custom ERP, cloud hosting, design, and hardware integration/products (CCTV, POS, firewalls, commercial LED displays).
2. **Agriculture & Agritech** — Farmer, Agripreneur/FPO, and Institutional Buyer portals; soil testing requests, weather/NDVI views, crop advisory, input catalogue, distributor directory, and B2B produce trade workflows.
3. **Packaging & Paper Products** — Bagasse tableware, paper food packaging, aluminium foil containers/rolls, and commercial disposable supplies.

---

## Technology Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13.x (`laravel/framework: ^13.17`) |
| Database | SQLite (`pdo_sqlite`, `sqlite3`, WAL/foreign keys/triggers) |
| Frontend | Blade (server-rendered), Tailwind CSS v4, Vite v8 |
| Testing | PHPUnit 12.x (`DB_DATABASE=:memory:` isolated via `phpunit.xml`) |
| Localization | English (`en`), Hindi (`hi`), Gujarati (`gu`) |

---

## Quick Start (Fresh Windows Machine — PowerShell 5.1+)

```powershell
git clone https://github.com/dilk-8838/nxtperson.git
cd nxtperson
git checkout handover/k5-portable-development

# 1. Check prerequisites (non-mutating)
.\scripts\verify-environment.ps1

# 2. Install locked dependencies, create .env, generate key, init fresh disposable DB & build
.\scripts\setup-development.ps1 -InitFreshDatabase

# 3. Verify build & core tests
.\scripts\verify-project.ps1

# 4. Run full isolated regression suite
.\scripts\verify-project.ps1 -FullSuite
```

For manual steps and Linux/macOS guidance, see [docs/development/cross-machine-setup.md](docs/development/cross-machine-setup.md).

> **Database Safety:** Never run `migrate:fresh`, `db:wipe`, or seeders against an existing/live database. A fresh checkout initializes an **empty schema**; development/review databases and owner-private documents are never committed to Git.

---

## Documentation Navigation

| Area | Entry Point |
| --- | --- |
| **AI Agent Onboarding (Start Here)** | [docs/ai-context/START-HERE.md](docs/ai-context/START-HERE.md) |
| **Resume Prompt for New AI Session** | [docs/ai-context/resume-prompt.md](docs/ai-context/resume-prompt.md) |
| **Current Checkpoint** | [docs/nxtperson-agent-context/checkpoint.md](docs/nxtperson-agent-context/checkpoint.md) |
| **System Architecture** | [docs/architecture/system-overview.md](docs/architecture/system-overview.md) |
| **Frontend Architecture** | [docs/architecture/frontend-architecture.md](docs/architecture/frontend-architecture.md) |
| **Backend & Security Architecture** | [docs/architecture/backend-architecture.md](docs/architecture/backend-architecture.md) |
| **Database Architecture** | [docs/architecture/database-architecture.md](docs/architecture/database-architecture.md) |
| **Master Development Plan (K6–K13)** | [docs/planning/master-development-plan.md](docs/planning/master-development-plan.md) |
| **Client Feedback Register (CF/OBS)** | [docs/nxtperson-agent-context/client-feedback-register.md](docs/nxtperson-agent-context/client-feedback-register.md) |
| **Fresh Machine Setup Guide** | [docs/development/cross-machine-setup.md](docs/development/cross-machine-setup.md) |

---

## Repository Structure

- `app/` — Controllers, Models, Policies, Services, Support helpers
- `config/` — Navigation (`config/navigation.php`), dashboards, agritech rules, DB, services
- `database/` — Migrations, factories, seeders (`*.sqlite*` excluded from Git)
- `lang/` — `en`, `hi`, `gu` localization dictionaries
- `resources/views/` — Layouts, shared components, public vertical pages, role dashboards
- `routes/` — Web, API, console routes
- `scripts/` — Safe PowerShell environment check, setup, and verification scripts
- `tests/` — Isolated PHPUnit feature and unit suites (`:memory:`)
- `.agents/` — 12 custom specialist agent definitions, safety rules, and project skills
- `docs/` — Architecture, development, planning, AI handover context, and historical audit records

---

## Ownership & License

Proprietary software owned by **NxTPerson Private Limited**. All rights reserved. No open-source license is granted.
