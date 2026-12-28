@extends('layouts.dashboard')

@section('title', 'GRN #' . $grn->grn_number)

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $grn->grn_number }}</p>
    <p class="text-[10.5px] text-slate-400 truncate">Physical: {{ ucfirst($grn->status) }}</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="'Goods Receipt Note #' . $grn->grn_number"
        :context="'PO #' . ($grn->purchaseOrder?->po_number ?? '—') . ' • Shipment #' . ($grn->shipment?->shipment_number ?? '—') . ' • Warehouse: ' . ($grn->warehouse?->name ?? '—')"
        :breadcrumbs="[
            ['label' => 'GRNs'],
            ['label' => '#' . $grn->grn_number],
        ]">
        <x-slot:actions>
            <x-dashboard.status-badge :label="'Physical: ' . ucfirst($grn->status)" :status="$grn->status" />
            <x-dashboard.status-badge :label="'Commercial: ' . ucfirst($grn->commercial_status)" :status="$grn->commercial_status" />
        </x-slot:actions>
    </x-dashboard.page-header>

    @if($grn->grn_hash)
        <div class="px-4 py-2.5 rounded-xl bg-white border border-[#e3e5e8] text-[11px] font-mono text-slate-600 break-all">
            <span class="font-semibold text-slate-800 font-sans mr-1.5">Cryptographic Digest (SHA-256):</span>{{ $grn->grn_hash }}
        </div>
    @endif

    <x-dashboard.data-table
        title="Receipt Line Items"
        subtitle="Accepted quantities are canonical for ordinary storage inventory; quarantined stock posts separately to the restricted quarantine account."
        :headers="['Item Description', 'Received', 'Accepted', 'Quarantined', 'Rejected', 'Unit']"
        empty-title="No receipt line items"
        empty-message="Record incremental physical receipt events below to populate line items.">
        @foreach($grn->lineItems as $item)
            <tr class="hover:bg-[#f6f7f9]">
                <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $item->item_description }}</td>
                <td class="px-4 py-2.5 font-mono tabular-nums text-slate-700">{{ $item->received_quantity }}</td>
                <td class="px-4 py-2.5 font-mono font-semibold tabular-nums text-emerald-700">{{ $item->accepted_quantity }}</td>
                <td class="px-4 py-2.5 font-mono tabular-nums text-amber-700">{{ $item->quarantined_quantity }}</td>
                <td class="px-4 py-2.5 font-mono tabular-nums text-rose-700">{{ $item->rejected_quantity }}</td>
                <td class="px-4 py-2.5 text-slate-600">{{ $item->unit }}</td>
            </tr>
        @endforeach
    </x-dashboard.data-table>

    @if($grn->status === 'draft')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @if($grn->shipment && $grn->shipment->items->isNotEmpty())
                @can('recordReceiptEvent', $grn)
                    <form action="{{ route('grns.receipt-events.store', $grn->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 text-[12px]">
                        @csrf
                        <h2 class="text-[13px] font-semibold text-[#0c365b]">Record Incremental Physical Receipt</h2>
                        <input type="hidden" name="idempotency_key" value="grn-{{ $grn->id }}-{{ uniqid() }}">
                        <div>
                            <label for="grn-si" class="block text-[11px] font-medium text-slate-700 mb-1">Shipment Item</label>
                            <select id="grn-si" name="shipment_item_id" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                                @foreach($grn->shipment->items as $si)
                                    <option value="{{ $si->id }}">{{ $si->item_description }} (Dispatched: {{ $si->dispatched_quantity }} {{ $si->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="grn-rec" class="block text-[11px] font-medium text-slate-700 mb-1">Received</label>
                                <input id="grn-rec" type="number" step="0.01" min="0.01" name="received_quantity" required placeholder="Received" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5 tabular-nums">
                            </div>
                            <div>
                                <label for="grn-acc" class="block text-[11px] font-medium text-slate-700 mb-1">Accepted</label>
                                <input id="grn-acc" type="number" step="0.01" min="0" name="accepted_quantity" required placeholder="Accepted" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5 tabular-nums">
                            </div>
                            <div>
                                <label for="grn-rej" class="block text-[11px] font-medium text-slate-700 mb-1">Rejected</label>
                                <input id="grn-rej" type="number" step="0.01" min="0" name="rejected_quantity" value="0" required placeholder="Rejected" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5 tabular-nums">
                            </div>
                            <div>
                                <label for="grn-qua" class="block text-[11px] font-medium text-slate-700 mb-1">Quarantined</label>
                                <input id="grn-qua" type="number" step="0.01" min="0" name="quarantined_quantity" value="0" required placeholder="Quarantined" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5 tabular-nums">
                            </div>
                        </div>
                        <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Record Unloading Event</button>
                    </form>
                @endcan
            @endif

            @can('recordWeightment', $grn)
                <form action="{{ route('grns.weightments.store', $grn->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 text-[12px]">
                    @csrf
                    <h2 class="text-[13px] font-semibold text-[#0c365b]">Record Weighbridge Weightment</h2>
                    <div>
                        <label for="grn-wb-id" class="block text-[11px] font-medium text-slate-700 mb-1">Weighbridge ID</label>
                        <input id="grn-wb-id" type="text" name="weighbridge_id" required placeholder="Weighbridge ID" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="grn-gross" class="block text-[11px] font-medium text-slate-700 mb-1">Gross (kg)</label>
                            <input id="grn-gross" type="number" step="0.01" min="0.1" name="gross_weight_kg" required placeholder="Gross (kg)" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5 tabular-nums">
                        </div>
                        <div>
                            <label for="grn-tare" class="block text-[11px] font-medium text-slate-700 mb-1">Tare (kg)</label>
                            <input id="grn-tare" type="number" step="0.01" min="0" name="tare_weight_kg" required placeholder="Tare (kg)" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5 tabular-nums">
                        </div>
                    </div>
                    <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Save Weighment</button>
                </form>
            @endcan

            @can('recordQualityTest', $grn)
                <form action="{{ route('grns.quality-tests.store', $grn->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 text-[12px]">
                    @csrf
                    <h2 class="text-[13px] font-semibold text-[#0c365b]">Record QA Sample &amp; Lab Test</h2>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="grn-moisture" class="block text-[11px] font-medium text-slate-700 mb-1">Moisture %</label>
                            <input id="grn-moisture" type="number" step="0.01" min="0" max="100" name="moisture_percent" required placeholder="Moisture %" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5 tabular-nums">
                        </div>
                        <div>
                            <label for="grn-grade" class="block text-[11px] font-medium text-slate-700 mb-1">Assigned Grade</label>
                            <input id="grn-grade" type="text" name="assigned_grade" required placeholder="e.g. A" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5">
                        </div>
                    </div>
                    <div>
                        <label for="grn-outcome" class="block text-[11px] font-medium text-slate-700 mb-1">QA Outcome</label>
                        <select id="grn-outcome" name="outcome" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                            <option value="passed">Passed</option>
                            <option value="conditional_deduction">Conditional Deduction</option>
                            <option value="quarantine">Quarantine</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Record QA Test</button>
                </form>
            @endcan

            @can('finalizePhysical', $grn)
                <form action="{{ route('grns.finalize', $grn->id) }}" method="POST" class="bg-emerald-50/70 rounded-2xl border border-emerald-300 p-4 sm:p-5 space-y-3 flex flex-col justify-between text-[12px]">
                    @csrf
                    <div>
                        <h2 class="text-[13px] font-semibold text-emerald-950">Finalize Physical GRN</h2>
                        <p class="text-[11.5px] text-emerald-800 mt-0.5">Locks quantities with a SHA-256 digest after weighment and QA testing.</p>
                    </div>
                    <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer self-start">Finalize &amp; Lock GRN</button>
                </form>
            @endcan
        </div>
    @elseif($grn->status === 'finalized')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @if($grn->commercial_status === 'pending')
                @can('commercialDecide', $grn)
                    <form action="{{ route('grns.commercial-decision', $grn->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 text-[12px]">
                        @csrf
                        <h2 class="text-[13px] font-semibold text-[#0c365b]">Buyer Commercial Decision</h2>
                        <div>
                            <label for="grn-decision" class="block text-[11px] font-medium text-slate-700 mb-1">Decision</label>
                            <select id="grn-decision" name="decision" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                                <option value="accept">Accept GRN Commercially</option>
                                <option value="dispute">Dispute GRN</option>
                            </select>
                        </div>
                        <div>
                            <label for="grn-decision-reason" class="block text-[11px] font-medium text-slate-700 mb-1">Reason (required if disputing)</label>
                            <input id="grn-decision-reason" type="text" name="reason" placeholder="Reason (required if disputing)" class="w-full h-9 rounded-lg border border-[#d6d9de] px-2.5">
                        </div>
                        <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Submit Commercial Decision</button>
                    </form>
                @endcan
            @elseif($grn->commercial_status === 'accepted')
                @can('generateFromGrn', [\App\Models\InvoiceAdjustment::class, $grn])
                    <form action="{{ route('grns.invoice.store', $grn->id) }}" method="POST" class="bg-emerald-50/70 rounded-2xl border border-emerald-300 p-4 sm:p-5 space-y-3 text-[12px]">
                        @csrf
                        <h2 class="text-[13px] font-semibold text-emerald-950">Generate GRN Invoice</h2>
                        <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold cursor-pointer">Generate Invoice from Accepted GRN</button>
                    </form>
                @endcan
            @endif

            @if($grn->warehouse && $grn->warehouse->compartments->isNotEmpty())
                @can('finalizePhysical', $grn)
                    <form action="{{ route('grns.post-ledger', $grn->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 text-[12px]">
                        @csrf
                        <h2 class="text-[13px] font-semibold text-[#0c365b]">Post Stock to Inventory Ledger</h2>
                        <input type="hidden" name="idempotency_key" value="post-grn-{{ $grn->id }}">
                        <div>
                            <label for="grn-storage-comp" class="block text-[11px] font-medium text-slate-700 mb-1">Storage Compartment</label>
                            <select id="grn-storage-comp" name="storage_compartment_id" required class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                                @foreach($grn->warehouse->compartments->filter(fn ($c) => !$c->is_quarantine_zone && ($c->status ?? 'active') === 'active') as $comp)
                                    <option value="{{ $comp->id }}">Storage: {{ $comp->code }} ({{ $comp->name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="grn-quarantine-comp" class="block text-[11px] font-medium text-slate-700 mb-1">Quarantine Zone (optional)</label>
                            <select id="grn-quarantine-comp" name="quarantine_compartment_id" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                                <option value="">No Quarantine Zone</option>
                                @foreach($grn->warehouse->compartments->filter(fn ($c) => $c->is_quarantine_zone && ($c->status ?? 'active') === 'active') as $qcomp)
                                    <option value="{{ $qcomp->id }}">Quarantine: {{ $qcomp->code }} ({{ $qcomp->name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold cursor-pointer">Post GRN Stock to Ledger</button>
                    </form>
                @endcan
            @endif

            @can('supersede', $grn)
                <form action="{{ route('grns.supersede', $grn->id) }}" method="POST" class="bg-amber-50/70 rounded-2xl border border-amber-300 p-4 sm:p-5 space-y-3 text-[12px]">
                    @csrf
                    <h2 class="text-[13px] font-semibold text-amber-950">Authorized GRN Supersession</h2>
                    <div>
                        <label for="grn-rep-id" class="block text-[11px] font-medium text-amber-900 mb-1">Replacement Finalized GRN ID</label>
                        <input id="grn-rep-id" type="number" name="replacement_grn_id" required placeholder="Replacement GRN ID" class="w-full h-9 rounded-lg border border-amber-300 bg-white px-2.5 tabular-nums">
                    </div>
                    <div>
                        <label for="grn-sec-email" class="block text-[11px] font-medium text-amber-900 mb-1">Secondary Authorizer Email</label>
                        <input id="grn-sec-email" type="email" name="secondary_authorizer_email" required placeholder="authorizer@company.com" class="w-full h-9 rounded-lg border border-amber-300 bg-white px-2.5">
                    </div>
                    <div>
                        <label for="grn-sup-reason" class="block text-[11px] font-medium text-amber-900 mb-1">Supersession Audit Reason</label>
                        <input id="grn-sup-reason" type="text" name="reason" required placeholder="Audit reason" class="w-full h-9 rounded-lg border border-amber-300 bg-white px-2.5">
                    </div>
                    <button type="submit" class="h-9 px-4 rounded-lg bg-amber-700 hover:bg-amber-800 text-white font-semibold cursor-pointer">Execute Dual-Authorized Supersession</button>
                </form>
            @endcan
        </div>
    @endif
@endsection
