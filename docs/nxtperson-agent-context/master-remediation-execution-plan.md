# NxtPerson Agritech — Master Remediation Execution Plan

**Created:** 18 December 2026 (`AUDIT-R01`)  
**Source of Truth:** [master-audit-reconciliation.md](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/docs/nxtperson-agent-context/master-audit-reconciliation.md)  
**Operating Policy:** No deadline pressure; quality & completeness take priority. One batch at a time; independent specialist verification after each batch; isolated disposable SQLite for all DB/migration tests; **Production NO-GO | GitHub Upload NOT AUTHORIZED**.

---

## Dependency-Aware Remediation Sequence

### Batch 1A — `REM-002A`: Critical Transaction Integrity & Organization Isolation *(Completed — Verified)*
- **Findings Closed/Updated:** `AUD-034` (**Verified Closed**), `AUD-035` (**Verified Closed**), `AUD-005` (**FPO Gate Entry & GRN Isolation Closed**), `AUD-036` (**Verified Closed**), `AUD-037` (**Verified Closed**).

### Batch 1B/1C — `REM-002B` / `REM-002V` / `REM-002C`: Auth, Suspension, Offboarding, Production View Residuals & Two-Person FPO SoD *(Completed — Verified)*
- **Findings Closed/Updated:** `AUD-005` (**Verified Closed** — including collective aggregation), `AUD-010` (**Verified Closed**), `AUD-014` (**Verified Closed**), `AUD-015` (**Verified Closed**), `AUD-016` (**UI/Controller Demo Gating Closed**; live provider integration -> Batch 4), `AUD-017` (**XSS/Sanitization Closed**; 4s polling -> Batch 4), `AUD-021` (**Negative/SoD/SQLite Nesting Tests Closed**; `P00-049` -> `REM-003`), `AUD-024` (**Verified Closed**), `AUD-038` (**Verified Closed** — including `REM-002C` mandatory two-person FPO exception & weighment discrepancy SoD).
- **Verification:** `477/477` PHPUnit (`4,824` assertions, `152,311 ms`), `npm run build` (`1.30s`), headless Chrome CDP (`APP_ENV=production`, `APP_DEMO_MODE=false`, `390px`–`1920px`, `0` JS errors), and sequential `security-auditor` & `qa-engineer` reviews with post-review fixes re-verified.

### Batch 2A — `REM-003A`: SQLite Durability & Multi-Process Transaction Integrity *(Completed — Verified)*
- **Findings Closed/Updated:** `AUD-007` (**Verified Closed** — `P00-012` SQLite `WAL`/`FULL`/`busy_timeout=5000`/`foreign_keys=true`, `SqliteSerializedWrite` `BEGIN IMMEDIATE` + bidirectional savepoint/`afterCommit` sync, `GrnService`/`ShipmentService` ToCToU & supersession fixes, `SqliteBackupService` `VACUUM INTO` pre-restore snapshot, multi-process worker concurrency + `database-engineer` Round 2 review + `test_grn_supersession_at_root_transaction_level`).
- **Verification:** `481/481` PHPUnit (`4,990` assertions, `246,873 ms`), `Rem003ASqliteDurabilityAndConcurrencyTest` (`4/4`, `160` assertions, `15,592 ms`), isolated headless Chrome FPO verification (`0` JS errors, `0` horizontal overflow), and `database-engineer` Round 2 read-only review.

### Batch 2B — `REM-003`: Migration Safety, GRN Triggers & Backup/DR Hardening (`OPS-001` / `OPS-003`)
- **Findings Covered:** `AUD-006` (**Owner Dependency Gate:** off-site backup provider selection remains undecided; dependency installation and provider integration deferred), `AUD-008` (`.enc` SHA-256 preflight, `P00-028` source DB identity, `TrackingTokenService::rotateEpoch()` post-restore, local restoration & DR, `OPS-003` runbook), `AUD-009` (update 14 GRN triggers for `'superseded'` & lock `finalized_by`/`is_initial`/`grn_number`), `AUD-020` (`PRODUCTION_MIGRATION_RUNBOOK` `44` migrations + fresh-DB launch + `handleNoPendingMigrations` no-op), `AUD-022` (`commercial_accepted_by`/`dispatch_authorized_by` `RESTRICT` + DB last-admin triggers), `AUD-023` (`P00-026`, `027`, `036`, `038`, `14_000001::down()`), `AUD-030`, and `AUD-021` (`P00-049` memory profiling).
- **Owner Gate:** Off-site backup technology & dependency selection (`AUD-006`).
- **Closure Gate:** File-backed WAL concurrency tests + 44-migration fresh disposable rehearsal (`integrity=ok`, `fk_errors=0`) + clean-host encrypted backup/restore drill + `database-engineer` & `devops-engineer` sign-off.

### Batch 3 — `REM-004`: Financial Correctness & CA-Gated Business Logic (`DTD-014` / `FIN-CF-001`–`005`)
- **Findings Covered:** `AUD-002` (`issueAdjustment` `$autoApply=false`, `DisputeService::resolve()` consent & deadlocks), `AUD-003` (remove `/payments/{payment}/compensate` bypass; 3-stage `RefundRequest` execution), `AUD-004` (signed downward adjustment math), `AUD-011` (Finance SoD, accepted-kg billing, two-party `confirmed` PO cancel, `ca_sop_approved` server validation), `AUD-012` (quarantine vs rejected disposition, block self-finalizable GRNs, 2-step shrinkage approval, `reconcileCommercialVsPhysical()`), `AUD-013` (FPO lot invariant & `FarmerShopController::checkout` GST/shipping), `AUD-025` (idempotency keys, CSPRNG refs, `payment_method` enum, `72h` escalation), and implementing `FIN-CF-001`–`FIN-CF-005`.
- **Hard Gate:** **Explicit Chartered Accountant (CA) Sign-Off** on statutory GST/TDS/TCS, credit/debit-note thresholds, and accounting rules (`DTD-014`).
- **Closure Gate:** Bidirectional financial/ledger regression tests + `business-logic-auditor` & `security-auditor` verification.

### Batch 4 — `REM-005`: Dashboard Completion (`UI-D`/`E`/`F`), UX Fixes, Performance & Mandatory Image Optimization
- **Findings Covered:** `AUD-018` (`buyer-dashboard.blade.php:91` `requirements.create`, `navbar.blade.php:422` Escape key), `AUD-019` (`metricsFor()` `can('view')` & `$from`/`$to`, Buyer dashboard N+1/non-sargable queries), `AUD-027`, `AUD-031` (7 minor controller/service redundancies), & `AUD-032` (Warehouse Team CSV link, FPO staff UI, ARIA/labels/Escape, icon semantics), `DTD-001`–`DTD-004` (`UI-C` visual review + `UI-D` FPO/Farmer + `UI-E` Admin/Finance + `UI-F` 9-role walkthrough), `AUD-017` (visibility-aware polling), `AUD-028` & `AUD-033` (**Mandatory** WebP `<picture>` image optimization `DTD-007`, `Cache-Control: immutable`, unused font removal, `loading="lazy"`), plus **Fleet/TMS Assessment (`DTD-015`)** and **Live Provider Integration Plan (`AUD-016`)**.

---

## Complete 37-Finding Disposition (`AUD-001`–`AUD-037`)

- **Verified Closed (1):** `AUD-001`
- **Batch 1A (`REM-002A` — 5):** `AUD-005`, `AUD-034`, `AUD-035`, `AUD-036`, `AUD-037`
- **Batch 1B (`REM-002B` — 7):** `AUD-010`, `AUD-014`, `AUD-015`, `AUD-016`, `AUD-017` (polling -> Batch 4), `AUD-021` (test gaps; `P00-049` -> Batch 2), `AUD-024`
- **Batch 2 (`REM-003` — 8):** `AUD-006`, `AUD-007`, `AUD-008`, `AUD-009`, `AUD-020`, `AUD-022`, `AUD-023`, `AUD-030`
- **Batch 3 (`REM-004` — 7, CA-Gated):** `AUD-002`, `AUD-003`, `AUD-004`, `AUD-011`, `AUD-012`, `AUD-013`, `AUD-025`
- **Batch 4 (`REM-005` — 7):** `AUD-018`, `AUD-019`, `AUD-027`, `AUD-028`, `AUD-031`, `AUD-032`, `AUD-033`
- **Batch 5 (`REM-006` — 2):** `AUD-026`, `AUD-029`
- **Owner Gates:** `UI-C` visual acceptance, Fleet/TMS scope decision (`DTD-015`), and live API provider selection (`AUD-016`).
- **Closure Gate:** Chrome responsive walkthrough (`390–2560px`), query-count/Lighthouse benchmarks, `frontend-engineer` & `performance-engineer` sign-off.

### Batch 5 — `REM-006`: Production Ops, Documentation, CI, Repository Cleanup & Historical Archival (Phase 16)
- **Findings Covered:** `AUD-026` (`TRUSTED_PROXIES` env, uploads DR, 7-year audit retention), `AUD-029` (28-item Documentation Correction Manifest, complete `.env.example`, `README.md`, `.github/workflows/ci.yml`), and **Mandatory** Phase 16 repository cleanup & archival of the 47 root historical `.md` reports (`DTD-008`).
- **Owner Gate:** Explicit authorization for archival moves & GitHub source upload (`DTD-008`).
- **Closure Gate:** Clean `git status`, passing CI/PHPUnit/Vite build, `documentation-agent` & `devops-engineer` sign-off.

### Batch 6 — `REM-007`: Final Independent Cross-Domain Audit (Phase 15) & Fresh Production Launch
- **Scope:** Full sequential 11-agent pre-launch sign-off (`DTD-011`), fresh production SQLite DB initialization (`APP_ENV=production`, `APP_DEMO_MODE=false`, `DEMO_ADMIN_ENABLED=false`, `DB_FOREIGN_KEYS=true`), backup schedule activation, and explicit Owner **GO**.
- **Post-Launch Track (`REM-008`):** Android application development (strictly after website completion).
