# NxtPerson Agritech — Dashboard Enhancement Register & Master Plan (`DASH-000`)

**Created:** 14 December 2026  
**Status:** Planning Complete — **Awaiting Explicit Owner Approval Before `DASH-001`**  
**Release Posture:** **`OPS-001` Open | Batch E (`P00-010`) Pending Owner/CA Decisions | Production NO-GO**  
**Preserved Baseline:** `CF-001`, `CF-002` (Owner-Accepted); `NAV-001`, `NAV-002`, `NAV-003`, `AUTH-001` (Implemented — Pending Visual Acceptance); `UI-002` (Root Cause Documented — Production Caching Pending).  
**Git `HEAD`:** `fb49488c3935a3aaaed44c4635e47d42e3f29090`

---

## Classification Legend
- **IMPLEMENTED** — Functional backend and accessible dashboard UI.
- **UI MISSING** — Backend/routes/services exist; dedicated dashboard interface is missing.
- **PARTIAL** — Core backend or basic UI exists, but workflow/reporting/UX is incomplete.
- **MISSING** — Requires new backend and/or frontend development.
- **DEMO ONLY** — Simulated, sample, or hardcoded data/notices (must be replaced/flagged before launch).
- **APPROVAL REQUIRED** — Blocked pending explicit owner or business decision.
- **NOT CA APPROVED** — Financial functionality lacking documented Chartered Accountant (CA) approval.

---

## A. Dashboard Capability Matrix (All 9 Stakeholder Workspaces)

### 1. Farmer (`/farmer/dashboard`, layout: `farmer-app.blade.php` + `<x-navbar />`)
- **Existing Views/Controllers:** `farmer-dashboard`, `farmer-lots-*`, `farmer-lot-edit`, `sell-produce`, `advisory-*`, `soil-testing`, `weather-*`, `satellite-*`, `mandi-*`, `crop-detail`, `profile`; `FarmerDashboardController`, `FarmerAppController`, `FarmerCropController`, `FarmerCropInfoController`, `FarmerMyFarmController`, `FarmerShopController`, `FarmerAdvisoryController`, `ProduceLotController`, `KrishiCharchaController`, `SoilTestRequestController`, `AdvisoryController`.
- **Capabilities:**
  - Farm overview, profiles, land records, crop/cultivation: **PARTIAL** (exists across sub-pages; lacks unified KPI overview/charts).
  - Produce listings, buyer offers/reservations, sales/orders: **IMPLEMENTED** (basic views; needs unified pipeline & filters).
  - Input purchases, cart & order history: **PARTIAL** (`FarmerShopController` + cart exist; purchase history analytics missing).
  - Earnings & payment history: **UI MISSING / NOT CA APPROVED** (payments/invoices exist in backend, no farmer earnings ledger/summary or CA sign-off).
  - Advisory, soil testing, Charcha, documents, notifications: **PARTIAL** (functional flows; needs unified alerts/empty states).
  - Weather, Mandi prices, NDVI / Satellite field health: **DEMO ONLY** (`GujaratSampleWeatherProvider`, `GujaratApmcSeededProvider`, `SampleAiCropDiagnosticEngine`, `SampleProduceGradingProvider`, `SampleProducePricingProvider` bound in `AppServiceProvider`).
- **DB Changes:** None required for MVP overview; optional saved filter/view prefs post-launch.
- **Owner/CA Blockers:** Earnings/settlement disclosures (**NOT CA APPROVED**); live Weather/Mandi/AI provider contracts (**APPROVAL REQUIRED**).

### 2. Buyer / Exporter (`/buyer/dashboard`, view: `buyer-dashboard.blade.php`, `52 KB`)
- **Existing Views/Controllers:** `buyer-dashboard`, `buyer-marketplace`, `buyer-lot-detail`, `buyer-requirement-*`, `buyer-notifications`, `rfq-*`, `quotation-*`, `invoice*`, `enterprise/grn-show`, `enterprise/return-show`, `enterprise/shipment-show`, `enterprise/dispute*`; `BuyerMarketplaceController`, `BuyerRequirementController`, `RfqController`, `QuotationController`, `PurchaseOrderController`, `GrnController`, `ReturnController`, `ShipmentController`, `InvoiceController`, `CommercialPaymentController`, `DisputeController`.
- **Capabilities:**
  - Procurement overview, RFQs, quotations, POs, bulk requirements: **PARTIAL** (individual workflows exist; dashboard needs unified pipeline KPIs, charts, filters, date ranges).
  - Supplier management, org & staff lifecycle: **PARTIAL** (`EnterprisePortalController` + Task 015/016 lifecycle endpoints exist; UI for Buyer member management missing on Buyer dashboard).
  - Quality inspections, GRNs, rejected goods & returns, shipment tracking, disputes: **PARTIAL** (detail views exist; Buyer dashboard lacks consolidated tables/queues).
  - Invoices, payments, refunds, adjustments: **PARTIAL / NOT CA APPROVED** (backend exists; Batch E `P00-010` pending; no CA sign-off).
  - Procurement expenditure & performance reports/exports: **MISSING** (no CSV/PDF spend reports).
- **DB Changes:** None for MVP reuse.

### 3. Supplier (`/supplier/dashboard`, view: `supplier-dashboard.blade.php`, `28 KB`)
- **Existing Views/Controllers:** `supplier-dashboard`, `supplier-products`, `supplier-product-create`, `supplier-product-edit`, `supplier-directory-*`, `rfq-seller-index`, `quotation-*`; `SupplierDashboardController`, `SupplierProductController`, `RfqController`, `QuotationController`, `PurchaseOrderController`.
- **Capabilities:**
  - Product catalogue, specs, pricing, stock availability: **IMPLEMENTED** (needs KPI summary & low-stock alerts).
  - Incoming orders, acceptance, fulfilment, dispatch tracking: **PARTIAL** (PO/shipment backend exists; Supplier dashboard lacks unified order queue & dispatch UI).
  - Buyer relationships & sales performance reports: **MISSING**.
  - Invoices, receivables, payments, refunds, adjustments: **UI MISSING / NOT CA APPROVED**.
  - Org & staff management: **IMPLEMENTED** (Task 015/016 deactivation/reactivation UI present).
- **DB Changes:** None for MVP reuse.

### 4. FPO (`/fpo/dashboard`, view: `fpo-dashboard.blade.php`, `28 KB`)
- **Existing Views/Controllers:** `fpo-dashboard`, `fpo-collective-*`, `fpo-gate-*` (`fpo-gate-entry-detail` is `81 KB`), `fpo-exceptions-index`, `fpo-reconciliation`, `fpo-weightment-slip`; `FpoDashboardController`, `FpoAggregationController`, `FpoGateEntryController`, `FpoGateExitController`, `FpoWeightmentController`, `FpoQualityTestingController`, `FpoInventoryPostingController`, `FpoApprovalController`, `FpoExceptionController`, `FpoReportController`.
- **Capabilities:**
  - Farmer membership management & collective operations: **IMPLEMENTED** (basic UI; needs dashboard KPIs/charts).
  - Staff & operational roles lifecycle UI: **UI MISSING** (backend `fpo.staff-members.status` endpoint exists from Task 015; no UI table in `fpo-dashboard.blade.php`).
  - Produce collection, aggregation, lots, quality grading, gate entries/exits, weightment, reconciliation: **IMPLEMENTED / PARTIAL** (extensive backend & gate views; main FPO dashboard under-exposes them).
  - Buyer offers, POs, collective listings: **PARTIAL**.
  - Dispatch/logistics & farmer contributions: **PARTIAL**.
  - Financial records & farmer settlements: **MISSING / NOT CA APPROVED** (settlement rules require CA approval).
  - Aggregation performance reports/exports: **PARTIAL** (`FpoReportController` exists; needs unified overview & CSV export).
- **DB Changes:** None for MVP UI exposure.

### 5. Logistics (Current: shared `/enterprise` — `pages/enterprise/organizations.blade.php`)
- **Existing Backend:** `Shipment`, `ShipmentController` (`store`, `show`, `markArrived`, `uploadEvidence`, `streamEvidence`), `DeliveryEvidenceController`, `LogisticsOrganization`, `LogisticsMember`, `LogisticsOrganizationPolicy`, `EnterprisePortalController`.
- **Capabilities:**
  - Dedicated Logistics dashboard: **MISSING** (currently falls back to shared `/enterprise`).
  - Active shipment overview, assigned consignments, pending pickups, list/filter view (`shipments.index`): **UI MISSING**.
  - Shipment lifecycle, arrival-at-gate, delivery evidence upload/stream: **IMPLEMENTED** (per-shipment detail view only).
  - Schedules, delayed/failed/damaged exceptions & delivery performance reports: **MISSING**.
  - Logistics org & staff management UI: **UI MISSING** (backend `enterprise.logistics-orgs.members.status` exists from Task 015).
  - **Transport Management (vehicles, drivers, route assignments):** **MISSING** (no tables/models exist — **APPROVAL REQUIRED** before modeling).
- **DB Changes:** None for MVP Logistics dashboard using existing `shipments`; new tables required only if fleet/driver/route TMS is approved.

### 6. Warehouse (Current: `/enterprise/warehouses/{id}` — `pages/enterprise/warehouse-show.blade.php`, `17 KB`)
- **Existing Backend:** `Warehouse`, `WarehouseCompartment`, `WarehouseStaffMembership`, `InventoryLotBalance`, `InventoryLedgerService`, `GrnController`, `ReturnController`, `EnterprisePortalController`, `WarehousePolicy`.
- **Capabilities:**
  - Facility config, compartments, quarantine zones, staff assign/deactivate/reactivate: **IMPLEMENTED** (Task 015).
  - Facility selector across multiple warehouses: **UI MISSING** (direct URL per warehouse only).
  - Capacity & utilization KPIs/charts, low-stock alerts, operational overview: **MISSING**.
  - Active lot balances, available vs reserved stock: **PARTIAL** (balances shown; reserved vs available breakdown & filters incomplete).
  - Incoming consignments, GRNs, QA inspections, outbound dispatches: **UI MISSING** (backend exists in `GrnController`/`ShipmentController`, not surfaced on Warehouse dashboard).
  - Stock transfers, quarantine release, shrinkage, unit conversions: **IMPLEMENTED** (backend services & endpoints exist; needs cleaner task/history UI).
  - Stock movement history / immutable inventory ledger viewer & exports: **UI MISSING**.
- **DB Changes:** None required for MVP reuse.

### 7. Finance (Current: shared `/enterprise` + `/invoices` — `pages/invoices-index.blade.php`, `invoice-detail.blade.php`)
- **Existing Backend:** `Invoice`, `CommercialPayment`, `PaymentAllocation`, `InvoiceAdjustment`, `RefundRequest`, `Dispute`, `FinancialReconciliationService`, `FinanceEnterpriseController`, `InvoiceController`, `CommercialPaymentController`, `DisputeController`.
- **Capabilities:**
  - Dedicated Finance dashboard: **MISSING** (currently falls back to shared `/enterprise`; primary CTA points to `/invoices`).
  - Issued/received invoices, payment history, allocations, refund requests, adjustments, dispute settlements: **PARTIAL / NOT CA APPROVED** (workflows exist in backend; Batch E `P00-010` pending; no CA sign-off).
  - Org-level vs Platform-level finance separation: **APPROVAL REQUIRED** (must separate tenant CFO/approver views from Platform Admin oversight).
  - Financial overview KPIs, receivables/payables aging, reconciliation summary, exports: **MISSING / NOT CA APPROVED**.
  - GST/taxation, write-offs, escrow/settlement, Level-3 credit-note approver, 3-stage execution (`executed_by`): **APPROVAL REQUIRED / NOT CA APPROVED**.
- **DB Changes:** Deferred to Batch E after owner + CA sign-off.

### 8. Distributor (Current: alias sharing `/supplier/dashboard`)
- **Codebase Reality:** `users.role = 'distributor'` shares `role:supplier,distributor` routes (`routes/web.php:336`) and `SupplierDashboardController` / `SupplierProductController`. Public directory exists (`DistributorController`, `distributors-directory.blade.php`, `admin-distributors.blade.php`).
- **Capabilities:**
  - Distinct Distributor business role/permissions: **APPROVAL REQUIRED** (currently an alias of Supplier).
  - Catalogue, pricing, stock, orders, staff mgmt: **IMPLEMENTED (via Supplier reuse)**.
  - Distinct distribution pricing tiers, secondary buyer/retailer relations, distribution-specific reporting: **MISSING / APPROVAL REQUIRED**.
- **Recommendation:** Do **not** invent new distributor permissions. Confirm with owner whether Distributor remains a Supplier-backed profile variant or becomes a separate tenant org type (`distributor_organizations`).

### 9. Administrator (`/admin`, view: `admin-dashboard.blade.php`, `27 KB`)
- **Existing Views/Controllers:** `admin-dashboard`, `admin-users`, `admin-buyers`, `admin-suppliers`, `admin-fpos`, `admin-distributors`, `admin-products`, `admin-produce-*`, `admin-ratings-*`, `admin-enterprise`, `admin-gate-operations`; `AdminController`, `AdminEnterpriseController`, `AdminProduceController`, `AdminRatingController`, `AdminGateOperationsController`.
- **Capabilities:**
  - Platform overview, user/org verification, products, produce, ratings, gate ops, enterprise oversight, outbox retries: **PARTIAL** (many sub-pages exist, lacks unified executive KPIs, charts, global search, and consolidated escalation queue).
  - Security & offboarding audit viewer (`membership_offboarding_audit_logs`): **UI MISSING** (table exists from Task 016; no admin UI viewer).
  - Backup/restore & RPO status, system health dashboard: **UI MISSING** (`SqliteBackupService`/`SqliteRpoCheckCommand` exist in CLI; no admin read-only status panel).
  - Authorized financial oversight & platform reports: **PARTIAL / NOT CA APPROVED**.
  - Demo banner present on `admin-dashboard.blade.php:28-32`: **DEMO ONLY** (must gate cleanly in production).
- **DB Changes:** None required for MVP UI exposure.

### Additional Existing Operational Roles / Specialized Workspaces
- **Buyer org roles:** `owner`, `admin`, `manager`, `procurement_officer`, `finance_approver`, `staff`
- **Logistics org roles:** `owner`, `admin`, `manager`, `logistics_coordinator`, `dispatcher`, `staff`
- **Warehouse facility roles:** `warehouse_manager`, `weighbridge_clerk`, `quality_analyst`, `receiving_clerk`, `inventory_controller`
- **Supplier org roles:** `owner`, `manager`, `sales_rep`, `operations`
- **FPO org roles:** `admin`, `board_director`, `ceo`, `staff` (plus `fpo-gate-dashboard.blade.php` specialized workspace)

---

## B. Shared Dashboard Architecture (`DASH-001`)

Built strictly on existing **Laravel + Blade + Tailwind CSS + Vite + `<x-navbar />`** (zero new frontend frameworks; clean API-ready service/resource layer for future Android integration):
- **Layout:** `resources/views/layouts/dashboard.blade.php` extending `layouts.app` (preserving shared `<x-navbar />`, logo → `/`, `Home`/`My Dashboard` → `authorizedDashboardUrl()`, `#nav-account-dropdown`, `More ▾`, and mobile drawer).
- **Collapsible Role-Specific Sidebar:** Driven by a single `config/dashboards.php` registry gated by `operationalContext()` + policy checks (never relying on UI hiding for security).
- **Reusable Blade Components (`resources/views/components/dashboard/`):**
  - `shell.blade.php` (sidebar + breadcrumb + role/org header + org/facility selector slot)
  - `kpi-card.blade.php` (value, label, subtitle, trend badge only when DB-backed, empty fallback)
  - `chart-card.blade.php` (server-supplied JSON datasets; zero hardcoded series)
  - `data-table.blade.php` (search, filter, sort, pagination, accessible headers, empty/error states)
  - `quick-actions.blade.php`, `task-queue.blade.php`, `activity-feed.blade.php`, `status-badge.blade.php`, `empty-state.blade.php`, `date-range-filter.blade.php`.
- **Data Integrity Rules:** Every KPI must have a documented Eloquent query source, org/facility scope, and status filter. Zero fake percentages, revenue figures, ratings, or escrow/settlement claims.

---

## C. Persistent Dashboard Findings Register

| ID | Description | Affected Roles | Severity / Priority | Status | Dependencies / Decisions | Acceptance Criteria |
|---|---|---|---|---|---|---|
| **DASH-F001** | No reusable dashboard shell/design system (`layouts/dashboard.blade.php` & components). | All 9 | High / P1 | **Implemented — Pending Visual Acceptance** *(DASH-001)* | None | Single shared shell & 18 components created; Warehouse integrated as first reference. Roll out to remaining roles after owner visual acceptance. |
| **DASH-F002** | Logistics lacks a dedicated dashboard & `shipments.index` listing route. | Logistics | High / P1 | **UI MISSING** | Optional TMS approval | Logistics sees assigned shipments, lifecycle updates, evidence & exceptions. |
| **DASH-F003** | Warehouse workspace is config/staff-heavy; lacks capacity KPIs, lot balance breakdown, GRN/dispatch queues & ledger viewer. | Warehouse | High / P1 | **PARTIAL** | None | Complete operational overview using existing `InventoryLedgerService` & `GrnController`. |
| **DASH-F004** | Finance lacks a dedicated dashboard separating org-level finance vs platform-level oversight. | Finance, Admin | Critical / P1 | **UI MISSING / NOT CA APPROVED** | Batch E (`P00-010`) + **CA Approval** | Approved financial metrics/queues only; zero unapproved tax/write-off/escrow logic. |
| **DASH-F005** | Distributor is an alias of Supplier with no confirmed distinct business rules or permissions. | Distributor | Medium / P2 | **APPROVAL REQUIRED** | Owner decision | Owner confirms Supplier-variant vs distinct org type before building dedicated flows. |
| **DASH-F006** | `fpo-dashboard.blade.php` lacks UI for existing `fpo.staff-members.status` lifecycle endpoint. | FPO | Medium / P2 | **UI MISSING** | None | Authorized FPO admins can view, deactivate & reactivate staff via UI. |
| **DASH-F007** | Buyer dashboard lacks inline org member management UI, consolidated GRN/return/dispute/spend views. | Buyer | Medium / P2 | **PARTIAL** | None | Unified procurement pipeline + member management + real DB KPIs. |
| **DASH-F008** | Supplier dashboard lacks incoming order queue, dispatch tracking & invoice/receivable summary. | Supplier | Medium / P2 | **PARTIAL / NOT CA APPROVED** | CA approval for financial widgets | Full order-to-dispatch workflow exposed from existing controllers. |
| **DASH-F009** | Admin dashboard lacks read-only viewers for `membership_offboarding_audit_logs` & backup/RPO status. | Admin | High / P1 | **UI MISSING** | `P00-049` (Batch G) | Read-only audit log + backup manifest/RPO health visible to Platform Admin only. |
| **DASH-F010** | Sample/simulated providers (`Weather`, `Mandi`, `AI Diagnostic`, `Grading`, `Pricing`) & demo banners in dashboards. | Farmer, Admin | High / P1 | **DEMO ONLY** | Live provider decisions | Clearly labeled as simulated in non-prod; replaced or gated before production launch. |
| **DASH-F011** | No transport fleet tables (vehicles, drivers, routes) for full Logistics TMS. | Logistics | Low / P3 | **MISSING** | **APPROVAL REQUIRED** | Scoped separately as post-launch or approved extension. |
| **DASH-F012** | No CSV/PDF export layer for KPI/procurement/inventory/financial reports. | All | Medium / P2 | **MISSING** | CA sign-off for financial exports | Tenant-scoped exports matching exact on-screen query filters. |
| **DASH-F013** | Remaining `NAV-001`, `NAV-002`, `NAV-003`, `AUTH-001` owner visual acceptance & `Financial Operations` bbox check. | All | Medium / P1 | **PENDING ACCEPTANCE** | Owner browser review | Zero overlaps at 390–2560px & 100/125/150% zoom. |
| **DASH-F014** | `UI-002` prod asset caching (`Cache-Control: immutable`) & single-threaded Windows preview server. | All | Medium / P2 | **OPEN (OPS)** | Production server setup | Real web server (Nginx/Apache/Caddy) serves `/build/assets/*` with immutable headers. |

---

## D. Implementation Roadmap (`DASH-001` through `DASH-011`)

*Estimated effort = active focused implementation time (excluding owner/CA wait time).*

| Batch | Scope | Key Dependencies | Backend / DB Changes | Pre-Launch Essential vs Post-Launch | Est. Effort |
|---|---|---|---|---|---|
| **DASH-001** | Shared dashboard design system (`layouts/dashboard.blade.php`, `config/dashboards.php`, reusable Blade KPI/table/chart/queue components) | Owner approval of `DASH-000` | Config only; zero DB changes | **Essential** | **Implemented — Pending Visual Acceptance** |
| **DASH-002** | Warehouse dashboard (facility selector, capacity KPIs, lot balances, GRN/return/dispatch queues, ledger viewer, alerts) | `DASH-001` | Read-only query helpers; zero DB changes | **Essential** | 2–3 days |
| **DASH-003** | Logistics dashboard (`shipments.index`, active consignments, status/evidence queue, exceptions, staff UI) | `DASH-001` | Add `shipments.index` + org staff UI; TMS vehicles/drivers **post-launch** | **Essential** (TMS optional) | 2–3 days |
| **DASH-004** | Finance dashboard (org vs platform separation, invoices, payments, allocations, refunds, reconciliation) | `DASH-001` + **Batch E (`P00-010`) + CA approval** | Per approved Batch E spec only | **Essential (gated)** | 3–4 days |
| **DASH-005** | Distributor dashboard (dedicated UI or Supplier-variant based on owner decision) | `DASH-001` + **Owner Decision** | Reuse Supplier unless separate org type approved | **Essential (if approved)** | 1–3 days |
| **DASH-006** | Buyer / Exporter dashboard (KPIs, RFQ/PO pipeline, GRN/return/dispute queues, org member UI, exports) | `DASH-001` | Read-only KPI queries + CSV export | **Essential** | 2–3 days |
| **DASH-007** | Supplier dashboard (KPIs, catalogue alerts, incoming orders, dispatch tracking, buyer list, receivables) | `DASH-001` (finance widgets gated by CA) | Read-only KPI queries + order queue | **Essential** | 2 days |
| **DASH-008** | FPO dashboard (KPIs, staff lifecycle UI, collective/gate summary, farmer contribution reports) | `DASH-001` | Expose `fpo.staff-members.status` UI + aggregation KPIs | **Essential** (settlements CA-gated) | 2 days |
| **DASH-009** | Farmer dashboard (unified overview preserving `NAV-002` sub-nav & mobile bottom dock, lots/offers/orders, advisories) | `DASH-001` | Read-only KPI queries; live Weather/Mandi **approval-gated** | **Essential** | 2 days |
| **DASH-010** | Administrator dashboard (platform KPIs, escalation queue, `membership_offboarding_audit_logs` viewer, backup/RPO status) | `DASH-001` + `P00-049` (Batch G) | Read-only audit & backup status controllers | **Essential** | 2–3 days |
| **DASH-011** | Integrated testing, Chrome bounding-box visual acceptance (390–2560px + zoom), accessibility & KPI accuracy audit | `DASH-001`–`DASH-010` | Focused + full PHPUnit (`-d memory_limit=512M`) | **Essential** | 2 days |

**Total Estimated Active Effort:** **21–29 working days** (sequential quota-efficient batching; `DASH-004` Finance proceeds only after Batch E + CA approval).

---

## E. Project Impact & Sequencing
1. **Batch E (`P00-010`) & CA Approvals:** Gate `DASH-004` (Finance) and financial KPI widgets across Farmer/Buyer/Supplier/FPO/Admin. Do **not** build unapproved financial logic inside dashboard UI batches.
2. **Full Website Re-Audit & `DASH-011`:** Run the final security/data-integrity re-audit **after** `DASH-001`–`DASH-010` are integrated so new dashboard queries/endpoints are covered once rather than twice.
3. **`OPS-001`, `P00-049`, Repo Cleanup & Image Optimization:** Keep `P00-049` (128M backup memory limit) and `UI-002` (Nginx/Apache/Caddy `Cache-Control: immutable`) in pre-launch Ops (`Batch G`). Defer image optimization & repo cleanup until after `DASH-010` to avoid churn.
4. **Future Android App:** Design KPI/list query services cleanly behind typed PHP service classes so JSON API Resources can wrap them later without rewriting business logic.
5. **Production Launch:** Remains **NO-GO** until `OPS-001`, Batch E/CA approvals, `DASH-011`, and final owner GO/NO-GO are completed on a fresh production database.


---

## E. `DASH-001R` + `DASH-002` Implementation Status (14 December 2026)

- **`AUTH-002`:** Owner-Accepted.
- **`DASH-001`:** Functionally accepted by owner; visual design elevated in **`DASH-001R`** (Shopify Admin-inspired NxtPerson SaaS shell, strictly scoped to authenticated dashboards; public website untouched).
- **`DASH-001R`:** Implemented — **Pending Owner Visual Acceptance**. Upgraded `layouts/dashboard.blade.php` and 11 core `<x-dashboard.*>` components (`page-header`, `kpi-card`, `data-table`, `status-badge`, `empty-state`, `alert-banner`, `section-header`, `quick-actions`, `task-queue`, `activity-feed`, `chart-card`).
- **`DASH-002` (Warehouse Operations Centre):** Implemented — **Pending Owner Visual Acceptance** (stop before `DASH-003`).
  - **Implemented sections (`?tab=` on `enterprise.warehouses.show`):** `overview`, `inventory`, `inbound`, `quality`, `facility`, `team`.
  - **Backend reused:** `Warehouse`, `WarehouseCompartment`, `WarehouseStaffMembership`, `InventoryLotBalance`, `InventoryLedgerEntry`, `Shipment`, `GoodsReceiptNote`, `UnitConversionTransaction`, `WarehousePolicy`, `EnterprisePortalController`.
  - **Multi-facility switcher:** `WarehouseMetricsProvider::authorizedWarehousesFor(User)` strictly returns authorized warehouses only; never assumes warehouse ID `1`.
  - **KPI definitions (`WarehouseMetricsProvider::metricsFor`):** `active_lots`, `available_balances`, `quarantined_balances`, `incoming_shipments`, `pending_grns`, `storage_compartments`, `quarantine_zones`, `active_staff`, `ledger_entries`, `storage_utilization` (strictly `kg` only when `total_capacity_kg > 0`; mixed units show `—` with explicit note).
  - **Excluded / blocked:** Standalone outbound dispatch listing (Order/Shipment scoped), inventory valuation / financial warehouse KPIs (**NOT CA APPROVED**), shrinkage & unit-conversion role broadening (**`P00-048` pending owner decision** — existing authorization preserved).
- **`NAV-004`, `AUTH-003`, `UI-003`:** Implemented and verified (tests + live preview).
- **Vite build:** `public/build/assets/app-D82ZUXMu.css` (`190.14 kB`).
- **Focused PHPUnit:** `33/33` passed (`358` assertions) across `Dash002WarehouseOperationsTest` (`6/6`), `MegaMenuNavigationTest`, `Task015MembershipLifecycleTest`, `Task016OffboardingAndSecurityTest`.
- **Chrome verification:** Authenticated Warehouse screenshots captured across `overview` (expanded, collapsed, tablet `768px`, mobile `390px`), `inventory`, `inbound`, `facility`; `JS_ERRORS=[]`; `hasFarmerDock=false`; `COLLAPSE={240→64}`.


---

## F. `DASH-002V` + `DASH-003` Implementation & Verification (14 December 2026)

- **`DASH-001R` & `DASH-002`:** Owner-Accepted visual reference.
- **`DASH-002V` Findings:**
  - `DASH-F015` (Resolved): Renamed `Non-Quarantined Balance Rows` / `Quarantined Balance Rows`; added separate lot-level `Linked Active Reservations` (`produce_reservations`) with zero deduction from compartment rows and zero mixed-unit aggregation.
  - `DASH-F016` (Verified): Multi-org/multi-facility disposable DB test confirms strict `warehouse_id` isolation across balances, shipments, GRNs, outbound POs, and CSV exports.
  - `DASH-F017` (Resolved): Added `?tab=outbound` backed by `purchase_orders.dispatch_warehouse_id` + `outbound_orders` KPI.
  - `DASH-F018` (Resolved): Added authorized, facility-scoped, formula-injection-safe CSV export `GET /enterprise/warehouses/{warehouse}/export?type=balances|ledger|grns|shipments` (excludes financial valuation).
  - `DASH-F019` (Verified): Settled `390px` Chrome check passed (`overlaps: []`, `lm: 16`, `rm: 16`, `logo: 16..139`, `cta: 173..322`, `burger: 330..374`, `pageOverflow: false`, `hasFarmerDock: false`).
  - `DASH-F020` (Verified): End-to-end external HTTPS login/logout on `https://quiet-pigs-smoke.loca.lt` passed (`LOGIN_ACTION=https://...`, `POST_FINAL_URL=https://quiet-pigs-smoke.loca.lt/logistics/dashboard`, `laravel-session` `Secure=True HttpOnly=True`, `XSRF-TOKEN` `Secure=True`, logout `200 → /login`).
  - `DASH-F021` (Verified 8/8): `hasFarmerDockOnProfile=True` for Farmer ONLY; `False` for Buyer, Supplier, FPO, Logistics, Warehouse, Finance, Distributor.
- **`DASH-003` (Logistics Operations Centre):** Implemented — **Pending Owner Visual Acceptance** (stop before `DASH-006`).
  - Dedicated route: `GET /logistics/dashboard` (`logistics.dashboard`), CSV export: `GET /logistics/organizations/{organization}/export` (`logistics.export`).
  - `LogisticsMetricsProvider` + `LogisticsDashboardController` + `pages/logistics/dashboard.blade.php` (`overview`, `shipments`, `deliveries`, `exceptions`, `team`).
  - Fleet/vehicles/drivers/route-planning/live GPS: **NOT IMPLEMENTED (Owner Decision Required)** — `shipments` stores only inline `transporter_name`, `vehicle_number`, `driver_name`, `driver_phone` text fields; no fleet/driver/route tables exist.
  - Financial metrics (freight billing, commissions, revenue, profitability): **Excluded (`NOT CA APPROVED`)**.
  - Vite: `public/build/assets/app-C5p0pWl7.css` (`189.46 kB`).
  - Focused PHPUnit: **`36/36` passed (`400` assertions)**.
  - Chrome: 7 Logistics screenshots captured, `JS_ERRORS=[]`, `COLLAPSE={240→64}`, `overlaps: []` across `390–1920px`.


---

## G. Owner Decisions & `UI-C` Implementation Status (14 December 2026)

### Owner Decisions Recorded
- **`DASH-001R`, `DASH-002`, `DASH-003`, `UI-B`:** Owner-Accepted.
- **`DASH-002V`:** Technical verification accepted based on reported evidence (subject to comprehensive re-audit).
- **Fleet / Driver / Vehicle / Route Planning:** Deferred for assessment during the original comprehensive audit.
- **Distributor:** Dedicated dashboard authorized using existing Supplier backend and permissions (`users.role === 'distributor'` persisted).
- **`P00-048`:** Retain existing `manageStaff` restrictions for Warehouse shrinkage and unit-conversion operations.
- **Finance Dashboard UI:** Authorized for later `UI-E` batch using existing functionality without modifying financial business logic.
- **Master Sequence Approved:** Remaining UI/UX → Phase 00 → Comprehensive Re-Audit (Phases 01–15) → Remediation → Image/Perf Optimization → Phase 16 Cleanup → Consolidated Regression & Launch Prep.

### `UI-C` Implemented (`DASH-006`, `DASH-007`, `DASH-005`) — Pending Owner Review (Stop before `UI-D`)
- **Buyer / Exporter (`DASH-006`):** `BuyerMetricsProvider` + `pages/buyer-dashboard.blade.php` (`overview`, `procurement`, `orders`, `deliveries`, `commercial`, `team`).
- **Supplier (`DASH-007`):** `SupplierMetricsProvider` + `pages/supplier-dashboard.blade.php` (`overview`, `catalogue`, `orders`, `shipments`, `commercial`, `team`).
- **Distributor (`DASH-005`):** Dedicated `GET /distributor/dashboard` (`distributor.dashboard`) reusing `SupplierDashboardController`, `SupplierMetricsProvider`, and `pages/supplier-dashboard.blade.php` verbatim with distribution terminology.
- **LocalTunnel (`task-15429`):** Stopped. **Laravel (`task-15427`):** Running at `http://127.0.0.1:8000` (returns `200 /up`) — **operational note:** process env still has `ASSET_URL=https://quiet-pigs-smoke.loca.lt`, so restart with `ASSET_URL=http://127.0.0.1:8000` requires owner approval before local browser styling loads on port `8000`.
- **Vite build:** `public/build/assets/app-DwM0Kvm0.css` (`190.91 kB`).
- **Focused PHPUnit:** `UiCBuyerSupplierDistributorTest` **`2/2 passed (71 assertions)`** (prior `DASH-002`/`DASH-002V`/`DASH-003` suites also green).
- **Chrome verification (temporary port `8001` with local `ASSET_URL`):** 21/21 viewport checks (`390–1920px` across Buyer, Supplier, Distributor), `overlaps: []`, `sbMainOverlap: false`, `pageOverflow: false`, `hasFarmerDock: false`, `BUYER_COLLAPSE={240→64}`, `JS_ERRORS=[]`.
