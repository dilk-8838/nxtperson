# Phase 2 Baseline Inventory: Core Buyer Marketplace & Commercial Transactions

**Project:** NxtPerson Agritech  
**Platform Version:** Laravel Framework 13.38.0 / PHP 8.3.36 / SQLite / Tailwind CSS v4 / Blade  
**Audit Date:** November 07, 2026  
**Auditor:** Antigravity AI Pair Programmer  

---

## 1. Executive Summary & Audit Objectives

Phase 2 focuses on connecting **Buyers**, **Farmers**, **FPOs**, and **Suppliers** through unified commercial procurement workflows on the NxtPerson Agritech platform. This baseline inventory audits all existing database models, migrations, controllers, views, policies, and test suites across the 9 modules of Phase 2 to determine exact implementation statuses prior to writing code.

---

## 2. Inventory & Classification by Module

### MODULE A: Buyer Marketplace & Discovery

- **Status:** **PARTIALLY IMPLEMENTED**
- **Existing Files:**
  - Controller: `app/Http/Controllers/BuyerMarketplaceController.php` (methods: `index()`, `show()`)
  - View: `resources/views/pages/buyer-marketplace.blade.php`, `resources/views/pages/buyer-lot-detail.blade.php`
  - Routes:
    - `GET /buy-produce` (`buyer.marketplace`)
    - `GET /buy-produce/lot/{lot}` (`buyer.lot.show`)
  - Models & Tables:
    - `ProduceLot` (`produce_lots` table): stores variety, crop_slug, quantity_in_kg, available_quantity_kg, approved_grade, district, harvest_date, buyer_sale_price_per_kg, status (`inventory_available`, `partially_sold`, `sold_out`).
    - `Product` (`products` table): stores name, brand_name, category_slug, unit_price, stock_quantity, is_available, specifications.
    - `FpoCollectiveListing` (`fpo_collective_listings` table): stores FPO bulk aggregated listings.
- **Existing Capabilities:**
  - Tabbed browsing: Farm Produce Lots, Agri-Input Products, and FPO Collective Bulk Lots.
  - Server-side filtering by crop, district, grade, category, and text search term.
  - Pagination across produce, products, and FPO listings.
  - Protection preventing unavailable lots (`available_quantity_kg <= 0` or status `sold_out`) from being purchased.
- **Identified Gaps:**
  - Produce listings lack server-side filtering for price range (`price_min`, `price_max`), harvest date window (`harvest_after`, `harvest_before`), and minimum quantity (`min_quantity`).
  - Input products lack server-side filtering for price range and manufacturer/brand.
- **Work Required:** Add price range, harvest date, and quantity filter handling to `BuyerMarketplaceController@index` and ensure UI inputs bind to these filters cleanly.

---

### MODULE B: Supplier Directory

- **Status:** **PARTIALLY IMPLEMENTED**
- **Existing Files:**
  - Controllers:
    - `app/Http/Controllers/DistributorController.php` (handles legacy dealer/retailer model `Distributor`)
    - `app/Http/Controllers/AdminController.php` (handles `/admin/suppliers` review queue)
  - Models: `app/Models/SupplierOrganization.php`, `app/Models/Distributor.php`, `app/Models/Product.php`
  - Views: `resources/views/pages/distributors-directory.blade.php`
  - Routes:
    - `GET /distributors` (`distributors.index`)
    - `GET /admin/suppliers` (`admin.suppliers`)
- **Existing Capabilities:**
  - `SupplierOrganization` stores enterprise details, business category, district, state, description, and verification status (`approved`, `pending`, `rejected`, `suspended`).
  - Products link to supplier organizations via `supplier_organization_id`.
- **Identified Gaps:**
  - No buyer-facing directory specifically for verified `SupplierOrganization` enterprises (where buyers can discover suppliers, review business profiles, browse their product lines, and initiate procurement enquiries without seeing private verification documents).
- **Work Required:** Create a buyer-facing Supplier Directory (`GET /suppliers` or `/buyer/suppliers`) and Supplier Profile view (`GET /suppliers/{supplierOrganization}`) with category/district filters, product showcase, and enquiry submission.

---

### MODULE C: Produce & Input Listings

- **Status:** **COMPLETE**
- **Existing Files:**
  - Farmer Listings: `app/Http/Controllers/ProduceLotController.php` (`create`, `store`, `index`, `show`, `edit`, `update`, `withdraw`, `submitForReview`)
    - Views: `resources/views/pages/farmer-sell-create.blade.php`, `resources/views/pages/farmer-lots-index.blade.php`, `resources/views/pages/farmer-lot-detail.blade.php`, `resources/views/pages/farmer-lot-edit.blade.php`
  - FPO Collective Listings: `app/Http/Controllers/FpoAggregationController.php` (`index`, `create`, `store`, `show`, `withdraw`)
    - Views: `resources/views/pages/fpo-aggregation-index.blade.php`, `resources/views/pages/fpo-aggregation-create.blade.php`, `resources/views/pages/fpo-collective-detail.blade.php`
  - Supplier Product Listings: `app/Http/Controllers/SupplierProductController.php` (`index`, `create`, `store`, `edit`, `update`, `updateStock`, `destroy`)
    - Views: `resources/views/pages/supplier-products-index.blade.php`, `resources/views/pages/supplier-product-create.blade.php`, `resources/views/pages/supplier-product-edit.blade.php`
- **Assessment:** All three seller roles have complete, working listing and inventory management workflows. **Must remain untouched.**

---

### MODULE D: RFQ and Quotation Workflow

- **Status:** **PARTIALLY IMPLEMENTED**
- **Existing Files:**
  - Controllers:
    - `app/Http/Controllers/RfqController.php` (`index`, `create`, `store`, `show`, `compare`, `close`)
    - `app/Http/Controllers/QuotationController.php` (`create`, `store`, `show`, `withdraw`, `accept`)
  - Policies: `app/Policies/RfqPolicy.php`, `app/Policies/QuotationPolicy.php`
  - Views:
    - `resources/views/pages/rfqs-index.blade.php`, `resources/views/pages/rfq-create.blade.php`, `resources/views/pages/rfq-detail.blade.php`, `resources/views/pages/rfq-compare.blade.php`
    - `resources/views/pages/quotation-create.blade.php`, `resources/views/pages/quotation-detail.blade.php`
  - Models: `app/Models/Rfq.php`, `app/Models/RfqInvitation.php`, `app/Models/Quotation.php`
- **Existing Capabilities:**
  - Buyers create RFQs with commodity, quantity, unit, target price, delivery district, target delivery date, specifications.
  - Sellers (Farmers, Suppliers, FPOs) submit binding quotations with quoted quantity, unit price, tax, additional charges, total amount, delivery date, validity date, notes.
  - Quotation acceptance locks RFQ, commits inventory, creates a purchase order, automatically declines competing quotes, and logs audit events.
- **Identified Gaps:**
  - Buyers cannot decline or reject an individual quotation without accepting a winning one (`QuotationController@reject` is missing).
- **Work Required:** Add `reject(Quotation $quotation)` to `QuotationController` with policy authorization and seller notification.

---

### MODULE E: Purchase Orders

- **Status:** **COMPLETE**
- **Existing Files:**
  - Controller: `app/Http/Controllers/PurchaseOrderController.php` (`index`, `show`, `updateStatus`, `cancel`)
  - Policy: `app/Policies/PurchaseOrderPolicy.php`
  - Views: `resources/views/pages/orders-index.blade.php`, `resources/views/pages/order-detail.blade.php`
  - Models: `app/Models/PurchaseOrder.php`, `app/Models/PurchaseOrderStatusLog.php`
- **Existing Capabilities:**
  - Generated automatically from produce reservations and accepted quotations.
  - Comprehensive attributes: buyer, seller user, supplier org, FPO org, item description, quantity, unit, price, subtotal, tax, total amount, delivery district/address, estimated and actual delivery dates.
  - Strict status state machine: `pending_confirmation` &rarr; `confirmed` &rarr; `processing` &rarr; `ready_for_dispatch` &rarr; `dispatched` &rarr; `delivered`.
  - Atomic cancellation with automatic restoration of committed produce lots, supplier products, or FPO collective volume.
  - Complete role-based access control (Buyer, Seller, Admin).
- **Assessment:** Core purchase order lifecycle is complete. **Must remain untouched.**

---

### MODULE F: Invoices

- **Status:** **MISSING**
- **Existing Files:** None.
- **Database Status:** No `invoices` table exists in the database.
- **Identified Gaps:**
  - No database schema, model, or controller for commercial invoices linked to purchase orders.
  - No printable or downloadable invoice representation.
- **Work Required:**
  1. Create additive database migration `create_invoices_table`.
  2. Implement `App\Models\Invoice` with relationships to `PurchaseOrder`, `User` (buyer & seller), and organizations.
  3. Implement `App\Http\Controllers\InvoiceController` with `index()`, `show()`, `printView()`, and `generateFromOrder()`.
  4. Create Blade views: `resources/views/pages/invoices-index.blade.php`, `resources/views/pages/invoice-detail.blade.php`, `resources/views/pages/invoice-print.blade.php`.
  5. Add route definitions with authorization policy (`InvoicePolicy`).

---

### MODULE G: Basic Payment Workflow

- **Status:** **PARTIALLY IMPLEMENTED**
- **Existing Files:**
  - `PurchaseOrder` tracks `payment_status` (`unpaid`, `payment_pending`, `escrow_held`, `paid_offline`, `refunded`) and `payment_terms`.
- **Identified Gaps:**
  - No structured transaction record or payment reference submission workflow where a buyer can record an agritech commercial payment (NEFT, RTGS, Escrow deposit, or APMC challan) with transaction reference, date, and proof.
  - No payment verification workflow where a seller or admin can confirm receipt and transition order payment status.
  - Digital payment gateway (e.g. Razorpay/Stripe) is not configured in `.env`.
- **Work Required:**
  1. Add `payments` table or enhance `invoices` with payment recording fields (method, transaction_reference, paid_amount, payment_proof_path, status, verified_by, verified_at).
  2. Create payment submission and verification endpoints with auditable logging.
  3. Document the unconfigured state for live digital payment gateways (Razorpay/Cashfree) per Module G rules.

---

### MODULE H: Distributor Lookup API

- **Status:** **PARTIALLY IMPLEMENTED**
- **Existing Files:**
  - Models: `app/Models/Distributor.php`, `app/Models/Manufacturer.php`
  - Controller: `app/Http/Controllers/DistributorController.php` (web view only)
- **Identified Gaps:**
  - No dedicated JSON REST API endpoint for looking up fertilizer/agro-input manufacturers and their nearest authorized distributor networks by pincode or district.
- **Work Required:**
  1. Create `App\Http\Controllers\Api\DistributorLookupApiController` (or `DistributorController@apiLookup`).
  2. Register API route `GET /api/distributors/lookup` supporting query parameters: `pincode`, `district`, `category`, `manufacturer_id`.
  3. Validate input, handle errors/missing data gracefully, and return clean JSON with nearest verified distributors.

---

### MODULE I: Notifications & Communications

- **Status:** **PARTIALLY IMPLEMENTED**
- **Existing Files:**
  - Database: `notifications` table
  - Controller: `app/Http/Controllers/NotificationController.php`
  - Existing Notifications: `RfqCreatedNotification`, `QuotationReceivedNotification`, `QuotationStatusNotification`, `PurchaseOrderStatusNotification`.
- **Identified Gaps:**
  - Missing notifications for:
    - Invoice generated (`InvoiceGeneratedNotification`).
    - Payment status updated (`PaymentStatusNotification`).
    - Supplier enquiry received (`SupplierEnquiryNotification`).
- **Work Required:** Implement the missing notification classes and dispatch them at corresponding lifecycle milestones.

---

## 3. Workflows That Must Remain Untouched

To guarantee zero regression, the following established workflows and components must be preserved intact:
1. All Phase 1 user authentication, registration, and verification workflows.
2. The 5 role-based dashboards (`Farmer`, `Supplier`, `Buyer`, `FPO`, `Admin`).
3. Mobile-first farmer app experience (`/farmer`, tabs: Home, Shop, My Farm, Krishi Charcha, Profile).
4. FPO Gate Operations and inventory posting (`/gate-entries`, `/gate-exits`, `/weightments`, `/samples`, `/approvals`).
5. Farmer produce trading (`/sell-produce`, `/farmer/lots/*`).
6. Verified transaction rating and dispute resolution system (`/ratings/*`).
7. Crop advisory diagnostic engine, Mandi bhav rates, and Gujarat weather service.
8. Navigation bar with Login, Register, persona switcher, language toggles, and notification bell.

---

## 4. Implementation Plan & Execution Sequence

1. **Database Schema:** Create additive migration for `invoices` and `payments` tables with foreign keys to `purchase_orders`.
2. **Models & Policies:** Create `Invoice` and `Payment` models and register `InvoicePolicy`.
3. **Module A (Marketplace Filters):** Extend `BuyerMarketplaceController@index` with price range, harvest date, and quantity filters.
4. **Module B (Supplier Directory):** Implement buyer-facing Supplier Directory (`SupplierDirectoryController` and views).
5. **Module D (Quotation Rejection):** Add `reject` method to `QuotationController` and update `quotation-detail.blade.php`.
6. **Module F (Invoices):** Implement `InvoiceController`, invoice generation, detail view, and print view.
7. **Module G (Payment Workflow):** Implement commercial payment reference submission and verification workflow.
8. **Module H (Distributor Lookup API):** Implement `GET /api/distributors/lookup` with pincode/district filtering.
9. **Module I (Notifications):** Create `InvoiceGeneratedNotification`, `PaymentStatusNotification`, `SupplierEnquiryNotification`.
10. **Testing & Verification:** Write comprehensive feature tests covering Modules A through I; run full test suite and Vite build.
