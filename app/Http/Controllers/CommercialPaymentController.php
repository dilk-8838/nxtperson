<?php

namespace App\Http\Controllers;

use App\Models\CommercialPayment;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Notifications\PaymentStatusNotification;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommercialPaymentController extends Controller
{
    /**
     * Resolve active user.
     */
    protected function getActiveUser(): User
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        return $user;
    }

    /**
     * Validate and normalize shared commercial payment submission inputs.
     *
     * @return array{validated: array<string, mixed>, normalized_ref: ?string, submitted_paise: int}
     */
    protected function validatePaymentSubmission(Request $request): array
    {
        $validated = $request->validate([
            'amount' => ['required', 'regex:/^(0|[1-9]\d{0,9})(\.(\d{1,2}))?$/'],
            'payment_method' => [
                'required',
                'string',
                'in:'.implode(',', [
                    CommercialPayment::METHOD_NEFT,
                    CommercialPayment::METHOD_RTGS,
                    CommercialPayment::METHOD_ESCROW,
                    CommercialPayment::METHOD_CHALLAN,
                    CommercialPayment::METHOD_UPI,
                    CommercialPayment::METHOD_CHEQUE,
                    CommercialPayment::METHOD_CASH,
                ]),
            ],
            'transaction_reference' => [
                'nullable',
                Rule::requiredIf(fn () => in_array($request->input('payment_method'), [
                    CommercialPayment::METHOD_NEFT,
                    CommercialPayment::METHOD_RTGS,
                    CommercialPayment::METHOD_ESCROW,
                    CommercialPayment::METHOD_CHALLAN,
                    CommercialPayment::METHOD_UPI,
                    CommercialPayment::METHOD_CHEQUE,
                ])),
                'string',
                'max:100',
            ],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'proof_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'amount.regex' => 'The payment amount must be a valid positive amount not exceeding ₹9,999,999,999.99 with at most 2 decimal places (e.g. 500.00).',
        ]);

        $normalizedRef = ! empty($validated['transaction_reference']) ? trim($validated['transaction_reference']) : null;
        if ($normalizedRef === '') {
            $normalizedRef = null;
        }

        if ($normalizedRef !== null) {
            $duplicate = CommercialPayment::where('transaction_reference', $normalizedRef)
                ->where('status', '!=', CommercialPayment::STATUS_REJECTED)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'transaction_reference' => ["The payment transaction reference '{$normalizedRef}' has already been submitted for an active or verified payment."],
                ]);
            }
        }

        $submittedPaise = Invoice::parseMoneyToPaise($validated['amount']);
        if ($submittedPaise === null || $submittedPaise < 1) {
            throw ValidationException::withMessages([
                'amount' => ['The payment amount must be at least ₹0.01 and at most ₹9,999,999,999.99 with at most 2 decimal places.'],
            ]);
        }

        return [
            'validated' => $validated,
            'normalized_ref' => $normalizedRef,
            'submitted_paise' => $submittedPaise,
        ];
    }

    /**
     * Record an unlinked advance payment (invoice_id = NULL) against a purchase order.
     */
    public function storeAdvance(Request $request, PurchaseOrder $order)
    {
        $user = $this->getActiveUser();
        $this->authorize('submitAdvance', [CommercialPayment::class, $order]);

        ['validated' => $validated, 'normalized_ref' => $normalizedRef, 'submitted_paise' => $submittedPaise] = $this->validatePaymentSubmission($request);

        $proofPath = null;
        if ($request->hasFile('proof_document')) {
            $proofPath = $request->file('proof_document')->store('private/payment_proofs');
        }

        try {
            $payment = DB::transaction(function () use ($order, $user, $validated, $submittedPaise, $proofPath, $normalizedRef) {
                if (DB::getDriverName() === 'sqlite') {
                    DB::table('purchase_orders')->where('id', $order->id)->update(['updated_at' => now()]);
                    $lockedOrder = PurchaseOrder::findOrFail($order->id);
                } else {
                    $lockedOrder = PurchaseOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();
                }

                if (in_array($lockedOrder->status, [PurchaseOrder::STATUS_CANCELLED, PurchaseOrder::STATUS_REJECTED, PurchaseOrder::STATUS_EXPIRED], true)) {
                    throw ValidationException::withMessages([
                        'order' => ['Advance payments cannot be recorded on cancelled, rejected, or expired purchase orders.'],
                    ]);
                }

                $rupees = intdiv($submittedPaise, 100);
                $cents = $submittedPaise % 100;
                $submittedAmount = sprintf('%d.%02d', $rupees, $cents);

                return CommercialPayment::create([
                    'payment_number' => 'ADV-'.date('Ymd').'-'.rand(1000, 9999),
                    'transaction_type' => 'advance',
                    'is_advance' => true,
                    'invoice_id' => null,
                    'purchase_order_id' => $lockedOrder->id,
                    'payer_user_id' => $lockedOrder->buyer_id ?? $user->id,
                    'recipient_user_id' => $lockedOrder->seller_user_id,
                    'amount' => $submittedAmount,
                    'payment_method' => $validated['payment_method'],
                    'transaction_reference' => $normalizedRef,
                    'payment_date' => $validated['payment_date'],
                    'proof_document_path' => $proofPath,
                    'status' => CommercialPayment::STATUS_PENDING,
                    'notes' => $validated['notes'] ?? null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($proofPath && Storage::exists($proofPath)) {
                Storage::delete($proofPath);
            }

            if ($e instanceof QueryException && ($e->getCode() == 23000 || str_contains($e->getMessage(), 'unique_active_payment_ref'))) {
                throw ValidationException::withMessages([
                    'transaction_reference' => ["The payment transaction reference '{$normalizedRef}' has already been submitted for an active or verified payment."],
                ]);
            }

            throw $e;
        }

        if ($order->sellerUser) {
            $order->sellerUser->notify(new PaymentStatusNotification($payment, 'submitted'));
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Advance payment #{$payment->payment_number} recorded (unlinked) and submitted for verification.");
    }

    /**
     * Submit commercial offline payment reference against an invoice.
     */
    public function store(Request $request, Invoice $invoice)
    {
        $user = $this->getActiveUser();
        $this->authorize('submit', [CommercialPayment::class, $invoice]);

        ['validated' => $validated, 'normalized_ref' => $normalizedRef, 'submitted_paise' => $submittedPaise] = $this->validatePaymentSubmission($request);

        $proofPath = null;
        if ($request->hasFile('proof_document')) {
            $proofPath = $request->file('proof_document')->store('private/payment_proofs');
        }

        try {
            $payment = DB::transaction(function () use ($invoice, $user, $validated, $submittedPaise, $proofPath, $normalizedRef) {
                // 1. Acquire invoice lock before balance calculation
                if (DB::getDriverName() === 'sqlite') {
                    // Under SQLite, execute the write operation FIRST to immediately acquire
                    // RESERVED write lock and eliminate read-to-write lock upgrade deadlocks (SQLITE_BUSY).
                    $affected = DB::table('invoices')
                        ->where('id', $invoice->id)
                        ->update(['updated_at' => now()]);

                    if ($affected !== 1) {
                        throw (new ModelNotFoundException)->setModel(Invoice::class, [$invoice->id]);
                    }

                    $lockedInvoice = Invoice::findOrFail($invoice->id);
                } else {
                    // For MySQL and PostgreSQL, utilize native row-level pessimistic locking
                    $lockedInvoice = Invoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();
                }

                // 2. Authoritative check on invoice status eligibility
                if ($lockedInvoice->isPaid() || $lockedInvoice->payment_status === Invoice::PAYMENT_PAID) {
                    throw ValidationException::withMessages([
                        'amount' => ['This invoice is already fully paid and cannot accept further payments.'],
                    ]);
                }

                if ($lockedInvoice->status === Invoice::STATUS_CANCELLED) {
                    throw ValidationException::withMessages([
                        'amount' => ['This invoice has been cancelled and cannot accept payments.'],
                    ]);
                }

                // 3. Recalculate authoritative outstanding balance in integer paise after obtaining the lock
                $balancePaise = $lockedInvoice->balanceDuePaise();

                if ($balancePaise <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => ['This invoice has no outstanding balance due.'],
                    ]);
                }

                if ($submittedPaise > $balancePaise) {
                    $formattedSubmitted = number_format($submittedPaise / 100, 2);
                    $formattedBalance = number_format($balancePaise / 100, 2);

                    throw ValidationException::withMessages([
                        'amount' => [
                            "The payment amount of ₹{$formattedSubmitted} exceeds the outstanding balance of ₹{$formattedBalance}.",
                        ],
                    ]);
                }

                $rupees = intdiv($submittedPaise, 100);
                $cents = $submittedPaise % 100;
                $submittedAmount = sprintf('%d.%02d', $rupees, $cents);

                $paymentNumber = 'PAY-'.date('Ymd').'-'.rand(1000, 9999);

                $createdPayment = CommercialPayment::create([
                    'payment_number' => $paymentNumber,
                    'invoice_id' => $lockedInvoice->id,
                    'purchase_order_id' => $lockedInvoice->purchase_order_id,
                    'payer_user_id' => $user->id,
                    'recipient_user_id' => $lockedInvoice->seller_user_id,
                    'amount' => $submittedAmount,
                    'payment_method' => $validated['payment_method'],
                    'transaction_reference' => $normalizedRef,
                    'payment_date' => $validated['payment_date'],
                    'proof_document_path' => $proofPath,
                    'status' => CommercialPayment::STATUS_PENDING,
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Update invoice payment status to pending if not already
                if ($lockedInvoice->payment_status === Invoice::PAYMENT_UNPAID) {
                    $lockedInvoice->update(['payment_status' => Invoice::PAYMENT_PENDING]);
                }

                if ($lockedInvoice->purchaseOrder && $lockedInvoice->purchaseOrder->payment_status === PurchaseOrder::PAYMENT_UNPAID) {
                    $lockedInvoice->purchaseOrder->update(['payment_status' => PurchaseOrder::PAYMENT_PENDING]);
                }

                return $createdPayment;
            });
        } catch (\Throwable $e) {
            // Delete newly uploaded proof file if transaction or validation fails
            if ($proofPath && Storage::exists($proofPath)) {
                Storage::delete($proofPath);
            }

            if ($e instanceof QueryException && ($e->getCode() == 23000 || str_contains($e->getMessage(), 'unique_active_payment_ref'))) {
                throw ValidationException::withMessages([
                    'transaction_reference' => ["The payment transaction reference '{$normalizedRef}' has already been submitted for an active or verified payment."],
                ]);
            }

            throw $e;
        }

        // Notify seller
        if ($invoice->sellerUser) {
            $invoice->sellerUser->notify(new PaymentStatusNotification($payment, 'submitted'));
        }

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', "Offline payment reference #{$payment->payment_number} recorded and submitted for verification.");
    }

    /**
     * Seller or administrator verifies or rejects the offline payment reference.
     */
    public function verify(Request $request, CommercialPayment $payment)
    {
        $user = $this->getActiveUser();
        $this->authorize('verify', $payment);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:verify,reject'],
            'rejection_reason' => ['nullable', 'required_if:decision,reject', 'string', 'max:1000'],
        ]);

        $decision = $validated['decision'];

        $verifiedPayment = DB::transaction(function () use ($payment, $user, $decision, $validated) {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('commercial_payments')->where('id', $payment->id)->update(['updated_at' => now()]);
                $lockedPayment = CommercialPayment::findOrFail($payment->id);
            } else {
                $lockedPayment = CommercialPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            }

            if (! in_array($lockedPayment->status, [CommercialPayment::STATUS_PENDING, CommercialPayment::STATUS_PENDING_VERIFICATION], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment' => 'This payment reference has already been processed.',
                ]);
            }

            if ($decision === 'verify') {
                $this->assertPaymentStillFitsInvoice($lockedPayment);
                $lockedPayment->update([
                    'status' => CommercialPayment::STATUS_VERIFIED,
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                    'rejection_reason' => null,
                ]);

                // Check invoice settlement with integer-paise precision (advance payments have invoice_id = null)
                if ($lockedPayment->invoice_id !== null) {
                    if (DB::getDriverName() === 'sqlite') {
                        DB::table('invoices')->where('id', $lockedPayment->invoice_id)->update(['updated_at' => now()]);
                        $invoice = Invoice::findOrFail($lockedPayment->invoice_id);
                    } else {
                        $invoice = Invoice::where('id', $lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();
                    }

                    $totalVerifiedPaise = $invoice->totalVerifiedPaidPaise();
                    $totalInvoicePaise = $invoice->adjustedTotalPaise();

                    if ($totalVerifiedPaise >= $totalInvoicePaise) {
                        $invoice->update([
                            'status' => Invoice::STATUS_PAID,
                            'payment_status' => Invoice::PAYMENT_PAID,
                            'paid_at' => now(),
                        ]);

                        if ($invoice->purchaseOrder) {
                            $invoice->purchaseOrder->update([
                                'payment_status' => PurchaseOrder::PAYMENT_PAID_OFFLINE,
                            ]);
                        }
                    } else {
                        $invoice->update([
                            'status' => Invoice::STATUS_PARTIALLY_PAID,
                            'payment_status' => Invoice::PAYMENT_PENDING,
                        ]);
                    }
                }
            } else {
                $lockedPayment->update([
                    'status' => CommercialPayment::STATUS_REJECTED,
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                    'rejection_reason' => $validated['rejection_reason'],
                ]);
            }

            return $lockedPayment->fresh();
        });

        // Notify payer with refreshed payment state
        if ($verifiedPayment->payer) {
            $verifiedPayment->payer->notify(new PaymentStatusNotification($verifiedPayment, $decision === 'verify' ? 'verified' : 'rejected'));
        }

        $message = $decision === 'verify'
            ? "Payment reference #{$verifiedPayment->payment_number} successfully verified and credited."
            : "Payment reference #{$verifiedPayment->payment_number} has been rejected.";

        $redirectRoute = $verifiedPayment->invoice_id
            ? route('invoices.show', $verifiedPayment->invoice_id)
            : route('orders.show', $verifiedPayment->purchase_order_id);

        return redirect($redirectRoute)->with('success', $message);
    }

    /**
     * The invoice may have been cancelled, credited or paid since this payment was submitted.
     */
    private function assertPaymentStillFitsInvoice(CommercialPayment $payment): void
    {
        if ($payment->invoice_id === null) {
            return;
        }

        $invoice = Invoice::findOrFail($payment->invoice_id);
        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                'payment' => ['This invoice was cancelled. Reject this entry and record any money received as an advance payment.'],
            ]);
        }

        if ((Invoice::parseMoneyToPaise((string) $payment->amount) ?? 0) > $invoice->balanceDuePaise()) {
            throw ValidationException::withMessages([
                'payment' => ['This payment is now more than the balance due. Reject this entry and record any extra money received as an advance payment.'],
            ]);
        }
    }

    /**
     * Securely stream uploaded payment proof document to authorized parties.
     */
    public function streamProof(CommercialPayment $payment)
    {
        $this->authorize('view', $payment);

        if (! $payment->proof_document_path || ! Storage::exists($payment->proof_document_path)) {
            abort(404, 'Payment proof document not found.');
        }

        return Storage::response($payment->proof_document_path);
    }
}
