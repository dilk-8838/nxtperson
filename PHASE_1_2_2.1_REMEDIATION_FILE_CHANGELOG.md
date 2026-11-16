# Phase 1, Phase 2 & Phase 2.1 Remediation File Changelog

**Project:** NxtPerson Agritech  
**Framework:** Laravel 13.38.0  
**PHP Version:** 8.3.36  
**Database:** SQLite 3  
**Execution Date:** November 16, 2026  
**Scope:** Remediation of SEC-01 through SEC-08 (SEC-09 deferred to Phase 3)

---

## 1. Summary of Changes

| File Path | Type | Defects Covered | Description of Change |
| :--- | :--- | :--- | :--- |
| `resources/views/pages/order-detail.blade.php` | Modified | SEC-01 | Corrected form action route name from `orders.update-status` to `orders.status`. |
| `routes/web.php` | Modified | SEC-02 | Wrapped commercial endpoints (`/rfqs`, `/quotations`, `/orders`, `/invoices`, `/invoices/{invoice}/payments`) in `auth` middleware. |
| `app/Http/Controllers/CommercialPaymentController.php` | Modified | SEC-02, SEC-04, SEC-06 | Removed fallback user; migrated verification to integer-paise settlement with write lock; added transaction reference replay protection. |
| `app/Http/Controllers/InvoiceController.php` | Modified | SEC-02, SEC-05 | Removed fallback user; wrapped invoice generation in atomic transaction with write-first locking on `purchase_orders` to prevent duplicates. |
| `app/Http/Controllers/PurchaseOrderController.php` | Modified | SEC-02, SEC-03 | Removed fallback user; removed `payment_status` injection from update payload; delegated status update authorization with target status to policy. |
| `app/Http/Controllers/QuotationController.php` | Modified | SEC-02 | Removed fallback user from `getActiveUser()`; enforces 401 when unauthenticated. |
| `app/Http/Controllers/RfqController.php` | Modified | SEC-02 | Removed fallback user from `getActiveUser()`; enforces 401 when unauthenticated. |
| `app/Http/Controllers/BuyerMarketplaceController.php` | Modified | SEC-02 | Removed automatic phantom buyer creation for unauthenticated guests in `getBuyerUser()`. |
| `app/Http/Controllers/BuyerRequirementController.php` | Modified | SEC-02 | Removed automatic phantom buyer creation for unauthenticated guests in `getBuyerUser()`. |
| `app/Policies/PurchaseOrderPolicy.php` | Modified | SEC-03 | Hardened `updateStatus()` to strictly enforce actor permissions per target status (preventing buyers from executing dispatch steps). |
| `config/app.php` | Modified | SEC-07 | Added `'demo_mode' => (bool) env('APP_DEMO_MODE', false)` for explicit, fail-closed demo configuration. |
| `app/Http/Middleware/EnsureRole.php` | Modified | SEC-07 | Evaluates `config('app.demo_mode', false)` to fail closed for unauthenticated requests when demo mode is disabled. |
| `app/Http/Controllers/DemoAuthController.php` | Modified | SEC-07, SEC-08 | Guarded role switching and OTP endpoints behind explicit `demo_mode`; updated `logout()` with full session invalidation and token regeneration. |
| `phpunit.xml` | Modified | SEC-07 | Added `<env name="APP_DEMO_MODE" value="true"/>` to enable testing of intentional demo workflows without compromising production security. |
| `database/migrations/2026_11_16_000002_add_unique_payment_reference_index.php` | Created | SEC-06 | Added partial unique index `idx_commercial_payments_tx_ref_unique` on `commercial_payments(transaction_reference)` for non-rejected records. |
| `tests/Feature/ControlledRemediationSecurityAuditTest.php` | Created | SEC-01–SEC-08 | Added 17 regression feature tests verifying fixes across SEC-01 through SEC-08. |
| `PHASE_1_2_2.1_REMEDIATION_IMPLEMENTATION_REPORT.md` | Created | Reporting | Comprehensive implementation report detailing root causes, remediations, test proofs, and boundary declarations. |
| `PHASE_1_2_2.1_REMEDIATION_FILE_CHANGELOG.md` | Created | Documentation | Line-by-line and file-by-file record of all remediation modifications. |

---

## 2. Detailed File Modifications

### 2.1. [resources/views/pages/order-detail.blade.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/resources/views/pages/order-detail.blade.php)
- **Defect Addressed:** SEC-01
- **Line 140:**
  - *Before:* `<form action="{{ route('orders.update-status', $order->id) }}" method="POST" ...>`
  - *After:* `<form action="{{ route('orders.status', $order->id) }}" method="POST" ...>`
- **Rationale:** Route `orders.update-status` was undefined, throwing `RouteNotFoundException` (500) whenever the modal rendered. Route `orders.status` points to `POST /orders/{order}/status`.

### 2.2. [routes/web.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/routes/web.php)
- **Defect Addressed:** SEC-02
- **Lines 337–375:**
  - Enclosed routes `/rfqs`, `/quotations`, `/orders`, `/invoices`, and `/invoices/{invoice}/payments` within `Route::middleware(['auth'])->group(...)`.
- **Rationale:** Prevents unauthenticated guests from hitting commercial endpoints directly.

### 2.3. [app/Http/Controllers/CommercialPaymentController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/CommercialPaymentController.php)
- **Defects Addressed:** SEC-02, SEC-04, SEC-06
- **Method `getActiveUser()`:**
  - *Before:* `$user = Auth::user() ?? User::where('role', 'buyer')->first() ?? User::first();`
  - *After:* `$user = Auth::user(); if (! $user) { abort(401, 'Unauthenticated.'); }`
- **Method `verify()`:**
  - Enclosed in `DB::transaction()`.
  - Added SQLite write-first lock: `DB::table('invoices')->where('id', $invoice->id)->update(['updated_at' => now()]);`.
  - Replaced floating-point sums and comparisons with integer paise methods `$invoice->totalVerifiedPaidPaise()` and `$invoice->totalAmountPaise()`.
- **Method `store()`:**
  - Added check: if payment method is not `cash`, `transaction_reference` is required and must not be empty.
  - Normalized reference via `trim($request->transaction_reference)`.
  - Checked for pre-existing non-rejected payment records with the same reference, returning validation error on collision.

### 2.4. [app/Http/Controllers/InvoiceController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/InvoiceController.php)
- **Defects Addressed:** SEC-02, SEC-05
- **Method `getActiveUser()`:**
  - *Before:* `$user = Auth::user() ?? User::where('role', 'supplier')->first() ?? User::first();`
  - *After:* `$user = Auth::user(); if (! $user) { abort(401, 'Unauthenticated.'); }`
- **Method `generate()`:**
  - Moved invoice lookup and creation inside an isolated `DB::transaction()`.
  - Acquired SQLite write lock: `DB::table('purchase_orders')->where('id', $order->id)->update(['updated_at' => now()]);`.
  - Re-checked for existing active invoice under lock, returning existing invoice if already created.

### 2.5. [app/Http/Controllers/PurchaseOrderController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/PurchaseOrderController.php)
- **Defects Addressed:** SEC-02, SEC-03
- **Method `getActiveUser()`:**
  - Replaced fallback logic with `Auth::user(); if (! $user) abort(401, 'Unauthenticated.');`.
- **Method `updateStatus()`:**
  - Removed `'payment_status' => 'nullable|string|in:unpaid,partially_paid,paid'` from validation.
  - Removed `$data['payment_status']` mutation.
  - Passed target status to policy authorization: `$this->authorize('updateStatus', [$order, $newStatus]);`.

### 2.6. [app/Http/Controllers/QuotationController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/QuotationController.php)
- **Defect Addressed:** SEC-02
- **Method `getActiveUser()`:**
  - Replaced fallback logic with `Auth::user(); if (! $user) abort(401, 'Unauthenticated.');`.

### 2.7. [app/Http/Controllers/RfqController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/RfqController.php)
- **Defect Addressed:** SEC-02
- **Method `getActiveUser()`:**
  - Replaced fallback logic with `Auth::user(); if (! $user) abort(401, 'Unauthenticated.');`.

### 2.8. [app/Http/Controllers/BuyerMarketplaceController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/BuyerMarketplaceController.php)
- **Defect Addressed:** SEC-02
- **Method `getBuyerUser()`:**
  - Removed phantom user creation `User::create(['name' => 'Demo Buyer', ...])`.
  - Returns `Auth::user()`; aborts 401 if unauthenticated.

### 2.9. [app/Http/Controllers/BuyerRequirementController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/BuyerRequirementController.php)
- **Defect Addressed:** SEC-02
- **Method `getBuyerUser()`:**
  - Removed phantom user creation `User::create(['name' => 'Demo Buyer', ...])`.
  - Returns `Auth::user()`; aborts 401 if unauthenticated.

### 2.10. [app/Policies/PurchaseOrderPolicy.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Policies/PurchaseOrderPolicy.php)
- **Defect Addressed:** SEC-03
- **Method `updateStatus(User $user, PurchaseOrder $order, ?string $targetStatus = null)`:**
  - Buyers cannot perform seller fulfillment steps (`processing`, `ready_for_dispatch`, `dispatched`).
  - Buyers can cancel when pending or confirm receipt (`delivered`).
  - Sellers / Supplier Organizations can perform fulfillment transitions (`processing`, `ready_for_dispatch`, `dispatched`, `cancelled`).
  - Admins can perform all transitions.

### 2.11. [config/app.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/config/app.php)
- **Defect Addressed:** SEC-07
- Added configuration entry: `'demo_mode' => (bool) env('APP_DEMO_MODE', false)`.

### 2.12. [app/Http/Middleware/EnsureRole.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Middleware/EnsureRole.php)
- **Defect Addressed:** SEC-07
- Updated middleware check:
  - Unauthenticated requests check `config('app.demo_mode', false)` instead of `app.env !== 'production'`.
  - If demo mode is false, guest requests are immediately redirected with 302, ignoring any session role values.

### 2.13. [app/Http/Controllers/DemoAuthController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/DemoAuthController.php)
- **Defects Addressed:** SEC-07, SEC-08
- In `switchRole()`, `simulateSendOtp()`, and `simulateVerifyOtp()`: added `if (! config('app.demo_mode', false)) abort(403, 'Demo mode disabled.');`.
- In `logout(Request $request)`: added `$request->session()->invalidate();` and `$request->session()->regenerateToken();`.

### 2.14. [phpunit.xml](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/phpunit.xml)
- **Defect Addressed:** SEC-07
- Added `<env name="APP_DEMO_MODE" value="true"/>`.

### 2.15. [database/migrations/2026_11_16_000002_add_unique_payment_reference_index.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/database/migrations/2026_11_16_000002_add_unique_payment_reference_index.php)
- **Defect Addressed:** SEC-06
- Migration adding partial unique index `idx_commercial_payments_tx_ref_unique` on `commercial_payments(transaction_reference)` where reference is non-null, non-empty, and status is not rejected.

### 2.16. [tests/Feature/ControlledRemediationSecurityAuditTest.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/tests/Feature/ControlledRemediationSecurityAuditTest.php)
- **Defects Addressed:** SEC-01 through SEC-08
- Comprehensive test suite containing 17 dedicated regression tests verifying all remediations.

---

## 3. Preserved Entities & Deferred Items

1. **Standalone Informational Website:** No files inside the standalone website directory or ZIP files were touched or inspected.
2. **SEC-09 Inventory Reconciliation on Delivery:** Not modified. Explicitly deferred to Phase 3 (GRN & Warehouse Operations).
3. **Database Records:** No production records deleted or corrupted.
