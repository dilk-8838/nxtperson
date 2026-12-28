# NxtPerson Frontend Coverage Matrix — 25 December 2026 (`TASK-K3` Batches 1–5 Complete)

**Counting Methodology:** Derived from `php artisan route:list --except-vendor` (`319` total named routes; `152` GET non-API routes) minus redirects, nonvisual streams, API endpoints, and Blade partials/layouts. Shared templates operating across multiple roles (e.g., `supplier-dashboard.blade.php` for Supplier + Distributor; `enterprise/organizations.blade.php` for Finance/Buyer/Logistics/Warehouse) are counted per distinct user-facing role/workspace where noted. `183` Blade files include partials, layouts, components, preview stubs, and print/PDF templates.

## Reconciliation Note (25 December 2026)
- Corrected prior `frontend-coverage-matrix.md` count typos:
  - `J1`–`J3` listed **18** templates/partials (including 2 partials: `about-story-content`, `farmer-tools-content`), previously labelled `16`.
  - `K1`–`K2` listed **11** role/workspace modes across **10** templates (`supplier-dashboard` serves both `supplier` and `distributor`), previously labelled `10 modes across 9 templates`.
  - Noted **10** legacy/preview templates outside production navigation (`admin-preview`, `advisory-preview`, `dashboard-preview`, `distributors-preview`, `login-preview`, `mandi-preview`, `manufacturers-preview`, `products-preview`, `satellite-preview`, `weather-preview`). *Reconciliation note (28 Dec 2026): `pages/login-preview` is routed as the live login page and counted under Class A; K3 Batch 5 is 12 templates (`farmer/cart` included) with the 2 preserved classic/editorial views in Class B.*

## Summary Counts (User-Facing Distinct Views / Modes)
| Classification | Meaning | Count |
|---|---|---:|
| **A** | Complete structural redesign (`J1`–`J3`, `K1`, `K2`, `K3` Batches 1–5) | 91 |
| **B** | Partial / classic fallback preserved (`pages/farmer-dashboard` classic view; `pages/partner-network/index` editorial public page) | 2 |
| **C** | Shared theme / component inheritance only | 0 |
| **D** | Unchanged legacy interface (none remaining in K3 scheduled scope; preview stubs excluded) | 0 |
| **E** | Intentionally preserved (print/PDF/standalone) | 4 |
| **F** | Blocked / requires owner decision | 1 |

## Completed Structural Redesigns — Classification `A` (91)
- **Agriculture Public (`J1`–`J3`, 18 incl. 2 partials):** `about`, `about-story-content`, `agriculture-farmer`, `farmer-tools-content`, `agriculture-agripreneur`, `agriculture-institutional-buyers`, `soil-testing`, `advisory-hub`, `weather-full`, `mandi-full`, `marketplace-overview`, `buyer-marketplace`, `sell-produce`, `distributors-directory`, `products-catalog`, `product-detail`, `crop-detail`, `satellite-full`.
- **Primary Role Dashboards (`K1`–`K2`, 11 modes across 10 templates):** `farmer/home`, `pages/fpo-dashboard`, `pages/fpo-gate-dashboard`, `pages/supplier-dashboard` (`supplier` + `distributor`), `pages/buyer-dashboard`, `pages/enterprise/warehouse-show`, `pages/logistics/dashboard`, `pages/enterprise/organizations`, `pages/invoices-index`, `pages/admin-dashboard`.
- **Auth, Account & Priority Secondary Workspaces (`K3 Batch 1`, 13):** `pages/login-preview`, `pages/auth/register`, `pages/auth/forgot-password`, `pages/auth/reset-password`, `pages/auth/org-recovery`, `pages/profile`, `pages/invoice-detail`, `pages/enterprise/disputes-index`, `pages/enterprise/dispute-show`, `pages/enterprise/grn-show`, `pages/enterprise/return-show`, `pages/enterprise/shipment-show`, `pages/notifications-index`.
- **Commercial / Orders / RFQs (`K3 Batch 2`, 13):** `pages/orders-index`, `pages/order-detail`, `pages/rfq-buyer-index`, `pages/rfq-seller-index`, `pages/rfq-create`, `pages/rfq-detail`, `pages/rfq-compare`, `pages/quotation-create`, `pages/quotation-detail`, `pages/buyer-requirements-index`, `pages/buyer-requirement-create`, `pages/buyer-requirement-detail`, `pages/buyer-notifications`.
- **FPO Gate / Collective (`K3 Batch 3`, 10):** `pages/fpo-gate-entry-create`, `pages/fpo-gate-entry-detail`, `pages/fpo-gate-exit-index`, `pages/fpo-gate-exit-create`, `pages/fpo-reconciliation`, `pages/fpo-exceptions-index`, `pages/fpo-collective-index`, `pages/fpo-collective-create`, `pages/fpo-collective-detail`, `pages/fpo-gate-entry-report`.
- **Admin Secondary Consoles (`K3 Batch 4`, 14):** `pages/admin-gate-operations`, `pages/admin-enterprise`, `pages/admin-users`, `pages/admin-suppliers`, `pages/admin-fpos`, `pages/admin-buyers`, `pages/admin-produce-index`, `pages/admin-produce-detail`, `pages/admin-produce-reservations`, `pages/admin-produce-notifications`, `pages/admin-ratings-index`, `pages/admin-rating-show`, `pages/admin-products`, `pages/admin-distributors`.
- **Supplier / Farmer / Rating (`K3 Batch 5`, 12):** `pages/supplier-products`, `pages/supplier-product-create`, `pages/supplier-product-edit`, `pages/farmer-lots-index`, `pages/farmer-lot-detail`, `pages/farmer-lot-edit`, `pages/buyer-lot-detail`, `pages/rating-create`, `farmer/my-farm`, `farmer/shop`, `farmer/cart`, `farmer/crops-select`.

## Classification `B` — Preserved / Already Editorial (2)
- `pages/farmer-dashboard.blade.php` (classic Agriculture-themed fallback view on `layouts.app`).
- `pages/partner-network/index.blade.php` (already styled as an editorial corporate navy public page on `layouts.app` with `hero-collaboration.webp`).

## Classification `E` — Intentionally Preserved Print / PDF (4)
- `pages/invoice-print.blade.php`, `pages/fpo-gate-entry-print.blade.php`, `pages/fpo-gate-entry-pdf.blade.php`, `pages/fpo-weightment-slip.blade.php`.

## Classification `F` — Blocked / Owner Decision (1)
- **Distributor theme mapping:** `VerticalTheme::forDashboardContext('distributor')` maps to `'corporate'` pending owner decision vs `'agriculture'`.
