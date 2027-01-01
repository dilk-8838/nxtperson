<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceiptNote;
use App\Models\GrnSupersessionRequest;
use App\Models\Shipment;
use App\Services\GrnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GrnController extends Controller
{
    public function storeDraft(Request $request, Shipment $shipment, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('createDraft', [GoodsReceiptNote::class, $shipment]);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'line_items' => ['nullable', 'array'],
            'line_items.*.shipment_item_id' => ['nullable', 'exists:shipment_items,id'],
            'line_items.*.purchase_order_item_id' => ['nullable', 'exists:purchase_order_items,id'],
            'line_items.*.produce_lot_id' => ['nullable', 'exists:produce_lots,id'],
            'line_items.*.item_description' => ['required', 'string', 'max:255'],
            'line_items.*.received_quantity' => ['required', 'numeric', 'min:0.01'],
            'line_items.*.accepted_quantity' => ['required', 'numeric', 'min:0'],
            'line_items.*.rejected_quantity' => ['required', 'numeric', 'min:0'],
            'line_items.*.quarantined_quantity' => ['required', 'numeric', 'min:0'],
            'line_items.*.unit' => ['nullable', 'string', 'max:30'],
            'line_items.*.assigned_grade' => ['nullable', 'string', 'max:40'],
        ]);

        $grn = $grnService->createDraftForShipment($shipment, $user, $validated['line_items'] ?? [], $validated['notes'] ?? null);

        return redirect()->route('grns.show', $grn->id)
            ->with('success', "Draft GRN #{$grn->grn_number} created.");
    }

    public function show(GoodsReceiptNote $grn): View
    {
        $this->authorize('view', $grn);

        $grn->load(['purchaseOrder', 'shipment.items', 'warehouse', 'lineItems', 'receiptEvents', 'weightments', 'samples', 'qualityTests', 'approvals', 'supersessionRequests.requester', 'supersessionRequests.reviewer', 'supersessionRequests.replacementGrn']);

        return view('pages.enterprise.grn-show', compact('grn'));
    }

    public function storeWeightment(Request $request, GoodsReceiptNote $grn, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('recordWeightment', $grn);

        $validated = $request->validate([
            'weighbridge_id' => ['required', 'string', 'max:80'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'gross_weight_kg' => ['required', 'numeric', 'min:0.1'],
            'tare_weight_kg' => ['required', 'numeric', 'min:0'],
        ]);

        $grnService->recordWeightment($grn, $user, $validated);

        return redirect()->route('grns.show', $grn->id)->with('success', 'Weighment recorded.');
    }

    public function storeQualityTest(Request $request, GoodsReceiptNote $grn, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('recordQualityTest', $grn);

        $validated = $request->validate([
            'seal_number' => ['nullable', 'string', 'max:60'],
            'moisture_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'foreign_matter_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'damaged_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'assigned_grade' => ['required', 'string', 'max:40'],
            'outcome' => ['required', 'in:passed,conditional_deduction,quarantine,rejected'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $grnService->recordSampleAndQualityTest($grn, $user, $validated);

        return redirect()->route('grns.show', $grn->id)->with('success', 'Quality sample and lab test recorded.');
    }

    public function finalizePhysical(Request $request, GoodsReceiptNote $grn, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('finalizePhysical', $grn);

        $remarks = $request->validate(['remarks' => ['nullable', 'string', 'max:1000']])['remarks'] ?? null;
        $grnService->finalizePhysicalGrn($grn, $user, $remarks);

        return redirect()->route('grns.show', $grn->id)->with('success', "GRN #{$grn->grn_number} physically finalized and locked.");
    }

    public function commercialDecision(Request $request, GoodsReceiptNote $grn, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('commercialDecide', $grn);

        $validated = $request->validate([
            'decision' => ['required', 'in:accept,dispute'],
            'reason' => ['nullable', 'required_if:decision,dispute', 'string', 'max:1000'],
        ]);

        $grnService->recordCommercialDecision($grn, $user, $validated['decision'], $validated['reason'] ?? null);

        return redirect()->route('grns.show', $grn->id)->with('success', 'Commercial GRN decision recorded.');
    }

    public function storeReceiptEvent(Request $request, GoodsReceiptNote $grn, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('recordReceiptEvent', $grn);

        $validated = $request->validate([
            'shipment_item_id' => ['required', 'integer', 'exists:shipment_items,id'],
            'received_quantity' => ['required', 'numeric', 'min:0.01'],
            'accepted_quantity' => ['required', 'numeric', 'min:0'],
            'rejected_quantity' => ['required', 'numeric', 'min:0'],
            'quarantined_quantity' => ['required', 'numeric', 'min:0'],
            'assigned_grade' => ['nullable', 'string', 'max:40'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $grnService->recordIncrementalReceipt(
            $grn,
            $user,
            (int) $validated['shipment_item_id'],
            $validated,
            $validated['idempotency_key']
        );

        return redirect()->route('grns.show', $grn->id)->with('success', 'Incremental physical receipt recorded.');
    }

    /**
     * Retired single-step supersession endpoint (Decision #1).
     * Rejects raw secondary_authorizer_email execution in favor of two-step authenticated approval.
     */
    public function supersede(Request $request, GoodsReceiptNote $grn): RedirectResponse
    {
        Auth::user() ?? abort(401);
        $this->authorize('supersede', $grn);

        return redirect()->route('grns.show', $grn->id)
            ->withErrors(['supersession' => 'Single-step GRN supersession is disabled. Submit a supersession request for independent approval by a second authenticated authorizer.']);
    }

    /**
     * Step 1: Request GRN supersession (no operational change applied until independently approved).
     */
    public function requestSupersession(Request $request, GoodsReceiptNote $grn, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('supersede', $grn);

        $validated = $request->validate([
            'replacement_grn_id' => ['required', 'integer', 'exists:goods_receipt_notes,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $replacement = GoodsReceiptNote::findOrFail($validated['replacement_grn_id']);
        $supRequest = $grnService->requestSupersession($grn, $replacement, $user, $validated['reason']);

        return redirect()->route('grns.show', $grn->id)
            ->with('success', "Supersession request #{$supRequest->request_number} submitted for independent approval.");
    }

    /**
     * Step 2 (Approve) & Step 3 (Atomic Execution): Independent eligible actor approves & executes supersession.
     */
    public function approveSupersessionRequest(Request $request, GrnSupersessionRequest $supersessionRequest, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $original = $supersessionRequest->originalGrn ?? abort(404);

        if ($user->isSuspended() || (
            ! $user->isAdmin()
            && ! $user->can('commercialDecide', $original)
            && ! $user->can('supersede', $original)
        )) {
            abort(403, 'You lack authority to approve this GRN supersession request.');
        }

        if ((int) $user->id === (int) $supersessionRequest->requested_by) {
            return redirect()->route('grns.show', $original->id)
                ->withErrors(['supersession' => 'Separation of duties violation: you cannot approve your own GRN supersession request.']);
        }

        $validated = $request->validate([
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $supersession = $grnService->approveSupersessionRequest(
            $supersessionRequest,
            $user,
            $validated['decision_notes'] ?? null
        );

        return redirect()->route('grns.show', $supersession->replacement_grn_id)
            ->with('success', "GRN supersession request #{$supersessionRequest->request_number} approved and executed (#{$supersession->supersession_number}).");
    }

    /**
     * Step 2 (Reject): Independent eligible actor rejects pending supersession request.
     */
    public function rejectSupersessionRequest(Request $request, GrnSupersessionRequest $supersessionRequest, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $original = $supersessionRequest->originalGrn ?? abort(404);

        if ($user->isSuspended() || (
            ! $user->isAdmin()
            && ! $user->can('commercialDecide', $original)
            && ! $user->can('supersede', $original)
        )) {
            abort(403, 'You lack authority to reject this GRN supersession request.');
        }

        if ((int) $user->id === (int) $supersessionRequest->requested_by) {
            return redirect()->route('grns.show', $original->id)
                ->withErrors(['supersession' => 'Separation of duties violation: you cannot review your own GRN supersession request.']);
        }

        $validated = $request->validate([
            'decision_notes' => ['required', 'string', 'max:1000'],
        ]);

        $grnService->rejectSupersessionRequest(
            $supersessionRequest,
            $user,
            $validated['decision_notes']
        );

        return redirect()->route('grns.show', $original->id)
            ->with('success', "GRN supersession request #{$supersessionRequest->request_number} rejected.");
    }
}
