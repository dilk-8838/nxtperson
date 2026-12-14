@extends('layouts.app')

@section('title', 'Return #'.$return->return_number)

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-5xl mx-auto px-4 sm:px-6 space-y-6">
        <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <a href="{{ route('orders.show', $return->purchase_order_id) }}" class="text-xs font-bold text-emerald-700 hover:underline">&larr; Back to PO #{{ $return->purchaseOrder?->po_number }}</a>
                    <h1 class="text-2xl font-black text-[#0c365b] mt-1">Physical Return #{{ $return->return_number }}</h1>
                    <p class="text-xs text-slate-600">GRN #{{ $return->goodsReceiptNote?->grn_number }} &bull; Shipment #{{ $return->shipment?->shipment_number }} &bull; Warehouse: {{ $return->warehouse?->name }}</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 uppercase">{{ str_replace('_', ' ', $return->status) }}</span>
            </div>

            @if(session('success'))
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">{{ $errors->first() }}</div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-slate-500">Item &amp; Lot</div>
                    <div class="font-bold text-[#0c365b]">{{ $return->item_description }} (Lot #{{ $return->produce_lot_id ?? 'N/A' }})</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-slate-500">Returned Quantity</div>
                    <div class="font-bold font-mono">{{ $return->returned_quantity }} {{ $return->unit }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-slate-500">Inspected Split</div>
                    <div class="font-bold font-mono">Acc: {{ $return->accepted_quantity }} | Rej: {{ $return->rejected_quantity }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-slate-500">Ledger Posted</div>
                    <div class="font-bold">{{ $return->posted_to_ledger ? 'Posted' : 'Pending Quarantine Release' }}</div>
                </div>
            </div>

            <div class="text-xs text-slate-700 bg-slate-50 p-3 rounded-xl border border-slate-200">
                <strong>Return Reason:</strong> {{ $return->return_reason }}
                @if($return->inspection_notes)
                    <div class="mt-1"><strong>QA Notes:</strong> {{ $return->inspection_notes }}</div>
                @endif
            </div>

            @if($return->status === 'authorized')
                @can('receivePhysical', $return)
                    <form action="{{ route('returns.receive', $return->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        @csrf
                        <h3 class="text-xs font-bold text-[#0c365b]">Step 2: Receive Return Physically into Quarantine</h3>
                        <input type="hidden" name="idempotency_key" value="ret-rec-{{ $return->id }}">
                        <select name="quarantine_compartment_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            @foreach($return->warehouse->compartments->where('is_quarantine_zone', true) as $qcomp)
                                <option value="{{ $qcomp->id }}">{{ $qcomp->code }} — {{ $qcomp->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="Receipt condition notes" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold">Receive Into Quarantine</button>
                    </form>
                @endcan
            @elseif($return->status === 'physically_received')
                @can('inspect', $return)
                    <form action="{{ route('returns.inspect', $return->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        @csrf
                        <h3 class="text-xs font-bold text-[#0c365b]">Step 3: QA Inspection (Total Returned: {{ $return->returned_quantity }} {{ $return->unit }})</h3>
                        <div class="grid grid-cols-2 gap-3">
                            <input type="number" step="0.01" name="accepted_quantity" required placeholder="Accepted Qty" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <input type="number" step="0.01" name="rejected_quantity" required placeholder="Rejected Qty" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <input type="text" name="inspection_notes" placeholder="QA findings & moisture/damage notes" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold">Record QA Inspection</button>
                    </form>
                @endcan
            @elseif(in_array($return->status, ['inspected', 'rejected'], true) && ! $return->posted_to_ledger)
                @can('release', $return)
                    <form action="{{ route('returns.release', $return->id) }}" method="POST" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-3">
                        @csrf
                        <h3 class="text-xs font-bold text-emerald-900">Step 4: Authorize Final Ledger Release / Rejection Disposal</h3>
                        <input type="hidden" name="idempotency_key" value="ret-rel-{{ $return->id }}">
                        <select name="storage_compartment_id" class="w-full rounded-xl border border-emerald-300 px-3 py-2 text-xs bg-white">
                            <option value="">— Select Storage Compartment (if Accepted > 0) —</option>
                            @foreach($return->warehouse->compartments->where('is_quarantine_zone', false) as $scomp)
                                <option value="{{ $scomp->id }}">{{ $scomp->code }} — {{ $scomp->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold">Post Return Release to Inventory Ledger</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>
</div>
@endsection
