<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function store(Request $request, PurchaseOrder $order, ShipmentService $shipmentService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('create', [Shipment::class, $order]);

        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'source_warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'source_compartment_id' => ['nullable', 'exists:warehouse_compartments,id'],
            'logistics_organization_id' => ['nullable', 'exists:logistics_organizations,id'],
            'transporter_name' => ['required', 'string', 'max:255'],
            'vehicle_number' => ['required', 'string', 'max:40'],
            'driver_name' => ['required', 'string', 'max:120'],
            'driver_phone' => ['required', 'string', 'max:30'],
            'eway_bill_number' => ['nullable', 'string', 'max:80'],
            'lr_number' => ['nullable', 'string', 'max:80'],
            'scheduled_receipt_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['nullable', 'exists:purchase_order_items,id'],
            'items.*.source_compartment_id' => ['nullable', 'exists:warehouse_compartments,id'],
            'items.*.assigned_grade' => ['nullable', 'string', 'max:40'],
            'items.*.item_description' => ['nullable', 'string', 'max:255'],
            'items.*.dispatched_quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
        ]);

        $shipment = $shipmentService->createAndDispatch($order, $user, $validated, $validated['items']);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Shipment #{$shipment->shipment_number} dispatched successfully.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load(['purchaseOrder', 'warehouse', 'logisticsOrganization', 'items', 'goodsReceiptNote']);

        return view('pages.enterprise.shipment-show', compact('shipment'));
    }

    public function markArrived(Shipment $shipment, ShipmentService $shipmentService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('markArrived', $shipment);

        $shipmentService->markArrivedAtGate($shipment, $user);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Shipment #{$shipment->shipment_number} marked as arrived at warehouse gate.");
    }

    public function uploadEvidence(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('uploadEvidence', $shipment);

        $request->validate([
            'delivery_evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('delivery_evidence')->store('private/shipment_evidence');
        $shipment->update([
            'delivery_evidence_path' => $path,
            'delivered_at' => $shipment->delivered_at ?? now(),
        ]);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', 'Shipment delivery evidence uploaded.');
    }

    public function streamEvidence(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        if (! $shipment->delivery_evidence_path || ! Storage::exists($shipment->delivery_evidence_path)) {
            abort(404);
        }

        return Storage::response($shipment->delivery_evidence_path);
    }
}
