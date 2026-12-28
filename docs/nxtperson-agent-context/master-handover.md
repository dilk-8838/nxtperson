# **NxtPerson Agritech — Complete Master Project Handover**

Historical plans · Implemented functionality · Current remediation · Approved business rules · Future roadmap · Technical and operational details

Core platform substantially implemented

Phase 3 and OPS-001 still require completion

Production deployment not authorized

This is the consolidated picture of NxtPerson Agritech, including the original website/product plans, the later enterprise architecture, the remediation programme, the current migration work and the future roadmap.

One distinction matters throughout:

- **Planned:** Discussed or designed, but not necessarily implemented.
- **Reported implemented:** Antigravity reported the feature as implemented.
- **Reviewed:** Source code or test evidence was supplied and reviewed in our discussions.
- **Pending:** Still needs implementation, verification, a business decision or authorization.
- **Deferred:** Deliberately postponed.

I have included small product details as well as the larger backend work. A dashboard metric, a missing icon, an authorization check and a financial ledger may seem unrelated, but they're all part of the same product.

# **1. The vision of NxtPerson Agritech**

NxtPerson is intended to be an integrated agricultural commerce and procurement platform connecting the agricultural supply chain.

The product is designed around three broad layers:

## **1. Marketplace**

Discover, connect, negotiate and transact.

- Farmers and FPOs
- Buyers and exporters
- Suppliers
- Produce listings
- RFQs and quotations
- Purchase orders
- Payments and invoices

## **2. Procurement and Operations**

Manage the physical movement and commercial execution of produce.

- Quality and certification
- Logistics
- Warehouses
- Inventory
- Dispatch
- Weighbridge
- GRN and reconciliation
- Finance and disputes

## **3. AI and Enterprise Intelligence**

Turn transaction and agricultural data into useful decisions.

- Supplier recommendations
- Computer vision
- Price intelligence
- Demand forecasting
- Procurement assistant
- Analytics
- ERP-style reporting

The ultimate objective is not just to help someone find agricultural produce. It is to support the transaction from discovery to delivery, quality acceptance, inventory posting, invoicing, payment and reconciliation.

# **2. Original website and product plans**

## **2.1 Original website redesign and client requirements**

During the November 2026 website discussions, you collected specific client requirements and asked that the existing Laravel application be improved rather than replaced with an unrelated website.

The requested changes included:

- Satellite-based land mapping.
- A **Know Your Soil** service.
- A prominent **Book a Request** action.
- Buyer/exporter dashboards with operational and financial metrics.
- Three distinct product layers: Marketplace, Procurement Operations and Intelligence.
- Moving Farmer Services into the Solutions section.
- Removing the old eight-stage value journey section and its page.
- Replacing all website emojis with proper icons.
- Using three supplied reference images for the buyer homepage and satellite-mapping experience.

You also gave an important scope instruction: wait for client requirements before adding speculative features, preserve the current working version and document completed features, limitations and requests.

The old eight-stage value journey was explicitly unwanted. It should not quietly return in a redesign.

## **2.2 Homepage and navigation**

The planned public-facing structure includes:

- Marketplace.
- Procurement and Operations.
- Intelligence.
- Solutions.
- Farmer Services within Solutions.
- Know Your Soil.
- Satellite land mapping.
- Buyer/exporter-facing functionality.

The visual direction was to use consistent icons instead of emojis throughout the site.

This is a small detail with a large effect on product consistency: icons should be consistent in navigation, cards, buttons, status indicators and feature sections.

## **2.3 Satellite land mapping**

The `/satellite` feature was discussed as a way to let users view and understand agricultural land through satellite imagery.

The reported implementation included:

- Leaflet map integration.
- GeoJSON-based land boundaries.
- Optical imagery layer.
- NDVI vegetation layer.
- NDWI water/moisture-related layer.
- A provider abstraction so satellite imagery providers can be changed without rewriting the whole mapping feature.

[個人農家でも衛星データが使える時代がキタ！AIで実現した衛星データ取得アプリ｜とみやす@野良テック日誌](https://images.openai.com/static-rsc-4/Naf78VkrC5CRgptuubS8zepTEZhGTwAhFUOctn6_nu1dF8IwvChhPJkFIlZAxTNSaIHQ9CT2GWxz2F-1ipeceK6nLWXoBVWYdzRDC8zZ5fc8N3bwapIf4vS-32L0QRiDeXdQ4YEQoc1pudGEYndjVEuKTXw18Ve1VN48ZrSHhNs?purpose=inline)

[Agricoltura di precisione, mappatura del terreno agricolo](https://images.openai.com/static-rsc-4/0G4n419xKkCCln3MG5XEJV4AJbU7vMrkd6NqmNVOqt5JX2tqiKZ8hN0t4kZ_8QP03hXRQxTbi24tq1iz5Qaacr8cSs9wufKCR9Mm-GKO0dh9P4YzauWYqKrOWKtXgxy1cE0IOUsugAdSGduxJYIBMXhLAImL7hU9iIlYERtGj7Y?purpose=inline)

[Satellite analysis service guide](https://images.openai.com/static-rsc-4/1-rQtF8SKuEz6y4oS-iV4qoTBdDxkvaoYGmLUzQ5r1ewgtOZJKBV7J-9GXLUtI8EWE0uXm532hEdor1-x30w_a7n_SdWYGiAlH5F81G3VHv4g2kXXS21VB7mKBAiH5-CO_TXORe1qFpiMgXg_E2F2-rOBXPSR9n0ZTqRyuni7pA?purpose=inline)

14

**External dependency:** Sentinel Hub credentials were identified as an outstanding requirement in the earlier implementation report. Do not assume that every imagery layer is live and production-ready merely because the interface exists.

## **2.4 Know Your Soil**

The planned service is a farmer-facing soil-testing request workflow.

The desired entry point is:

**Know Your Soil → Book a Request**

The reported implementation included:

- Public request booking.
- A six-stage request lifecycle.
- Private tracking.
- Administrative/officer processing.
- Soil-report access.

The later enterprise security requirements expanded this into:

- Secure, signed tracking tokens.
- Token expiry.
- Revocation.
- Assigned-officer access.
- Organization-level access restrictions.
- Platform Admin exceptional access with audit logging.
- No ability for a public user to modify internal processing status or soil results.

A Gujarat soil-health-card PDF template was previously identified as an external dependency or unresolved integration detail.

## **2.5 Buyer and exporter dashboard**

The dashboard requirements were unusually specific. They included more than just total sales.

The requested metrics and widgets were:

| Dashboard feature        | Purpose                           |
| ------------------------ | --------------------------------- |
| Overall Growth           | Business growth indicator         |
| Total Sales              | Total sales value                 |
| Total Cost               | Procurement/business cost         |
| Active Orders            | Orders currently in progress      |
| Pending Inspection       | Produce awaiting inspection       |
| Monthly Procurement      | Procurement over time             |
| Average Supplier Quality | Supplier quality indicator        |
| Meeting Calendar         | Upcoming meetings                 |
| Quotes Received          | Incoming quotations               |
| Quotes Pending           | Quotations awaiting action        |
| Quotes Processed         | Completed quotation handling      |
| Deliveries               | Delivery status and activity      |
| Average Price            | Average procurement/produce price |
| Track Order              | Order tracking                    |

The reported dashboard work included metrics, charts, quotes, meetings and tracking.

Small but important details:

- Quote counts need to distinguish received, pending and processed.
- Inspection status must be visible independently of order status.
- Deliveries should not be confused with purchase-order completion.
- Average supplier quality should be treated as a meaningful metric, not a decorative number.
- Calendar functionality was specifically requested.
- Track Order was intended as an accessible buyer action.

The underlying data should eventually come from actual transaction and inspection records rather than static or simulated dashboard values.

# **3. Official product roadmap: Phases 1–3**

This was the original high-level product roadmap.

## **Phase 1 — Core Buyer Marketplace**

The goal was to establish the core marketplace and transaction lifecycle.

Planned features:

1. User registration.
2. User verification.
3. Buyer dashboards.
4. Produce discovery.
5. RFQs.
6. Quotations.
7. Supplier discovery and management.
8. Purchase orders.
9. Payments.
10. Invoices.
11. Notifications.

The purpose was to get buyers and suppliers through the basic commercial transaction process.

**Status:** Reported substantially implemented and later audited. It had known defects requiring remediation.

## **Phase 2 — Procurement Operations**

The next phase extended beyond digital commerce into physical-world operations.

Planned features:

1. Quality management.
2. Certificates.
3. Logistics.
4. Inventory.
5. Warehouse management.
6. Goods Receipt Notes.
7. Reconciliation.
8. Contracts.
9. Export documentation.

This phase is what makes the platform operationally useful rather than simply a marketplace.

**Status:** Reported implemented and audited, with defects and security/integrity improvements subsequently addressed.

## **Phase 3 — AI and Enterprise Intelligence**

The long-term intelligence layer included:

- AI-powered supplier recommendations.
- Computer vision.
- Price intelligence.
- Demand forecasting.
- Procurement assistant.
- Analytics.
- ERP-style capabilities.

These are future product capabilities, not all completed features.

The later Phase 3 architecture also introduced a much more detailed transaction, logistics, inventory and finance design. That later work is described in Section 8.

# **4. User types and platform roles**

The platform's different participants have different responsibilities.

| Participant             | Main responsibilities                               |
| ----------------------- | --------------------------------------------------- |
| Farmer                  | Produce, reservations, deliveries, soil services    |
| FPO                     | Farmer organization and produce aggregation         |
| Buyer                   | Produce discovery, RFQs, POs, payment, acceptance   |
| Supplier                | Commercial quotation and order fulfillment          |
| Logistics organization  | Transport and shipment operations                   |
| Warehouse operator      | Receiving, compartments and stock handling          |
| QA inspector            | Quality inspection and classification               |
| Inventory Officer       | Inventory investigation and corrections             |
| Warehouse Manager       | Inventory approval and warehouse oversight          |
| Finance Officer         | Payment records, allocation and execution           |
| Finance Manager         | Verification, reconciliation and ordinary approvals |
| Senior Finance Approver | High-value and exceptional financial approvals      |
| Org Senior Admin        | Exceptional organization-level authority            |
| Platform Admin          | Exceptional platform-wide oversight                 |

## **4.1 Supplier and FPO role matrix**

An approved role matrix was defined for commercial operations.

| Role                 | Access                                             |
| -------------------- | -------------------------------------------------- |
| Supplier `owner`     | Read and authorized ordinary commercial operations |
| Supplier `manager`   | Read and authorized ordinary commercial operations |
| `sales_rep`          | Read-only POs/invoices, initiate/escalate disputes |
| FPO `admin`          | Authorized ordinary leadership operations          |
| FPO `ceo`            | Authorized ordinary leadership operations          |
| FPO `board_director` | Authorized ordinary leadership operations          |
| FPO `staff`          | Read-only                                          |

The `sales_rep` must not confirm or process POs, dispatch, create invoices, adjust finance records, allocate payments, cancel accepted orders or resolve disputes.

Direct `seller_user_id` grants read access only.

The proposed FPO `manager` and `qa_officer` roles were not approved.

## **4.2 Organization management**

The platform has organization-level management for buyer and logistics organizations, along with FPO and supplier membership systems.

The important requirements are:

- Membership status controls access.
- Organization boundaries are enforced on the backend.
- Last active administrator protection.
- Revocation of access during offboarding.
- Pending approvals are reassigned or re-evaluated.
- No approval is automatically granted because a user leaves.

# **5. Detailed marketplace and procurement feature set**

This is the functional foundation of the business platform.

## **5.1 Produce marketplace**

The marketplace is intended to support:

- Produce listings.
- Product discovery.
- Supplier discovery.
- Produce specifications.
- Quality attributes.
- Pricing.
- Quantity availability.
- Organization-level purchasing.
- Farmer/FPO supply.
- Buyer procurement.

## **5.2 RFQs and quotations**

The commercial workflow includes:

1. Buyer discovers produce.
2. Buyer sends an RFQ.
3. Supplier receives the RFQ.
4. Supplier submits quotation.
5. Buyer reviews quotation.
6. Buyer accepts or rejects.
7. Accepted quotation proceeds to the order lifecycle.

The later remediation identified a quotation acceptance bypass: accepting a quotation must go through the shared purchase-order lifecycle service rather than independently modifying status.

## **5.3 Purchase orders**

The purchase-order system is intended to handle:

- Order creation.
- Supplier confirmation.
- Multiple line items.
- Product specifications.
- Negotiated commercial terms.
- Order status.
- Dispatch.
- Delivery.
- Cancellation.
- Payment terms.
- Advance payment.
- Disputes.

The later Phase 3 blueprint specifically planned multi-item POs, commercial lifecycle enforcement and SLA daemons.

## **5.4 PO reminders and expiry**

The approved policy includes:

- Day 6: seller reminder.
- Day 7: unresponded PO expires.
- Undispatched reservations are released after expiry.
- Reminder goes to authorized seller order-management users and the seller's primary admin.

These are lifecycle rules, not merely notification text.

## **5.5 PO cancellation**

Before dispatch:

\- Buyer and seller must consent through platform negotiation.

After dispatch:

- No ordinary cancellation.
- Use exception or dispute workflows.

If an advance payment exists:

\- Settlement must use refund/reversal procedures.

Reservations are released only after cancellation is finalized.

Neither party may unilaterally cancel an accepted PO.

# **6. Delivery, shipment, logistics and quality management**

This is one of the most important areas of the application.

## **6.1 Shipment lifecycle**

The planned and implemented operational domain includes:

- Dispatch warehouse.
- Shipment creation.
- Shipment tracking.
- Dispatch evidence.
- Gate operations.
- Arrival.
- Receiving.
- Quality classification.
- GRN.
- Delivery completion.

The shipment must be tied to the correct organization and warehouse.

A caller must not be able to override the authorized dispatch warehouse by supplying a different ID.

## **6.2 Multiple and partial deliveries**

The Phase 3 design expanded delivery handling to support:

- Multiple GRNs.
- Partial deliveries.
- Accepted quantity.
- Rejected quantity.
- Damaged or quarantined quantity.
- Line-level delivery reconciliation.

The approved rule is that only accepted quantity counts toward completed delivery.

A shipment arriving at a destination is not, by itself, proof of successful accepted delivery.

## **6.3 Weighbridge and gate operations**

The later enterprise design included weighbridge and gate workflows.

The intended system must:

- Record actual physical quantities.
- Validate the shipment state.
- Associate the correct warehouse.
- Prevent mixed-unit summation.
- Keep dispatch and receiving records consistent.
- Prevent gate exit quantities from exceeding authorized quantities.

The mixed-unit gate-exit defect was specifically addressed in Batch C by using canonical kilograms.

## **6.4 Quality classification**

Quality processes distinguish:

- Accepted.
- Quarantined.
- Rejected.
- Damaged where applicable.

The categories are not interchangeable.

Rejected stock must not become available merely because someone transfers it between warehouse compartments.

## **6.5 GRN**

The GRN system records:

- Physical receipt.
- Received quantity.
- Accepted quantity.
- Rejected quantity.
- Quarantined quantity.
- QA classification.
- Approval.
- Ledger posting.

The receiving operator cannot approve their own GRN.

The Warehouse Manager independently reviews and confirms it.

The GRN is a critical bridge between physical delivery and inventory/financial records.

## **6.6 GRN immutability and supersession**

The Phase 3 blueprint included:

- Immutable GRNs.
- Cryptographic finalization.
- Linear supersession.
- Ledger reversal when an earlier GRN is superseded.
- Correct exclusion of superseded GRNs from active delivery calculations.

The later remediation fixed important trigger and supersession issues.

The purpose is to preserve the original record and create a traceable correction, rather than silently rewriting history.

# **7. Inventory and warehouse management**

The inventory system is designed to be much stricter than a simple `stock_quantity` field.

## **7.1 Warehouse structure**

The intended hierarchy includes:

- Logistics organization.
- Warehouse facility.
- Warehouse compartments.
- Products/lots.
- Stock balances.
- Reservations.
- Inventory ledger.

Warehouse access is scoped by organization and warehouse ownership/operator relationships.

## **7.2 Inventory ledger**

The Phase 3 architecture proposed a six-dimensional BIGINT inventory ledger.

The exact design is a detailed technical blueprint, but the central principle is that stock movements must be recorded as auditable ledger entries rather than arbitrary quantity overwrites.

It also proposed:

- Double-entry inventory accounting.
- Immutable ledger records.
- Atomic stock movements.
- Concurrency protection.
- Reconciliation.
- Reservation accounting.

## **7.3 Available-to-promise**

The architecture includes Available-to-Promise (ATP) calculations.

Stock availability must account for:

- Physical stock.
- Reservations.
- Accepted/rejected/quarantined classifications.
- Dispatch.
- Returns.
- Pending operations.

The goal is to prevent the platform from promising the same stock twice.

## **7.4 Multi-bay and compartment management**

The future architecture includes multi-bay inventory.

The system must distinguish:

- Ordinary available stock.
- Reserved stock.
- Quarantined stock.
- Rejected stock.
- Other restricted stock categories.

An ordinary operator cannot use compartment transfers to bypass QA restrictions.

## **7.5 Returns**

The returns system has dedicated accounting and idempotency safeguards.

It must handle:

- Return eligibility.
- Canonical kilogram calculations.
- Physical receipt.
- Rejected/damaged return outcomes.
- Reservation release.
- Ledger entries.
- Duplicate request prevention.

Two important defects were addressed:

- Mixed-unit return caps.
- Idempotency-key reuse with different payloads.

A physical receipt key collision was also identified and addressed.

## **7.6 Inventory corrections**

The approved approval chain is:

1. Operator reports discrepancy.
2. Inventory Officer investigates and proposes.
3. Warehouse Manager approves ordinary correction.
4. Org Senior Admin approves exceptional/high-value corrections.

The proposer cannot approve their own correction.

Large discrepancies, repeated adjustments and suspected fraud must be escalated.

# **8. Phase 3 enterprise architecture — the later blueprint**

This is separate from the original three-layer product roadmap.

On 25 November 2026, a detailed Phase 3 Version 6.2 architecture was reviewed.

The baseline reported at that time was:

- 279 tests.
- 2,352 assertions.
- Zero failures.

The blueprint included 23 entities and nine gates.

It was an architecture and implementation plan, not proof that all Phase 3 features had been implemented.

The early version was strict read-only and required human approval before implementation. It proposed 17 new files and one limited `User.php` modification for Batch 1. Later remediation work and approved decisions moved the project forward, but Batches 2–8 must not be treated as automatically complete.

## **8.1 Planned enterprise workflow**

The architecture expanded the platform into a coordinated lifecycle:

- Commercial order.
- Seller confirmation.
- Reservation.
- Dispatch.
- Shipment.
- Gate operations.
- Physical receiving.
- QA.
- GRN.
- Inventory ledger.
- Buyer acceptance.
- Invoice.
- Payment.
- Reconciliation.
- Dispute and settlement.

The central design principle is a controlled lifecycle with independent authorization at each sensitive stage.

## **8.2 Batch roadmap**

The detailed Phase 3 blueprint included these workstreams:

| Batch | Planned scope                                                                                                                                                         |
| ----- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1     | Foundation and core workflow architecture                                                                                                                             |
| 2     | Multi-item POs and SLA daemons                                                                                                                                        |
| 3     | Unified gate logistics and FPO–supplier links                                                                                                                         |
| 4     | Immutable GRNs, cryptographic finalization and linear supersession                                                                                                    |
| 5     | Six-dimensional BIGINT ledger, ATP, quarantine, concurrency and stock-aware deactivation                                                                              |
| 6     | Settlement, GST and credit notes                                                                                                                                      |
| 7–8   | Further enterprise workflow completion and integration; exact boundaries should be taken from the authoritative v6.2 blueprint rather than inferred from this summary |

Important: Batches 2–8 were deferred in the original blueprint and were not covered by the initial Batch 1 approval.

## **8.3 Commercial workflow and SLA automation**

The plan included:

- Multi-item purchase orders.
- Seller-only PO confirmation.
- Automated SLA processing.
- Reminders.
- Expiry.
- Reservation release.
- Strict status transitions.

## **8.4 Unified gate logistics**

The plan included:

- Unified logistics gate operations.
- FPO–supplier links.
- Shipment/arrival records.
- Weighbridge data.
- QA and receiving integration.

## **8.5 GRN integrity**

The design included:

- Immutable records.
- Cryptographic finalization.
- Linear supersession.
- Audit history.
- Correct ledger reversal.

## **8.6 Inventory integrity**

The plan included:

- Six-dimensional BIGINT ledger.
- Double-entry accounting.
- ATP.
- Quarantine.
- Concurrency safety.
- Stock-aware deactivation.
- Reconciliation.

## **8.7 Settlement and tax**

The plan included:

- Settlement workflows.
- GST.
- Credit notes.
- Tax reconciliation.
- Financial adjustments.
- Refund/reversal.
- Auditability.

## **8.8 Unresolved legal and regulatory questions**

The earlier Phase 3 architecture identified unresolved areas requiring business/legal decisions:

- Legal/regulatory operator substitution.
- Insolvency handling.
- Escrow.
- WDRA/eNWR.
- Mandi cess.

These must not be silently assumed solved by the engineering implementation.

# **9. Finance, invoices, payments and settlement**

The finance module has grown into a multi-stage enterprise workflow.

## **9.1 Invoices**

The platform supports commercial invoice records tied to orders and delivery/GRN information.

The intended rules include:

- Accepted delivery quantities.
- Correct invoice amount.
- Tax handling.
- Adjustment workflows.
- Settlement state.
- Financial audit history.

Money must use integer paise, not floating-point arithmetic.

The earlier audit identified floating-point invoice-settlement risk; this was part of the pre-Phase 3 remediation work.

## **9.2 Advance payments**

Advance payments are explicitly supported.

An advance payment has:

```
invoice_id = NULL
```

Only such payments can be allocated across invoices.

An invoice-linked payment remains restricted.

## **9.3 Payment allocations**

Allocation must validate:

- Available payment balance.
- Payer and recipient.
- Invoice status.
- Refund/reversal status.
- Concurrency.
- No duplicate counting.

## **9.4 Refund requests**

Refunds have a three-stage lifecycle:

1. Initiation.
2. Approval/rejection.
3. Execution.

The system must not treat approval as proof that money has actually been refunded.

Execution is a separate financial event.

## **9.5 Invoice adjustments**

The system distinguishes several kinds of adjustment:

- Typographical corrections.
- Calculation corrections.
- Tax corrections.
- Quality deductions.
- Shortage deductions.
- Credit/debit notes.
- Pricing corrections.
- Write-offs.

The approval authority depends on the type and financial impact.

## **9.6 Disputes**

Disputes include:

- Dispute creation.
- Evidence submission.
- Buyer/seller participation.
- Proposed resolution.
- Bilateral consent.
- Adjustment/refund application.
- Resolution logs.
- Audit trail.

The system must enforce independent approval and prevent same-side resolution where bilateral consent is required.

## **9.7 Separation of duties**

The finance workflow must distinguish:

- Payment recorder.
- Payment verifier.
- Allocation operator.
- Refund initiator.
- Refund approver.
- Refund executor.
- Reconciliation closer.

A user cannot perform incompatible roles in the same sensitive transaction.

# **10. Advisory, soil testing, satellite and farmer services**

These features were part of the original product vision and later gained stricter backend security.

## **Farmer Services**

Farmer Services was specifically requested to move under Solutions.

## **Know Your Soil**

- Booking request.
- Public submission.
- Private tracking.
- Officer assignment.
- Soil testing.
- Result processing.
- Report access.
- Six-stage lifecycle in the earlier reported implementation.

## **Satellite mapping**

- Land boundaries.
- GeoJSON.
- Leaflet.
- Optical imagery.
- NDVI.
- NDWI.
- Provider abstraction.

## **Advisory requests**

The later architecture added:

- Public submission without login.
- Signed private tracking.
- Token expiry/revocation.
- Officer assignment.
- Organization scoping.
- Admin exception.
- Audit of sensitive views.

## **Weather and mandi/market information**

These were part of the broader farmer-facing intelligence/service direction.

However, earlier discussions identified some satellite, diagnostic, weather and mandi data as potentially simulated, seeded or dependent on external providers.

A UI feature existing does not prove that the live data integration is complete.

# **11. Analytics, AI and intelligence roadmap**

The original Phase 3 intelligence plan included the following.

## **Supplier intelligence**

- Supplier recommendations.
- Average supplier quality.
- Supplier performance.
- Historical transaction analysis.

## **Price intelligence**

- Average produce prices.
- Price trends.
- Procurement cost comparison.
- Market information.

## **Forecasting**

- Demand forecasting.
- Procurement planning.
- Trend analysis.

## **Computer vision**

A future capability for image-based agricultural/produce analysis.

Specific production scope and model choices were not finalized in the available project context.

## **AI procurement assistant**

A future assistant intended to help users with procurement decisions and operational information.

## **ERP-style analytics**

- Procurement reporting.
- Transaction analytics.
- Operations reporting.
- Finance reporting.
- Enterprise dashboards.

These are future intelligence capabilities, not a claim that the AI/ERP layer is already production-complete.

# **12. Notifications, audit logs and small workflow details**

These details are easy to overlook, but they matter.

## **Notifications**

The system includes notifications for:

- Orders.
- PO reminders.
- PO expiry.
- Advisory/soil-test workflows.
- Refunds.
- Disputes.
- Administrative alerts.
- Backup failures.
- Suspicious activity.

The remediation also addressed:

- N+1 notification queries.
- Cross-user notification access.
- Authenticated notification polling.
- Outbox processing races.
- Stuck processing rows.

The seller Day 6 PO reminder must reach all authorized seller order-management users plus the primary admin.

## **Audit logs**

Sensitive operations must record:

- Actor.
- Action.
- Target record.
- Reason.
- Evidence where applicable.
- Approval information.
- Timestamp.
- Outcome.

The later Migration 19 review exposed a specific weakness: some financial/dispute actor fields can become NULL if a user is hard-deleted. That is the current active correction.

## **UI and usability details**

Small fixes that were part of remediation include:

- Replacing literal `x-icon` output with actual icons.
- Fixing quotation `order_number`/`po_number` display.
- Preventing unauthenticated notification polling.
- Correcting the invoice settlement banner.
- Fixing missing `produce.show` route.
- Removing an unauthenticated farmer query.
- Wiring the soil-report action.
- Restricting demo routes.
- Hiding demo switchers when demo mode is false.
- Correcting quotation acceptance flow.
- Restricting shipment evidence uploads.
- Fixing shipment arrival state guards.

## **Ratings and reviews**

The rating system includes unique-report protection.

Conditional FPO/Buyer organization ratings were discussed and later deferred by approval.

The rating-report uniqueness migration must not delete existing conflicting records automatically. It now checks for conflicts and aborts with diagnostic details.

# **13. PWA, mobile and distribution plans**

The earlier product discussions included PWA and mobile distribution work.

The context records PWA and download-related work, and an earlier release plan considered:

- Freeze codebase.
- Prepare release candidate.
- Hosting and domain.
- Signed APK or PWA.
- Client onboarding.
- Gradual go-live.

That release plan was later superseded by the decision to keep the current application stable and wait for client requirements before adding more features.

Therefore:

- PWA/mobile distribution is part of the broader product plan.
- A signed APK should not be assumed completed.
- Hosting/domain and onboarding plans should be revisited only as part of an authorized release programme.

# **14. All 21 approved business decisions — operational reference**

These decisions supersede earlier assumptions and are the authoritative rules for future work.

| #  | Area                            | Final rule                                                                             |
| -- | ------------------------------- | -------------------------------------------------------------------------------------- |
| 1  | Delivery                        | Only accepted quantity counts as completed delivery; quarantined/rejected do not       |
| 2  | Adjustments                     | Approval depends on adjustment type and financial impact                               |
| 3  | Payments                        | Only unlinked advance payments can be allocated across invoices                        |
| 4  | Refunds                         | Recipient initiates, authorized person approves, separate execution                    |
| 5  | Soil/advisory                   | Public booking, private signed-token tracking, scoped officer/org access               |
| 6  | Preview admin                   | Non-production only; production blocks it server-side                                  |
| 7  | Database                        | SQLite is the intended production database                                             |
| 8  | Separation of duties            | Sensitive actions require independent roles; no self-approval                          |
| 9  | Quarantine                      | QA recommends; Warehouse Manager independently approves release                        |
| 10 | Rejected stock                  | Restricted disposition; cannot use ordinary quarantine release                         |
| 11 | Refund hierarchy                | Finance Manager ordinary; Senior Finance Approver exceptional/high-value               |
| 12 | Inventory corrections           | Operator reports; Inventory Officer proposes; Warehouse Manager approves ordinary      |
| 13 | Exceptional inventory           | Org Senior Admin handles high-value, repeated, suspicious or exceptional cases         |
| 14 | Approval settings               | Owner/Primary Admin and Senior Finance Approver use two-person approval                |
| 15 | Exceptional inventory authority | Explicit authority for quarantine, rejection and suspected fraud                       |
| 16 | Finance roles                   | Separate recording, verification, allocation, approval, execution and reconciliation   |
| 17 | GRN                             | Receiving Operator records; QA classifies; Warehouse Manager independently confirms    |
| 18 | PO cancellation                 | Buyer/seller consent before dispatch; dispute/exception after dispatch                 |
| 19 | Offboarding                     | Revoke access, preserve history, reassign pending work, no auto-approval               |
| 20 | Fraud                           | Record, escalate, temporarily restrict sensitive operations, independently investigate |
| 21 | Lifecycle/DR                    | 24/48/72-hour escalation; no auto-decisions; retention and backup/restore requirements |

## **Additional operational specifics**

**Approval timeouts**

- 24 hours: reminder.
- 48 hours: senior escalation.
- 72 hours: organization admin escalation.
- After 72 hours: remains pending until an authorized decision.

**Retention**

- Financial, inventory, approval and security audit: at least seven years.
- Login and routine activity: at least one year.
- Legal hold continues until resolved.

**Backup**

- Six-hourly SQLite backup.
- Daily retention 30 days.
- Monthly retention 12 months.
- Separate server.
- Encryption at rest and in transit.
- Monthly restore test.
- RPO no more than six hours.
- RTO no more than four hours.

# **15. Security and data-integrity programme**

The platform's engineering priorities became much stricter after the audit.

## **15.1 Tenant isolation**

A user must never access another organization's records simply by changing an ID in a URL or request.

Important issues investigated included:

- Cross-tenant FPO IDOR.
- Cross-organization shipment access.
- Warehouse ownership overrides.
- Advisory and soil-test scoping.
- Tracking-token misuse.
- User/role authorization bypasses.

Remediation was reported across controllers, services, policies and database-backed access restrictions.

## **15.2 Inventory integrity**

The system must prevent:

- Negative or inflated quantities.
- Duplicate reservations.
- Double release.
- Rejected stock becoming available.
- Quarantined stock bypass.
- Mixed-unit arithmetic.
- Return quantity inflation.
- Concurrent stock overselling.
- Unauthorized ledger modification.

## **15.3 Financial integrity**

The system must prevent:

- Floating-point money calculations.
- Duplicate payment references.
- Duplicate allocations.
- Refunds beyond available balance.
- Self-approval.
- Unapproved adjustment execution.
- Cascade deletion of financial history.
- Incorrect invoice settlement.

Integer paise and controlled payment workflows are core requirements.

## **15.4 Idempotency**

Important operations need idempotency keys and payload validation.

A repeated request with the same key and same payload should not duplicate the operation.

A reused key with a different payload must be rejected.

This matters for:

- Shipment dispatch.
- Returns.
- GRN/receipt.
- Reservation verification.
- Financial execution.
- Outbox events.

## **15.5 Append-only records**

Posted financial adjustments, important ledger entries, GRN evidence and verification records should not be silently rewritten or deleted.

Corrections should create traceable reversal, supersession or adjustment records.

## **15.6 Demo mode**

Demo access must be restricted to non-production.

Production must reject demo authentication server-side even if someone knows the preview key.

## **15.7 User offboarding and actor identity**

The recent investigation found:

- `User` does not use `SoftDeletes`.
- Normal user suspension changes `users.status`.
- Organization membership removal deactivates membership.
- Supplier member removal deletes a membership pivot, not the User.
- No normal hard-delete workflow for users was found.

This matters because historical financial actors must remain identifiable.

The current correction protects actor-attribution foreign keys with RESTRICT rather than allowing them to become NULL.

# **16. Remediation programme — all major audit findings**

The original audit had 55 findings, plus two supplemental findings and six new discoveries: 63 canonical items.

The remediation was divided into four severity batches.

## **Batch A — Critical**

| Finding | Problem                                     |
| ------- | ------------------------------------------- |
| UI-001  | Registration role fieldsets/KYC uploads     |
| INV-001 | Quarantine/rejected stock laundering        |
| INV-002 | Canonical unit conversion                   |
| INV-003 | Return release corrupting reserved quantity |
| DB-002  | GRN trigger correctness                     |
| GRN-001 | GRN supersession and ledger reversal        |

Additional carryover: Platform Admin inventory override reason enforcement.

Reported full suite: 364 passed, 3,194 assertions, followed by focused carryover tests.

## **Batch B — High**

| Finding  | Problem                                       |
| -------- | --------------------------------------------- |
| AUTH-006 | FPO role enforcement                          |
| SHIP-001 | Cross-tenant shipment IDOR                    |
| SHIP-002 | Caller-controlled warehouse override          |
| UI-002   | Missing produce.show route                    |
| INV-004  | Unbounded unit conversion inflation           |
| INV-005  | FPO partial approval exceeds weighed quantity |
| GRN-002  | Accepted-only delivery checks                 |
| DB-001   | Outbox claim race/stuck rows                  |
| NEW-001  | Persistent signed-token revocation            |
| NEW-003  | Financial/dispute cascade FK risks            |

Reported full suite: 371 passed, 3,231 assertions.

## **Batch C — Medium**

| Finding     | Problem                                                        |
| ----------- | -------------------------------------------------------------- |
| INV-006/007 | Inventory conservation/accounting                              |
| RET-001/002 | Return cap and idempotency                                     |
| SHIP-003    | Mixed-unit gate exit                                           |
| H1-HASH     | Incomplete dispatch payload hash                               |
| PROC-001    | Duplicate structured-order transition                          |
| SHOP-001    | Stock checks and product validation                            |
| DB-003      | Nullable inventory dimensions and uniqueness                   |
| UI-003–006  | Icons, quotation numbers, notification polling, invoice banner |
| NEW-002     | Advisory/soil-test scoping                                     |

Reported full suite: 375 passed, 3,260 assertions.

## **Batch D — Low/Informational**

| Finding      | Problem                                       |
| ------------ | --------------------------------------------- |
| SEC-006      | Rating-report uniqueness                      |
| PROC-002     | Quotation acceptance lifecycle bypass         |
| SHIP-004     | Shipment state/evidence authorization         |
| DB-004       | Seeder compatibility                          |
| DB-005       | Unsafe notification rollback                  |
| UI-007/008   | Farmer query, soil button, demo restrictions  |
| OPS-002      | Notification N+1                              |
| OPS-003      | Backup/restore                                |
| TEST-001/002 | Testing gaps                                  |
| NEW-004      | Cross-user notification read                  |
| NEW-006      | File-backed SQLite testing and sandbox issues |

Reported full suite: 381 passed, 3,299 assertions.

## **ARCH-001 — Reservation evidence**

Approved and reported implemented.

It adds reservation-specific delivery verification rather than pretending reservations are structured purchase orders.

Reported full suite: 383 passed, 3,340 assertions.

## **Phase E — Backup/DR hardening**

Reported full suite: 385 passed, 3,358 assertions.

The later migration-specific test work for migrations 18 and 25 added focused file-backed tests.

# **17. Database migration roadmap and present status**

The current baseline has:

- 15 migrations applied.
- 26 migrations pending.
- 41 migrations on a fresh database.

The pending migrations introduce organizations, warehouses, procurement, shipments, GRN, inventory, finance, disputes, outbox, returns, payment changes, token security, FK restrictions, advisory scoping, rating uniqueness and reservation verification.

## **Migration review status**

| Migration | Purpose                           | Current review status                    |
| --------- | --------------------------------- | ---------------------------------------- |
| 18        | Advance payment support           | Provisionally accepted                   |
| 19        | Finance/dispute workflow          | Actor-attribution correction in progress |
| 22        | Financial/dispute FK restrictions | Being extended to protect `resolved_by`  |
| 25        | Rating-report unique index        | Accepted                                 |
| 26        | Reservation evidence/fulfillment  | Implemented and reported tested          |

The remaining migrations still require overall runbook and deployment verification.

## **Migration 18 test evidence**

`Ops001Migration18CommercialPaymentsNullableTest.php`

Reported:

- 3 tests passed.
- 24 assertions.
- Full payment/allocation row snapshots.
- Up/down migration checks.
- Partial index checks.
- Advance payment checks.
- Rollback guard.

## **Migration 25 and ARCH-001 test evidence**

`Ops001Migration25AndArch001MigrationTest.php`

Reported:

- 3 tests passed.
- 37 assertions.
- Duplicate rating rows preserved when migration aborts.
- Full-row comparison.
- Historical reservation states preserved.
- Evidence and append-only triggers checked.

# **18. Current work — 8 December 2026**

The project is currently in the **final remediation and production-readiness stage**, not the original website-building stage.

The most recent active task is Migration 19/22 actor-attribution protection.

## **18.1 Current task: protect historical financial actors**

The following fields currently risk losing their actor identity when a user is hard-deleted.

| Table                 | Fields to protect                                          |
| --------------------- | ---------------------------------------------------------- |
| `invoice_adjustments` | `approved_by`, `rejected_by`                               |
| `disputes`            | `proposed_by`, `buyer_consented_by`, `seller_consented_by` |
| `disputes`            | `resolved_by`                                              |

The planned fix is `ON DELETE RESTRICT`.

The following relationships should remain separate because they are not actor-attribution fields:

- `disputes.applied_adjustment_id`
- `disputes.applied_refund_id`

The tests must verify that:

- Every protected FK actually uses RESTRICT.
- Hard deletion of a referenced user fails.
- The complete financial/dispute record remains unchanged.
- Ordinary suspension and membership deactivation still work.
- Refund protection remains intact.
- Non-actor relationships retain their existing behaviour.
- File-backed SQLite integrity and foreign-key checks pass.

**Status:** Antigravity has been instructed to implement and test this. We are waiting for its report.

## **18.2 Remaining migration reviews**

After the current correction:

1. Review Migration 19 changes and tests.
2. Review Migration 22 changes and tests.
3. Recheck Migration 26.
4. Confirm all SQLite rebuilds preserve data, indexes, FKs and triggers.
5. Reconcile the final migration runbook.
6. Verify the exact 15-applied/26-pending baseline.

## **18.3 Production readiness**

The remaining readiness work includes:

- Off-site backup provisioning.
- HTTPS replication.
- Independent backup-failure alerting.
- Encryption/key-rotation verification.
- Restore rehearsal.
- RPO/RTO evidence.
- Composer audit.
- npm audit.
- Pint.
- Production environment checks.
- Queue and scheduler checks.

## **18.4 Live deployment**

No live production migration has been authorized.

The production database must remain untouched until explicit approval.

# **19. Backup and disaster recovery — complete plan**

The project has a dedicated SQLite backup system.

Reported implementation files:

```
SqliteBackupService.php
SqliteBackupCommand.php
SqliteRestoreVerifyCommand.php
SqliteRpoCheckCommand.php
config/agritech.php
```

## **Planned backup lifecycle**

1. **Capture**

   WAL-safe SQLite snapshot using `VACUUM INTO`.
2. **Encrypt**

   Streaming AES-256-GCM encryption, key rotation support and manifest.
3. **Verify**

   SHA-256, SQLite integrity and foreign-key checks.
4. **Replicate**

   Transfer encrypted backup to a separate server over HTTPS.
5. **Monitor**

   RPO checks, disk checks and independent failure alerts.
6. **Restore**

   Stage, verify, preserve pre-restore rollback copy and restore safely.
7. **Rehearse**

   Monthly restoration tests.

The implementation also reportedly includes:

- 1 MB streaming chunks.
- AES-256-GCM.
- `NPB1` framing.
- APP_KEY/APP_PREVIOUS_KEYS support.
- Legacy encryption fallback.
- Key fingerprint in manifest.
- HTTPS-only replication.
- Email and webhook alerts.
- Disk free-space checks.
- Write probes.
- RPO monitoring.
- Staged restore.
- Pre-restore backup.
- File permissions.

However, production backup activation is still disabled.

```
AGRITECH_BACKUP_ENABLED=false
```

It must remain disabled until the owner authorizes activation and the separate backup infrastructure is ready.

# **20. Future roadmap — what the website should eventually become**

This is the longer-term product direction after the current integrity and deployment work is complete.

## **Stage A — Stabilize and complete the current platform**

- Finish finance/dispute migration verification.
- Complete the inventory/GRN integrity checks.
- Finish the OPS-001 deployment package.
- Complete DR readiness.
- Finalize production environment.
- Run full regression and security audits.
- Controlled launch.

## **Stage B — Complete the enterprise procurement architecture**

Work through the remaining Phase 3 batches:

- Multi-item POs.
- SLA automation.
- Unified gate logistics.
- FPO–supplier links.
- Immutable GRNs.
- Cryptographic finalization.
- Linear supersession.
- Six-dimensional BIGINT ledger.
- Double-entry inventory.
- ATP.
- Quarantine and rejected stock.
- Concurrency protection.
- Stock-aware deactivation.
- Settlement.
- GST.
- Credit notes.
- Tax reconciliation.

These are architectural roadmap items; individual components should be checked against the current repository before being described as unfinished or implemented.

## **Stage C — Complete operational intelligence**

- Supplier performance.
- Supplier quality analytics.
- Procurement analytics.
- Price intelligence.
- Forecasting.
- Demand trends.
- Better reporting.
- Enterprise dashboards.

## **Stage D — AI capabilities**

The intended AI roadmap:

- Supplier recommendations.
- Computer vision.
- Price intelligence.
- Demand forecasting.
- Procurement assistant.
- AI-enabled business analytics.

## **Stage E — Agricultural intelligence**

- Satellite mapping with real imagery provider credentials.
- Land-level vegetation analysis.
- NDVI and NDWI layers.
- Soil testing integration.
- Gujarat soil-health-card/report integration.
- Weather and mandi data from reliable live sources.
- Farmer advisory workflows.

## **Stage F — Product distribution and expansion**

The earlier distribution plan included:

- Release candidate.
- Hosting and domain.
- PWA.
- Potential signed APK.
- Client onboarding.
- Gradual go-live.

These should follow the actual production-readiness and client requirements rather than being rushed ahead of the core platform.

# **21. Small features and details checklist**

You specifically asked not to lose even the smallest features we discussed. This is the consolidated detail register from the available project context.

**Master feature checklist**

0/119 marked

Use this as a personal review checklist. It is not a verified implementation-status tracker; checking an item here only marks it for your own tracking.

**Website and UI**

0 of 22 marked

Remove the old eight-stage value journey section and page

Move Farmer Services under Solutions

Replace every website emoji with proper icons

Use the three supplied reference images for the buyer homepage and satellite mapping

Maintain a consistent icon system

Buyer dashboard charts and metric cards

Meeting calendar

Quotes Received / Pending / Processed distinctions

Deliveries widget

Average Price metric

Average Supplier Quality metric

Track Order action

Know Your Soil entry point

Book a Request action

Satellite map layers and controls

Responsive and PWA experience

Fix literal x-icon rendering

Fix quotation order_number / po_number display

Fix invoice settlement banner

Fix missing produce.show route

Fix soil-report action

Hide demo switchers when demo mode is disabled

**Marketplace and procurement**

0 of 16 marked

Produce discovery

Supplier discovery

Produce specifications

RFQ creation

Quotation submission

Quotation acceptance through shared lifecycle service

Multi-item purchase orders

Seller-only PO confirmation

Day 6 seller reminder

Day 7 PO expiry

Release undispatched reservations after expiry

Buyer/seller negotiation before pre-dispatch cancellation

Post-dispatch cancellation through exception/dispute only

Advance-payment terms

Order tracking

Purchase-order status integrity

**Logistics, warehouse and QA**

0 of 19 marked

Dispatch warehouse authorization

Shipment idempotency

Dispatch payload hash includes scheduled_receipt_at, notes and assigned_grade

Gate arrival state guard

Gate exit quantity in canonical kilograms

Weighbridge integration

Receiving operator records physical arrival

QA accepted / quarantined / rejected classification

Warehouse Manager independently approves GRN

Multiple GRNs

Partial deliveries

GRN supersession

Cryptographic finalization

Quarantine release approval

Rejected stock disposition approval

Warehouse compartments

Multi-bay inventory

Stock-aware deactivation

Return receipt idempotency

**Finance and audit**

0 of 18 marked

Integer-paise financial calculations

Unique payment references

Advance payments with NULL invoice_id

Advance allocation across invoices only

Payment balance validation

Invoice adjustments by category

Bilateral approvals where required

Three-stage refund lifecycle

Refund thresholds

Refund execution separate from approval

Credit/debit notes

GST and tax reconciliation

Dispute evidence

Bilateral dispute consent

Immutable financial history

Append-only inventory/financial ledger

Actor attribution preservation

Seven-year financial audit retention

**Farmer and intelligence services**

0 of 20 marked

Satellite land boundaries

Leaflet and GeoJSON mapping

Optical imagery

NDVI

NDWI

Know Your Soil

Six-stage soil-request lifecycle

Private signed-token tracking

Token expiry and revocation

Officer assignment

Organization-scoped advisory access

Soil report access

Weather information

Mandi/market information

Supplier recommendations

Computer vision

Price intelligence

Demand forecasting

AI procurement assistant

ERP-style analytics

**Security and platform operations**

0 of 24 marked

FPO role matrix enforcement

Cross-tenant IDOR protection

Warehouse authorization

Demo mode server-side lockout

Authenticated notification polling

Cross-user notification read protection

Outbox claim safety

Idempotency payload validation

Organization membership deactivation

Last active administrator protection

Separation of duties

Suspicious activity escalation

24/48/72-hour approval escalation

Backup failure alerts

Six-hour backups

Daily 30-day retention

Monthly 12-month retention

Separate backup server

Monthly restore tests

RPO monitoring

RTO verification

PWA/release planning

CI dependency audits

Pint formatting

Reset checklist

# **22. Important things that must not be forgotten**

These are the constraints that should travel with the project even when the development team changes.

1. **The Laravel application is the real project.** The standalone ZIP/static website is out of scope.
2. SQLite is the intended production database. Do not silently introduce MySQL or PostgreSQL.
3. Preserve the existing dirty working tree. Never reset, clean, stash or overwrite unrelated work.
4. Do not treat an Antigravity report as independently verified evidence.
5. Do not assume a frontend feature has a working live integration behind it.
6. Do not use floating-point arithmetic for money.
7. Do not allow inventory quantities to bypass the authoritative ledger.
8. Do not allow rejected or quarantined stock to become ordinary available stock.
9. Do not permit self-approval on sensitive workflows.
10. Do not allow cross-tenant access.
11. Do not silently delete or rewrite historical financial, inventory or approval records.
12. Do not automatically approve, reject or execute an expired/pending workflow.
13. Do not activate production backups or run live migrations without authorization.
14. Keep the eight-stage value journey removed.
15. Keep website emojis replaced with icons.
16. Preserve the approved distinction between ordinary operational roles and exceptional Platform Admin authority.
17. Treat the original Phase 3 blueprint as a roadmap, not proof of completed implementation.
18. Keep the external/legal decisions—WDRA/eNWR, mandi cess, escrow, insolvency and operator substitution—visible until resolved.

# **23. Final status: where NxtPerson stands**

## **Project status — 8 December 2026**

**Original marketplace**

Substantially implemented

**Procurement operations**

Substantially implemented

**Enterprise workflows**

Implemented in parts / verification ongoing

**Critical/high/medium/low remediation**

Reported complete

**ARCH-001**

Reported implemented

**Migration 18**

Provisionally accepted

**Migration 19/22**

Current active correction

**Migration 25**

Accepted

**OPS-003 backup/DR**

Code hardened, production pending

**Phase 3 intelligence**

Future roadmap

**Production deployment**

NO-GO

# **385**

Latest reported full PHPUnit result: 385 passed, 3,358 assertions, 0 reported failures.

## **My overall interpretation**

NxtPerson has evolved through three distinct stages:

1. **Product stage:** Build a useful agricultural marketplace with farmer services, buyer dashboards, satellite mapping and procurement.
2. **Enterprise stage:** Turn it into a full procurement, logistics, warehouse, GRN, inventory and finance platform.
3. **Integrity stage:** Make sure every important transaction is secure, independently authorized, auditable, concurrency-safe and recoverable.

The third stage is where most of the recent work has gone.

The long-term vision remains a platform where a buyer can discover produce, request a quotation, place an order, track dispatch, inspect delivery, receive accepted stock, settle invoices and analyze supplier performance—all in one connected system.

The next immediate action is still to finish the Migration 19/22 correction and review Antigravity's evidence. After that, we can close the remaining production-readiness gaps.

*“The game is afoot.” But in this case, we verify the ledger before declaring victory.*
