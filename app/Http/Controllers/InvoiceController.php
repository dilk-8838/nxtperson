<?php

namespace App\Http\Controllers;

use App\Models\CommercialPayment;
use App\Models\GoodsReceiptNote;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Notifications\InvoiceGeneratedNotification;
use App\Services\FinancialReconciliationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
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
     * List commercial invoices relevant to the authenticated user.
     */
    public function index(Request $request)
    {
        $user = $this->getActiveUser();

        $query = Invoice::with(['purchaseOrder', 'buyer', 'sellerUser', 'supplierOrganization', 'fpoOrganization'])
            ->orderBy('id', 'desc');

        if (! $user->isAdmin()) {
            if ($user->isBuyer()) {
                $query->where('buyer_id', $user->id);
            } elseif ($user->isSupplier()) {
                $supplierOrgIds = $user->supplierOrganizations()->pluck('supplier_organizations.id');
                $query->where(function ($q) use ($user, $supplierOrgIds) {
                    $q->where('seller_user_id', $user->id)
                        ->orWhereIn('supplier_organization_id', $supplierOrgIds);
                });
            } elseif ($user->isFpo()) {
                $fpoOrgIds = $user->fpoOrganizations()->pluck('fpo_organizations.id');
                $query->where(function ($q) use ($user, $fpoOrgIds) {
                    $q->where('seller_user_id', $user->id)
                        ->orWhereIn('fpo_organization_id', $fpoOrgIds);
                });
            } else {
                // Farmer
                $query->where('seller_user_id', $user->id);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('invoice_number', 'like', "%{$term}%")
                    ->orWhere('item_description', 'like', "%{$term}%");
            });
        }

        $invoices = $query->paginate(15)->withQueryString();

        return view('pages.invoices-index', compact('invoices', 'user'));
    }

    /**
     * View detailed commercial invoice with offline payment breakdown.
     */
    public function show(Invoice $invoice, FinancialReconciliationService $finance)
    {
        $this->authorize('view', $invoice);

        $invoice->load([
            'purchaseOrder',
            'buyer',
            'sellerUser',
            'supplierOrganization',
            'fpoOrganization',
            'payments.verifier',
            'payments.payer',
            'adjustments',
            'allocations.payment',
        ]);

        $user = $this->getActiveUser();
        $reconciliationSummary = $invoice->purchaseOrder
            ? $finance->getOrderReconciliationSummary($invoice->purchaseOrder)
            : null;

        $allocatablePayments = collect();
        if ($invoice->buyer_id) {
            $candidates = CommercialPayment::where('payer_user_id', $invoice->buyer_id)
                ->where('status', CommercialPayment::STATUS_VERIFIED)
                ->where('amount', '>', 0)
                ->whereNull('invoice_id')
                ->get();

            foreach ($candidates as $cand) {
                $totalPaise = Invoice::parseMoneyToPaise((string) $cand->amount) ?? 0;
                $refundedPaise = (int) round(
                    abs((float) CommercialPayment::where('parent_payment_id', $cand->id)
                        ->where('status', CommercialPayment::STATUS_VERIFIED)
                        ->sum('amount')) * 100
                );
                $usedPaise = (int) PaymentAllocation::where('commercial_payment_id', $cand->id)->sum('allocated_amount_paise');
                $remainingPaise = max(0, $totalPaise - $refundedPaise - $usedPaise);
                if ($remainingPaise > 0) {
                    $cand->remaining_unallocated_paise = $remainingPaise;
                    $allocatablePayments->push($cand);
                }
            }
        }

        return view('pages.invoice-detail', compact('invoice', 'user', 'reconciliationSummary', 'allocatablePayments'));
    }

    /**
     * Printable view of the invoice.
     */
    public function printView(Invoice $invoice)
    {
        $this->authorize('print', $invoice);

        $invoice->load([
            'purchaseOrder',
            'buyer',
            'sellerUser',
            'supplierOrganization',
            'fpoOrganization',
            'payments' => function ($q) {
                $q->where('status', 'verified');
            },
        ]);

        return view('pages.invoice-print', compact('invoice'));
    }

    /**
     * Generate commercial invoice for a confirmed purchase order.
     * Prevents duplicate invoices for the same order.
     */
    public function generate(PurchaseOrder $order)
    {
        $this->authorize('generate', [Invoice::class, $order]);

        if (in_array($order->status, [
            PurchaseOrder::STATUS_CANCELLED,
            PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            PurchaseOrder::STATUS_REJECTED,
            PurchaseOrder::STATUS_EXPIRED,
        ], true)) {
            throw ValidationException::withMessages([
                'order' => 'Invoices cannot be generated for unconfirmed, cancelled, rejected, or expired purchase orders.',
            ]);
        }

        $isStructuredOrder = $order->warehouse_id !== null
            || $order->buyer_organization_id !== null
            || $order->items()->exists();

        if ($isStructuredOrder) {
            $hasAcceptedGrn = $order->goodsReceiptNotes()
                ->where('status', GoodsReceiptNote::STATUS_FINALIZED)
                ->where('commercial_status', GoodsReceiptNote::COMMERCIAL_ACCEPTED)
                ->exists();

            if (! $hasAcceptedGrn) {
                throw ValidationException::withMessages([
                    'order' => 'Structured warehouse Purchase Orders require a finalized and commercially accepted GRN before invoicing.',
                ]);
            }
        }

        try {
            $result = DB::transaction(function () use ($order) {
                // Serialized write lock on purchase order to prevent concurrent race conditions
                if (DB::getDriverName() === 'sqlite') {
                    DB::table('purchase_orders')->where('id', $order->id)->update(['updated_at' => now()]);
                    $lockedOrder = PurchaseOrder::findOrFail($order->id);
                } else {
                    $lockedOrder = PurchaseOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();
                }

                // Check for existing active invoice within transaction
                $existing = $lockedOrder->invoices()->where('status', '!=', Invoice::STATUS_CANCELLED)->first();
                if ($existing) {
                    return ['invoice' => $existing, 'created' => false];
                }

                $invoiceNumber = 'INV-'.date('Ymd').'-'.rand(1000, 9999);

                $newInvoice = Invoice::create([
                    'invoice_number' => $invoiceNumber,
                    'purchase_order_id' => $lockedOrder->id,
                    'buyer_id' => $lockedOrder->buyer_id,
                    'seller_user_id' => $lockedOrder->seller_user_id,
                    'seller_type' => $lockedOrder->seller_type,
                    'supplier_organization_id' => $lockedOrder->supplier_organization_id,
                    'fpo_organization_id' => $lockedOrder->fpo_organization_id,
                    'item_description' => $lockedOrder->item_description,
                    'quantity' => $lockedOrder->quantity,
                    'unit' => $lockedOrder->unit,
                    'unit_price' => $lockedOrder->unit_price,
                    'subtotal' => $lockedOrder->subtotal,
                    'tax_rate_percent' => 0,
                    'tax_amount' => $lockedOrder->tax_amount,
                    'additional_charges' => $lockedOrder->additional_charges,
                    'total_amount' => $lockedOrder->total_amount,
                    'status' => Invoice::STATUS_ISSUED,
                    'payment_status' => Invoice::PAYMENT_UNPAID,
                    'issue_date' => now()->toDateString(),
                    'due_date' => now()->addDays(15)->toDateString(),
                    'notes' => "Official Commercial Invoice for Purchase Order #{$lockedOrder->po_number}.",
                ]);

                return ['invoice' => $newInvoice, 'created' => true];
            });
        } catch (QueryException $e) {
            // In case of unique constraint race, resolve the active invoice gracefully
            $existing = $order->invoices()->where('status', '!=', Invoice::STATUS_CANCELLED)->first();
            if ($existing) {
                return redirect()->route('invoices.show', $existing->id)
                    ->with('info', "Commercial Invoice #{$existing->invoice_number} is already active for Purchase Order #{$order->po_number}.");
            }

            throw $e;
        }

        $invoice = $result['invoice'];
        if (! $result['created']) {
            return redirect()->route('invoices.show', $invoice->id)
                ->with('info', "Commercial Invoice #{$invoice->invoice_number} is already active for Purchase Order #{$order->po_number}.");
        }

        // Notify buyer
        if ($order->buyer) {
            $order->buyer->notify(new InvoiceGeneratedNotification($invoice));
        }

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', "Commercial Invoice #{$invoice->invoice_number} generated successfully.");
    }
}
