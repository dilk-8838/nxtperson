# Phase 1 Baseline Inventory: User Roles, Registration, Verification & Role-Based Dashboards

**Project:** NxtPerson Agritech (Laravel 12 / PHP 8.3 / SQLite / Tailwind CSS v4 / Blade)  
**Date of Audit:** November 06, 2026  
**Auditor:** Antigravity AI Pair Programmer  

---

## 1. Existing User Roles

The application's core user identity is implemented in the `users` table and `App\Models\User`:
- **Supported Roles:**
  - `farmer`: Individual agriculturists and cultivators.
  - `supplier`: Certified agro-input manufacturers, seed suppliers, fertilizer distributors, equipment providers (also supports legacy `distributor` role alias for backward compatibility).
  - `buyer`: Institutional buyers, commodity processors, wholesalers, retailers, and exporters.
  - `fpo`: Farmer Producer Organizations, Farmer Producer Companies (FPCs), and agricultural cooperatives (also supports legacy `cooperative` role alias).
  - `admin`: Platform administrators, oversight officers, and verification reviewers.
- **Account Statuses:**
  - `active`: Fully operational account.
  - `suspended`: Account blocked from operations by administrator (handled via middleware and login check).
  - `pending`: Account awaiting verification decision.
- **Role Helpers & Status Methods on `User` Model:**
  - `isFarmer(): bool`
  - `isSupplier(): bool`
  - `isDistributor(): bool` (backward compatibility)
  - `isBuyer(): bool`
  - `isFpo(): bool`
  - `isAdmin(): bool`
  - `hasRole(string $role): bool`
  - `isActive(): bool`
  - `isSuspended(): bool`
  - `isPending(): bool`
- **Assessment:** **Complete and functional.**

---

## 2. Existing Registration Workflows

- **Controllers & Routes:**
  - Route `GET /register`: `AuthController@showRegister`
  - Route `GET /register/{role}`: `AuthController@showRegister`
  - Route `POST /register`: `AuthController@register`
- **View:** `resources/views/pages/auth/register.blade.php`
- **Current Behavior by Role:**
  - **Farmer Registration:**
    - Collects: Full name, phone, email, district, state, pincode, password, farm name, village, total acreage, soil type, irrigation type.
    - Status: **Partial**. Crops cultivated and expected harvest information exist in database schema (`farmer_profiles`), but are missing from the interactive registration form.
  - **Supplier Registration:**
    - Collects: Business name, business category, GSTIN, license number, operating address, business description.
    - Creates `SupplierOrganization` with `verification_status = pending` and notifies administrators via `SupplierRegistrationSubmittedNotification`.
    - Status: **Partial**. Lacks file upload for official business/trade verification documents.
  - **Buyer Registration:**
    - Collects: Company name, buyer type.
    - Status: **Partial**. Automatically marks `verification_status = verified` without document submission or review. Missing business address, GST/PAN verification details, and document upload.
  - **FPO / Cooperative Registration:**
    - Collects: FPO name, organization type, registration number (CIN/Society Reg), incorporation year, operating address, description.
    - Creates `FpoOrganization` with `verification_status = pending` and notifies administrators via `FpoRegistrationSubmittedNotification`.
    - Status: **Partial**. Lacks file upload for registration certificates and verification documents.
  - **Admin Privilege Escalation Protection:**
    - `AuthController@register` strictly prevents registration with `role = admin` through validation rules (`Rule::in(['farmer', 'supplier', 'buyer', 'fpo'])`).
    - Status: **Complete and secure.**

---

## 3. Existing Authentication Functionality

- **Controllers & Routes:**
  - Route `GET /login`: `DemoAuthController@showLogin`
  - Route `POST /login`: `AuthController@login`
  - Route `POST /logout`: `DemoAuthController@logout`
  - Route `POST /demo/switch-role`: `DemoAuthController@switchRole`
  - Route `POST /demo/send-otp`: `DemoAuthController@simulateSendOtp`
  - Route `POST /demo/verify-otp`: `DemoAuthController@simulateVerifyOtp`
- **Capabilities:**
  - Password-based authentication supporting both email and 10-digit mobile phone.
  - Suspended account blocking with 403 / informative error message.
  - Post-login role-based redirection:
    - Farmer &rarr; `/dashboard`
    - Supplier &rarr; `/supplier/dashboard`
    - Buyer &rarr; `/buyer/dashboard`
    - FPO &rarr; `/fpo/dashboard`
    - Admin &rarr; `/admin`
  - Demo role switcher for testing and demonstration workflows.
- **Assessment:** **Complete and functional.**

---

## 4. Existing Verification Mechanisms

- **Database Schemas:**
  - `supplier_organizations`: `verification_status` (`pending`, `approved`, `rejected`, `suspended`), `verified_at`, `verified_by`, `rejection_reason`, `document_path`.
  - `fpo_organizations`: `verification_status` (`pending`, `approved`, `rejected`, `suspended`), `verified_at`, `verified_by`, `rejection_reason`, `document_path`.
  - `buyer_profiles`: `verification_status` (`verified` default), `verified_at`, `verified_by`. (Missing `document_path`, `rejection_reason`).
  - `farmer_profiles`: `verification_status` (`verified` default), `verified_at`, `verified_by`, `rejection_reason`. (Missing `document_path`).
- **Administrative Review Capabilities:**
  - `AdminController@suppliers` and `AdminController@reviewSupplier`: Approve, reject, or suspend supplier organizations with audit logging and notifications.
  - `AdminController@fpos` and `AdminController@reviewFpo`: Approve, reject, or suspend FPO organizations with audit logging and notifications.
- **Identified Verification Gaps:**
  1. No verification review queue or endpoints for Buyer profiles (`AdminController@buyers`, `AdminController@reviewBuyer`).
  2. No secure document upload handling during registration or profile resubmission.
  3. No private document streaming endpoint for administrators to safely view uploaded PDF/image credentials without public exposure.
  4. Resubmission capability after rejection is not implemented for rejected applicants.
- **Assessment:** **Partially implemented (Supplier & FPO queues exist; Buyer/Farmer queues, secure file storage, and resubmission missing).**

---

## 5. Existing Authorization and Permissions

- **Middleware:** `App\Http\Middleware\EnsureRole` (`role:<roles>`) configured in `bootstrap/app.php`.
- **Protected Route Groups:**
  - `Route::middleware(['role:farmer'])`: Protects `/dashboard`, `/farmer/*`.
  - `Route::middleware(['role:supplier,distributor'])`: Protects `/supplier/*`.
  - `Route::middleware(['role:fpo,cooperative,admin'])`: Protects `/fpo/*`.
  - `Route::middleware(['role:admin'])`: Protects `/admin/*`.
  - `Route::middleware(['auth'])`: Protects `/ratings/*`, `/delivery-evidence/*`.
- **Identified Authorization Gaps:**
  - **CRITICAL GAP:** `/buyer/dashboard`, `/buyer/requirements/*`, and `/buyer/meetings/*` were NOT wrapped inside `Route::middleware(['role:buyer'])`. Unauthenticated or cross-role users could enter `/buyer/dashboard` by typing the URL directly.
  - Cross-user data isolation: Must verify that buyers, farmers, and suppliers can only access their own respective profile records.
- **Assessment:** **Partially complete (Farmer, Supplier, FPO, and Admin are protected; Buyer portal requires middleware protection).**

---

## 6. Existing Dashboards and Widgets

### 6.1 Farmer Dashboard (`/dashboard`, `/farmer`, `/farmer/classic-dashboard`)
- **Controller:** `FarmerAppController@home` and `FarmerDashboardController@index`.
- **Views:** `resources/views/farmer/home.blade.php` and `resources/views/pages/farmer-dashboard.blade.php`.
- **Widgets & Capabilities:**
  - Farmer profile specifications (farm name, village, acreage, soil, irrigation).
  - Selected crop tags and quick-switch pills.
  - Live APMC Mandi price telemetry.
  - Agro-weather conditions and forecast.
  - Active produce lot listings and status badges.
  - Krishi Charcha community feed integration.
  - Recommended agricultural inputs and local distributor store locator.
  - Enrolled cadastral parcel telemetry.
- **Assessment:** **Complete and functional.**

### 6.2 Supplier Dashboard (`/supplier/dashboard`)
- **Controller:** `SupplierDashboardController@index`.
- **View:** `resources/views/pages/supplier-dashboard.blade.php`.
- **Widgets & Capabilities:**
  - Business organization overview and verification status banner (`pending`, `approved`, `rejected`, `suspended`).
  - Catalog product count and distributor network count metrics.
  - Team member management (add/remove authorized representatives).
  - Real-time notification feed.
  - Quick action buttons to catalog management (`/supplier/products`) and profile editing.
- **Assessment:** **Complete and functional.**

### 6.3 Buyer Dashboard (`/buyer/dashboard`)
- **Controller:** `BuyerMarketplaceController@dashboard`.
- **View:** `resources/views/pages/buyer-dashboard.blade.php`.
- **Widgets & Capabilities:**
  - **7 Core Metrics:**
    1. Overall Growth (+% MoM)
    2. Total Sales (₹0.00 procurement perspective)
    3. Total Cost (committed procurement expenditure)
    4. Active Orders (fulfillment pipeline count)
    5. Pending Inspection (optical grading / QA review count)
    6. Monthly Procurement (₹ amount and Quintal volume)
    7. Average Supplier Quality (score out of 5.0 with Grade-A compliance %)
  - **Procurement Analytics:** Monthly procurement trend chart over 6 months with volume comparisons.
  - **Quotations Breakdown:** Total quotes received, pending RFQs, and quotes in process.
  - **Operational Sections:**
    - Meeting schedule calendar (`buyer_meetings` integration).
    - Deliveries breakdown (upcoming, in-transit, delivered, delayed).
    - Commodity average price index vs APMC benchmark.
    - Track Order consignment lookup bar with 5-stage lifecycle tracker.
    - Active purchase orders and reservations list with empty states.
- **Assessment:** **Complete and functional in markup and calculations; requires route middleware protection.**

### 6.4 FPO / Cooperative Dashboard (`/fpo/dashboard`)
- **Controller:** `FpoDashboardController@index`.
- **View:** `resources/views/pages/fpo-dashboard.blade.php`.
- **Widgets & Capabilities:**
  - Cooperative organization overview and legal registration details.
  - Verification status badge and rejection reason banner.
  - Registered farmer member list and membership status management.
  - Aggregation metrics and collective produce availability.
  - Access to bulk collective listings (`/fpo/collective`).
  - Access to gate operations, weighbridge slips, and quality testing.
- **Assessment:** **Complete and functional.**

### 6.5 Admin Dashboard (`/admin`)
- **Controller:** `AdminController@index`.
- **View:** `resources/views/pages/admin-dashboard.blade.php`.
- **Widgets & Capabilities:**
  - Overview statistics: Farmers count, suppliers count, pending suppliers, FPOs count, pending FPOs, buyers count, advisories, products, distributors.
  - Pending supplier verification review queue.
  - Pending FPO verification review queue.
  - User account management table with role filters and activate/suspend actions.
  - Produce procurement and grading oversight.
  - Gate operations cross-organization monitoring.
  - Rating moderation and dispute resolution.
- **Assessment:** **Complete for existing items; requires addition of Buyer verification queue.**

---

## 7. Existing Database Tables and Relevant Relationships

- **Total Tables in SQLite Database:** 59 tables.
- **Core Phase 1 Tables:**
  - `users`: Core account identity, role, status, credentials, rejection reason.
  - `farmer_profiles`: Linked 1:1 with `users` (`user_id`).
  - `supplier_organizations`: Input supplier entities.
  - `supplier_members`: Pivot linking `users` & `supplier_organizations` with roles (`owner`, `manager`, etc.).
  - `buyer_profiles`: Linked 1:1 with `users` (`user_id`).
  - `fpo_organizations`: FPO cooperative entities.
  - `fpo_members`: Pivot linking `users` & `fpo_organizations`.
  - `fpo_farmer_memberships`: Links individual farmers to FPOs without profile duplication.
  - `buyer_meetings`: Calendar meetings between buyers and suppliers/FPOs.
  - `purchase_orders`: Multi-stakeholder trade contracts.
  - `notifications`: Laravel database notifications.

---

## 8. Existing Routes and Middleware

- Web routes configured in `routes/web.php` (412 lines).
- Route aliases: `role` &rarr; `App\Http\Middleware\EnsureRole`.
- Language middleware: `SetLocale`.
- CSRF Protection enabled globally for web routes.

---

## 9. Existing Automated Tests Baseline

- **Total Test Suites Executed:** 18 test files in `tests/Feature/`.
- **Total Tests:** 185 tests.
- **Tests Passed:** 185 passed.
- **Tests Failed:** 0 failed.
- **Total Assertions:** 1,074 assertions.
- **Execution Duration:** ~34 seconds.
- **Result:** Baseline is 100% green.

---

## 10. Requirement Gap Matrix (Phase 1)

| Requirement | Current Status | Action Required |
|---|---|---|
| 5 Primary Roles (Farmer, Supplier, Buyer, FPO, Admin) | Complete | Preserve existing architecture |
| Farmer Registration: Crop cultivated & harvest details | Partial | Add interactive crops checkboxes and harvest fields to registration form |
| Supplier Registration: Verification document upload | Partial | Add document file upload input, validation, and private storage |
| Buyer Registration: Complete profile & document upload | Partial | Add address, GST/PAN, category, and document upload; do not auto-verify without docs |
| FPO Registration: Verification document upload | Partial | Add document file upload input, validation, and private storage |
| Secure Document Storage & Streaming | Missing | Store files in `storage/app/private/verification_documents/` and implement secure streaming route for authorized admin and owner |
| Document Resubmission after rejection | Missing | Allow rejected accounts to upload updated verification documents |
| Buyer Verification Queue in Admin | Missing | Add Buyer verification review list and approve/reject actions in Admin |
| Buyer Portal Route Protection | Missing | Wrap `/buyer/dashboard`, `/buyer/requirements/*`, `/buyer/meetings/*`, `/buyer/notifications/*` in `role:buyer` middleware |
| Account Settings & Password Change | Missing | Implement profile view/update and password change endpoints |
| Full Regression Suite & Verification Tests | Pending | Write new Phase 1 test suite covering all gaps while ensuring existing 185 tests remain green |

