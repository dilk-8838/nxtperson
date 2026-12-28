# NxtPerson Agritech — Consolidated 11-Agent Audit Register (`AUDIT-001`–`AUDIT-011`) — Updated Post-`REM-003A`

> [!NOTE]
> **`REM-002A` / `REM-002B` / `REM-002C` / `REM-003A` Remediation Summary (21 Dec 2026):**
> - **Financial Client Baseline:** [financial-client-feedback-register.md](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/docs/nxtperson-agent-context/financial-client-feedback-register.md) (`FIN-CF-001`–`FIN-CF-005` recorded; `NOT CA APPROVED`).
> - **Remediated & Verified (`13` Closed, `3` Partially Resolved):** Closed `AUD-001`, `AUD-005`, `AUD-007` (`REM-003A`: SQLite `WAL` + `FULL` + `busy_timeout=5000` + `foreign_keys=true`, `SqliteSerializedWrite` `BEGIN IMMEDIATE` + bidirectional savepoint/afterCommit sync, `GrnService`/`ShipmentService` ToCToU & supersession fixes, `SqliteBackupService` `VACUUM INTO` snapshot, multi-process concurrency & `database-engineer` Round 2 review + `test_grn_supersession_at_root_transaction_level`), `AUD-010`, `AUD-014`, `AUD-015`, `AUD-016` (UI/controller demo gating; live providers remain Batch 4), `AUD-024`, `AUD-034`, `AUD-035`, `AUD-036`, `AUD-037`, `AUD-038` (including `REM-002C` mandatory two-person FPO exception & weighment discrepancy SoD + isolated headless Chrome verification). Partially resolved: `AUD-011` (financial SoD/billing/PO cancel CA-gated), `AUD-017` (XSS/URL sanitization closed; 4s polling -> Batch 4), `AUD-021` (`REM-002B`/`002V`/`002C`/`003A` negative, SoD, multi-process & root-level SQLite concurrency tests closed; `P00-049` -> `REM-003`). See [master-audit-reconciliation.md](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/docs/nxtperson-agent-context/master-audit-reconciliation.md) for the authoritative `AUD-001`–`AUD-038` status table.
> - **Deferred / Remaining Open (`19` Open, `3` CA-Blocked):** `AUD-002`–`AUD-004`, `AUD-006`, `AUD-008`–`AUD-009`, `AUD-012`–`AUD-013`, `AUD-018`–`AUD-020`, `AUD-022`–`AUD-023`, `AUD-025`–`AUD-033`.

**Date:** 18 December 2026  
**Audit Mode:** Read-only comprehensive review across all 11 existing agents (`orchestrator` + 10 specialists)  
**Baseline:** `446` PHPUnit tests, `446` passed, `0` failed, `4,488` assertions (`php -d memory_limit=512M vendor/bin/phpunit`)  
**GitHub Upload:** **NOT AUTHORIZED**  
**Production Go-Live:** **NO-GO**  
**`P00-049`:** **OPEN** (128M accumulated PHPUnit memory exhaustion remains unexplained)

---

## 1. Participating Agents (`AUDIT-001`–`AUDIT-011`)

| Audit ID | Agent | Role / Domain | Mode |
|---|---|---|---|
| `AUDIT-001` | `orchestrator` | Baseline, Register Reconciliation & Final Consolidation | Read-only |
| `AUDIT-002` | `system-architect` | Architecture, Lifecycle Boundaries, Services & `operationalContext()` | Read-only |
| `AUDIT-003` | `business-logic-auditor` | Finance, Inventory, GRN, Refunds, Disputes & Business Decisions | Read-only |
| `AUDIT-004` | `database-engineer` | SQLite Schema, Triggers, FKs, Migrations & Backup Integrity | Read-only |
| `AUDIT-005` | `security-auditor` | Auth, RBAC, IDOR, Tenant Isolation, Tokens, XSS & Exports | Read-only |
| `AUDIT-006` | `backend-engineer` | Controllers, Policies, Providers, KPIs & Idempotency | Read-only |
| `AUDIT-007` | `frontend-engineer` | Blade Views, Dashboards, Navigation, JS Sinks & Accessibility | Read-only |
| `AUDIT-008` | `performance-engineer` | SQLite Concurrency, Query Counts, Polling, Assets & Memory | Read-only |
| `AUDIT-009` | `devops-engineer` | DR/S3 Dependencies, `OPS-001`/`003`, Env & Production Readiness | Read-only |
| `AUDIT-010` | `qa-engineer` | Test Isolation, Coverage Gaps, Negative/IDOR Matrix & `P00-049` | Read-only |
| `AUDIT-011` | `documentation-agent` | Registers, Runbooks, `.env.example`, CI & Phase 16 Archival Prep | Read-only |

---

## 2. Severity & Module Summary

| Severity | Count | `AUD-*` IDs |
|---|---:|---|
| **Critical** | **6** | `AUD-001`–`AUD-006` |
| **High** | **15** | `AUD-007`–`AUD-021` |
| **Medium** | **8** | `AUD-022`–`AUD-029` |
| **Low** | **4** | `AUD-030`–`AUD-033` |
| **Total** | **33** | **`AUD-001`–`AUD-033`** |

| Module / Domain | Critical | High | Medium | Low | Total |
|---|---:|---:|---:|---:|---:|
| **Auth / RBAC / Offboarding** | 1 | 2 | 1 | 0 | **4** |
| **Finance / Ledger / Disputes (`DTD-014`)** | 3 | 2 | 1 | 0 | **6** |
| **Inventory / GRN / FPO / Logistics** | 1 | 2 | 0 | 0 | **3** |
| **SQLite / Migrations / Backup & DR** | 1 | 4 | 3 | 1 | **9** |
| **Dashboards / Frontend / UI & A11y** | 0 | 3 | 1 | 1 | **5** |
| **Performance / Backend / Assets** | 0 | 1 | 1 | 2 | **4** |
| **QA / Docs / CI / Governance** | 0 | 1 | 1 | 0 | **2** |
| **Total** | **6** | **15** | **8** | **4** | **33** |

---

## 3. Consolidated Findings Register (`AUD-001`–`AUD-033`)

| AUD ID | Severity | Module / Domain | Source Agents | Existing Cross-Ref | Exact Evidence | Recommended Fix Scope |
|---|---|---|---|---|---|---|
| **AUD-001** | **Critical** | Auth / RBAC / Offboarding | `AUDIT-002`, `003`, `005`, `006`, `010` | `P00-044`, `DASH-F010` | `SupplierDashboardController::getOrCreateSupplierOrg` (`:56-87`), `FpoDashboardController::getOrCreateFpoOrg` (`:57-108`), and 4–8 farmer `getFarmerUser()` fallbacks auto-enroll/adopt default orgs or demo users. | Remove all auto-org provisioning/enrollment for authenticated users; gate demo helpers strictly behind `!app()->isProduction() && config('app.demo_mode')` + unauthenticated only. |
| **AUD-002** | **Critical** | Finance / Disputes | `AUDIT-002`, `003`, `005` | `P00-010`, `DTD-014`, Dec 2 & 8 | `FinancialReconciliationService::issueAdjustment()` (`:365,398-401`) defaults `$autoApply=true` (`approved_by === issued_by`); `DisputeService::resolve()` auto-applies/fabricates consent; `Dispute::raiser` relation missing (`null`). | Set `$autoApply=false` default, implement `Dispute::raiser()`, enforce two-party consent & independent approver SoD per CA sign-off (`DTD-014`). |
| **AUD-003** | **Critical** | Finance / Refunds | `AUDIT-002`, `003` | `DTD-014`, Dec 4, 11, 16 | Direct `/payments/{payment}/compensate` bypasses the 3-stage refund initiation → approval → execution (`executed_by`) workflow. | Remove direct compensation bypass; route through `RefundRequest` 3-stage state machine with independent actors. |
| **AUD-004** | **Critical** | Finance / Adjustments | `AUDIT-003` | `DTD-014`, Dec 2 | Downward `pricing_correction`, `calculation_correction`, and `tax_adjustment` always add positively instead of deducting. | Fix signed adjustment math in `FinancialReconciliationService` (integer paise) with bidirectional negative/positive regression tests. |
| **AUD-005** | **Critical** | Inventory / GRN / FPO | `AUDIT-002`, `005`, `010` | `DASH-F003`, `P00-048` | `InventoryLedgerService::postGrnStock()` lacks `assertCompartmentCompatible()` (cross-warehouse `quarantine_compartment_id` IDOR); cross-org FPO IDORs via `reversal`, `retest_of_id`, `fpo_gate_entry_item_id`, `purchase_order_id`. | Enforce `assertCompartmentCompatible()` on all GRN/quarantine postings and strict `fpo_organization_id` ownership checks on FPO foreign keys. |
| **AUD-006** | **Critical** | Backup / DR | `AUDIT-009` | `P00-015`, `DTD-010`, `OPS-003` | `league/flysystem-aws-s3-v3` absent from `composer.lock`, causing `s3` backup replica disk to crash at runtime. | Install `league/flysystem-aws-s3-v3` (with owner dependency approval) or configure verified off-site TLS replica driver. |
| **AUD-007** | **High** | SQLite / Concurrency | `AUDIT-004`, `008`, `009` | `P00-012`, Dec 7 | **[VERIFIED CLOSED — `REM-003A`]** `config/database.php` defaults to `WAL`/`FULL`/`busy_timeout=5000`/`foreign_keys=true`/`DEFERRED`; `SqliteSerializedWrite` (`BEGIN IMMEDIATE` + `Connection::$transactions` & `afterCommit` sync + bounded lock-only retry), `GrnService`/`ShipmentService` ToCToU & supersession fixes, `SqliteBackupService` `VACUUM INTO` snapshot, and multi-process concurrency + `database-engineer` Round 2 review verified ([sqlite-durability-and-concurrency.md](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/docs/nxtperson-agent-context/sqlite-durability-and-concurrency.md)). | Closed in `REM-003A`. |
| **AUD-008** | **High** | Backup / Restore / DR | `AUDIT-002`, `004`, `009` | `P00-015`, `P00-028`, `DTD-010`, `OPS-003` | `SqliteMigrationPreflightService::assertBackupReadiness()` skips SHA-256 on `.enc`; `restoreToTarget()` omits `TrackingTokenService::rotateEpoch()`; manifest omits source DB identity (`P00-028`); `OPS-003` uses `Crypt::encryptString` instead of `NPB1` & lacks `db:sqlite-rpo-check`. | Enforce `.enc` SHA-256 & source DB identity in `.manifest.json`, call `rotateEpoch()` post-restore, and align `OPS-003` env/CLI commands. |
| **AUD-009** | **High** | Database / GRN Triggers | `AUDIT-004` | `P00-002`, `P00-021`, Dec 17 | 14 sibling GRN triggers from `2026_12_03_000007` guard only `finalized` (missing `superseded`); `finalized_by`, `is_initial`, `grn_number` mutable while commercial pending. | Add atomic migration updating all 14 GRN triggers to guard `superseded` and lock `finalized_by`/`is_initial`/`grn_number`. |
| **AUD-010** | **High** | Auth / RBAC / Offboarding | `AUDIT-002`, `005`, `006`, `010` | `P00-009`, `P00-039`–`041`, Dec 19 & 21 | `SupplierOrganization::hasMember` & `FpoOrganization::hasStaffMember` ignore org suspension; `User` org relations omit active pivot filter; `replaceWarehouseOperator` omits active check; suspension leaves active `sessions`/`remember_token`; `/suppliers/{slug}/enquiries` lacks `active`; `EnsureRole` runs after `SubstituteBindings`. | Filter active pivots & org suspension on `User`/org models, purge `sessions`/`remember_token` on suspension, apply `active` to `/suppliers/{slug}/enquiries`, and fix middleware priority. |
| **AUD-011** | **High** | Finance / PO / SoD | `AUDIT-003`, `005`, `006` | `DTD-014`, `P00-010`, Dec 1, 8, 16, 18 | `InvoicePolicy::update` omits `!$invoice->fpo_organization_id`; `CommercialPaymentPolicy::verify` allows all supplier/FPO roles & self-verify; `InvoiceController::generate()` bills ordered qty; unilateral PO cancel on `confirmed` POs; `ca_sop_approved` trusted from client. | Enforce Finance SoD (Dec 16), block self-verification, bill accepted canonical kg only (Dec 1), enforce two-party PO cancel (Dec 18), and remove client `ca_sop_approved` trust. |
| **AUD-012** | **High** | Inventory / GRN | `AUDIT-002`, `003` | `P00-048`, Dec 9, 10, 12, 13, 17 | Quarantine vs rejected stock conflated; GRNs self-finalizable by recorder; 1-step shrinkage bypasses proposal/approval; `reconcileCommercialVsPhysical()` mismatch. | Separate quarantine vs rejected disposition, block GRN self-finalization, require 2-step shrinkage approval, and fix `reconcileCommercialVsPhysical()`. |
| **AUD-013** | **High** | FPO / Farmer Shop | `AUDIT-003` | `DTD-014`, Dec 1 | FPO multi-line overwrite & self-reversal corrupts lot invariant; `FarmerShopController::checkout` hardcodes 5% GST & ₹450 fallback. | Fix FPO lot line-item/reversal invariant and replace hardcoded GST/shipping with server-side config/CA-approved rules. |
| **AUD-014** | **High** | Logistics / PO Scoping | `AUDIT-005`, `006` | `DASH-F016`, `F017` | Unvalidated foreign `warehouse_id` / `logistics_organization_id` injection on Shipments & POs; inconsistent `buyer_organization_id` list scoping. | Validate org/facility ownership & active status on Shipment/PO assignments and standardize tenant list scoping. |
| **AUD-015** | **High** | Public / Offboarding | `AUDIT-002`, `005` | `P00-042`, Dec 5 & 19 | Anonymous `/advisory` defaults `'9876543210'`; `/know-your-soil/book` assigns farmer #1; `soil.report` signed URL mismatch; `OffboardingAuditService::scanAndReassignPending()` lacks org scoping. | Remove hardcoded defaults, fix `soil.report` signed route validation, and org-scope `OffboardingAuditService::scanAndReassignPending()`. |
| **AUD-016** | **High** | Frontend / Demo Gating | `AUDIT-006`, `007`, `009` | `UI-003`, `DASH-F010` | `navbar.blade.php:43-49`, `mobile-drawer.blade.php:259-265,300-307`, `admin-dashboard`, `farmer-dashboard` show unguarded demo banners / mobile Admin persona; 5 `Sample*` providers in `AppServiceProvider`. | Gate all demo UI/personas behind `!app()->isProduction() && config('app.demo_mode')`; replace or explicitly gate `Sample*` providers before launch. |
| **AUD-017** | **High** | Frontend / Security / Perf | `AUDIT-005`, `007`, `008` | — | `realtime-notification-popup.blade.php:229-248,340` unescaped DOM/href sinks; unconditional `setInterval(pollNotifications, 4000)` hammers DB sessions/cache. | Escape DOM text, validate URL schemes (`http(s):`/relative), and replace 4s polling with backoff/visibility-aware polling. |
| **AUD-018** | **High** | Frontend / Navigation | `AUDIT-002`, `007` | `DASH-006`, `NAV-001` | `buyer-dashboard.blade.php:91` broken `requirements.create` CTA (should be `buyer.requirements.create`); `navbar.blade.php:422` Escape key boolean inversion re-opens mobile drawer. | Fix named route to `buyer.requirements.create` and invert mobile drawer Escape boolean guard. |
| **AUD-019** | **High** | Backend / Perf / KPI | `AUDIT-002`, `006`, `008` | `DASH-006`, `007`, `DTD-013` | ~25+ queries + 12 non-sargable `whereMonth`/`whereYear` queries on `BuyerMarketplaceController::dashboard()`; `DashboardMetricsProvider` `$from`/`$to` ignored; missing `can('view')` in Buyer/Supplier `metricsFor()`; hardcoded `$averagePrices`, global `Rating::avg()`, mixed-unit sums, `APMC Terminal Hub` fallback. | Enforce `can('view')` & `$from`/`$to` in `metricsFor()`, replace non-sargable queries with indexed range aggregation, and remove residual fallbacks. |
| **AUD-020** | **High** | Ops / Migration Runbooks | `AUDIT-004`, `009`, `011` | `DTD-009`, `P00-014`, `P00-019` | `PRODUCTION_MIGRATION_RUNBOOK.md` cites `41`/`26` vs `44`/`29` migrations and omits fresh-DB launch; `handleNoPendingMigrations` blocks prod `migrate` without backup. | Update runbooks to `44` migrations + fresh-DB launch; allow safe no-op when zero migrations are pending. |
| **AUD-021** | **High** | QA / Memory (`P00-049`) | `AUDIT-001`, `010` | `DTD-006`, `P00-049` | `phpunit.xml:34-35` sets `APP_DEMO_MODE=true` & `DEMO_ADMIN_ENABLED=true`; untested deactivated `GET`, cross-org IDORs, `POST 403`, multi-role `operationalContext()`, `:memory:` WAL concurrency, `PhaseEEnterpriseUiAndSecurityTest` masked `422`; **`P00-049` 128M accumulated suite OOM remains unexplained**. | Add negative/SoD/IDOR/`APP_DEMO_MODE=false` tests, file-backed WAL concurrency tests, and profile PHPUnit memory accumulation (`P00-049`). |
| **AUD-022** | **Medium** | Database / FKs & Triggers | `AUDIT-004` | `P00-005`, `P00-029`, `P00-040` | `commercial_accepted_by` & `dispatch_authorized_by` use `ON DELETE SET NULL`; `supplier_members`/`fpo_members` lack DB last-admin triggers. | Convert actor FKs to `ON DELETE RESTRICT` and add DB-level last-admin triggers. |
| **AUD-023** | **Medium** | Migrations / Rollback | `AUDIT-004`, `009` | `P00-026`, `027`, `036`, `038`, `DTD-009` | `08_000006::down()` drops `delivery_evidences` triggers without row check; non-helper precheck throw leaves `migration_commit_receipts` stuck `in_progress`; `14_000001::down()` weakens `RESTRICT->CASCADE`; `08_000007::down()` unrollbackable; 14 older migrations unguarded. | Add `delivery_evidences` row guard, clean `in_progress` receipt on precheck throw, harden `14_000001::down()`, and enforce backup-restore-over-rollback runbook. |
| **AUD-024** | **Medium** | Security / Exports / Tokens | `AUDIT-005`, `010` | `DASH-F018`, Dec 5 & 6 | Non-prod `PREVIEW_ADMIN_KEY` skips `Hash::check`; `TrackingTokenService` cache key omits generation; DomPDF `isRemoteEnabled`; CSV `$safeCell` only checks `$str[0]` (misses leading whitespace/newlines). | Include token generation in cache key, disable DomPDF `isRemoteEnabled`, and sanitize leading whitespace/newlines in CSV `$safeCell`. |
| **AUD-025** | **Medium** | Backend / Business Rules | `AUDIT-003`, `006` | `DTD-014`, Dec 21 | Missing `idempotency_key`/`rand(1000,9999)`/`₹0` reserve; `order-detail.blade.php` invalid `payment_method` enum; `declared_net_weight_per_unit_kg` gaps; 72h escalation vs 7-day PO auto-expiry & unlogged admin bypasses; org status leaks. | Enforce idempotency keys/CSPRNG refs, align enums & 72h escalation (no auto-expiry/approval), and audit admin overrides. |
| **AUD-026** | **Medium** | Ops / Proxies / Retention | `AUDIT-009` | `AUTH-003`, Dec 21 | `bootstrap/app.php` hardcodes loopback `trustProxies`; local file uploads excluded from DR; 14-day audit log purge conflicts with 7-year retention. | Externalize `TRUSTED_PROXIES` via env, include evidence uploads in DR, and enforce 7-year retention for audit logs. |
| **AUD-027** | **Medium** | Frontend / UI & A11y | `AUDIT-007` | `DASH-F018`, `DTD-001`–`004` | Warehouse Team tab `:798` links to `type=balances` Export CSV; `Enterprise Portal` visibility mismatch; `farmer/home` & `farmer-dashboard` residual hardcoded strings (`+2.1%`, `Suresh Patel`, `18.5 Acres`); stale Batch 3 banner in `fpo-dashboard`; missing `<label>`/`aria-label`, modal ARIA/Escape, `confirm()` parity. | Fix Warehouse Team CSV/hide, remove hardcoded farmer strings & stale FPO banner, and add ARIA/label/Escape fixes. |
| **AUD-028** | **Medium** | Performance / Assets / Cache | `AUDIT-008` | `UI-002`, `DTD-007`, `DASH-F014` | Duplicate `$poIds` plucks & unbounded `whereIn`; unbounded `InventoryLotBalance::get()`, uncached catalog, `markAllNotificationsRead` hydration; unused Vite `Instrument Sans` + Google Fonts CDN; missing `Cache-Control: immutable`; unoptimized `hero_farm.jpg`, `irrigation-tools.jpg`, `farm_vision.jpg`, `banana.jpg`. | Chunk/deduplicate queries, add WebP `<picture>` variants, configure `Cache-Control: immutable` for `/build/assets/*`, and remove unused fonts. |
| **AUD-029** | **Medium** | Docs / Registers / CI | `AUDIT-001`, `009`, `011` | `DTD-006`, `008`, `P00-040`–`049` | 28-item Documentation Correction Manifest across `DTD`, `checkpoint.md`, `phase-00-findings.md`, `client-feedback-register.md`, `dashboard-enhancement-register.md`; incomplete `.env.example`; stock `README.md`; missing `.github/workflows/ci.yml`. | Apply 28-item doc manifest, complete `.env.example`, add CI workflow, and prepare Phase 16 archival manifest for 47 root `.md` reports. |
| **AUD-030** | **Low** | Database Hygiene | `AUDIT-004` | `DTD-009` | Minor schema/index hygiene notes (`DB-AUD-09`). | Resolve during SQLite remediation batch. |
| **AUD-031** | **Low** | Backend Hygiene | `AUDIT-006` | — | 7 minor controller/service redundancies. | Clean up incrementally without behavior change. |
| **AUD-032** | **Low** | Frontend Polish | `AUDIT-007` | — | Misused `<x-icon name="info">` close buttons, `1024` vs `1280` hover mismatch, `$qa->user->id` null-safety, layout Eloquent query. | Fix icon semantics, hover breakpoint, `?->` null-safety, and move layout query to provider/composer. |
| **AUD-033** | **Low** | Perf / Ops Polish | `AUDIT-008`, `009` | `DTD-007` | Missing `loading="lazy"`, sync admin notify loop, `public/.htaccess` caching, UTC tier cutoffs. | Add `loading="lazy"`, queue/chunk admin notifications, configure `.htaccess`/server cache headers, and align timezone handling. |

---

## 4. Prioritized Remediation Roadmap & Readiness

- **Batch 1 — Pre-GitHub Hygiene & Safe Code Blockers:** Apply 28-item doc manifest (`AUD-029`), complete `.env.example`, verify `.gitignore`, fix `requirements.create` & Escape key (`AUD-018`), fix DOM XSS & 4s polling (`AUD-017`), gate demo banners/personas (`AUD-016`), prepare Phase 16 archival manifest for 47 root `.md` reports (`DTD-008`).
- **Batch 2 — Critical Security, Tenant Isolation & Auth/Offboarding:** Fix `AUD-001`, `AUD-005`, `AUD-010`, `AUD-014`, `AUD-015`, `AUD-024`, plus full `APP_DEMO_MODE=false` negative/IDOR/`POST 403` regression suite (`AUD-021`).
- **Batch 3 — SQLite Durability, Migration Safety & Backup/DR (`OPS-001`/`003`):** Fix `AUD-007`, `AUD-006` (owner dependency gate), `AUD-008`, `AUD-009`, `AUD-020`, `AUD-022`, `AUD-023`, and `P00-049` memory profiling (`AUD-021`).
- **Batch 4 — Business Logic & Financial SoD (`DTD-014` — Owner + CA Gated):** Fix `AUD-002`, `AUD-003`, `AUD-004`, `AUD-011`, `AUD-012`, `AUD-013`, `AUD-025` after explicit owner + CA sign-off.
- **Batch 5 — Dashboard Completion, A11y, Performance & Production Ops:** Fix `AUD-019`, `AUD-027`, `AUD-028`, `AUD-026`, `AUD-030`–`033`, `UI-D`/`E`/`F` (`DTD-002`–`004`), CI workflow (`AUD-029`).

---

## 5. Consolidated Owner Decisions Required

1. **GitHub Source Upload & Phase 16 Root `.md` Disposition (`DTD-008`):** Authorize GitHub push (after secret/DB hygiene) and approve archiving vs keeping/excluding the 47 root historical `.md` reports.
2. **Financial & CA Approval Matrix (`DTD-014` / `P00-010` — 8-Row Matrix):** Confirm CA-signed rules for `issueAdjustment` `$autoApply`, Level-3 credit-note approver, 3-stage refund execution replacing `/compensate`, downward adjustment sign fix, GST/shipping (`FarmerShopController::checkout`), write-offs, settlements, commissions, and inventory valuation.
3. **Demo / Sample Providers & Seed Handling (`AUD-016` / `DASH-F010`):** Confirm whether `Sample*` Weather, Mandi, AI Diagnostic, Grading, and Pricing providers are replaced with live contracts pre-launch or explicitly gated/disabled in production.
4. **Dependency Approval (`AUD-006`):** Authorize installing `league/flysystem-aws-s3-v3` or specify alternative off-site TLS backup target.
5. **Distributor Domain Model (`DASH-F005`):** Confirm permanently whether Distributor remains a Supplier-backed profile (`users.role === 'distributor'`) or becomes a separate tenant org type.
6. **Logistics Fleet / TMS Scope (`DTD-015`):** Confirm vehicles, drivers, routes, and live GPS remain deferred post-launch.
7. **Dashboard UI Scope (`DTD-001`–`004`):** Complete `UI-C` visual review and confirm whether `UI-D` (FPO/Farmer), `UI-E` (Admin/Finance), and `UI-F` (9-role walkthrough) are required pre-launch or deferred.
8. **Warehouse `manageStaff` vs `operate` (`P00-048` / `AUD-012`):** Confirm two-step shrinkage/unit-conversion proposal-and-approval boundaries.
9. **Org-Level vs Platform-Level Finance Separation (`DASH-004`):** Confirm tenant CFO/approver vs Platform Admin oversight boundaries.
