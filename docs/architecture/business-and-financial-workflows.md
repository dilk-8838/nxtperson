# Business & Financial Workflows — NxtPerson

## 1. End-to-End Commercial Lifecycle

```mermaid
flowchart LR
    Lot["Produce Lot / Input Product"]
    RFQ["RFQ & Quotations"]
    PO["Purchase Order (PO)"]
    Gate["FPO Gate Entry / Weighment / QA"]
    Ship["Shipment & Logistics"]
    GRN["Goods Receipt Note (GRN)"]
    Inv["Invoice (Integer Paise)"]
    Pay["Payment & Allocation"]
    Adj["Adjustment / Refund / Dispute"]

    Lot --> RFQ --> PO --> Gate --> Ship --> GRN --> Inv --> Pay --> Adj
```

## 2. Core Business Workflows
- **Master Products Catalogue:** Shared dataset via `CatalogueDataService` → web (`/products-catalogue`) + pure-PHP A4 PDF (`/products-catalogue/download`). Ordered per `CF-005` (IT → Agriculture → Packaging).
- **Distributor Directory (`OBS-001`):** Public search (`/distributors`) & JSON API (`/api/distributors/lookup`). Strict separation between **NxtPerson Verified** (`scopeNxtPersonVerified()`) and **Public Directory Listings**. API redacts `phone`/`whatsapp` when `contact_public` is `false` and exposes `is_nxtperson_verified`.
- **Farmer Lot & Shop Flows:** Farmers list lots, browse inputs (`/farmer/shop`), and link to the distributor locator (`Find Local Agro Stores`).
- **FPO Gate & Collective Operations:** Gate entry → weighment (`weight_discrepancy_tolerance_percentage = 5.0%` in `config/agritech.php`) → quality testing → inventory posting. Separation of duties tested in `REM-002C`.
- **Enterprise Procurement:** RFQs → Quotations → Purchase Orders → Shipments → GRNs → Returns → Disputes → Ratings.

## 3. Financial Rules & Current Status
- **Approved Warehouse / GRN Rules (`business-decisions.md`):**
  - Rule #1: Per-line-item check; quarantined/rejected excluded from completed/full delivery.
  - Rule #9: Quarantine release requires QA recommendation + independent WM approval (no self-approval).
  - Rule #10: Rejected stock stored in restricted compartment with WM disposition & ledger record.
  - Rule #12: Inventory corrections follow Op → Inv Officer → WM / Org Senior Admin (no self-approval).
  - Rule #13: Escalation triggers routed to Org Senior Admin.
  - Rule #17: GRN flow is Receiving Op → QA split → independent WM confirm → authoritative ledger.
- **Configurable Defaults (`config/agritech.php` — subject to CA/owner confirmation):**
  - `enforce_separation_of_duties`: `true` (`AGRITECH_SEPARATION_OF_DUTIES`)
  - `high_value_refund_threshold_paise`: `5000000` (`₹50,000`, pending `DTD-014` sign-off)
  - `weight_discrepancy_tolerance_percentage`: `5.0`
  - Money stored in **integer paise**; canonical weights use **accepted-only kg**; append-only audit history.
- **Pending Owner / CA Decisions (`DTD-014`):**
  - Statutory GST / TDS / TCS / refund approval workflow sign-off (`FIN-CF-001`–`005`).
  - Buyer delivery confirmation rules.
  - Confirmed PO cancellation rules.
- **Known Remediation Items:**
  - **K6:** `GoodsReceiptNotePolicy::finalizePhysical()` authorization.
  - **K7:** Invoice/payment query performance, financial idempotency, and money precision checks.
