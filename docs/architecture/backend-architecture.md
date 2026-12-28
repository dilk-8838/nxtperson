# Backend & Security Architecture — NxtPerson Private Limited

## 1. Request Lifecycle
`routes/web.php` (incl. `/api/*` endpoints) & `routes/console.php` (`orders:process-sla`, `inventory:reconcile`, `system:process-outbox-and-disputes`, gated `db:sqlite-*`) → Middleware (`auth`, `active`, `role`, global `SetLocale`, `throttle`, loopback-only `trustProxies`) → Controllers (`app/Http/Controllers/`) → Policies (`app/Policies/`) → Domain Services (`app/Services/`) → Eloquent Models (`app/Models/`) → SQLite.

## 2. Core Functional Areas & Implementation Status
| Area | Key Classes | Status |
| --- | --- | --- |
| Public Verticals & Master Catalogue | `CatalogueController`, `CatalogueDataService`, `CataloguePdfService` | Implemented (pure-PHP A4 PDF; DomPDF optional/pending) |
| Distributor Directory & API | `DistributorController`, `DistributorLookupApiController`, `GooglePlacesDistributorProvider` | Implemented; Google Places disabled stub; API gates `phone`/`whatsapp` on `contact_public` |
| Farmer Tools & Shop | `FarmerDashboardController`, `FarmerShopController`, `SoilTestRequestController`, `AdvisoryController` | Implemented; live weather/mandi/AI providers are safe `Unavailable*` stubs |
| Enterprise Procurement | `PurchaseOrderController`, `RfqController`, `GrnService`, `ShipmentService`, `ReturnLifecycleService` | Implemented; remediation items tracked under K6/K7 |
| FPO Gate Operations | `FpoGateEntryController`, `FpoWeightmentController`, `FpoQualityTestingController`, `FpoInventoryPostingController` | Implemented with SoD tests (`REM-002C`) |
| Finance & Invoices | `InvoiceController`, `CommercialPaymentPolicy`, `InvoiceAdjustmentPolicy` | Implemented; CA sign-off (`DTD-014`) pending |
| Policies Registry | `PolicyController`, `PolicyRegistryService` | Implemented with **draft gating** (`CR-011`); approved PDF missing |
| SQLite Backups | `SqliteBackupService`, `SqliteBackupCommand` | Implemented; **disabled by default** (`AGRITECH_BACKUP_ENABLED=false`) |

## 3. Authentication, Roles & Context
`User::operationalContext()` is the single source of truth driving dashboard redirects (`AuthController::login()`), header CTAs, and workspace labels across:
- `farmer`, `supplier`, `distributor` (reuses Supplier backend via `users.role === 'distributor'`), `fpo`/`cooperative`, `buyer`, `warehouse`, `logistics`, `finance`, `admin`.

## 4. Security & Privacy Controls
- Loopback-only `$middleware->trustProxies(at: ['127.0.0.1', '::1'])` in `bootstrap/app.php`.
- Demo persona switching & simulated OTP banners gated behind `! app()->isProduction() && config('app.demo_mode', false)`.
- Distributor directory separates **NxtPerson Verified** (`scopeNxtPersonVerified()`: active, `source_type='internal'`, `verification_status='verified'`, non-expired contract, not suspended) from **Public Directory Listings**.
- Money stored in **integer paise**; canonical weights use **accepted-only kg**.
- Known open security/auth items (e.g., `AdminController.php:215-225` `orWhere` search precedence, `PasswordResetController::submitOrgRecovery()`, `GoodsReceiptNotePolicy::finalizePhysical()`, quotation org isolation) are tracked for **TASK K6**.
