@extends('layouts.dashboard')

@section('title', 'Return #' . $return->return_number)

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $return->return_number }}</p>
    <p class="text-[10.5px] text-slate-400 truncate">{{ str_replace('_', ' ', ucfirst($return->status)) }}</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="'Physical Return #' . $return->return_number"
        :status="str_replace('_', ' ', ucfirst($return->status))"
        :status-tone="$return->status"
        :context="'GRN #' . ($return->goodsReceiptNote?->grn_number ?? '—') . ' • Shipment #' . ($return->shipment?->shipment_number ?? '—') . ' • Warehouse: ' . ($return->warehouse?->name ?? '—')"
        :breadcrumbs="[
            ['label' => 'PO #' . ($return->purchaseOrder?->po_number ?? $return->purchase_order_id), 'url' => route('orders.show', $return->purchase_order_id)],
            ['label' => 'Return #' . $return->return_number],
        ]">
        <x-slot:actions>
            <a href="{{ route('orders.show', $return->purchase_order_id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9]">
                &larr; Back to PO #{{ $return->purchaseOrder?->po_number }}
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    {{-- 4-Step Lifecycle Indicator --}}
    @php
        $stepIdx = match (true) {
            (bool) $return->posted_to_ledger => 4,
            in_array($return->status, ['inspected', 'rejected'], true) => 3,
            $return->status === 'physically_received' => 2,
            default => 1,
        };
        $steps = ['Authorized', 'Physically Received', 'QA Inspected', 'Released / Posted'];
    @endphp
    <ol aria-label="Return lifecycle progress" class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11.5px]">
        @foreach($steps as $idx => $label)
            @php $num = $idx + 1; $done = $num <= $stepIdx; @endphp
            <li @class([
                'px-3 py-2 rounded-xl border font-semibold flex items-center gap-2',
                'bg-emerald-50 border-emerald-300 text-emerald-900' => $done,
                'bg-white border-[#e3e5e8] text-slate-400' => ! $done,
            ])>
                <span class="w-5 h-5 rounded-full text-[10px] font-bold flex items-center justify-center shrink-0 tabular-nums {{ $done ? 'bg-emerald-700 text-white' : 'bg-slate-200 text-slate-600' }}">{{ $num }}</span>
                <span class="truncate">{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 text-[12px]">
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <div class="text-[11px] font-medium text-slate-500">Item &amp; Lot</div>
            <div class="font-semibold text-[#0c365b] mt-0.5">{{ $return->item_description }} <span class="font-mono text-[11px] text-slate-500">(Lot #{{ $return->produce_lot_id ?? 'N/A' }})</span></div>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <div class="text-[11px] font-medium text-slate-500">Returned Quantity</div>
            <div class="font-bold font-mono tabular-nums text-[#0c365b] mt-0.5">{{ $return->returned_quantity }} {{ $return->unit }}</div>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <div class="text-[11px] font-medium text-slate-500">Inspected Split</div>
            <div class="font-semibold font-mono tabular-nums text-slate-800 mt-0.5">Acc: {{ $return->accepted_quantity }} | Rej: {{ $return->rejected_quantity }}</div>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <div class="text-[11px] font-medium text-slate-500">Ledger Posted</div>
            <div class="font-semibold mt-0.5 {{ $return->posted_to_ledger ? 'text-emerald-700' : 'text-amber-700' }}">{{ $return->posted_to_ledger ? 'Posted' : 'Pending Quarantine Release' }}</div>
        </div>
    </div>

    <section class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 text-[12px] text-slate-700 space-y-1.5">
        <p><strong class="text-slate-900">Return Reason:</strong> {{ $return->return_reason }}</p>
        @if($return->inspection_notes)
            <p><strong class="text-slate-900">QA Notes:</strong> {{ $return->inspection_notes }}</p>
        @endif
    </section>

    @if($return->status === 'authorized')
        @can('receivePhysical', $return)
            <form action="{{ route('returns.receive', $return->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 text-[12px]">
                @csrf
                <h2 class="text-[13px] font-semibold text-[#0c365b]">Step 2: Receive Return Physically into Quarantine</h2>
                <input type="hidden" name="idempotency_key" value="ret-rec-{{ $return->id }}">
                <div>
                    <label for="ret-quarantine-comp" class="block text-[11px] font-medium text-slate-700 mb-1">Quarantine Compartment</label>
                    <select id="ret-quarantine-comp" name="quarantine_compartment_id" required class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                        @foreach($return->warehouse->compartments->filter(fn ($c) => $c->is_quarantine_zone && ($c->status ?? 'active') === 'active') as $qcomp)
                            <option value="{{ $qcomp->id }}">{{ $qcomp->code }} — {{ $qcomp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ret-receipt-notes" class="block text-[11px] font-medium text-slate-700 mb-1">Receipt Condition Notes</label>
                    <input id="ret-receipt-notes" type="text" name="notes" placeholder="Receipt condition notes" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                </div>
                <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Receive Into Quarantine</button>
            </form>
        @endcan
    @elseif($return->status === 'physically_received')
        @can('inspect', $return)
            <form action="{{ route('returns.inspect', $return->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 text-[12px]">
                @csrf
                <h2 class="text-[13px] font-semibold text-[#0c365b]">Step 3: QA Inspection (Total Returned: <span class="tabular-nums">{{ $return->returned_quantity }}</span> {{ $return->unit }})</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="ret-accepted-qty" class="block text-[11px] font-medium text-slate-700 mb-1">Accepted Quantity</label>
                        <input id="ret-accepted-qty" type="number" step="0.01" min="0" name="accepted_quantity" required placeholder="Accepted Qty" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 tabular-nums">
                    </div>
                    <div>
                        <label for="ret-rejected-qty" class="block text-[11px] font-medium text-slate-700 mb-1">Rejected Quantity</label>
                        <input id="ret-rejected-qty" type="number" step="0.01" min="0" name="rejected_quantity" required placeholder="Rejected Qty" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 tabular-nums">
                    </div>
                </div>
                <div>
                    <label for="ret-qa-notes" class="block text-[11px] font-medium text-slate-700 mb-1">QA Findings &amp; Moisture / Damage Notes</label>
                    <input id="ret-qa-notes" type="text" name="inspection_notes" placeholder="QA findings & moisture/damage notes" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                </div>
                <button type="submit" class="h-9 px-4 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold cursor-pointer">Record QA Inspection</button>
            </form>
        @endcan
    @elseif(in_array($return->status, ['inspected', 'rejected'], true) && ! $return->posted_to_ledger)
        @can('release', $return)
            <form action="{{ route('returns.release', $return->id) }}" method="POST" class="bg-emerald-50/70 rounded-2xl border border-emerald-300 p-4 sm:p-5 space-y-3 text-[12px]">
                @csrf
                <h2 class="text-[13px] font-semibold text-emerald-950">Step 4: Authorize Final Ledger Release / Rejection Disposal</h2>
                <input type="hidden" name="idempotency_key" value="ret-rel-{{ $return->id }}">
                <div>
                    <label for="ret-storage-comp" class="block text-[11px] font-medium text-emerald-900 mb-1">Storage Compartment (if Accepted &gt; 0)</label>
                    <select id="ret-storage-comp" name="storage_compartment_id" class="w-full h-9 rounded-lg border border-emerald-300 bg-white px-2.5">
                        <option value="">— Select Storage Compartment (if Accepted &gt; 0) —</option>
                        @foreach($return->warehouse->compartments->filter(fn ($c) => !$c->is_quarantine_zone && ($c->status ?? 'active') === 'active') as $scomp)
                            <option value="{{ $scomp->id }}">{{ $scomp->code }} — {{ $scomp->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if((float) $return->rejected_quantity > 0)
                    <div>
                        <label for="ret-rejected-comp" class="block text-[11px] font-medium text-emerald-900 mb-1">Restricted Rejected / Quarantine Compartment</label>
                        <select id="ret-rejected-comp" name="rejected_compartment_id" class="w-full h-9 rounded-lg border border-emerald-300 bg-white px-2.5">
                            <option value="">— Select Restricted Compartment (for Rejected Qty) —</option>
                            @foreach($return->warehouse->compartments->filter(fn ($c) => $c->is_quarantine_zone && ($c->status ?? 'active') === 'active') as $rcomp)
                                <option value="{{ $rcomp->id }}">{{ $rcomp->code }} — {{ $rcomp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">Post Return Release to Inventory Ledger</button>
            </form>
        @endcan
    @endif
@endsection
