<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceiptNote;
use App\Models\Shipment;
use App\Models\User;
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

        $grn->load(['purchaseOrder', 'shipment.items', 'warehouse', 'lineItems', 'receiptEvents', 'weightments', 'samples', 'qualityTests', 'approvals']);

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

        $grnService->finalizePhysicalGrn($grn, $user, $request->input('remarks'));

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

    public function supersede(Request $request, GoodsReceiptNote $grn, GrnService $grnService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('supersede', $grn);

        $validated = $request->validate([
            'replacement_grn_id' => ['required', 'integer', 'exists:goods_receipt_notes,id'],
            'secondary_authorizer_email' => ['required', 'email', 'exists:users,email'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $replacement = GoodsReceiptNote::findOrFail($validated['replacement_grn_id']);
        $secondary = User::where('email', $validated['secondary_authorizer_email'])->firstOrFail();

        if (! $secondary->isAdmin()
            && ! $secondary->can('commercialDecide', $grn)
            && ! $secondary->can('finalizePhysical', $grn)) {
            abort(403, 'Secondary authorizer lacks procurement or warehouse governance authority.');
        }

        $grnService->supersedeGrn($grn, $replacement, $user, $secondary, $validated['reason']);

        return redirect()->route('grns.show', $replacement->id)
            ->with('success', "GRN #{$grn->grn_number} formally superseded by #{$replacement->grn_number}.");
    }
}
