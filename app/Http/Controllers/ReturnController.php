<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceiptNote;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReturn;
use App\Models\WarehouseCompartment;
use App\Services\ReturnLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function __construct(
        protected ReturnLifecycleService $returnService
    ) {}

    public function show(PurchaseOrderReturn $return): View
    {
        $this->authorize('view', $return);

        $return->load([
            'purchaseOrder',
            'shipment',
            'goodsReceiptNote',
            'warehouse.compartments',
            'quarantineCompartment',
            'storageCompartment',
        ]);

        return view('pages.enterprise.return-show', compact('return'));
    }

    public function authorizeReturn(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('authorizeReturn', [PurchaseOrderReturn::class, $order]);

        $validated = $request->validate([
            'goods_receipt_note_id' => ['required', 'integer', 'exists:goods_receipt_notes,id'],
            'grn_line_item_id' => ['nullable', 'integer', 'exists:grn_line_items,id'],
            'returned_quantity' => ['required', 'numeric', 'min:0.01'],
            'return_reason' => ['required', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);

        $grn = GoodsReceiptNote::findOrFail($validated['goods_receipt_note_id']);
        $ret = $this->returnService->authorizeReturn(
            $order,
            $grn,
            $user,
            $validated,
            $validated['idempotency_key']
        );

        return redirect()->route('returns.show', $ret->id)
            ->with('success', "Return #{$ret->return_number} authorized. Physical receipt into quarantine pending.");
    }

    public function receivePhysical(Request $request, PurchaseOrderReturn $return): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('receivePhysical', $return);

        $validated = $request->validate([
            'quarantine_compartment_id' => ['required', 'integer', 'exists:warehouse_compartments,id'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $quarComp = WarehouseCompartment::findOrFail($validated['quarantine_compartment_id']);
        $this->returnService->recordPhysicalReceipt(
            $return,
            $quarComp,
            $user,
            $validated['idempotency_key'],
            $validated['notes'] ?? null
        );

        return redirect()->route('returns.show', $return->id)
            ->with('success', "Return #{$return->return_number} physically received into Quarantine Zone {$quarComp->code}.");
    }

    public function inspect(Request $request, PurchaseOrderReturn $return): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('inspect', $return);

        $validated = $request->validate([
            'accepted_quantity' => ['required', 'numeric', 'min:0'],
            'rejected_quantity' => ['required', 'numeric', 'min:0'],
            'inspection_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->returnService->inspectReturn($return, $user, $validated);

        return redirect()->route('returns.show', $return->id)
            ->with('success', "QA inspection completed for Return #{$return->return_number}.");
    }

    public function release(Request $request, PurchaseOrderReturn $return): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('release', $return);

        $validated = $request->validate([
            'storage_compartment_id' => ['nullable', 'integer', 'exists:warehouse_compartments,id'],
            'rejected_compartment_id' => ['nullable', 'integer', 'exists:warehouse_compartments,id'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);

        $storComp = ! empty($validated['storage_compartment_id'])
            ? WarehouseCompartment::findOrFail($validated['storage_compartment_id'])
            : null;
        $rejComp = ! empty($validated['rejected_compartment_id'])
            ? WarehouseCompartment::findOrFail($validated['rejected_compartment_id'])
            : null;

        $this->returnService->releaseToStorageOrReject($return, $storComp, $rejComp, $user, $validated['idempotency_key']);

        return redirect()->route('returns.show', $return->id)
            ->with('success', "Return #{$return->return_number} finalized and posted to inventory ledger.");
    }
}
