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

This separation-of-duties requirement explicitly applies to:

- FPO operational exception resolution (`FpoExceptionController::resolve()`): the exception creator cannot resolve their own exception; an independent, active, authorized organization officer is required (Platform Admin role alone cannot bypass this check).
- FPO weighment discrepancy resolution (`FpoWeightmentController::resolveDiscrepancy()`): the original weighment recorder (and discrepancy exception creator) cannot approve corrections or overrides to their own recorded measurement; an independent, active, authorized organization officer is required.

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
- Off-site backup provider selection remains undecided; dependency installation and provider integration are deferred until explicit owner selection.

**20. Verification & browser testing (`REM-002C`)**

- Production-mode browser verification must use an isolated headless Chrome / CDP environment with a temporary browser profile, disposable SQLite database, isolated storage, loopback-only port, `APP_DEBUG=false`, `APP_DEMO_MODE=false`, and `DEMO_ADMIN_ENABLED=false` (without depending exclusively on the browser MCP).
