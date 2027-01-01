<?php

namespace App\Http\Controllers;

use App\Models\BuyerOrganization;
use App\Models\FpoCollectiveListing;
use App\Models\ProduceLot;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderStatusLog;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\PurchaseOrderStatusNotification;
use App\Services\FinancialReconciliationService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\Rating\TransactionVerificationService;
use App\Support\Reject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    /**
     * Display purchase orders list.
     */
    public function index(Request $request)
    {
        $user = $this->getActiveUser();

        $query = PurchaseOrder::with(['buyer', 'sellerUser', 'supplierOrganization', 'fpoOrganization'])
            ->orderBy('id', 'desc');

        if ($user->isAdmin()) {
            // Admins can see all orders
        } elseif ($user->isBuyer()) {
            $buyerOrgIds = $user->buyerOrganizations()->pluck('buyer_organizations.id')->toArray();
            $query->where(function ($q) use ($user, $buyerOrgIds) {
                $q->where('buyer_id', $user->id)
                    ->orWhereIn('buyer_organization_id', $buyerOrgIds);
            });
        } else {
            // Sales of this seller plus anything they bought themselves (e.g. a farmer's shop orders)
            $supplierOrgIds = $user->supplierOrganizations()->pluck('supplier_organizations.id')->toArray();
            $fpoOrgIds = $user->fpoOrganizations()->pluck('fpo_organizations.id')->toArray();

            $query->where(function ($q) use ($user, $supplierOrgIds, $fpoOrgIds) {
                $q->where(fn ($own) => $own->where('seller_user_id', $user->id)
                    ->whereNull('supplier_organization_id')
                    ->whereNull('fpo_organization_id'))
                    ->orWhere(fn ($bought) => $bought->where('buyer_id', $user->id)->whereNull('buyer_organization_id'))
                    ->orWhereIn('supplier_organization_id', $supplierOrgIds)
                    ->orWhereIn('fpo_organization_id', $fpoOrgIds);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->paginate(12)->withQueryString();

        $stats = [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->whereIn('status', [PurchaseOrder::STATUS_CONFIRMED, PurchaseOrder::STATUS_PROCESSING, PurchaseOrder::STATUS_READY_FOR_DISPATCH, PurchaseOrder::STATUS_DISPATCHED])->count(),
            'delivered' => (clone $query)->where('status', PurchaseOrder::STATUS_DELIVERED)->count(),
            'total_volume_rupees' => (clone $query)->sum('total_amount'),
        ];

        return view('pages.orders-index', compact('orders', 'stats', 'user'));
    }

    /**
     * View purchase order details.
     */
    public function show(PurchaseOrder $order)
    {
        $user = $this->getActiveUser();
        $this->authorize('view', $order);

        $order->load([
            'buyer',
            'sellerUser',
            'supplierOrganization',
            'fpoOrganization',
            'produceLot.crop',
            'product',
            'collectiveListing',
            'quotation',
            'rfq',
            'statusLogs.actor',
            'ratings.reviewer',
            'ratings.evidence',
            'ratings.scores.category',
            'ratings.response.responder',
            'ratings.disputes',
            'deliveryEvidences.uploader',
            'items',
            'warehouse.compartments',
            'shipments.warehouse',
            'goodsReceiptNotes.lineItems',
            'returns',
        ]);

        $verificationService = app(TransactionVerificationService::class);
        $eligibleTargets = $verificationService->getEligibleTargets($user, $order);
        $reconciliationSummary = app(FinancialReconciliationService::class)->getOrderReconciliationSummary($order);

        return view('pages.order-detail', compact('order', 'user', 'eligibleTargets', 'reconciliationSummary'));
    }

    /**
     * Update order workflow status according to state machine.
     */
    public function updateStatus(Request $request, PurchaseOrder $order)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'status' => 'required|string|in:confirmed,processing,ready_for_dispatch,dispatched,delivered',
            'notes' => 'nullable|string|max:500',
        ]);

        $newStatus = $validated['status'];
        $previousStatus = $order->status;

        $this->authorize('updateStatus', [$order, $newStatus]);

        // Strict state machine validation
        $validTransitions = [
            PurchaseOrder::STATUS_PENDING_CONFIRMATION => [PurchaseOrder::STATUS_CONFIRMED],
            PurchaseOrder::STATUS_CONFIRMED => [PurchaseOrder::STATUS_PROCESSING],
            PurchaseOrder::STATUS_PROCESSING => [PurchaseOrder::STATUS_READY_FOR_DISPATCH],
            PurchaseOrder::STATUS_READY_FOR_DISPATCH => [PurchaseOrder::STATUS_DISPATCHED],
            PurchaseOrder::STATUS_DISPATCHED => [PurchaseOrder::STATUS_DELIVERED],
        ];

        if (! isset($validTransitions[$previousStatus]) || ! in_array($newStatus, $validTransitions[$previousStatus])) {
            throw ValidationException::withMessages([
                'status' => "Invalid transition from '{$order->getStatusLabel()}' to '{$newStatus}'.",
            ]);
        }

        // Enterprise/structured POs cannot bypass explicit seller confirmation, shipment dispatch, or GRN workflows
        $isStructuredOrder = app(PurchaseOrderLifecycleService::class)->isStructuredOrder($order);

        if ($newStatus === PurchaseOrder::STATUS_CONFIRMED && $previousStatus === PurchaseOrder::STATUS_PENDING_CONFIRMATION) {
            throw ValidationException::withMessages([
                'status' => 'Seller must confirm Purchase Orders using the dedicated Accept Purchase Order action.',
            ]);
        }

        if ($isStructuredOrder && $newStatus === PurchaseOrder::STATUS_DISPATCHED && ! $order->shipments()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Structured Purchase Orders cannot be marked dispatched without an active Shipment record.',
            ]);
        }

        if ($isStructuredOrder && $newStatus === PurchaseOrder::STATUS_DELIVERED) {
            app(PurchaseOrderLifecycleService::class)->assertEligibleForFullDelivery($order, 'status', $user);
        }

        DB::transaction(function () use ($order, $newStatus, $previousStatus, $validated, $user) {
            $order->status = $newStatus;

            if ($newStatus === PurchaseOrder::STATUS_DELIVERED) {
                $order->actual_delivery_date = now()->toDateString();
            }

            $order->save();

            PurchaseOrderStatusLog::create([
                'purchase_order_id' => $order->id,
                'from_status' => $previousStatus,
                'to_status' => $newStatus,
                'actor_id' => $user->id,
                'notes' => $validated['notes'] ?? "Status updated to {$order->getStatusLabel()}.",
            ]);
        });

        // Notifications
        $recipient = ($user->id === $order->buyer_id) ? $order->sellerUser : $order->buyer;
        if ($recipient) {
            $recipient->notify(new PurchaseOrderStatusNotification($order, $previousStatus));
        }

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Order #{$order->po_number} status updated to {$order->getStatusLabel()}.");
    }

    /**
     * Create a direct multi-item Purchase Order.
     */
    public function store(Request $request, PurchaseOrderLifecycleService $lifecycleService)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'buyer_organization_id' => ['nullable', 'exists:buyer_organizations,id'],
            'seller_user_id' => ['required', 'exists:users,id'],
            'seller_type' => ['nullable', 'in:farmer,supplier,fpo'],
            'supplier_organization_id' => ['nullable', 'exists:supplier_organizations,id'],
            'fpo_organization_id' => ['nullable', 'exists:fpo_organizations,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'dispatch_warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'quality_spec_id' => ['nullable', 'exists:commodity_quality_specs,id'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_district' => ['required', 'string', 'max:100'],
            'estimated_delivery_date' => ['nullable', 'date'],
            'payment_terms' => ['nullable', 'string', 'max:500'],
            'advance_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['nullable', 'in:produce,supplier_product,collective_produce'],
            'items.*.produce_lot_id' => ['nullable', 'exists:produce_lots,id'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.fpo_collective_listing_id' => ['nullable', 'exists:fpo_collective_listings,id'],
            'items.*.item_description' => ['required', 'string', 'max:255'],
            'items.*.ordered_quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.declared_net_weight_per_unit_kg' => ['nullable', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0.01'],
        ]);

        if (! empty($validated['buyer_organization_id'])) {
            $org = BuyerOrganization::findOrFail($validated['buyer_organization_id']);
            $this->authorize('procure', $org);
        } elseif (! $user->isBuyer() && ! $user->isAdmin()) {
            abort(403, 'Only authorized buyers can issue purchase orders.');
        }

        $this->assertSellerOwnsOrder($validated);

        $po = $lifecycleService->createDirectOrder($user, $validated, $validated['items']);

        return redirect()->route('orders.show', $po->id)
            ->with('success', "Direct Purchase Order #{$po->po_number} issued and awaiting seller acceptance.");
    }

    /**
     * The named company and every stock line must belong to the named seller: the invoice is issued in that company's name and number series.
     *
     * @param  array<string, mixed>  $order
     */
    private function assertSellerOwnsOrder(array $order): void
    {
        $seller = User::findOrFail($order['seller_user_id']);
        $supplierId = $order['supplier_organization_id'] ?? null;
        $fpoId = $order['fpo_organization_id'] ?? null;

        Reject::if(
            ($supplierId && $fpoId)
            || ($supplierId && ! $seller->isActiveInSupplier((int) $supplierId))
            || ($fpoId && ! $seller->isActiveInFpo((int) $fpoId)),
            'seller_user_id',
            'This seller does not belong to the selected company.'
        );

        foreach ($order['items'] as $line) {
            Reject::if(
                (! empty($line['produce_lot_id']) && ! ProduceLot::whereKey($line['produce_lot_id'])->where('farmer_id', $seller->id)->exists())
                || (! empty($line['product_id']) && ! Product::whereKey($line['product_id'])->where('supplier_organization_id', $supplierId ?? 0)->exists())
                || (! empty($line['fpo_collective_listing_id']) && ! FpoCollectiveListing::whereKey($line['fpo_collective_listing_id'])->where('fpo_organization_id', $fpoId ?? 0)->exists()),
                'items',
                'Every item must belong to the selected seller.'
            );
        }
    }

    /**
     * Seller accepts a pending Purchase Order.
     */
    public function accept(Request $request, PurchaseOrder $order, PurchaseOrderLifecycleService $lifecycleService)
    {
        $user = $this->getActiveUser();
        $this->authorize('updateStatus', [$order, PurchaseOrder::STATUS_CONFIRMED]);

        $notes = $request->validate(['notes' => ['nullable', 'string', 'max:500']])['notes'] ?? null;
        $lifecycleService->acceptOrder($order, $user, $notes);

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Purchase Order #{$order->po_number} confirmed.");
    }

    /**
     * Seller rejects a pending Purchase Order and releases reserved stock.
     */
    public function reject(Request $request, PurchaseOrder $order, PurchaseOrderLifecycleService $lifecycleService)
    {
        $user = $this->getActiveUser();
        $this->authorize('reject', $order);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $lifecycleService->rejectOrder($order, $user, $validated['rejection_reason']);

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Purchase Order #{$order->po_number} rejected and reserved stock released.");
    }

    /**
     * Cancel purchase order and safely release committed stock.
     */
    public function cancel(Request $request, PurchaseOrder $order, PurchaseOrderLifecycleService $lifecycleService)
    {
        $user = $this->getActiveUser();
        $this->authorize('cancel', $order);

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:500',
        ]);

        $lifecycleService->cancelOrder($order, $user, $validated['cancellation_reason']);

        return redirect()->route('orders.show', $order->id)
            ->with('success', "Order #{$order->po_number} has been cancelled and undispatched stock has been restored.");
    }
}
