# **NxtPerson Agritech — Complete Website & Project Handover**

Remediation largely completed

Production deployment: NO-GO

Current focus: OPS-001

Project handover · 8 December 2026 · Consolidated from previous project discussions and the latest OPS-001 review

This document covers the website, technical architecture, business workflows, approved decisions, completed remediation, database migrations, security controls, backup/DR, current review, and remaining work.

# **1. Project overview**

**NxtPerson Agritech** is a Laravel-based agricultural commerce and enterprise operations platform.

The system is intended to support interactions between agricultural producers, Farmer Producer Organizations (FPOs), buyers, suppliers, logistics organizations, warehouses, finance teams, and platform administrators.

It is not simply an agricultural product listing website. Its intended functionality includes:

- Agricultural produce discovery and commercial transactions.
- Farmer and FPO management.
- Buyer and supplier organization management.
- Purchase orders and quotations.
- Inventory and warehouse management.
- Dispatch, shipment tracking and delivery.
- Goods Receipt Notes (GRNs) and quality assurance.
- Invoices, payments, advance payments and allocations.
- Refunds, adjustments and financial reconciliation.
- Dispute resolution.
- Soil testing and agricultural advisory services.
- Notifications, audit trails and enterprise administration.

The overall objective is to make the platform's commercial, inventory and financial operations reliable, auditable and secure.

**Core engineering principle:** Business rules must be enforced by backend services and database constraints, not merely by frontend restrictions.

# **2. Technical architecture and development environment**

## **Technology stack**

| Component             | Technology                                |
| --------------------- | ----------------------------------------- |
| Backend               | Laravel 13.38                             |
| Language              | PHP 8.3.36                                |
| Database              | SQLite                                    |
| Frontend              | Blade                                     |
| CSS                   | Tailwind CSS v4                           |
| Build tool            | Vite 8.3.5                                |
| JavaScript runtime    | Node.js 24.13                             |
| Testing               | PHPUnit 12.5.40                           |
| Frontend architecture | Server-rendered Blade                     |
| Database target       | SQLite, including intended production use |

There is no React, Vue or Alpine.js in the current architecture.

## **Local project location**

```
C:\Users\Dilkhush Labana\Desktop\NXTperson website
```

The ZIP/static site and `FRONTEND MANUS/` are outside the current remediation scope.

## **Important exclusions**

Do not modify these directories as part of ordinary remediation:

```
vendor/
node_modules/
bootstrap/cache/
storage/
FRONTEND MANUS/
```

Exceptions require a specific reason and authorization, such as intended Phase 0 backup artifacts under `storage/`.

## **Git and database baseline**

| Item            | Recorded baseline                                                  |
| --------------- | ------------------------------------------------------------------ |
| Git branch      | `main`                                                             |
| Git HEAD        | `fb49488c3935a3aaaed44c4635e47d42e3f29090`                         |
| Short HEAD      | `fb49488`                                                          |
| Database        | `database/database.sqlite`                                         |
| Live DB SHA-256 | `e90586e2b29f2a5c6e812b2323271619beda925405566342681cca049ed59c78` |

The Git working tree was already heavily modified before remediation:

- 46 modified tracked files.
- 26 deleted tracked legacy report/script files.
- 115+ untracked enterprise and Phase A hardening files.

**Preservation is mandatory.** No resetting, cleaning, stashing, or overwriting unrelated work.

The live database hash was repeatedly reported unchanged during remediation. These are Antigravity-reported checks, not independent verification by ChatGPT.

# **3. Overall system architecture**

The platform's major operational domains are as follows.

## **NxtPerson Agritech — Functional architecture**

**Users and organizations**

Farmers · FPOs · Buyers · Suppliers · Logistics · Warehouse · Finance · Platform Admin

**Commerce**

Produce listings, quotations, purchase orders, reservations, pricing

**Inventory**

Warehouses, compartments, stock ledger, reservations, returns

**Logistics**

Dispatch, shipments, gate operations, GRNs, quality checks

**Finance**

Invoices, payments, allocations, refunds, adjustments, disputes

**Advisory**

Soil tests, advisory submissions, private tracking, officer workflows

**Administration**

RBAC, approvals, notifications, audits, organization settings

**Shared integrity and security layer**

Tenant isolation · Authorization · Separation of duties · Idempotency · Auditability · SQLite constraints · Backup and disaster recovery

These domains are connected. For example, a purchase order can lead to dispatch, GRN, inventory posting, invoicing, payment allocation and eventual reconciliation.

The important engineering requirement is that a user must not be able to bypass the intended lifecycle by calling a different controller or directly changing a status.

# **4. The 21 approved business decisions**

These decisions are authoritative. Future implementation must follow them unless you explicitly approve a change.

## **4.1 Delivery and inventory**

**1. Completed delivery**

- Only accepted quantity counts as completed delivery.
- Quarantined and rejected quantities do not count.
- Delivery checks are per line item.
- Use canonical kilograms for quantity calculations.
- Full-delivery checks must use accepted quantity only.

**9. Quarantine release**

- QA inspector recommends release.
- Warehouse Manager independently approves.
- Ordinary operators cannot release quarantined stock through compartment transfers.
- A QA inspector cannot approve their own recommendation.

**10. Rejected stock**

- QA records rejection and reason.
- Rejected stock remains in a restricted rejected compartment.
- Warehouse Manager approves disposition.
- Every disposition is ledger-recorded.
- Ordinary quarantine release cannot be used to release rejected stock.
- Exceptional reclassification requires separate authorization.

**12. Inventory corrections**

- Operator reports the discrepancy.
- Inventory Officer investigates and proposes correction.
- Warehouse Manager approves ordinary corrections.
- Org Senior Admin approves exceptional or high-value corrections.
- The person proposing a correction cannot approve it.

**13. Exceptional inventory escalation**

Escalate to Org Senior Admin for:

- Large discrepancies.
- High-value adjustments.
- Repeated corrections involving the same product/warehouse.
- Suspected fraud or manipulation.
- Rejected or quarantined stock exceptions.

**17. Physical delivery and GRN**

- Receiving Operator records arrival and quantity.
- QA classifies accepted, quarantined and rejected quantities.
- Warehouse Manager independently reviews and confirms the GRN.
- Accepted stock posts through the authoritative inventory ledger.
- The person recording the GRN cannot approve their own GRN.
- Quarantined and rejected quantities remain separate restricted records.

## **4.2 Finance**

**2. Invoice adjustments**

Role-based approval rules apply.

- Typographical corrections without financial impact: internal approval.
- Calculation corrections: internal approval.
- Tax corrections changing payable amount: both parties.
- Quality and shortage deductions: both parties.
- Credit/debit notes: both parties.
- Pricing corrections: both parties.
- Write-offs: internal Finance approval plus authorized senior approver.

All adjustments require request, approval and execution stages, appropriate reasons/evidence and append-only posted adjustment records.

**3. Payment allocation**

- Only advance payments (`invoice_id IS NULL`) can be allocated across invoices.
- Payments with a non-null `invoice_id` remain restricted.
- Validate payment balance, payer/recipient, invoice status, refund/reversal state and concurrency.
- Prevent double-counting.

**4. Refund and reversal**

- Recipient initiates.
- Authorized approver approves.
- Validate balance, allocations and payment history.
- Actual execution is a separate step.
- Record and reflect the execution outcome.

**11. Refund hierarchy**

- Recipient Finance Manager: ordinary refunds.
- Senior Finance Approver: high-value or exceptional refunds.
- Initiator cannot approve their own refund.
- Thresholds are organization-configurable.

**16. Finance operations authority**

| Operation                        | Responsible role        |
| -------------------------------- | ----------------------- |
| Record incoming payment evidence | Finance Officer         |
| Verify incoming payment          | Finance Manager         |
| Allocate advance payment         | Finance Officer         |
| Approve exceptional allocation   | Senior Finance Approver |
| Initiate refund                  | Recipient               |
| Approve ordinary refund          | Finance Manager         |
| Approve high-value refund        | Senior Finance Approver |
| Execute authorized refund        | Finance Officer         |
| Close reconciliation             | Finance Manager         |

Additional requirements:

- Payment recorder cannot verify their own payment.
- Refund initiator cannot approve their own refund.
- Refund approver cannot be the sole executor/verifier.
- Allocations must be auditable.
- Financial ledger must be append-only.

## **4.3 Security, access and administration**

**5. Advisory/soil-test access**

- Public submissions without login are allowed.
- Private tracking uses a secure, scoped, server-validated signed token.
- Tokens must support expiry and revocation.
- Public users can track only their own requests.
- Assigned officers process assigned requests.
- Organization admins access their own organization.
- Platform Admin gets exceptional audited access.
- Sensitive views must be audited.
- Public users cannot change internal statuses or results.

**6. Preview admin**

- Allowed only in non-production.
- Production must block it server-side regardless of key.
- Production always uses password-hash verification.

**7. Production database**

SQLite is the intended production database.

Do not add MySQL or PostgreSQL support unless the owner changes this decision.

**8. Separation of duties**

Sensitive finance and inventory operations must enforce independent roles:

- Requester.
- Reviewer.
- Approver.
- Executor.
- Verifier.

Backend enforcement is mandatory. No self-approval.

**14. Organization approval settings**

- Owner/Primary Admin configures or proposes thresholds.
- Senior Finance Approver can propose and independently approve owner proposals.
- Finance Manager can view.
- Ordinary employees have no access.
- Platform Admin has exceptional audited access.
- Record reason and old/new values.
- Pending approvals must not be retroactively changed.
- Requester cannot approve.
- Owner and Senior Finance Approver form a two-person approval arrangement.

**15. Exceptional inventory authority**

- Ordinary correction: Warehouse Manager.
- High-value/exceptional correction: Org Senior Admin.
- Quarantine: QA recommends, Warehouse Manager approves.
- Rejected disposition: Warehouse Manager approves.
- Exceptional rejected reclassification: Org Senior Admin plus QA recommendation.
- Suspected fraud: Org Senior Admin investigates.
- Platform Admin only when necessary.

**19. Offboarding**

- Revoke organizational access immediately.
- Preserve audit history.
- Reassign pending requests.
- Re-evaluate approvals.
- No automatic approval.
- Retain financial and inventory records.

**20. Fraud and suspicious activity**

- Record incident and evidence.
- Notify Org Senior Admin.
- Temporarily suspend sensitive operations.
- Require independent investigation and approval before resuming.
- Serious suspected fraud escalates to Platform Admin.
- Preserve logs.
- Never automatically delete, reverse or modify records.
- Suspicion is not proof.

## **4.4 Purchase orders and organization lifecycle**

**18. PO cancellation**

- Before dispatch: buyer/seller consent through platform negotiation.
- After dispatch: no ordinary cancellation; use exception/dispute workflows.
- Advance payment settlement through refund/reversal.
- Reservations release only after cancellation is finalized.
- Neither party can unilaterally cancel an accepted PO.

## **4.5 Timeouts, retention and disaster recovery**

**21. Timeouts, overrides, retention, organization lifecycle and DR**

| Elapsed time   | Required behaviour                      |
| -------------- | --------------------------------------- |
| 24 hours       | Reminder                                |
| 48 hours       | Senior escalation                       |
| 72 hours       | Organization Admin escalation           |
| After 72 hours | Remains pending until authorized action |

No automatic approval, rejection or execution.

Administrative overrides require explicit authority, reason, evidence, independent senior approval and permanent audit.

Retention:

- Financial/inventory/approval/security audit records: at least 7 years.
- Login/routine activity: at least 1 year.
- Legal holds remain until resolved.

Organization lifecycle:

- Subscription expiry restricts new operations but preserves records.
- Closure disables new transactions and preserves history.
- Fraud suspension restricts sensitive operations.
- Deletion requests are reviewed.
- Reactivation requires verification.
- No cross-organization access.

Disaster recovery:

- SQLite backup every 6 hours.
- Daily backups retained for 30 days.
- Monthly backups retained for 12 months.
- Separate server for backups.
- Encryption at rest and in transit.
- Monthly restore testing.
- Failed backup alerts Platform Admin.
- Pre-production migration backup.
- RPO: at most 6 hours.
- RTO: at most 4 hours.
- WAL/journal-safe SQLite backup method.

# **5. Security and authorization model**

The application has multiple types of users, and permissions are not interchangeable.

## **FPO role enforcement**

The approved FPO role matrix is:

| Role                 | Permission                                           |
| -------------------- | ---------------------------------------------------- |
| Supplier `owner`     | Read and authorized ordinary commercial operations   |
| Supplier `manager`   | Read and authorized ordinary commercial operations   |
| `sales_rep`          | Read-only POs/invoices; initiate/escalate disputes   |
| FPO `admin`          | Authorized ordinary leadership commercial operations |
| FPO `ceo`            | Authorized ordinary leadership commercial operations |
| FPO `board_director` | Authorized ordinary leadership commercial operations |
| FPO `staff`          | Read-only                                            |

The `sales_rep` role cannot:

- Confirm/process purchase orders.
- Dispatch.
- Create invoices.
- Make adjustments.
- Allocate payments.
- Cancel purchase orders.
- Resolve disputes.

Direct `seller_user_id` can provide read access only.

The `manager` and `qa_officer` FPO roles were not approved.

Platform Admin is not a universal authorization bypass. Exceptional actions require explicit authority, reasons and audit records.

## **Tenant isolation**

The system must prevent cross-organization access through:

- Controller authorization.
- Policies.
- Service-level checks.
- Tenant-scoped database queries.
- Secure token scoping.
- Backend validation of organization and warehouse ownership.

Important previously identified vulnerabilities included:

- Cross-tenant FPO IDOR.
- Caller-controlled warehouse overrides.
- Advisory/soil-test officer scoping.
- Shipment access across organizations.
- Public tracking-token abuse.

These received remediation work in earlier batches.

## **Token security**

The advisory and tracking systems were hardened with:

- Signed tokens.
- Token revocation.
- Token epochs.
- Expiry and validation.
- Fail-closed behaviour.
- Organization and officer scoping.

# **6. Remediation history**

The original audit identified 55 findings, followed by 2 supplemental findings and 6 additional discoveries.

That produced a canonical remediation register of **63 items**.

The work was divided into severity-based batches.

## **Batch A — Critical**

Main areas:

- UI-001: registration role fieldsets/KYC uploads.
- INV-001: quarantine/rejected stock laundering.
- INV-002: canonical unit conversion.
- INV-003: return release corrupting reserved quantity.
- DB-002: GRN trigger correctness.
- GRN-001: GRN supersession and ledger reversal.

Additional carryover work included Platform Admin override reason enforcement and related regression tests.

Reported verification:

- Full suite initially: 364 passed, 3,194 assertions.
- Additional focused tests: 8 passed, 60 assertions.

## **Batch B — High**

Main findings:

- AUTH-006: FPO role enforcement.
- SHIP-001: cross-tenant shipment IDOR.
- SHIP-002: caller warehouse override.
- UI-002: missing produce.show route.
- INV-004: unbounded unit conversion inflation.
- INV-005: FPO partial approval quantity/ledger issue.
- GRN-002: accepted-only per-line delivery checks.
- DB-001: outbox claim race/stuck processing.
- NEW-001: persistent signed-token revocation.
- NEW-003: financial/dispute cascade foreign keys.

Reported verification:

- Full suite: 371 passed, 3,231 assertions.
- 22 pending migrations rehearsed on disposable SQLite.

## **Batch C — Medium**

Main findings:

- INV-006 and INV-007.
- RET-001 and RET-002.
- SHIP-003.
- H1-HASH.
- PROC-001.
- SHOP-001.
- DB-003.
- UI-003 through UI-006.
- NEW-002.

Important work:

- Inventory conservation and reservation accounting.
- Canonical kilogram calculations.
- Return idempotency and receipt-key scoping.
- Gate exit quantities capped in canonical kg.
- Structured-order lifecycle enforcement.
- Dispatch hash completeness.
- Farmer shop stock validation and atomic decrement.
- SQLite nullable-dimension uniqueness via COALESCE index.
- Advisory and soil-test officer/org scoping.
- Blade icon and quotation-number corrections.
- Authenticated notification polling.
- Correct invoice settlement banner.

Reported verification:

- Full suite: 375 passed, 3,260 assertions.
- 24 pending migrations rehearsed on disposable SQLite.

## **Batch D — Low and informational**

Main findings:

- SEC-006.
- PROC-002.
- SHIP-004.
- DB-004 and DB-005.
- UI-007 and UI-008.
- OPS-002 and OPS-003.
- TEST-001 and TEST-002.
- NEW-004 and NEW-006.

Important work:

- Unique rating-report index.
- Quotation acceptance routed through lifecycle service.
- Shipment state guards and evidence-upload authorization.
- Seeder compatibility and guarded migration rollback.
- Farmer shop and soil-report UI corrections.
- Demo-mode restrictions.
- Synchronous notification N+1 query reduction.
- SQLite backup and restore infrastructure.
- Cross-user notification access tests.
- File-backed WAL SQLite tests.
- Database backup/restore testing.

Reported verification:

- Full suite: 381 passed, 3,299 assertions.
- Demo-mode-false subset: 20 passed, 127 assertions.
- 25 pending migrations and all 4 seeders rehearsed.

## **ARCH-001 — Reservation evidence and fulfillment**

This was originally a business-decision blocker.

You approved the policy:

- Reuse existing delivery evidence and independent verification principles.
- Define explicitly how they apply to reservations.
- Do not automatically treat reservations as structured purchase orders.
- Cover evidence submission, authorized submitters, independent verification, fulfillment timing, partial deliveries, rejected quantities and disputes.

Antigravity then reported implementation through:

`2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables.php`

Reported additions:

- Accepted, rejected and quarantined reservation quantities.
- `fulfilled_at`.
- `produce_reservation_verifications` table.
- Append-only triggers.
- `ProduceReservationVerification` model and service.
- Idempotent verification.
- Participant authorization.
- Separation-of-duties checks.
- Quantity bounds.
- Partial/full/rejected state transitions.
- Audit logging.
- Reservation evidence authorization and download handling.
- Fulfillment blocked without verified accepted evidence or complete linked-PO dispatch.

Reported tests included:

- Authorization.
- Separation of duties.
- Quantity accounting.
- Idempotency.
- Append-only records.
- Rating eligibility.

Full suite at this milestone:

- 383 passed.
- 3,340 assertions.

The four additional concerns identified for review were:

1. Admin exception authorization/audit.
2. Quarantine inventory reconciliation.
3. Concurrent verification idempotency.
4. Evidence download protection.

Later migration 26 tests were also added to verify historical reservation defaults and evidence preservation.

# **7. Canonical findings and their status**

The register contains the following important identifiers.

| Area                         | Findings                  |
| ---------------------------- | ------------------------- |
| Authentication/authorization | AUTH-006                  |
| Security                     | SEC-001, SEC-002, SEC-006 |
| Inventory                    | INV-001 through INV-007   |
| GRN                          | GRN-001, GRN-002          |
| Shipment                     | SHIP-001 through SHIP-004 |
| Database                     | DB-001 through DB-005     |
| Procurement                  | PROC-001, PROC-002        |
| Shop                         | SHOP-001                  |
| Returns                      | RET-001, RET-002          |
| UI                           | UI-001 through UI-008     |
| Operations                   | OPS-001, OPS-002, OPS-003 |
| Testing                      | TEST-001, TEST-002        |
| New discoveries              | NEW-001 through NEW-006   |
| Architecture                 | ARCH-001                  |
| Dispatch hash                | H1-HASH                   |

### **Important statuses**

- `ARCH-001`: implemented and reported verified.
- `NEW-005`: conditional FPO/Buyer organization ratings deferred by approval.
- `OPS-001`: partially completed; production migration deployment remains pending.
- `OPS-003`: backup implementation exists, but production activation remains pending authorization.

The final register should not describe ARCH-001 as having remaining implementation work. Its approved implementation was reported complete.

# **8. Database migration situation**

This is one of the most important parts of the entire project.

## **Migration counts**

# **15**

Already applied

# **26**

Pending

# **41**

Fresh DB total

The current baseline is 15 migrations applied and 26 pending.

The 26 pending migrations have been rehearsed on disposable SQLite copies.

Reported results:

- Fresh DB: 41 migrations completed.
- Baseline copy: 26 migrations completed.
- SQLite `integrity_check`: `ok`.
- Foreign-key violations: 0.
- The latest Phase E report also described 107 tables and 36 triggers in its rehearsal context.

These rehearsal results do not authorize running migrations on the live database.

## **Pending migration sequence**

The runbook identifies the following 26 migrations:

| #  | Migration           | Main purpose                               |
| -- | ------------------- | ------------------------------------------ |
| 1  | `2026_11_16_000002` | Unique payment reference index             |
| 2  | `2026_12_03_000001` | Corporate enquiries and recovery           |
| 3  | `2026_12_03_000002` | Buyer organizations and members            |
| 4  | `2026_12_03_000003` | Logistics organizations and members        |
| 5  | `2026_12_03_000004` | Warehouse facilities and compartments      |
| 6  | `2026_12_03_000005` | Procurement and specifications             |
| 7  | `2026_12_03_000006` | Shipments                                  |
| 8  | `2026_12_03_000007` | GRN and QA                                 |
| 9  | `2026_12_03_000008` | Inventory ledger                           |
| 10 | `2026_12_03_000009` | Finance, disputes and outbox               |
| 11 | `2026_12_03_000010` | Outbox enhancements                        |
| 12 | `2026_12_03_000011` | GRN receipt events                         |
| 13 | `2026_12_03_000012` | Purchase-order returns                     |
| 14 | `2026_12_07_051440` | Shipment idempotency key                   |
| 15 | `2026_12_07_052445` | GRN line item on returns                   |
| 16 | `2026_12_07_053413` | Shipment idempotency payload hash          |
| 17 | `2026_12_07_053414` | Dispatch warehouse on purchase orders      |
| 18 | `2026_12_07_164000` | Nullable invoice ID for advance payments   |
| 19 | `2026_12_07_171500` | Phase 2.1 finance/dispute workflows        |
| 20 | `2026_12_07_180000` | GRN immutability/supersession triggers     |
| 21 | `2026_12_08_000001` | Tracking token revocations and epochs      |
| 22 | `2026_12_08_000002` | Financial/dispute RESTRICT foreign keys    |
| 23 | `2026_12_08_000003` | COALESCE inventory balance unique index    |
| 24 | `2026_12_08_000004` | Advisory and soil-test officer/org scoping |
| 25 | `2026_12_08_000005` | Unique rating reports index                |
| 26 | `2026_12_08_000006` | Reservation evidence and fulfillment       |

Migrations 18, 19 and 22 are particularly important because they alter financial and dispute structures.

# **9. OPS-001 — Production migration readiness**

Not approved for production execution

OPS-001 is not just another coding issue. It is a controlled operational deployment process.

The 26 pending migrations must eventually be applied to the intended production SQLite database, but only after the source, migration sequence, backup and recovery procedure are proven.

## **9.1 Migration 18 — Advance payments**

Migration:

`2026_12_07_164000_make_commercial_payments_invoice_id_nullable.php`

Purpose:

Allow advance payments without an invoice:

```
commercial_payments.invoice_id = NULL
```

The migration also recreates the partial unique index:

```
WHERE transaction_reference IS NOT NULL
  AND transaction_reference != ''
  AND status != 'rejected'
```

### **Dedicated test created**

`tests/Feature/Ops001Migration18CommercialPaymentsNullableTest.php`

Reported tests:

- Up migration preserves full payment and allocation rows.
- Invoice ID becomes nullable.
- Partial unique index predicate is retained.
- Advance payments can be inserted.
- Duplicate active references are rejected.
- Rejected, NULL and empty references remain permitted.
- Down migration restores NOT NULL when safe.
- Down migration refuses to run when advance payments exist.
- Failed rollback leaves schema and data unchanged.

Reported result:



3 passed

&#x20;24 assertions.



The actual test source was supplied and reviewed. Migration 18 is provisionally accepted.

## **9.2 Migration 19 — Finance and dispute workflows**

Migration:

`2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes.php`

It introduces:

- Invoice adjustment approval/rejection fields.
- Refund requests.
- Dispute proposal and bilateral consent fields.
- Applied adjustment/refund links.
- Additional financial/dispute workflow metadata.

### **Existing test coverage inspection**

The investigation found:

- `Phase21FinancialAndDisputeWorkflowTest.php`
- `BatchBHighSeverityRemediationTest.php`
- `BatchCMediumSeverityRemediationTest.php`

These test application workflows but do not directly exercise Migration 19 itself.

Important missing coverage:

- Deletion behaviour for each actor field.
- `approved_by`.
- `rejected_by`.
- `proposed_by`.
- `buyer_consented_by`.
- `seller_consented_by`.
- `resolved_by`.
- `executed_by`.
- Complete migration row preservation.
- `refund_requests` foreign-key protection under deletion.

### **Attribution issue discovered**

Several actor fields use `ON DELETE SET NULL`.

| Table                 | Fields                                                      | Existing behaviour              |
| --------------------- | ----------------------------------------------------------- | ------------------------------- |
| `invoice_adjustments` | `approved_by`, `rejected_by`                                | Set NULL                        |
| `disputes`            | `proposed_by`, `buyer_consented_by`, `seller_consented_by`  | Set NULL                        |
| `disputes`            | `resolved_by`                                               | Set NULL from earlier migration |
| `refund_requests`     | `initiated_by`, `approved_by`, `rejected_by`, `executed_by` | RESTRICT                        |

This creates a possible historical attribution loss if a user row is hard-deleted.

### **User offboarding investigation**

The investigation found:

- `User` does not use Laravel `SoftDeletes`.
- Normal user suspension updates `users.status`.
- Buyer/logistics organization membership deactivation preserves the underlying user.
- FPO member status changes preserve the user.
- Supplier member removal deletes the membership pivot row, not the User.
- No normal hard-delete workflow for users was found.
- There is no legitimate business requirement to hard-delete users with historical financial activity.

This is significant: we can protect financial actor identities without breaking the normal offboarding workflow.

### **Current proposed correction**

The latest Antigravity prompt authorizes:

**Migration 19:**

Change to RESTRICT:

- `invoice_adjustments.approved_by`
- `invoice_adjustments.rejected_by`
- `disputes.proposed_by`
- `disputes.buyer_consented_by`
- `disputes.seller_consented_by`

**Migration 22:**

Also protect:

\- `disputes.resolved_by`

Keep `applied_adjustment_id` and `applied_refund_id` as separate non-actor relationships. Do not change them without a specific reason.

Dedicated file-backed SQLite tests must verify:

- Each FK's actual deletion action.
- Failed user deletions.
- Complete record preservation after failed deletions.
- Independent testing of different actors.
- Suspension/deactivation still works.
- Refund RESTRICT behaviour remains intact.
- Non-actor relationship behaviour remains unchanged.
- Zero foreign-key violations.

Awaiting Antigravity implementation and evidence

This is the current active task. The correction has been requested, but it has not yet been reported complete or accepted.

## **9.3 Migration 22 — Financial and dispute FK restrictions**

Migration:

`2026_12_08_000002_restrict_financial_and_dispute_foreign_keys.php`

The original migration changes important foreign keys from CASCADE to RESTRICT.

The reviewed migration contains 13 explicit RESTRICT constraints:

| Table                   | Relationships                             |
| ----------------------- | ----------------------------------------- |
| Invoices                | Purchase order, buyer, seller             |
| Commercial payments     | Invoice, purchase order, payer, recipient |
| Payment allocations     | Payment, invoice                          |
| Invoice adjustments     | Invoice                                   |
| Disputes                | Purchase order                            |
| Dispute evidences       | Dispute                                   |
| Dispute resolution logs | Dispute                                   |

Migration 22 also needs to protect `disputes.resolved_by` under the current correction.

The migration performs SQLite schema rebuilds, so it must preserve dependent records, indexes, triggers and foreign-key relationships.

Its `down()` method restores CASCADE, which could be dangerous after financial data exists. Production recovery must not blindly roll back.

## **9.4 Migration 25 — Rating-report uniqueness**

Migration:

`2026_12_08_000005_add_unique_rating_reports_index.php`

Original problem: duplicate reports could exist for the same `(rating_id, reported_by)` pair.

The revised migration:

- Detects duplicates.
- Reports conflicting row IDs.
- Aborts before creating the unique index.
- Does not delete or merge records.

### **Dedicated test**

`tests/Feature/Ops001Migration25AndArch001MigrationTest.php`

Tests:

1. Clean data allows unique index creation.
2. Future duplicate insertion fails.
3. Duplicate existing data causes migration failure.
4. All rows remain unchanged after failure.
5. Index is not created when conflicts exist.

Reported result:

- 3 tests passed.
- 37 assertions.

The full-row snapshot comparison was added after review.

**Verdict: Migration 25 accepted based on supplied source and reported test evidence.**

## **9.5 Migration 26 — Reservation evidence**

Migration:

`2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables.php`

This is the ARCH-001 migration.

Dedicated test coverage checks:

- Historical reservation states remain unchanged.
- Historical accepted/rejected/quarantined quantities remain zero by default.
- `fulfilled_at` remains NULL for historical reservations.
- Existing delivery evidence remains present.
- Append-only triggers block update/delete.
- Verification records are protected.

The reported migration rehearsal showed all 26 migrations completing successfully on a disposable baseline copy.

# **10. Production migration runbook**

The runbook has been updated substantially.

File:

`PRODUCTION_MIGRATION_RUNBOOK.md`

## **Pre-migration checks**

Before production deployment:

1. Confirm exact production database path.
2. Confirm `APP_ENV=production`.
3. Confirm `APP_DEBUG=false`.
4. Confirm `APP_DEMO_MODE=false`.
5. Record the current database SHA-256.
6. Confirm exactly 15 migrations are applied and 26 are pending.
7. Stop all writers.
8. Create and verify a backup.
9. Confirm all migration preconditions.

## **Writer shutdown**

Maintenance mode alone is insufficient.

The runbook now calls for stopping:

- HTTP/PHP-FPM writers.
- Queue workers and queue listeners.
- Scheduler workers.
- Long-running Artisan commands.
- Daemons.
- External webhook consumers.
- Other processes capable of writing to SQLite.

It also requires:

- No active SQLite locks.
- WAL checkpoint using `PRAGMA wal_checkpoint(TRUNCATE)`.

The actual checkpoint result should be recorded.

## **Prechecks**

The runbook checks:

- Duplicate payment references.
- Orphaned foreign keys.
- Duplicate inventory balance dimensions.
- Duplicate rating reports.

Migration 25 has been corrected to fail non-destructively if duplicates exist.

## **Migration execution**

The planned command is:

```
php artisan migrate --force --no-interaction
```

This command must not be run against production without explicit authorization.

## **Post-migration checks**

The runbook includes:

- Exactly 41 migrations marked Ran.
- SQLite integrity check.
- Foreign-key check.
- Expected indexes and triggers.
- Data preservation checks.
- Reservation historical defaults.
- Verification-table structure.
- Append-only trigger verification.

A remaining improvement is to compare complete primary-key sets and row contents for critical tables, rather than relying only on row counts and minimum/maximum IDs.

Also required:

- Exact FK definitions, including deletion actions.
- Migration-specific preservation checks.
- Post-migration application smoke tests.
- Worker/scheduler restart checks.
- Off-site backup verification.

## **Recovery**

No automatic rollback or restore is permitted.

If migration fails:

1. Stop.
2. Diagnose the failure.
3. Preserve the failed state for investigation.
4. Obtain owner authorization.
5. Restore only through a verified recovery procedure.

# **11. OPS-003 — Backup and disaster recovery**

The project has a backup implementation, but production activation has not been authorized.

Files include:

- `SqliteBackupService.php`
- `SqliteBackupCommand.php`
- `SqliteRestoreVerifyCommand.php`
- `SqliteRpoCheckCommand.php`
- `config/agritech.php`

## **Implemented/reported capabilities**

The Phase E hardening work reported:

- WAL-safe SQLite snapshots using `VACUUM INTO`.
- Streaming 1 MB AES-256-GCM encryption.
- `NPB1` framing.
- APP_KEY and APP_PREVIOUS_KEYS rotation support.
- Legacy Laravel Crypt fallback.
- Manifest with SHA-256 and key fingerprint.
- Off-site replication.
- HTTP replication URL rejection.
- HTTPS webhook alerts.
- Email alerts.
- Log-based critical alerts.
- Disk space checks.
- Actual write-probe checks.
- Staged restore verification.
- Pre-restore rollback backup.
- WAL/SHM handling.
- Atomic replacement approach.
- Restrictive file permissions.
- RPO monitoring.
- Hourly RPO check.
- Six-hour backup schedule gated by configuration.

Production backup configuration remains disabled by default:

```
AGRITECH_BACKUP_ENABLED=false
```

## **Retention policy**

| Backup type    | Frequency     | Retention                        |
| -------------- | ------------- | -------------------------------- |
| Short-interval | Every 6 hours | Must meet approved backup policy |
| Daily          | Daily         | 30 days                          |
| Monthly        | Monthly       | 12 months                        |

The earlier runbook described six-hour backups retained for seven days, daily backups for 30 days and monthly backups for 12 months.

The retention and classification of six-hour snapshots must be reconciled with the approved policy before production activation.

## **Important unresolved DR concerns**

The implementation was reported improved, but the following require final source and operational evidence:

1. AES-GCM chunk framing and nonce uniqueness.
2. Per-chunk authentication and tamper detection.
3. APP_PREVIOUS_KEYS recovery of old backups.
4. Restore behaviour when SQLite connections are still open.
5. WAL/SHM cleanup and atomic replacement.
6. Off-site replication failure behaviour.
7. Independent alerts when the primary database is unavailable.
8. HTTPS enforcement and actual off-site server configuration.
9. File permissions, disk checks and path protection.
10. Actual RPO measurement.
11. A complete restore rehearsal demonstrating the four-hour RTO target.

A 0.046-second restore verification on a small disposable database does not establish a four-hour RTO for production.

**Production backup activation is still pending authorization and infrastructure provisioning.**

# **12. Phase E — Production readiness**

Phase E was the production-readiness preparation stage.

The initial report classified several areas as ready, with conditions.

| Area                         | Reported status                                        |
| ---------------------------- | ------------------------------------------------------ |
| Code and authorization       | Ready                                                  |
| Tenant scoping               | Ready                                                  |
| Separation of duties         | Ready                                                  |
| Audit logging                | Ready with outstanding coverage concerns               |
| Data integrity               | Ready                                                  |
| Fresh DB migration rehearsal | Passed                                                 |
| Baseline migration rehearsal | Passed                                                 |
| Backup/DR                    | Implementation hardened; production activation pending |
| Frontend build               | Passed                                                 |
| Laravel application boot     | Passed                                                 |
| Production environment       | Ready with conditions                                  |
| Dependency audit             | Blocked by sandbox/network                             |
| Pint formatting              | Blocked by sandbox filesystem issue                    |
| Production migration         | Owner approval required                                |

## **Production environment requirements**

The environment needs to satisfy:

```
APP_ENV=production
APP_DEBUG=false
APP_DEMO_MODE=false
APP_KEY=<strong secret>
DB_CONNECTION=sqlite
DB_DATABASE=<absolute database path>
QUEUE_CONNECTION=database
AGRITECH_SEPARATION_OF_DUTIES=true
AGRITECH_BACKUP_ENABLED=true
```

The queue worker and scheduler must run reliably.

The backup path must be configured and secured.

## **External CI requirements**

The local sandbox could not complete:

- `composer audit` due network/TLS restrictions.
- `npm audit --omit=dev` due registry access restrictions.
- Pint due Windows sandbox temporary-file permission issues.

These need to run in a suitable network-enabled CI/CD environment.

The latest Phase E hardening report stated:

- Full PHPUnit: 385 passed, 3,358 assertions.
- PHP syntax checks clean across nine modified/created files.
- Fresh DB: 41 migrations successful.
- Baseline copy: 26 pending migrations successful.
- Frontend build: successful.
- Live database hash unchanged.
- Git HEAD unchanged.

These results are reported by Antigravity; ChatGPT has not independently run the local application or test suite.

# **13. Important technical issues already addressed**

The following issues are particularly important because they could cause serious data corruption or authorization failures.

| Finding     | Risk                                    | Reported remediation                 |
| ----------- | --------------------------------------- | ------------------------------------ |
| INV-001     | Quarantine/rejected stock laundering    | Restricted transitions               |
| INV-002     | Unit conversion errors                  | Canonical kg                         |
| INV-003     | Reservation accounting corruption       | Corrected release accounting         |
| INV-004     | Conversion inflation                    | Bounded conversion                   |
| INV-005     | FPO partial approval overstatement      | Weight/ledger checks                 |
| GRN-001     | Incorrect GRN supersession              | Reversal/exclusion handling          |
| GRN-002     | Incorrect delivery completion           | Accepted-only per-line check         |
| SHIP-001    | Cross-tenant IDOR                       | Tenant scoping                       |
| SHIP-002    | Warehouse override                      | Server-side warehouse authorization  |
| SHIP-003    | Mixed-unit gate exit                    | Canonical kg                         |
| DB-001      | Outbox race/stuck rows                  | Claim/recovery handling              |
| DB-002      | Trigger blocks valid supersession       | Trigger corrections                  |
| DB-003      | Duplicate nullable inventory dimensions | COALESCE index                       |
| NEW-001     | Token reuse after revocation            | Persistent revocation and epochs     |
| NEW-002     | Advisory/soil-test scoping              | Officer/org authorization            |
| NEW-003     | Financial history cascade deletion      | RESTRICT relationships               |
| PROC-001    | Duplicate lifecycle transition          | Shared lifecycle enforcement         |
| PROC-002    | Quotation acceptance bypass             | Service-based acceptance             |
| RET-001/002 | Return over-allocation/idempotency      | Canonical accounting and scoped keys |
| SHOP-001    | Stock overselling                       | Validation and atomic decrement      |
| SHIP-004    | Invalid shipment state/evidence         | State guards and authorization       |
| OPS-002     | Notification N+1                        | Query optimization                   |
| OPS-003     | Backup/restore weakness                 | Backup/DR hardening                  |

# **14. Current testing baseline**

The reported full-suite results evolved as the remediation progressed.

| Milestone            | Tests passed | Assertions |
| -------------------- | ------------ | ---------- |
| Batch A initial      | 364          | 3,194      |
| Batch B              | 371          | 3,231      |
| Batch C              | 375          | 3,260      |
| Batch D              | 381          | 3,299      |
| ARCH-001             | 383          | 3,340      |
| Phase E DR hardening | 385          | 3,358      |

The latest reported full-suite baseline is:

**Latest reported PHPUnit result**

Passing

# **385 passed**

0 reported failures · 3,358 assertions

Additional dedicated migration tests:

- Migration 18: 3 tests, 24 assertions.
- Migration 25 and ARCH-001: 3 tests, 37 assertions.

These dedicated results are not necessarily additive to the full-suite count; they may already be included in later suite runs.

## **Testing limitations**

Some tests use `:memory:` SQLite.

Those tests are useful, but do not prove:

- File-backed locking behaviour.
- WAL concurrency.
- Real disk persistence.
- Live migration compatibility.
- Production filesystem permissions.
- Actual production recovery times.

The project has added file-backed SQLite testing in several critical areas, but the remaining migration and DR coverage must continue using it where relevant.

# **15. Current active task — what happens next**

The latest instruction given to Antigravity was to implement and test the Migration 19/22 actor-attribution correction.

The work has **not yet been reported back**.

The requested changes are:

1. Change five Migration 19 actor FKs to RESTRICT.
2. Change `disputes.resolved_by` to RESTRICT in Migration 22.
3. Preserve non-actor relationship behaviour.
4. Add dedicated file-backed SQLite tests.
5. Verify all protected FKs through `PRAGMA foreign_key_list`.
6. Test deletion failures and full-row preservation.
7. Test ordinary suspension/offboarding.
8. Verify refund and non-actor relationships.
9. Verify indexes, triggers, data and FK integrity.
10. Run focused tests and the complete PHPUnit suite.
11. Confirm live DB hash and Git HEAD unchanged.

After that, the remaining Migration 19/22 review should assess whether:

- SQLite rebuilds are safe.
- All actor identities are protected.
- Historical rows remain unchanged.
- Down migrations are understood and safe.
- Existing finance workflows still pass.

# **16. Outstanding work and future roadmap**

## **Priority 1 — Finish OPS-001 source verification**

- Complete Migration 19/22 actor-attribution correction.
- Review Migration 22 source and dedicated tests.
- Review Migration 26 source and its tests.
- Ensure migration 18, 19, 22, 25 and 26 have sufficient dedicated file-backed SQLite coverage.
- Verify complete data preservation through SQLite table rebuilds.
- Verify every critical FK action, index and trigger.
- Verify migration ordering and failure behaviour.

## **Priority 2 — Finalize production migration runbook**

Improve the runbook with:

- Full row/primary-key preservation checks.
- Exact FK definitions.
- Recorded WAL checkpoint output.
- Full migration-specific prechecks.
- Post-migration smoke tests.
- Queue/scheduler restart procedure.
- Off-site backup checks.
- Clear stop conditions and owner approval checkpoints.

## **Priority 3 — Finalize DR readiness**

- Review encryption framing and key rotation.
- Validate off-site replication.
- Provision a separate backup server.
- Configure HTTPS and independent alerting.
- Reconcile retention rules.
- Test real restore behaviour.
- Demonstrate RPO and RTO targets.
- Obtain explicit authorization before activating production backups.

## **Priority 4 — CI and production environment**

- Run Composer security audit.
- Run npm dependency audit.
- Run Pint formatting.
- Verify production environment variables.
- Verify queue workers and scheduler.
- Verify production demo mode is disabled.
- Verify strong APP_KEY and backup key-management procedures.

## **Priority 5 — Controlled production migration**

Only after all prior checks:

1. Obtain explicit owner authorization.
2. Agree on a maintenance window.
3. Quiesce all writers.
4. Verify backup and off-site replication.
5. Run all migration prechecks.
6. Apply the 26 pending migrations.
7. Perform post-migration integrity and application checks.
8. Restart workers/scheduler.
9. Re-enable traffic.
10. Monitor the application and database.

No live production migration should happen before explicit authorization.

# **17. Operating rules for future Antigravity work**

These are important because the repository contains a large amount of uncommitted work.

### **Work execution**

- Severity-based remediation: Critical → High → Medium → Low/Informational.
- Antigravity should inspect, implement, test, fix and retest a complete workstream.
- Avoid unnecessary intermediate reporting.
- Return one consolidated evidence package per batch.
- Continue independent workstreams when another workstream has a genuine blocker.
- Stop only for business decisions, destructive actions, security trade-offs requiring approval, scope expansion or live production changes.

### **Repository preservation**

Never:

```
git reset --hard
git clean -fd
git stash
```

Never overwrite unrelated uncommitted files.

### **Production safety**

The following remain prohibited without explicit owner authorization:

- Live database migrations.
- Production deployment.
- Backup activation.
- Environment changes.
- Backup deletion or overwrite.
- Destructive data changes.

Disposable test/staging database changes and local code remediation are authorized.

### **Evidence requirements**

For every meaningful remediation, request:

- Exact files changed.
- Relevant code changes.
- Test methods.
- Focused test output.
- Full-suite result.
- SQLite integrity and FK checks.
- File-backed test evidence where necessary.
- Git HEAD before/after.
- Live database hash before/after.
- Any unresolved risks.

ChatGPT can review pasted code, test output and reports, but cannot independently inspect the Windows project directory or execute the local Laravel application. Antigravity's claims should be treated as reported evidence until supported by source and test output.

# **18. Final project status**

## **Overall assessment**

Remediation implementation

Largely complete

Core business workflows

Implemented / tested

Security and tenant controls

Largely remediated

Migration source verification

In progress

Backup/DR production readiness

Conditional

CI security/formatting checks

Pending

**Production deployment**

NO-GO

## **What is actually left?**

The project is no longer at the stage of discovering dozens of unrelated defects. The main remediation work has been reported completed across Batches A–D, with ARCH-001 implemented.

The remaining challenge is proving that the final database changes can safely be deployed and recovered.

The most important outstanding items are:

1. Complete the current Migration 19/22 actor-attribution correction.
2. Finish source-level verification of critical migrations.
3. Complete backup/DR source and operational verification.
4. Finalize the migration runbook and production preflight.
5. Complete external CI security and formatting checks.
6. Obtain explicit owner approval for live migration and backup activation.

**My assessment:** NxtPerson has reached a substantial remediation milestone, but it has not yet earned production deployment approval. We should finish proving the integrity of the financial, inventory and migration paths before touching the live database.

As Sherlock might put it: *The evidence is promising, but the case is not closed.*
