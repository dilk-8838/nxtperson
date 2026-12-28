@extends('layouts.dashboard')

@section('title', 'Shipment #' . $shipment->shipment_number)

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $shipment->shipment_number }}</p>
    <p class="text-[10.5px] text-slate-400 truncate">{{ str_replace('_', ' ', ucfirst($shipment->status)) }}</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="'Shipment #' . $shipment->shipment_number"
        :status="str_replace('_', ' ', ucfirst($shipment->status))"
        :status-tone="$shipment->status"
        :context="'PO #' . ($shipment->purchaseOrder?->po_number ?? '—') . ' • Vehicle: ' . ($shipment->vehicle_number ?: '—') . ' • Driver: ' . ($shipment->driver_name ?: '—') . ($shipment->driver_phone ? ' (' . $shipment->driver_phone . ')' : '')"
        :breadcrumbs="[
            ['label' => 'Shipments'],
            ['label' => '#' . $shipment->shipment_number],
        ]">
        <x-slot:actions>
            @if($shipment->goodsReceiptNote)
                <a href="{{ route('grns.show', $shipment->goodsReceiptNote->id) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold">
                    View GRN #{{ $shipment->goodsReceiptNote->grn_number }}
                </a>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <x-dashboard.data-table
        title="Dispatched Line Items"
        subtitle="Recorded quantities and canonical weights for this consignment."
        :headers="['Item Description', 'Dispatched Qty', 'Unit', 'Canonical Weight (kg)']"
        empty-title="No line items recorded"
        empty-message="Dispatched consignment items will appear here.">
        @foreach($shipment->items as $item)
            <tr class="hover:bg-[#f6f7f9]">
                <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $item->item_description }}</td>
                <td class="px-4 py-2.5 font-mono tabular-nums text-slate-700">{{ $item->dispatched_quantity }}</td>
                <td class="px-4 py-2.5 text-slate-600">{{ $item->unit }}</td>
                <td class="px-4 py-2.5 font-mono font-semibold tabular-nums text-[#0c365b]">{{ number_format((float) $item->canonical_weight_kg, 2) }} kg</td>
            </tr>
        @endforeach
    </x-dashboard.data-table>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <section class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-4 sm:p-5 space-y-3">
            <h2 class="text-[13px] font-semibold text-[#0c365b]">Delivery Evidence</h2>
            @if($shipment->delivery_evidence_path)
                <div>
                    <a href="{{ route('shipments.evidence.show', $shipment->id) }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#f8f9fb] hover:bg-slate-100 text-[#0c365b] text-[12px] font-semibold border border-[#d6d9de]">
                        <x-icon name="file-text" class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>View Uploaded Delivery Evidence</span>
                    </a>
                </div>
            @endif
            @can('uploadEvidence', $shipment)
                <form action="{{ route('shipments.evidence.store', $shipment->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-[12px]">
                    @csrf
                    <div>
                        <label for="shipment-evidence-file" class="block text-[11px] font-medium text-slate-700 mb-1">Upload Evidence (PDF, JPG, PNG up to 5MB)</label>
                        <input id="shipment-evidence-file" type="file" name="delivery_evidence" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[12px] text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#eaf1f8] file:text-[#0c365b] file:font-semibold file:cursor-pointer">
                    </div>
                    <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Upload Shipment Evidence</button>
                </form>
            @endcan
        </section>

        <section class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-4 sm:p-5 space-y-3 flex flex-col justify-between">
            <div>
                <h2 class="text-[13px] font-semibold text-[#0c365b]">Gate Arrival &amp; Receipt Actions</h2>
                <p class="text-[11.5px] text-slate-500 mt-0.5">Milestones reflect recorded status events only (no live GPS telemetry).</p>
            </div>
            @if($shipment->goodsReceiptNote)
                <div class="pt-2">
                    <a href="{{ route('grns.show', $shipment->goodsReceiptNote->id) }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold">
                        View GRN #{{ $shipment->goodsReceiptNote->grn_number }} &rarr;
                    </a>
                </div>
            @else
                <div class="flex flex-wrap gap-2.5 pt-2">
                    @if(! in_array($shipment->status, ['arrived_at_gate', 'delivered', 'cancelled'], true))
                        @can('markArrived', $shipment)
                            <form action="{{ route('shipments.arrive', $shipment->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white text-[12px] font-semibold cursor-pointer">Mark Arrived at Gate</button>
                            </form>
                        @endcan
                    @endif
                    @can('createDraft', [\App\Models\GoodsReceiptNote::class, $shipment])
                        <form action="{{ route('shipments.grns.store', $shipment->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold cursor-pointer">Open Draft GRN</button>
                        </form>
                    @endcan
                </div>
            @endif
        </section>
    </div>
@endsection
