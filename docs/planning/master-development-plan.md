# Master Development Plan — NxtPerson (`K6`–`K13`)

**Current Baseline:** `TASK K5` Handover Synchronization · **Production:** `NO-GO` · **GitHub Push:** Authorized for `handover/k5-portable-development` only.

## 1. Completed Milestones
| ID | Milestone | Status |
| --- | --- | --- |
| `REM-001` / `REM-002A/B/V/C` / `REM-003A` | Security/provider hardening, transaction integrity, FPO SoD, SQLite WAL rehearsal | Completed (historical evidence in root `PHASE_*` / `REM*` reports) |
| `J1`–`J3` | Public Agriculture pages redesign | Completed (visual acceptance pending) |
| `K1`–`K2` | Primary stakeholder dashboards redesign | Completed (visual acceptance pending) |
| `K3` (Batches 1–5) | Secondary workspace redesigns (`91` Class A) | Completed (visual acceptance pending) |
| `K4` | Client feedback `CF-001`–`CF-008`, `OBS-001` audit & UX/API hardening, `OBS-002` `Dilkhush Labana` | Completed & functionally tested (`CF-005` labels reconciled in K5) |
| `K5` | Architecture docs, master plan, safe setup scripts, `.env.example`, AI context, GitHub sync | Complete (`3c7288d`) |
| `K5B` | Final portability verification, clean-checkout rehearsal, full PHPUnit, 6 remaining specialist reviews, complete architecture docs | In progress (push paused pending repo visibility confirmation) |

## 2. Remaining Roadmap (SDLC Order)

| Task | Priority | SDLC Stage | Scope & Mapped Legacy IDs | Key Dependencies / Decisions |
| --- | :---: | --- | --- | --- |
| **K6** | **P0** | Development & Remediation | Security & authorization fixes: `AdminController` `orWhere` search precedence, `PasswordResetController::submitOrgRecovery()`, `GoodsReceiptNotePolicy::finalizePhysical()`, quotation org isolation, PO auth, admin output handling (`AUD-006/008/009/020/022/023/030`) | None — **recommended next task** |
| **K7** | **P0** | Development & Remediation | Financial & business logic correctness: SoD verification, invoice/payment query perf, money precision, idempotency, operational context caching, `REM-003B`, `REM-004` (`AUD-002–004/011–013/025`, `DTD-014`) | CA sign-off on `FIN-CF-001`–`005` |
| **K8** | **P1** | Requirements & Decisions | Policies PDF implementation (when `NxtPerson-Policies-and-Terms-Client-Review (1).pdf` is supplied), distributor data onboarding & `2026_12_23_000001` migration rollout (`OBS-001`, `CR-009`), `OBS-002` LinkedIn URLs, distributor dashboard theme (`Class F`), buyer delivery & PO cancellation policies, `REM-005` | Owner decisions & approved legal PDF |
| **K9** | **P1** | Optimization & Accessibility | FPO/admin gate status contrast, form labelling, image footprint, font drift (`Instrument Sans` vs `Plus Jakarta Sans`/`Caveat`), Hindi/Gujarati vertical label review (`CF-005`), `UI-002` prod caching headers, `REM-006` (`AUD-017/018/019/027/028/031–033`) | None |
| **K10** | **P1** | Testing & Acceptance | Full unsandboxed Chromium/Firefox/WebKit responsive browser verification (360–1440px), owner visual acceptance (`NAV-001`–`003`, `AUTH-001`, `DASH-005`–`007`, `CF-003`–`008`), full PHPUnit run | Browser runtime access + owner review |
| **K11** | **P2** | Hygiene & Docs | Archive legacy preview stubs & obsolete reports (`DTD-008`), reconcile all registers & final architecture diagrams | Owner archival confirmation |
| **K12** | **P1** | Final Audit | Independent 12-agent read-only pre-launch audit | K6–K11 complete |
| **K13** | **P0** | Deployment Prep | Fresh prod DB initialization runbook, off-site backup provider (`OPS-001/003`, `AUD-006`), CI workflow, explicit Owner **GO** (`REM-007`; post-launch Android: `REM-008`) | Explicit Owner GO + CA sign-off |

## 3. Preserved Pending Owner Decisions
1. Distributor dashboard theme (`corporate` vs `agriculture`).
2. Buyer delivery confirmation rules.
3. Confirmed PO cancellation policy.
4. Production demonstration route policy.
5. Legacy preview archival (`DTD-008`).
6. Off-site backup provider (`AUD-006` / `OPS-001`).
7. Approved policy PDF availability (`NxtPerson-Policies-and-Terms-Client-Review (1).pdf`).
8. Verified LinkedIn URL(s) (`OBS-002`).
9. Distributor review DB onboarding & `2026_12_23_000001` migration rollout (`OBS-001` / `CR-009`).
10. CA sign-off on `FIN-CF-001`–`005` (`DTD-014`).
11. Native-speaker review of Hindi/Gujarati `CF-005` vertical labels.
12. Manual visual acceptance across public pages & dashboards.
