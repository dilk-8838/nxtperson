<?php

namespace App\Http\Controllers;

use App\Models\CommercialPayment;
use App\Models\GoodsReceiptNote;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\RefundRequest;
use App\Services\FinancialReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FinanceEnterpriseController extends Controller
{
    public function __construct(
        protected FinancialReconciliationService $finance
    ) {}

    public function generateInvoiceFromGrn(Request $request, GoodsReceiptNote $grn): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('generateFromGrn', [InvoiceAdjustment::class, $grn]);

        $validated = $request->validate([
            'tax_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'document_type' => ['nullable', 'in:commercial_invoice,proforma_invoice'],
        ]);

        $invoice = $this->finance->generateInvoiceFromGrn(
            $grn,
            $user,
            (float) ($validated['tax_rate_percent'] ?? 0.0),
            $validated['document_type'] ?? 'commercial_invoice'
        );

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', "Invoice #{$invoice->invoice_number} generated from accepted GRN #{$grn->grn_number}.");
    }

    public function storeAdjustment(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('createAdjustment', [InvoiceAdjustment::class, $invoice]);

        $validated = $request->validate([
            'adjustment_type' => ['required', 'in:'.implode(',', InvoiceAdjustment::ALL_TYPES)],
            'amount' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:1000'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'goods_receipt_note_id' => ['nullable', 'integer', 'exists:goods_receipt_notes,id'],
            'ca_sop_approved' => ['nullable', 'boolean'],
        ]);

        $this->authorize('createAdjustment', [InvoiceAdjustment::class, $invoice, $validated['adjustment_type']]);

        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.invoice_adjustment_create', [
                'actor_id' => $user->id,
                'entity_type' => Invoice::class,
                'entity_id' => $invoice->id,
                'organization_id' => $invoice->supplier_organization_id ?? $invoice->fpo_organization_id,
                'action' => $validated['adjustment_type'],
                'reason' => $validated['reason'],
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $amountPaise = $this->parseStrictPaise((string) $validated['amount'], 'amount', true);
        // Never trust a client-supplied boolean to satisfy CA SOP approval gates.
        $caSopApproved = false;
        $evidencePath = $request->hasFile('evidence')
            ? $request->file('evidence')->store('private/adjustment_evidence')
            : null;

        $po = $invoice->purchaseOrder;
        $isBuyerSide = (int) $invoice->buyer_id === (int) $user->id
            || ($po?->buyer_organization_id && ($po->buyerOrganization?->hasActiveMember($user) ?? false));
        $issuerSide = $user->isAdmin() ? 'admin' : ($isBuyerSide ? 'buyer' : 'seller');

        $adj = $this->finance->issueAdjustment(
            $invoice,
            $user,
            $validated['adjustment_type'],
            $amountPaise,
            $validated['reason'],
            $validated['goods_receipt_note_id'] ?? null,
            $caSopApproved,
            false,
            $evidencePath,
            $issuerSide
        );

        $statusLabel = $adj->status === 'applied' ? 'applied cleanly' : 'submitted for independent approval';

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', "Adjustment #{$adj->adjustment_number} {$statusLabel}.");
    }

    public function approveAdjustment(InvoiceAdjustment $adjustment): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('approveAdjustment', $adjustment);

        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.invoice_adjustment_approve', [
                'actor_id' => $user->id,
                'entity_type' => InvoiceAdjustment::class,
                'entity_id' => $adjustment->id,
                'action' => 'approve',
                'reason' => $adjustment->reason,
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $approved = $this->finance->approveAdjustment($adjustment, $user);

        return redirect()->route('invoices.show', $approved->invoice_id)
            ->with('success', "Adjustment #{$approved->adjustment_number} approved and applied.");
    }

    public function rejectAdjustment(Request $request, InvoiceAdjustment $adjustment): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('approveAdjustment', $adjustment);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $rejected = $this->finance->rejectAdjustment($adjustment, $user, $validated['rejection_reason']);

        return redirect()->route('invoices.show', $rejected->invoice_id)
            ->with('success', "Adjustment #{$rejected->adjustment_number} rejected.");
    }

    public function allocatePayment(Request $request, CommercialPayment $payment): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);

        $validated = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = Invoice::findOrFail($validated['invoice_id']);
        $this->authorize('allocatePayment', [InvoiceAdjustment::class, $invoice]);

        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.payment_allocate', [
                'actor_id' => $user->id,
                'entity_type' => CommercialPayment::class,
                'entity_id' => $payment->id,
                'organization_id' => $invoice->supplier_organization_id ?? $invoice->fpo_organization_id,
                'action' => 'allocate_to_invoice_'.$invoice->id,
                'reason' => $validated['notes'] ?? 'Platform admin allocation',
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $amountPaise = $this->parseStrictPaise((string) $validated['amount'], 'amount', true);
        $this->finance->allocatePayment($payment, $invoice, $amountPaise, $validated['notes'] ?? null);

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', 'Verified payment allocated to invoice.');
    }

    public function compensatePayment(Request $request, CommercialPayment $payment): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('compensatePayment', [InvoiceAdjustment::class, $payment]);

        $validated = $request->validate([
            'transaction_type' => ['required', 'in:refund,reversal'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $amountPaise = $this->parseStrictPaise((string) $validated['amount'], 'amount', true);
        $comp = $this->finance->recordCompensatingRefundOrReversal(
            $payment,
            $user,
            $validated['transaction_type'],
            $amountPaise,
            $validated['reason']
        );

        if ($payment->invoice_id) {
            return redirect()->route('invoices.show', $payment->invoice_id)
                ->with('success', "Compensating {$validated['transaction_type']} #{$comp->payment_number} recorded.");
        }

        if ($payment->purchase_order_id) {
            return redirect()->route('orders.show', $payment->purchase_order_id)
                ->with('success', "Compensating {$validated['transaction_type']} #{$comp->payment_number} recorded.");
        }

        return redirect()->route('invoices.index')
            ->with('success', "Compensating {$validated['transaction_type']} #{$comp->payment_number} recorded.");
    }

    public function initiateRefundRequest(Request $request, CommercialPayment $payment): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('initiateRefundRequest', [InvoiceAdjustment::class, $payment]);

        $validated = $request->validate([
            'transaction_type' => ['required', 'in:refund,reversal'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $amountPaise = $this->parseStrictPaise((string) $validated['amount'], 'amount', false);
        $evidencePath = $request->hasFile('evidence')
            ? $request->file('evidence')->store('private/refund_evidence')
            : null;

        $idempotencyKey = $validated['idempotency_key'] ?? $request->header('Idempotency-Key');
        if ($idempotencyKey !== null && strlen(trim($idempotencyKey)) > 128) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'idempotency_key' => ['The idempotency key may not be greater than 128 characters.'],
            ]);
        }

        $req = $this->finance->initiateRefundRequest(
            $payment,
            $user,
            $validated['transaction_type'],
            $amountPaise,
            $validated['reason'],
            $evidencePath,
            $idempotencyKey
        );

        $redirect = $payment->invoice_id
            ? route('invoices.show', $payment->invoice_id)
            : route('orders.show', $payment->purchase_order_id);

        return redirect($redirect)->with('success', "Refund request #{$req->request_number} submitted for independent approval.");
    }

    private function parseStrictPaise(string $raw, string $field, bool $allowZero = false): int
    {
        $paise = Invoice::parseMoneyToPaise(trim($raw));
        if ($paise === null || ($allowZero ? $paise < 0 : $paise <= 0)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => ['Please provide a valid monetary amount with at most 2 decimal places.'],
            ]);
        }

        return $paise;
    }

    public function approveRefundRequest(RefundRequest $refundRequest): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('approveRefundRequest', $refundRequest);

        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.refund_request_approve', [
                'actor_id' => $user->id,
                'entity_type' => RefundRequest::class,
                'entity_id' => $refundRequest->id,
                'action' => 'approve',
                'reason' => $refundRequest->reason,
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $approved = $this->finance->approveRefundRequest($refundRequest, $user);
        $payment = $approved->commercialPayment;
        $redirect = $payment->invoice_id
            ? route('invoices.show', $payment->invoice_id)
            : route('orders.show', $payment->purchase_order_id);

        return redirect($redirect)->with('success', "Refund request #{$approved->request_number} approved.");
    }

    public function rejectRefundRequest(Request $request, RefundRequest $refundRequest): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('approveRefundRequest', $refundRequest);

        $validated = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);
        $rejected = $this->finance->rejectRefundRequest($refundRequest, $user, $validated['rejection_reason']);
        $payment = $rejected->commercialPayment;
        $redirect = $payment->invoice_id
            ? route('invoices.show', $payment->invoice_id)
            : route('orders.show', $payment->purchase_order_id);

        return redirect($redirect)->with('success', "Refund request #{$rejected->request_number} rejected.");
    }

    public function executeRefundRequest(RefundRequest $refundRequest): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('executeRefundRequest', $refundRequest);

        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.refund_request_execute', [
                'actor_id' => $user->id,
                'entity_type' => RefundRequest::class,
                'entity_id' => $refundRequest->id,
                'action' => 'execute',
                'reason' => $refundRequest->reason,
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $executed = $this->finance->executeRefundRequest($refundRequest, $user);
        $payment = $executed->commercialPayment;
        $redirect = $payment->invoice_id
            ? route('invoices.show', $payment->invoice_id)
            : route('orders.show', $payment->purchase_order_id);

        return redirect($redirect)->with('success', "Refund request #{$executed->request_number} executed.");
    }
}
