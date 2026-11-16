# Phase 3 Architecture Investigation & Technical Specification
## Post-Order Operations, Goods Received Note (GRN) & Inventory Reconciliation

**Project:** NxtPerson Agritech  
**Framework:** Laravel 13.38.0  
**PHP Version:** 8.3.36  
**Database Driver:** SQLite 3 (Runtime: file-backed, Testing: `:memory:`)  
**Investigation Date:** November 16, 2026  
**Execution Mode:** STRICTLY READ-ONLY ARCHITECTURAL SPECIFICATION  
**Authoritative Workspace:** `C:\Users\Dilkhush Labana\Desktop\NXTperson website`  
**Classification Guide:** `[VERIFIED]` Established in source code/tests | `[INFERRED]` Technically deduced | `[PROPOSED]` Recommended Phase 3 design | `[UNRESOLVED]` Requires client confirmation

---

## 1. Executive Summary

This document constitutes the comprehensive, independent, read-only architectural investigation and technical specification for **Phase 3: Post-Order Operations & Inventory Reconciliation** of the NxtPerson Agritech platform.

Following the successful remediation and verification of Phase 1, Phase 2, and Phase 2.1 (SEC-01 through SEC-08), Phase 3 addresses the critical post-order lifecycle:
1. Transitioning Purchase Order confirmation authority exclusively to the seller party.
2. Governing seller-side fulfillment stages (`processing`, `ready_for_dispatch`, `dispatched`).
3. Introducing **Stage 1 physical delivery verification** through warehouse **Goods Received Notes (GRNs)** with multi-parameter physical inspection, weighing, and deduction logs.
4. Introducing **Stage 2 commercial buyer acceptance** separating physical receipt from buyer sign-off and dispute handling.
5. Establishing an append-only, auditable **Commercial Inventory Ledger** ensuring physical receipt and buyer acceptance reconcile with stock availability without double-crediting or premature leakage.
6. Aligning post-order commercial billing, credit notes, and integer-paise payments with accepted quantities.

---

## 2. Verified Project Identity

- **Active Directory:** `C:\Users\Dilkhush Labana\Desktop\NXTperson website` `[VERIFIED]`
- **Framework & Core:** Laravel 13.38.0 running on PHP 8.3.36 (cli) `[VERIFIED]`
- **Source Control:** Git branch `main`, tracking `origin/main` at commit `e6fa8ec` `[VERIFIED]`
- **Repository Integrity:** Confirmed presence of `artisan`, `composer.json`, `package.json`, `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, and `tests/` `[VERIFIED]`
- **Isolation Boundary:** The standalone informational website and its ZIP archives were neither opened, inspected, referenced, nor modified during this investigation `[VERIFIED]`
- **State Protection:** Zero source code files modified, zero migrations executed, zero database records altered during this investigation `[VERIFIED]`

---

## 3. Technical Baseline

### 3.1. Runtime vs. Testing Configuration
| Parameter | Runtime Environment (`.env`) | Testing Environment (`phpunit.xml`) | Verification |
| :--- | :--- | :--- | :---: |
| Database Connection | `sqlite` | `sqlite` | `[VERIFIED]` |
| Database Target | `database/database.sqlite` | `:memory:` | `[VERIFIED]` |
| Cache Store | `database` | `array` | `[VERIFIED]` |
| Session Driver | `database` | `array` | `[VERIFIED]` |
| Queue Connection | `database` | `sync` | `[VERIFIED]` |
| Filesystem Disk | `local` (`storage/app/private`) | `local` | `[VERIFIED]` |
| Demo Mode | `APP_DEMO_MODE=false` (fail-closed) | `APP_DEMO_MODE=true` | `[VERIFIED]` |

### 3.2. Architecture Stack & Package Inventory
- **Backend:** Laravel 13.38.0, PHP 8.3.36, Laravel Tinker 3.0 `[VERIFIED]`
- **Frontend & Bundling:** Blade Templates, Tailwind CSS v4.0.0, Vite 8.0.0, Laravel Vite Plugin 3.1 `[VERIFIED]`
- **Code Formatter:** Laravel Pint 1.27 `[VERIFIED]`
- **Test Framework:** PHPUnit 12.5.12 (264 passing feature and unit tests, 2,255 assertions) `[VERIFIED]`
- **Core Entities:** 61 Eloquent Models, 50 Controllers, 14 Policies, 16 Migrations `[VERIFIED]`

---

## 4. Existing Application Architecture Review

### 4.1. Users and Organizational Structure `[VERIFIED]`
The platform organizes actors using single-table inheritance on `users` with an enumerated `role` column:
- **Roles:** `farmer`, `supplier`, `distributor` (aliased to `supplier`), `buyer`, `fpo`, `cooperative` (aliased to `fpo`), `admin` ([User.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Models/User.php#L61-L119)).
- **Organizational Hierarchies:**
  - `supplier_organizations` and `supplier_members`: Allows multiple supplier users to represent a single commercial supplier entity.
  - `fpo_organizations`, `fpo_members`, and `fpo_farmer_memberships`: Represents Farmer Producer Organizations aggregating farmer produce.
- **Warehouse Gap `[VERIFIED]`:** Currently, **no `warehouse` role or `warehouses` table exists** in the application. Warehouse operations in Phase 2 were exclusively embedded in `FpoGateEntry` for FPO internal gate centers.

### 4.2. Commercial Workflow `[VERIFIED]`
- **Procurement Requirements:** `ProcurementRequirement` created by buyers to broadcast demand ([BuyerRequirementController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/BuyerRequirementController.php)).
- **Request for Quotation (RFQ):** `Rfq` and `RfqInvitation` manage supplier bidding ([RfqController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/RfqController.php)).
- **Quotations:** Sellers submit `Quotation` with unit prices, validity dates, and terms ([QuotationController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/QuotationController.php)).
- **Quotation Acceptance & Stock Reservation:**
  - In `QuotationController@accept`, the buyer accepts the quote, which locks the RFQ, declines competitors, deducts available stock, increments `reserved_quantity_kg` on `ProduceLot` or `FpoCollectiveListing`, and creates a `PurchaseOrder` ([QuotationController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/QuotationController.php#L240-L330)).
- **Invoicing & Payments:**
  - `InvoiceController@generate` generates invoices with write-first locking to prevent duplicates ([InvoiceController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/InvoiceController.php#L136-L178)).
  - `CommercialPaymentController@store` records offline payments with replay protection.
  - `CommercialPaymentController@verify` verifies settlement in integer paise with write locks on `invoices` ([CommercialPaymentController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/CommercialPaymentController.php#L220-L270)).

### 4.3. Existing Inventory Architecture `[VERIFIED]`
Inventory is tracked across three disparate models without a unified ledger:
1. `ProduceLot`: Columns `quantity_in_kg`, `confirmed_quantity_kg`, `available_quantity_kg`, `reserved_quantity_kg`, `sold_quantity_kg`.
2. `Product`: Columns `stock_quantity`, `is_available`.
3. `FpoCollectiveListing`: Columns `total_aggregated_quantity_kg`, `available_quantity_kg`, `reserved_quantity_kg`, `sold_quantity_kg`.

**Existing Code Paths Modifying Stock `[VERIFIED]`:**
1. Stock Commitment:
   - `BuyerMarketplaceController@reserveProduce`: `available_quantity_kg -= qty`, `reserved_quantity_kg += qty`.
   - `QuotationController@accept`: `available_quantity_kg -= qty`, `reserved_quantity_kg += qty`.
2. Stock Restoration on Cancellation:
   - `PurchaseOrderController@cancel`: `reserved_quantity_kg -= qty`, `available_quantity_kg += qty`.
3. FPO Internal Gate Intake:
   - `FpoInventoryPostingController@post`: `confirmed_quantity_kg += qty`, `available_quantity_kg += qty`.

**The Defect Deferred from Phase 2 (SEC-09) `[VERIFIED]`:**
When a `PurchaseOrder` is transitioned to `delivered` in `PurchaseOrderController@updateStatus`, **no stock adjustment occurs**. `reserved_quantity_kg` remains locked on the lot, and `sold_quantity_kg` is never credited.

---

## 5. Authoritative Phase 3 Business Rules

The following business rules govern the Phase 3 domain design:

### Rule A: Purchase-Order Confirmation Authority `[PROPOSED / MANDATORY]`
- In the current Phase 2 implementation, when a buyer accepts a quote or reserves produce, `PurchaseOrder` is directly initialized with status `confirmed` ([QuotationController.php](file:///C:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Http/Controllers/QuotationController.php#L325)).
- **Phase 3 Rule:** A buyer submission creates a purchase order in `pending_confirmation` status.
- **Only the seller party** (the seller farmer, member of the supplier organization, or member of the FPO organization) has authority to accept and confirm the purchase order.
- Buyers cannot confirm their own purchase orders, nor advance any seller fulfillment stage.

### Rule B: Strict Seller Fulfillment Pipeline `[VERIFIED / MANDATORY]`
After seller confirmation, only the seller party may advance the order through the verified operational pipeline:
$$\text{confirmed} \longrightarrow \text{processing} \longrightarrow \text{ready\_for\_dispatch} \longrightarrow \text{dispatched}$$
Transitions must be validated against the state machine. Arbitrary skips are prohibited.

### Rule C: Two-Stage Physical Delivery & Acceptance `[PROPOSED / MANDATORY]`
Physical delivery confirmation requires two independent, auditable counterparty actions:
1. **Stage 1 — Warehouse Physical Receipt (GRN):**
   - Authorized warehouse personnel inspect the arriving consignment and record a **Goods Received Note (GRN)**.
   - Records gross/tare weighments, moisture/foreign matter deductions, received quantity, accepted quantity, rejected quantity, damaged quantity, and shortages.
2. **Stage 2 — Buyer Acceptance:**
   - The buyer reviews the GRN inspection report, weighment slips, and photos.
   - The buyer can: `Accept in Full`, `Accept with Agreed Deductions`, or `Raise Dispute`.
   - Warehouse personnel cannot accept on behalf of the buyer; buyers cannot fabricate warehouse receipts.

### Rule D: Verified Inventory Integrity `[PROPOSED / MANDATORY]`
- Purchase order status alone must never increase sellable stock or credit sold stock.
- Only quantities accepted via an authorized GRN and approved by buyer acceptance may settle inventory.
- Quantities rejected, damaged, or shorted must remain segregated and accounted for.
- Support partial deliveries and multiple GRNs against a single purchase order.

### Rule E: Idempotent & Auditable Inventory Ledger `[PROPOSED / MANDATORY]`
- Every stock movement must be posted to an append-only, immutable **Commercial Inventory Ledger**.
- Each ledger entry must reference a source transaction, actor, timestamp, quantity delta, balance before/after, and unique idempotency key.

### Rule F: Financial & Commercial Reconciliation `[PROPOSED / MANDATORY]`
- Final payable amounts must reconcile with accepted physical quantities, not initial gross order totals.
- If accepted quantity is less than ordered quantity:
  - Generate an official **Commercial Credit Note** or amended billing statement.
  - Recalculate balance due based on accepted value in integer paise.

---

## 6. Authorization Matrix

The table below defines the strict access control matrix for all Phase 3 operations:

| Operational Action | Buyer | Seller Party | Warehouse Operator | Administrator |
| :--- | :---: | :---: | :---: | :---: |
| **Create Purchase Order** | **ALLOWED** | DENIED (403) | DENIED (403) | DENIED (403) |
| **Confirm Purchase Order** | DENIED (403) | **ALLOWED** | DENIED (403) | **ALLOWED** (Oversight) |
| **Process Order (`processing`)** | DENIED (403) | **ALLOWED** | DENIED (403) | **ALLOWED** (Oversight) |
| **Mark Ready for Dispatch** | DENIED (403) | **ALLOWED** | DENIED (403) | **ALLOWED** (Oversight) |
| **Record Dispatch & Carrier Details** | DENIED (403) | **ALLOWED** | DENIED (403) | **ALLOWED** (Oversight) |
| **Create Goods Received Note (GRN)** | DENIED (403) | DENIED (403) | **ALLOWED** | **ALLOWED** (Oversight) |
| **Record Weighbridge & Lab Quality** | DENIED (403) | DENIED (403) | **ALLOWED** | **ALLOWED** (Oversight) |
| **Record Accepted / Rejected Quantities**| DENIED (403) | DENIED (403) | **ALLOWED** | **ALLOWED** (Oversight) |
| **Review GRN Inspection Report** | **ALLOWED** | **ALLOWED** (Read) | **ALLOWED** | **ALLOWED** |
| **Execute Buyer Acceptance** | **ALLOWED** | DENIED (403) | DENIED (403) | DENIED (403) |
| **Raise Commercial Dispute** | **ALLOWED** | **ALLOWED** | DENIED (403) | **ALLOWED** |
| **Post Inventory Ledger Entry** | System / Gate | System / Gate | System / Gate | System / Gate |
| **Issue Commercial Credit Note** | DENIED (403) | **ALLOWED** | DENIED (403) | **ALLOWED** |

*Tenant Scoping Rule `[PROPOSED]`:* All actions must be scoped to the authenticated user's counterparty role on that specific `purchase_orders` record or warehouse organization. Foreign users receive HTTP 403. Unauthenticated visitors receive HTTP 401.

---

## 7. Proposed Domain Model & Database Schema

The diagram below illustrates the proposed entity relationships for Phase 3:

```mermaid
erDiagram
    PURCHASE_ORDER ||--o{ GOODS_RECEIVED_NOTE : "receives shipments via"
    PURCHASE_ORDER ||--o{ INVOICE : "billed through"
    GOODS_RECEIVED_NOTE ||--|{ GRN_ITEM : "contains items"
    GOODS_RECEIVED_NOTE ||--o{ GRN_INSPECTION_EVIDENCE : "evidenced by"
    GOODS_RECEIVED_NOTE ||--o| BUYER_ACCEPTANCE_RECORD : "signed off by"
    GOODS_RECEIVED_NOTE ||--o{ COMMERCIAL_DISPUTE : "may trigger"
    PURCHASE_ORDER ||--o{ INVENTORY_LEDGER_ENTRY : "commits/releases stock"
    GOODS_RECEIVED_NOTE ||--o{ INVENTORY_LEDGER_ENTRY : "posts physical stock"
    INVOICE ||--o{ COMMERCIAL_CREDIT_NOTE : "adjusted by"
```

### 7.1. Entity: `warehouses` (Receiving Facilities) `[PROPOSED]`
Stores authorized receiving hubs, mandis, and buyer warehouses.
- `id` (bigint, PK)
- `name` (string, e.g. "Gondal APMC Central Hub", "Adani Agri Logistics Cold Storage")
- `code` (string 50, unique, e.g. "WH-RAJ-001")
- `address`, `district`, `state`, `pincode` (strings)
- `manager_user_id` (foreignId -> users, nullable)
- `status` (string, default: `active`)
- `timestamps`

### 7.2. Entity: `goods_received_notes` (GRN Master) `[PROPOSED]`
Primary document recording the physical intake of a shipment.
- `id` (bigint, PK)
- `grn_number` (string 50, unique index, e.g. `GRN-20261116-4412`)
- `purchase_order_id` (foreignId -> purchase_orders, cascadeOnDelete)
- `warehouse_id` (foreignId -> warehouses, nullOnDelete)
- `received_by_user_id` (foreignId -> users, receiving inspector)
- `delivery_challan_number` (string 100, nullable)
- `carrier_name` (string 100, nullable)
- `vehicle_number` (string 30, index)
- `driver_name`, `driver_phone` (strings, nullable)
- `shipped_quantity_kg` (decimal 12,2)
- `gross_weight_kg` (decimal 12,2, nullable)
- `tare_weight_kg` (decimal 12,2, nullable)
- `net_weight_kg` (decimal 12,2, nullable)
- `moisture_percentage` (decimal 5,2, nullable)
- `foreign_matter_percentage` (decimal 5,2, nullable)
- `deduction_weight_kg` (decimal 12,2, default: `0.00`)
- `actual_received_quantity_kg` (decimal 12,2)
- `accepted_quantity_kg` (decimal 12,2)
- `rejected_quantity_kg` (decimal 12,2, default: `0.00`)
- `damaged_quantity_kg` (decimal 12,2, default: `0.00`)
- `shortage_quantity_kg` (decimal 12,2, default: `0.00`)
- `status` (string 30, index: `draft`, `received`, `inspected`, `pending_buyer_review`, `completed`, `disputed`, `cancelled`)
- `inspection_notes` (text, nullable)
- `received_at` (datetime)
- `inspected_at` (datetime, nullable)
- `idempotency_key` (string 100, unique index)
- `timestamps`

### 7.3. Entity: `grn_items` (Line Items) `[PROPOSED]`
Enables item-level segregation per lot, variety, or grade.
- `id` (bigint, PK)
- `goods_received_note_id` (foreignId -> goods_received_notes, cascadeOnDelete)
- `purchase_order_id` (foreignId -> purchase_orders)
- `item_type` (string: `produce_lot`, `product`, `fpo_collective`)
- `item_id` (bigint)
- `lot_number` (string 50, nullable)
- `received_quantity` (decimal 12,2)
- `accepted_quantity` (decimal 12,2)
- `rejected_quantity` (decimal 12,2)
- `unit` (string 20, default: `kg`)
- `inspection_grade` (string 20, nullable, e.g. `Grade-A`, `Grade-B`)
- `rejection_reason` (string, nullable)
- `timestamps`

### 7.4. Entity: `grn_inspection_evidences` (Photos & Slips) `[PROPOSED]`
- `id` (bigint, PK)
- `goods_received_note_id` (foreignId -> goods_received_notes, cascadeOnDelete)
- `uploaded_by` (foreignId -> users)
- `category` (string: `weighbridge_slip`, `quality_report`, `damaged_goods`, `vehicle_seal`)
- `storage_disk` (string 30, default: `local`)
- `storage_path` (string 500)
- `original_filename` (string 255)
- `mime_type` (string 100)
- `file_size` (integer)
- `notes` (text, nullable)
- `timestamps`

### 7.5. Entity: `buyer_acceptance_records` (Stage 2 Sign-Off) `[PROPOSED]`
- `id` (bigint, PK)
- `acceptance_number` (string 50, unique index, e.g. `ACC-20261116-8812`)
- `goods_received_note_id` (foreignId -> goods_received_notes, cascadeOnDelete)
- `purchase_order_id` (foreignId -> purchase_orders)
- `buyer_id` (foreignId -> users)
- `decision` (string 30: `accepted`, `partially_accepted`, `disputed`)
- `accepted_quantity_kg` (decimal 12,2)
- `accepted_value_paise` (bigint, integer-paise representation)
- `buyer_notes` (text, nullable)
- `accepted_at` (datetime)
- `idempotency_key` (string 100, unique index)
- `timestamps`

### 7.6. Entity: `commercial_disputes` `[PROPOSED]`
- `id` (bigint, PK)
- `dispute_number` (string 50, unique index, e.g. `DISP-20261116-1029`)
- `purchase_order_id` (foreignId -> purchase_orders)
- `goods_received_note_id` (foreignId -> goods_received_notes)
- `raised_by_user_id` (foreignId -> users)
- `disputed_against_user_id` (foreignId -> users)
- `dispute_category` (string: `excessive_shortage`, `quality_deviation`, `transit_damage`, `weight_tare_discrepancy`)
- `disputed_quantity_kg` (decimal 12,2)
- `claimed_deduction_paise` (bigint)
- `status` (string 30: `open`, `under_review`, `resolved`, `escalated`, `closed`)
- `resolution_type` (string 50: `credit_note_issued`, `goods_returned`, `dispute_withdrawn`, `reinspection_ordered`)
- `resolution_notes` (text, nullable)
- `resolved_by` (foreignId -> users, nullable)
- `resolved_at` (datetime, nullable)
- `timestamps`

### 7.7. Entity: `inventory_ledger_entries` (Unified Append-Only Ledger) `[PROPOSED]`
- `id` (bigint, PK)
- `entry_number` (string 50, unique index, e.g. `LEDG-20261116-9901`)
- `source_type` (string, morph e.g. `goods_received_note`, `purchase_order`, `manual_adjustment`)
- `source_id` (bigint)
- `inventory_entity_type` (string: `produce_lot`, `product`, `fpo_collective`)
- `inventory_entity_id` (bigint)
- `movement_type` (string 40, index: `order_reservation`, `order_cancellation_release`, `grn_receipt_confirmed`, `rejection_return`, `manual_stock_adjustment`)
- `quantity_delta_kg` (decimal 12,2)
- `available_balance_before_kg` (decimal 12,2)
- `available_balance_after_kg` (decimal 12,2)
- `reserved_balance_before_kg` (decimal 12,2)
- `reserved_balance_after_kg` (decimal 12,2)
- `sold_balance_before_kg` (decimal 12,2)
- `sold_balance_after_kg` (decimal 12,2)
- `actor_id` (foreignId -> users)
- `idempotency_key` (string 100, unique index)
- `reason` (string 255)
- `timestamps`

### 7.8. Entity: `commercial_credit_notes` `[PROPOSED]`
- `id` (bigint, PK)
- `credit_note_number` (string 50, unique index, e.g. `CRN-20261116-3021`)
- `invoice_id` (foreignId -> invoices)
- `purchase_order_id` (foreignId -> purchase_orders)
- `goods_received_note_id` (foreignId -> goods_received_notes)
- `buyer_id` (foreignId -> users)
- `seller_user_id` (foreignId -> users)
- `credited_quantity_kg` (decimal 12,2)
- `credited_amount_paise` (bigint)
- `reason_code` (string: `rejection_deduction`, `shortage_deduction`, `quality_rebate`)
- `status` (string: `issued`, `applied`, `refunded`, `void`)
- `issued_at` (datetime)
- `timestamps`

---

## 8. Workflow & State Machine Architecture

### 8.1. Integrated Post-Order State Machine
```mermaid
stateDiagram-v2
    [*] --> pending_confirmation : Buyer submits PO
    pending_confirmation --> confirmed : Seller Confirms (Seller Only)
    pending_confirmation --> cancelled : Buyer/Seller Cancels (Stock Released)
    confirmed --> processing : Seller Starts Packaging
    confirmed --> cancelled : Buyer/Seller Cancels (Stock Released)
    processing --> ready_for_dispatch : Seller Marks Ready
    ready_for_dispatch --> dispatched : Seller Dispatches Consignment
    dispatched --> grn_intake : Arrives at Warehouse
    state grn_intake {
        [*] --> grn_received : Warehouse Records Vehicle & Gross Weight
        grn_received --> grn_inspected : Warehouse Records Tare, Lab Tests & Rejections
        grn_inspected --> grn_pending_buyer : Warehouse Submits GRN for Acceptance
    }
    grn_pending_buyer --> buyer_accepted : Buyer Accepts Goods
    grn_pending_buyer --> buyer_disputed : Buyer Raises Dispute
    buyer_disputed --> dispute_resolution : Counterparties Resolve
    dispute_resolution --> buyer_accepted : Adjusted Acceptance
    buyer_accepted --> inventory_posted : Inventory Ledger Appends Movements
    inventory_posted --> financially_reconciled : Credit Note / Final Payment Settled
    financially_reconciled --> completed : Order Closed
    completed --> [*]
```

### 8.2. Operational Transitions & Preconditions
1. **PO Creation -> `pending_confirmation`:**
   - Precondition: RFQ awarded or ProduceLot reserved.
   - Stock Action: Decrements `available_quantity_kg`, increments `reserved_quantity_kg`.
   - Authorized Actor: **Buyer**.
2. **`pending_confirmation` -> `confirmed`:**
   - Precondition: Order in `pending_confirmation`.
   - Authorized Actor: **Seller Party Only**.
3. **`confirmed` -> `processing` -> `ready_for_dispatch` -> `dispatched`:**
   - Precondition: Sequential advancement; carrier details and dispatch notes supplied.
   - Authorized Actor: **Seller Party Only**.
4. **`dispatched` -> GRN Intake:**
   - Precondition: Shipment physically arrives at destination warehouse.
   - Authorized Actor: **Warehouse Operator**.
5. **GRN Physical Inspection (`grn_inspected`):**
   - Gross weight minus tare weight determines net received weight.
   - Moisture/foreign matter percentage calculates weight deduction.
   - Accepted quantity = $\text{Net Weight} - \text{Deductions} - \text{Rejected} - \text{Damaged}$.
   - Authorized Actor: **Warehouse Operator**.
6. **Buyer Acceptance (`buyer_accepted`):**
   - Precondition: GRN in `pending_buyer_review`.
   - Buyer reviews photographic evidence and deduction breakdown.
   - Authorized Actor: **Buyer Only**.
7. **Inventory & Financial Reconciliation (`inventory_posted`):**
   - Atomic ledger execution:
     - On Lot: `reserved_quantity_kg -= accepted_qty`, `sold_quantity_kg += accepted_qty`.
     - Rejection/Shortage: `reserved_quantity_kg -= rejected_qty`, `available_quantity_kg += rejected_qty` (restored to seller inventory or quarantined).
   - Commercial invoice reconciled: if accepted value < invoiced value, issue `commercial_credit_notes`.
   - Order status transitions to `completed`.

---

## 9. Concurrency, Locking & Idempotency Architecture

### 9.1. Concurrency Threats in Post-Order Operations
1. **Simultaneous GRN Creation:** Multiple warehouse operators attempting to create receipts for the same arriving vehicle or order.
2. **Duplicate Buyer Acceptance:** Double-clicks or network retries triggering duplicate stock deductions or credit note issuances.
3. **Concurrent Partial Receipts:** Two trucks arriving on the same day for a split delivery racing to update remaining order quantities.
4. **SQLite Lock Upgrades:** Read-before-write transactions causing `SQLITE_BUSY` deadlocks.

### 9.2. Implemented & Proposed Locking Patterns
- **Write-First Reservation Lock `[VERIFIED / MANDATORY]`:**
  Under SQLite, transactions must execute a write operation immediately at transaction start to acquire a `RESERVED` lock:
  ```php
  DB::table('purchase_orders')->where('id', $order->id)->update(['updated_at' => now()]);
  $lockedOrder = PurchaseOrder::findOrFail($order->id);
  ```
- **Idempotency Keys `[PROPOSED]`:**
  Every GRN, Buyer Acceptance, and Ledger entry enforces a database-level unique constraint on `idempotency_key`:
  - GRN: `idempotency_key = "GRN-PO-{$poId}-WAYBILL-{$waybillNumber}"`
  - Acceptance: `idempotency_key = "ACCEPT-GRN-{$grnId}"`
  - Ledger: `idempotency_key = "LEDG-GRN-{$grnId}-ITEM-{$itemId}-{$movementType}"`
- **Quantity Conservation Invariant `[PROPOSED]`:**
  Before committing an acceptance, the application asserts:
  $$\text{Shipped Qty} = \text{Accepted Qty} + \text{Rejected Qty} + \text{Damaged Qty} + \text{Shortage Qty}$$
  Discrepancies trigger validation errors before any ledger mutation.

---

## 10. Financial Reconciliation & Commercial Settlement

### 10.1. Discrepancy Scenarios
| Scenario | Delivered vs. Ordered | Accepted vs. Shipped | Commercial Adjustment Required |
| :--- | :---: | :---: | :--- |
| **Full Delivery & Perfect Match** | 1000 kg vs 1000 kg | 1000 kg accepted | No adjustment. Invoice settles at full ₹ value. |
| **Transit Shortage** | 900 kg vs 1000 kg | 900 kg accepted | 100 kg shortage. Credit Note issued for 100 kg. Balance due reduced to 900 kg value. |
| **Quality Rejection at Gate** | 1000 kg vs 1000 kg | 800 kg accepted, 200 kg rejected | 200 kg rejected. Credit note issued for 200 kg. Seller must arrange return or salvage. |
| **Split Delivery (Multiple GRNs)** | 500 kg Truck 1, 500 kg Truck 2 | 500 kg accepted per GRN | Order status remains `partially_delivered` until Truck 2 GRN is accepted. |

### 10.2. Integer-Paise Financial Math `[VERIFIED / MANDATORY]`
- In accordance with Phase 2.1 standards ([Invoice.php](file:///C:/Users/Dilkhush Labana/Desktop/NXTperson website/app/Models/Invoice.php#L123-L209)), all post-order credit calculations must be conducted in integer paise:
  $$\text{Accepted Amount (Paise)} = \text{accepted\_quantity} \times \text{unit\_price\_paise} + \text{tax\_paise}$$
  $$\text{Credit Note Amount (Paise)} = \text{Invoice Total (Paise)} - \text{Accepted Amount (Paise)}$$
- Floating-point arithmetic is strictly prohibited in financial reconciliation controllers.

---

## 11. Application Layer & UI Impact Map

### 11.1. Controllers
| Controller | Scope | Status | Planned Phase 3 Responsibilities |
| :--- | :--- | :---: | :--- |
| `PurchaseOrderController.php` | Order Management | Existing | Update `updateStatus` to enforce seller-only confirmation; remove direct `delivered` jump. |
| `GoodsReceivedNoteController.php` | GRN Workflows | **Proposed** | Creation, weighment recording, lab quality entry, PDF export. |
| `BuyerAcceptanceController.php` | Buyer Sign-Off | **Proposed** | Review interface, acceptance confirmation, dispute submission. |
| `CommercialDisputeController.php` | Dispute Handling | **Proposed** | Counterparty messaging, evidence upload, dispute resolution. |
| `InventoryLedgerController.php` | Stock Auditing | **Proposed** | Append-only ledger views for administrators and FPO managers. |
| `CommercialCreditNoteController.php` | Financial Billing | **Proposed** | Credit note issuance, application against invoices, PDF printout. |

### 11.2. Policies
- `PurchaseOrderPolicy.php` `[MODIFIED]`: Update `updateStatus` so `confirmed` requires `isSeller` exclusively. Remove buyer ability to trigger `delivered`.
- `GoodsReceivedNotePolicy.php` `[PROPOSED]`: Restrict GRN creation/mutation to warehouse operators. Restrict viewing to order counterparties.
- `BuyerAcceptancePolicy.php` `[PROPOSED]`: Restrict acceptance decisions strictly to the order buyer.

### 11.3. Blade Views
- `resources/views/pages/order-detail.blade.php`: Update status progress tracker to show GRN status and Buyer Acceptance milestones.
- `resources/views/pages/grn-create.blade.php`: Warehouse vehicle intake, gross/tare scale recording, and deduction calculation interface.
- `resources/views/pages/grn-detail.blade.php`: Comprehensive inspection report with photographic evidence, lab values, and counterparty status.
- `resources/views/pages/buyer-acceptance-show.blade.php`: Buyer review portal with side-by-side ordered vs accepted comparisons and dispute buttons.
- `resources/views/pages/credit-note-print.blade.php`: Official printable credit note document for accounting records.

---

## 12. Security Threat & Vulnerability Analysis

| Vulnerability Threat | Attack Vector | Phase 3 Architectural Countermeasure |
| :--- | :--- | :--- |
| **Unauthorized Receipt Fabrication** | Malicious seller or buyer submits fake GRN to force invoice settlement. | `GoodsReceivedNotePolicy` enforces warehouse operator role; unauthenticated or non-warehouse users receive HTTP 403. |
| **Self-Confirmation by Buyer** | Buyer submits `status: confirmed` on their own purchase order to lock seller stock. | Policy restricts `PurchaseOrder::STATUS_CONFIRMED` transition strictly to `$isSeller`. |
| **Replay & Double-Credit Attacks** | Network retry resubmits buyer acceptance or inventory posting. | `idempotency_key` unique index on `buyer_acceptance_records` and `inventory_ledger_entries`. |
| **Stock Leakage on Rejections** | Rejected goods remain deducted from seller stock without return accounting. | Ledger automatically re-credits rejected goods to available stock or quarantines them. |
| **Invoice / Settlement Drift** | Payment verified for full invoice despite partial delivery. | Credit note generation automatically adjusts outstanding invoice balance due. |

---

## 13. Testing and Acceptance Plan

The Phase 3 test suite must be implemented in `tests/Feature/PhaseThreePostOrderOperationsTest.php` and contain the following test cases:

### Authorization Suite
1. `test_buyer_cannot_confirm_purchase_order`: Asserts HTTP 403 when buyer posts `status: confirmed`.
2. `test_seller_can_confirm_their_purchase_order`: Asserts HTTP 302 and status updates to `confirmed`.
3. `test_unrelated_seller_cannot_confirm_order`: Asserts HTTP 403 when foreign seller attempts confirmation.
4. `test_buyer_cannot_create_goods_received_note`: Asserts HTTP 403 when buyer posts to `/grns`.
5. `test_seller_cannot_create_goods_received_note`: Asserts HTTP 403 when seller posts to `/grns`.
6. `test_warehouse_operator_can_create_grn`: Asserts successful GRN creation.
7. `test_warehouse_operator_cannot_accept_goods_for_buyer`: Asserts HTTP 403 when warehouse user attempts buyer acceptance.

### GRN & Inspection Suite
8. `test_grn_calculates_net_weight_and_deductions_accurately`: Validates gross minus tare minus moisture deduction math.
9. `test_grn_requires_inspection_evidence_for_damaged_goods`: Asserts validation error if damage recorded without photos.
10. `test_duplicate_grn_submission_is_prevented_by_idempotency_key`: Asserts duplicate request returns existing GRN idempotently.
11. `test_multiple_grns_supported_for_split_delivery`: Asserts multiple GRNs attach cleanly to single PO.

### Inventory Ledger Suite
12. `test_inventory_ledger_entry_created_upon_buyer_acceptance`: Asserts append-only ledger entry with balance before/after.
13. `test_rejected_quantities_are_restored_to_seller_inventory`: Asserts `ProduceLot.available_quantity_kg` re-credited.
14. `test_accepted_quantities_are_credited_to_sold_pool`: Asserts `ProduceLot.sold_quantity_kg` credited.
15. `test_inventory_cannot_be_double_posted`: Asserts repeated posting attempts fail idempotently.

### Commercial Reconciliation Suite
16. `test_credit_note_generated_when_accepted_quantity_less_than_order`: Asserts credit note creation and integer-paise match.
17. `test_invoice_balance_due_reflects_credit_note_deductions`: Asserts `balanceDuePaise()` decrements by credited amount.
18. `test_commercial_dispute_blocks_final_settlement`: Asserts invoice cannot settle as paid while dispute is open.

---

## 14. Dependency-Based Implementation Roadmap

The implementation must proceed in 6 strictly sequential stages:

```mermaid
flowchart TD
    S1["Stage 1: Core Schema & Migrations<br/>(warehouses, GRNs, ledger, credit notes)"]
    S2["Stage 2: PO Confirmation Restructuring<br/>(Seller-only confirmation in PurchaseOrderController)"]
    S3["Stage 3: Warehouse GRN Workflow<br/>(Intake, weighing, quality testing, evidence uploads)"]
    S4["Stage 4: Buyer Acceptance & Disputes<br/>(Review interface, sign-off, dispute handling)"]
    S5["Stage 5: Inventory Ledger Execution<br/>(Atomic ledger posting, lot balance updates)"]
    S6["Stage 6: Commercial & Financial Reconciliation<br/>(Credit notes, integer paise balance adjustment)"]

    S1 --> S2
    S2 --> S3
    S3 --> S4
    S4 --> S5
    S5 --> S6
```

### Stage Details:
1. **Stage 1: Core Schema & Migrations**
   - Tables: `warehouses`, `goods_received_notes`, `grn_items`, `grn_inspection_evidences`, `buyer_acceptance_records`, `commercial_disputes`, `inventory_ledger_entries`, `commercial_credit_notes`.
   - Gate: Migrations execute cleanly on SQLite in-memory without breaking pre-existing tests.
2. **Stage 2: Purchase Order Confirmation Restructuring**
   - Modify `PurchaseOrderPolicy.php` and `PurchaseOrderController.php` so `pending_confirmation` -> `confirmed` is strictly seller-authorized.
   - Update `QuotationController@accept` and `BuyerMarketplaceController@reserveProduce` to initialize orders in `pending_confirmation`.
   - Gate: All 264 existing tests pass or are updated for the new initial status.
3. **Stage 3: Warehouse GRN & Inspection Workflow**
   - Implement `GoodsReceivedNoteController`, `GoodsReceivedNotePolicy`, and GRN Blade views.
   - Gate: Warehouse operators can record intake, weighbridge data, and deductions.
4. **Stage 4: Buyer Acceptance & Dispute Workflow**
   - Implement `BuyerAcceptanceController`, `CommercialDisputeController`, and review portals.
   - Gate: Buyer can accept or dispute; unauthorized actors are rejected with 403.
5. **Stage 5: Inventory Ledger & Stock Settlement**
   - Implement `InventoryLedgerService` with serialized SQLite write locks and atomic balance updates.
   - Gate: Stock movements are verified across `ProduceLot`, `Product`, and `FpoCollectiveListing`.
6. **Stage 6: Financial Reconciliation & Invoicing Alignment**
   - Implement `CommercialCreditNoteService` and update `CommercialPaymentController` balance calculations.
   - Gate: Credit notes reconcile with integer-paise invoice balances.

---

## 15. Unresolved Business Decisions & Client Confirmation Items

The following items require explicit business confirmation prior to Stage 1 migration rollout:

1. **Shortage Tolerance Policy `[UNRESOLVED]`:**
   - Does NxtPerson enforce an industry-standard shrinkage/transit shortage tolerance (e.g., $\pm 1\%$ or $\pm 2\%$ for bulk grain/cotton) where shortages within tolerance are automatically accepted without triggering disputes?
2. **Rejection Logistics & Custody `[UNRESOLVED]`:**
   - When goods are rejected at the destination warehouse, who bears physical custody? Does the warehouse hold rejected stock in quarantine, or does the driver take rejected goods back immediately?
3. **Invoice Amendment vs. Credit Note `[UNRESOLVED]`:**
   - If an order is partially delivered, should the existing `Invoice` be voided and re-issued for the accepted amount, or should the original Invoice remain active with an attached `CommercialCreditNote`? (Indian GST compliance typically mandates formal Credit Notes for issued commercial invoices).
4. **Warehouse Multi-Tenancy `[UNRESOLVED]`:**
   - Are warehouses operated by third-party logistics (3PL) providers, buyer-owned facilities, or FPO federations? Should warehouse personnel belong to a specific tenant organization, or is it a system-wide operational role?

---

## 16. Backward Compatibility & Regression Risks

1. **Existing Test Fixtures Expecting Initial `confirmed` Status:**
   - Existing tests in `CommercialPaymentIntegrityTest.php` and `BatchTwoMarketplaceAndTradingTest.php` instantiate purchase orders directly in `confirmed` status.
   - **Mitigation:** Ensure model factories and seeders default to `confirmed` for legacy payment tests, while new Phase 3 feature tests explicitly test the `pending_confirmation` lifecycle.
2. **Existing Rating Eligibility Milestone:**
   - In [PurchaseOrder.php](file:///C:/Users/Dilkhush Labana/Desktop/NXTperson website/app/Models/PurchaseOrder.php#L233), `isCompletedForRating()` checks `status === self::STATUS_DELIVERED`.
   - **Mitigation:** Update this method to check for completed buyer acceptance (`status === self::STATUS_COMPLETED || $this->acceptanceRecord()->exists()`).
3. **Database Performance on Ledger Queries:**
   - As ledger entries accumulate, stock calculation queries must remain sub-millisecond.
   - **Mitigation:** Maintain denormalized balance columns (`available_quantity_kg`, `reserved_quantity_kg`, `sold_quantity_kg`) on `produce_lots` updated within the ledger transaction, rather than running real-time sums across millions of ledger rows.

---

## 17. Final Readiness Verdict

### Assessment:
- The Phase 1, 2, and 2.1 remediation baseline is completely verified (264 passing tests, 0 failures, 0 errors).
- The existing commercial and monetary architecture (integer paise, write-first locking, policy isolation) provides a robust foundation for Phase 3.
- The business rules, state machines, database schemas, and authorization boundaries for Post-Order Operations and Inventory Reconciliation are fully specified and ready for implementation.

### Readiness Determination:
**READY FOR PHASE 3 IMPLEMENTATION UPON CLIENT APPROVAL OF UNRESOLVED BUSINESS ITEMS**
