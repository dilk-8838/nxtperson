@extends('layouts.app')

@section('title', 'GRN #'.$grn->grn_number)

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-5xl mx-auto px-4 sm:px-6 space-y-6">
        <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black text-[#0c365b]">Goods Receipt Note #{{ $grn->grn_number }}</h1>
                    <p class="text-xs text-slate-600">PO #{{ $grn->purchaseOrder?->po_number }} &bull; Shipment #{{ $grn->shipment?->shipment_number }} &bull; Warehouse: {{ $grn->warehouse?->name }}</p>
                </div>
                <div class="flex gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 uppercase">Physical: {{ $grn->status }}</span>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 uppercase">Commercial: {{ $grn->commercial_status }}</span>
                </div>
            </div>

            @if($grn->grn_hash)
                <div class="p-3 rounded-xl bg-slate-100 text-[11px] font-mono text-slate-700 break-all">
                    Cryptographic Digest: {{ $grn->grn_hash }}
                </div>
            @endif

            <div class="space-y-2">
                <h2 class="text-sm font-bold text-[#0c365b]">Receipt Line Items</h2>
                @foreach($grn->lineItems as $item)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs flex flex-wrap justify-between gap-2">
                        <span class="font-bold">{{ $item->item_description }}</span>
                        <span class="font-mono">Rec: {{ $item->received_quantity }} | Acc: {{ $item->accepted_quantity }} | Qua: {{ $item->quarantined_quantity }} | Rej: {{ $item->rejected_quantity }} {{ $item->unit }}</span>
                    </div>
                @endforeach
            </div>

            @if(session('success'))
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">{{ $errors->first() }}</div>
            @endif

            @if($grn->status === 'draft')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-200">
                    @if($grn->shipment && $grn->shipment->items->isNotEmpty())
                        @can('recordReceiptEvent', $grn)
                            <form action="{{ route('grns.receipt-events.store', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                                @csrf
                                <h3 class="text-xs font-bold text-[#0c365b]">Record Incremental Physical Receipt</h3>
                                <input type="hidden" name="idempotency_key" value="grn-{{ $grn->id }}-{{ uniqid() }}">
                                <select name="shipment_item_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    @foreach($grn->shipment->items as $si)
                                        <option value="{{ $si->id }}">{{ $si->item_description }} (Dispatched: {{ $si->dispatched_quantity }} {{ $si->unit }})</option>
                                    @endforeach
                                </select>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="number" step="0.01" name="received_quantity" required placeholder="Received" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    <input type="number" step="0.01" name="accepted_quantity" required placeholder="Accepted" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    <input type="number" step="0.01" name="rejected_quantity" value="0" required placeholder="Rejected" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    <input type="number" step="0.01" name="quarantined_quantity" value="0" required placeholder="Quarantined" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                </div>
                                <button type="submit" class="px-3 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold">Record Unloading Event</button>
                            </form>
                        @endcan
                    @endif

                    @can('recordWeightment', $grn)
                        <form action="{{ route('grns.weightments.store', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            @csrf
                            <h3 class="text-xs font-bold text-[#0c365b]">Record Weighbridge Weightment</h3>
                            <input type="text" name="weighbridge_id" required placeholder="Weighbridge ID" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" step="0.01" name="gross_weight_kg" required placeholder="Gross (kg)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                <input type="number" step="0.01" name="tare_weight_kg" required placeholder="Tare (kg)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            </div>
                            <button type="submit" class="px-3 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold">Save Weighment</button>
                        </form>
                    @endcan

                    @can('recordQualityTest', $grn)
                        <form action="{{ route('grns.quality-tests.store', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            @csrf
                            <h3 class="text-xs font-bold text-[#0c365b]">Record QA Sample &amp; Lab Test</h3>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" step="0.01" name="moisture_percent" required placeholder="Moisture %" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                <input type="text" name="assigned_grade" required placeholder="Grade (e.g. A)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            </div>
                            <select name="outcome" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                <option value="passed">Passed</option>
                                <option value="conditional_deduction">Conditional Deduction</option>
                                <option value="quarantine">Quarantine</option>
                                <option value="rejected">Rejected</option>
                            </select>
                            <button type="submit" class="px-3 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold">Record QA Test</button>
                        </form>
                    @endcan

                    @can('finalizePhysical', $grn)
                        <form action="{{ route('grns.finalize', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-2 flex flex-col justify-between">
                            @csrf
                            <div>
                                <h3 class="text-xs font-bold text-emerald-900">Finalize Physical GRN</h3>
                                <p class="text-[11px] text-emerald-700">Locks quantities with SHA-256 digest after weighment &amp; QA.</p>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold">Finalize &amp; Lock GRN</button>
                        </form>
                    @endcan
                </div>
            @elseif($grn->status === 'finalized')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-200">
                    @if($grn->commercial_status === 'pending')
                        @can('commercialDecide', $grn)
                            <form action="{{ route('grns.commercial-decision', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                                @csrf
                                <h3 class="text-xs font-bold text-[#0c365b]">Buyer Commercial Decision</h3>
                                <select name="decision" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    <option value="accept">Accept GRN Commercially</option>
                                    <option value="dispute">Dispute GRN</option>
                                </select>
                                <input type="text" name="reason" placeholder="Reason (required if disputing)" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                <button type="submit" class="px-3 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold">Submit Commercial Decision</button>
                            </form>
                        @endcan
                    @elseif($grn->commercial_status === 'accepted')
                        @can('generateFromGrn', [\App\Models\InvoiceAdjustment::class, $grn])
                            <form action="{{ route('grns.invoice.store', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-2">
                                @csrf
                                <h3 class="text-xs font-bold text-emerald-900">Generate GRN Invoice</h3>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold">Generate Invoice from Accepted GRN</button>
                            </form>
                        @endcan
                    @endif

                    @if($grn->warehouse && $grn->warehouse->compartments->isNotEmpty())
                        @can('finalizePhysical', $grn)
                            <form action="{{ route('grns.post-ledger', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                                @csrf
                                <h3 class="text-xs font-bold text-[#0c365b]">Post Stock to Inventory Ledger</h3>
                                <input type="hidden" name="idempotency_key" value="post-grn-{{ $grn->id }}">
                                <select name="storage_compartment_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    @foreach($grn->warehouse->compartments->where('is_quarantine_zone', false) as $comp)
                                        <option value="{{ $comp->id }}">Storage: {{ $comp->code }} ({{ $comp->name }})</option>
                                    @endforeach
                                </select>
                                <select name="quarantine_compartment_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                    <option value="">No Quarantine Zone</option>
                                    @foreach($grn->warehouse->compartments->where('is_quarantine_zone', true) as $qcomp)
                                        <option value="{{ $qcomp->id }}">Quarantine: {{ $qcomp->code }} ({{ $qcomp->name }})</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold">Post GRN Stock to Ledger</button>
                            </form>
                        @endcan
                    @endif

                    @can('supersede', $grn)
                        <form action="{{ route('grns.supersede', $grn->id) }}" method="POST" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-2">
                            @csrf
                            <h3 class="text-xs font-bold text-amber-900">Authorized GRN Supersession</h3>
                            <input type="number" name="replacement_grn_id" required placeholder="Replacement Finalized GRN ID" class="w-full rounded-xl border border-amber-300 px-3 py-2 text-xs bg-white">
                            <input type="email" name="secondary_authorizer_email" required placeholder="Secondary Authorizer Email" class="w-full rounded-xl border border-amber-300 px-3 py-2 text-xs bg-white">
                            <input type="text" name="reason" required placeholder="Supersession audit reason" class="w-full rounded-xl border border-amber-300 px-3 py-2 text-xs bg-white">
                            <button type="submit" class="px-3 py-2 rounded-xl bg-amber-700 text-white text-xs font-bold">Execute Dual-Authorized Supersession</button>
                        </form>
                    @endcan
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
