<?php

namespace App\Http\Controllers;

use App\Models\FpoOrganization;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Notifications\QuotationReceivedNotification;
use App\Notifications\QuotationStatusNotification;
use App\Support\ReferenceNumber;
use App\Support\Reject;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuotationController extends Controller
{
    /**
     * Show form for seller to submit quotation on an RFQ.
     */
    public function create(Rfq $rfq)
    {
        $user = $this->getActiveUser();
        $this->authorize('submitQuote', $rfq);

        // Check if seller already submitted a quotation
        $existing = $rfq->quotations()->where('seller_user_id', $user->id)->first();
        if ($existing) {
            return redirect()->route('quotations.show', $existing->id)
                ->with('info', "You have already submitted Quotation #{$existing->quotation_number} for this RFQ.");
        }

        $rfq->load(['buyer', 'produceLot', 'product', 'collectiveListing']);

        $eligibleOrganizations = $this->quotableOrganizations($user, $rfq)?->get() ?? collect();

        return view('pages.quotation-create', compact('rfq', 'eligibleOrganizations'));
    }

    /**
     * Persist quotation submitted by seller.
     */
    public function store(Request $request, Rfq $rfq)
    {
        $user = $this->getActiveUser();
        $this->authorize('submitQuote', $rfq);

        $validated = $request->validate([
            'quoted_quantity' => 'required|numeric|min:0.1|max:10000000',
            'unit' => 'required|string|max:30',
            'unit_price' => 'required|numeric|min:0.01|max:1000000',
            'additional_charges' => 'nullable|numeric|min:0|max:1000000',
            'tax_amount' => 'nullable|numeric|min:0|max:1000000',
            'estimated_delivery_date' => 'required|date|after_or_equal:today',
            'valid_until' => 'required|date|after_or_equal:today',
            'quality_notes' => 'nullable|string|max:2000',
            'terms_and_conditions' => 'nullable|string|max:2000',
            'organization_id' => 'nullable|integer',
        ]);

        $quotedQty = (float) $validated['quoted_quantity'];
        $unitPrice = (float) $validated['unit_price'];
        $extraCharges = (float) ($validated['additional_charges'] ?? 0);
        $tax = (float) ($validated['tax_amount'] ?? 0);

        // STRICT SERVER-SIDE MONETARY CALCULATION (Never trust client calculations!)
        $subtotal = round($quotedQty * $unitPrice, 2);
        $totalAmount = round($subtotal + $extraCharges + $tax, 2);

        // Determine seller type & eligible org (honoring explicit selection and private-RFQ invitations)
        $sellerType = $user->isSupplier() ? 'supplier' : ($user->isFpo() ? 'fpo' : 'farmer');
        $orgLabel = $sellerType === 'fpo' ? 'FPO' : $sellerType;
        $orgColumn = "{$sellerType}_organization_id";
        $orgId = null;

        if ($organizations = $this->quotableOrganizations($user, $rfq)) {
            $eligibleIds = $organizations->get()->modelKeys();
            $requestedOrgId = isset($validated['organization_id']) ? (int) $validated['organization_id'] : null;
            Reject::if($requestedOrgId !== null && ! in_array($requestedOrgId, $eligibleIds, true), 'organization_id', "The selected {$orgLabel} organization is not active, approved, or invited for this RFQ.");
            Reject::if($eligibleIds === [], 'quotation', "An active, approved {$orgLabel} organization is required to submit a quotation.");
            Reject::if($requestedOrgId === null && count($eligibleIds) > 1, 'organization_id', "Please explicitly select which eligible {$orgLabel} organization is submitting this quotation.");
            $orgId = $requestedOrgId ?? $eligibleIds[0];
        }

        $quotationNumber = ReferenceNumber::make('QT');

        $quotation = \App\Support\SqliteSerializedWrite::run(function () use ($rfq, $user, $sellerType, $orgLabel, $orgColumn, $orgId, $validated, $quotedQty, $unitPrice, $extraCharges, $tax, $totalAmount, $quotationNumber) {
            $lockedRfq = Rfq::where('id', $rfq->id)->lockForUpdate()->firstOrFail();
            Reject::if(! $lockedRfq->isOpen(), 'quotation', 'This RFQ is no longer open for quotation submissions.');
            // Approval or the invitation may have been withdrawn since the page was opened.
            $stillEligible = $orgId === null || ($this->isApproved($sellerType, $orgId)
                && (! $lockedRfq->isPrivateBidding() || $lockedRfq->invitations()->where($orgColumn, $orgId)->exists()));
            Reject::if(! $stillEligible, 'organization_id', ucfirst($orgLabel).' organization is no longer eligible to quote on this RFQ.');

            $existingQuery = $lockedRfq->quotations()->where('status', Quotation::STATUS_PENDING)
                ->where($orgId === null ? 'seller_user_id' : $orgColumn, $orgId ?? $user->id);
            Reject::if($existingQuery->exists(), 'quotation', 'You already have an active quotation for this RFQ.');

            $quote = Quotation::create([
                'quotation_number' => $quotationNumber,
                'rfq_id' => $lockedRfq->id,
                'seller_user_id' => $user->id,
                'seller_type' => $sellerType,
                'supplier_organization_id' => $sellerType === 'supplier' ? $orgId : null,
                'fpo_organization_id' => $sellerType === 'fpo' ? $orgId : null,
                'produce_lot_id' => $lockedRfq->produce_lot_id,
                'product_id' => $lockedRfq->product_id,
                'fpo_collective_listing_id' => $lockedRfq->fpo_collective_listing_id,
                'quoted_quantity' => $quotedQty,
                'unit' => $validated['unit'],
                'unit_price' => $unitPrice,
                'additional_charges' => $extraCharges,
                'tax_amount' => $tax,
                'total_amount' => $totalAmount,
                'estimated_delivery_date' => $validated['estimated_delivery_date'],
                'valid_until' => $validated['valid_until'],
                'status' => Quotation::STATUS_PENDING,
                'quality_notes' => $validated['quality_notes'] ?? null,
                'terms_and_conditions' => $validated['terms_and_conditions'] ?? null,
            ]);

            // Update RFQ status to quotations_received atomically
            if ($lockedRfq->status === Rfq::STATUS_OPEN) {
                Rfq::where('id', $lockedRfq->id)
                    ->where('status', Rfq::STATUS_OPEN)
                    ->update(['status' => Rfq::STATUS_QUOTATIONS_RECEIVED]);
            }

            // Update invitation status if exists (never match NULL org IDs)
            $lockedRfq->invitations()
                ->where(fn ($q) => $q->where('recipient_user_id', $user->id)
                    ->when($orgId !== null, fn ($org) => $org->orWhere($orgColumn, $orgId)))
                ->update(['status' => 'quoted']);

            return $quote;
        });

        // Notify buyer of new quotation
        if ($rfq->buyer) {
            $rfq->buyer->notify(new QuotationReceivedNotification($quotation));
        }

        return redirect()->route('quotations.show', $quotation->id)
            ->with('success', "Quotation #{$quotation->quotation_number} successfully submitted for RFQ #{$rfq->rfq_number}.");
    }

    /**
     * Show quotation details.
     */
    public function show(Quotation $quotation)
    {
        $this->getActiveUser();
        $this->authorize('view', $quotation);

        $quotation->load([
            'rfq.buyer',
            'sellerUser',
            'supplierOrganization',
            'fpoOrganization',
            'produceLot.crop',
            'product',
            'collectiveListing',
            'purchaseOrder',
        ]);

        return view('pages.quotation-detail', compact('quotation'));
    }

    /**
     * Withdraw quotation by seller.
     */
    public function withdraw(Quotation $quotation)
    {
        $this->getActiveUser();
        $this->authorize('update', $quotation);

        $updated = DB::transaction(function () use ($quotation): int {
            return Quotation::where('id', $quotation->id)
                ->where('status', Quotation::STATUS_PENDING)
                ->update(['status' => Quotation::STATUS_WITHDRAWN]);
        });

        Reject::if($updated === 0, 'quotation', 'This quotation is no longer pending and cannot be withdrawn.');

        return redirect()->route('quotations.show', $quotation->id)
            ->with('success', "Quotation #{$quotation->quotation_number} has been withdrawn.");
    }

    /**
     * Buyer accepts quotation: locks RFQ, commits inventory, and creates Purchase Order.
     */
    public function accept(Request $request, Quotation $quotation)
    {
        $user = $this->getActiveUser();
        $this->authorize('accept', $quotation);

        // Optional: receive the goods at a warehouse the buyer's own company operates.
        $warehouseId = $request->validate(['warehouse_id' => ['nullable', 'integer']])['warehouse_id'] ?? null;
        $warehouse = $warehouseId ? $user->procurementWarehouses()->find($warehouseId) : null;
        Reject::if($warehouseId && ! $warehouse, 'warehouse_id', 'Choose one of your own active warehouses.');

        $purchaseOrder = \App\Support\SqliteSerializedWrite::run(function () use ($quotation, $user, $warehouse) {
            // 1. Concurrency-safe row locking
            $lockedQuote = Quotation::where('id', $quotation->id)->lockForUpdate()->firstOrFail();
            $lockedRfq = Rfq::where('id', $quotation->rfq_id)->lockForUpdate()->firstOrFail();

            Reject::if(! $lockedQuote->isAcceptable(), 'quotation', 'This quotation is either no longer pending or has expired.');
            Reject::if(! $lockedRfq->isOpen(), 'quotation', 'This RFQ is no longer open for quotation acceptance.');

            foreach (['supplier' => 'supplier', 'fpo' => 'FPO'] as $type => $label) {
                $orgId = $lockedQuote->{"{$type}_organization_id"};
                Reject::if($orgId !== null && ! $this->isApproved($type, $orgId), 'quotation', "The quoting {$label} organization is no longer approved to receive awards.");
            }

            // 1. Concurrency-safe atomic transition for RFQ and winning quotation
            $rfqAwarded = Rfq::where('id', $lockedRfq->id)
                ->whereIn('status', [Rfq::STATUS_OPEN, Rfq::STATUS_QUOTATIONS_RECEIVED])
                ->update(['status' => Rfq::STATUS_ACCEPTED]);

            Reject::if($rfqAwarded === 0, 'quotation', 'This RFQ has already been awarded and accepted.');

            $quoteAwarded = Quotation::where('id', $lockedQuote->id)
                ->where('status', Quotation::STATUS_PENDING)
                ->update(['status' => Quotation::STATUS_ACCEPTED]);

            Reject::if($quoteAwarded === 0, 'quotation', 'This quotation is either no longer pending or has expired.');

            $orderQty = (float) $lockedQuote->quoted_quantity;

            // 3. Mark all other competing pending quotations on this RFQ as Declined
            Quotation::where('rfq_id', $lockedRfq->id)
                ->where('id', '!=', $lockedQuote->id)
                ->where('status', Quotation::STATUS_PENDING)
                ->update(['status' => Quotation::STATUS_DECLINED]);

            // 6. Delegate Purchase Order creation, stock reservation & frozen snapshots to PurchaseOrderLifecycleService
            $buyer = $lockedRfq->buyer ?? $user;

            return app(\App\Services\PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
                'quotation_id' => $lockedQuote->id,
                'buyer_organization_id' => $warehouse?->operator_buyer_org_id,
                'warehouse_id' => $warehouse?->id,
                'rfq_id' => $lockedRfq->id,
                'error_key' => 'quotation',
                'seller_user_id' => $lockedQuote->seller_user_id,
                'seller_type' => $lockedQuote->seller_type,
                'supplier_organization_id' => $lockedQuote->supplier_organization_id,
                'fpo_organization_id' => $lockedQuote->fpo_organization_id,
                'tax_amount' => (float) ($lockedQuote->tax_amount ?? 0),
                'additional_charges' => (float) ($lockedQuote->additional_charges ?? 0),
                'delivery_address' => $warehouse?->address ?: $lockedRfq->delivery_address ?: "{$lockedRfq->delivery_district}, Gujarat",
                'delivery_district' => $lockedRfq->delivery_district,
                'estimated_delivery_date' => $lockedQuote->estimated_delivery_date,
                'payment_terms' => 'Standard Commercial Terms (Payment due within 15 days of verified delivery)',
                'notes' => "Generated from accepted Quotation #{$lockedQuote->quotation_number} under RFQ #{$lockedRfq->rfq_number}.",
            ], [[
                'item_type' => $lockedRfq->item_type ?? 'produce',
                'produce_lot_id' => $lockedQuote->produce_lot_id,
                'product_id' => $lockedQuote->product_id,
                'fpo_collective_listing_id' => $lockedQuote->fpo_collective_listing_id,
                'item_description' => $lockedRfq->title,
                'ordered_quantity' => $orderQty,
                'unit' => $lockedQuote->unit ?? 'kg',
                'unit_price' => (float) $lockedQuote->unit_price,
            ]]);
        });

        // Notifications
        if ($quotation->sellerUser) {
            $quotation->sellerUser->notify(new QuotationStatusNotification($quotation, 'accepted'));
        }

        // Notify competing sellers whose quotes were declined
        $declinedQuotes = Quotation::where('rfq_id', $quotation->rfq_id)
            ->where('id', '!=', $quotation->id)
            ->where('status', Quotation::STATUS_DECLINED)
            ->get();

        foreach ($declinedQuotes as $declinedQuote) {
            if ($declinedQuote->sellerUser) {
                $declinedQuote->sellerUser->notify(new QuotationStatusNotification($declinedQuote, 'declined'));
            }
        }

        return redirect()->route('orders.show', $purchaseOrder->id)
            ->with('success', "Quotation #{$quotation->quotation_number} accepted! Purchase Order #{$purchaseOrder->po_number} has been generated.");
    }

    /**
     * Decline / reject an individual quotation.
     */
    public function reject(Request $request, Quotation $quotation)
    {
        $this->authorize('reject', $quotation);

        $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $reason = $request->input('reason', 'Quote declined by buyer.');

        DB::transaction(function () use ($quotation, $reason) {
            $locked = Quotation::where('id', $quotation->id)->lockForUpdate()->firstOrFail();
            Reject::if(! $locked->isPending(), 'quotation', 'This quotation is no longer in pending status.');

            $locked->update([
                'status' => Quotation::STATUS_DECLINED,
                'rejection_reason' => $reason,
            ]);
        });

        if ($quotation->sellerUser) {
            $quotation->sellerUser->notify(new QuotationStatusNotification($quotation, 'declined'));
        }

        return redirect()->back()->with('success', "Quotation #{$quotation->quotation_number} has been declined.");
    }

    /**
     * Approved organizations this user may quote for; a private RFQ counts only the invited ones. Null for farmers.
     */
    private function quotableOrganizations(User $user, Rfq $rfq): ?BelongsToMany
    {
        if (! $user->isSupplier() && ! $user->isFpo()) {
            return null;
        }

        [$organizations, $type] = $user->isSupplier() ? [$user->supplierOrganizations(), 'supplier'] : [$user->fpoOrganizations(), 'fpo'];
        $organizations->where("{$type}_organizations.verification_status", 'approved');
        if ($rfq->isPrivateBidding()) {
            $organizations->whereIn("{$type}_organizations.id", $rfq->invitations()->whereNotNull("{$type}_organization_id")->pluck("{$type}_organization_id"));
        }

        return $organizations;
    }

    private function isApproved(string $type, int $organizationId): bool
    {
        $model = $type === 'supplier' ? SupplierOrganization::class : FpoOrganization::class;

        return $model::whereKey($organizationId)->where('verification_status', $model::STATUS_APPROVED)->exists();
    }
}
