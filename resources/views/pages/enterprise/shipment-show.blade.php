@extends('layouts.app')

@section('title', 'Shipment #'.$shipment->shipment_number)

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-5xl mx-auto px-4 sm:px-6 space-y-6">
        <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black text-[#0c365b]">Shipment #{{ $shipment->shipment_number }}</h1>
                    <p class="text-xs text-slate-600">PO #{{ $shipment->purchaseOrder?->po_number }} &bull; Vehicle: {{ $shipment->vehicle_number }} &bull; Driver: {{ $shipment->driver_name }} ({{ $shipment->driver_phone }})</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 uppercase">{{ str_replace('_', ' ', $shipment->status) }}</span>
            </div>

            @if(session('success'))
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">{{ $errors->first() }}</div>
            @endif

            <div class="space-y-2">
                <h2 class="text-sm font-bold text-[#0c365b]">Dispatched Line Items</h2>
                @foreach($shipment->items as $item)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between text-xs">
                        <span class="font-semibold">{{ $item->item_description }}</span>
                        <span class="font-mono font-bold">{{ $item->dispatched_quantity }} {{ $item->unit }} ({{ $item->canonical_weight_kg }} kg)</span>
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t border-slate-200 space-y-3">
                @if($shipment->delivery_evidence_path)
                    <a href="{{ route('shipments.evidence.show', $shipment->id) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 text-[#0c365b] text-xs font-bold border border-slate-300">
                        View Uploaded Delivery Evidence
                    </a>
                @endif

                <form action="{{ route('shipments.evidence.store', $shipment->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 text-xs">
                    @csrf
                    <input type="file" name="delivery_evidence" required accept=".pdf,.jpg,.jpeg,.png" class="text-xs text-slate-700">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#0c365b] text-white font-bold">Upload Shipment Evidence</button>
                </form>
            </div>

            @if($shipment->goodsReceiptNote)
                <div class="pt-4 border-t border-slate-200">
                    <a href="{{ route('grns.show', $shipment->goodsReceiptNote->id) }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold">
                        View GRN #{{ $shipment->goodsReceiptNote->grn_number }} &rarr;
                    </a>
                </div>
            @else
                <div class="pt-4 border-t border-slate-200 flex flex-wrap gap-3">
                    @if(! in_array($shipment->status, ['arrived_at_gate', 'delivered', 'cancelled'], true))
                        @can('markArrived', $shipment)
                            <form action="{{ route('shipments.arrive', $shipment->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold">Mark Arrived at Gate</button>
                            </form>
                        @endcan
                    @endif
                    @can('createDraft', [\App\Models\GoodsReceiptNote::class, $shipment])
                        <form action="{{ route('shipments.grns.store', $shipment->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold">Open Draft GRN</button>
                        </form>
                    @endcan
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
