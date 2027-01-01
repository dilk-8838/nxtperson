@extends('layouts.dashboard')

@section('title', 'Submit Quotation for RFQ #' . $rfq->rfq_number . ' — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">{{ $rfq->rfq_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Prepare Quotation</p>
@endsection

@section('dashboard-content')
<div class="max-w-4xl space-y-5">

    <x-dashboard.page-header
        title="Prepare Formal Quotation"
        :context="'Respond to buyer inquiry for ' . $rfq->title"
        :breadcrumbs="[
            ['label' => 'RFQ Inbox', 'url' => route('rfqs.seller')],
            ['label' => 'RFQ #' . $rfq->rfq_number, 'url' => route('rfqs.show', $rfq->id)],
            ['label' => 'Prepare Quotation'],
        ]">
        <x-slot:actions>
            <a href="{{ route('rfqs.show', $rfq->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Cancel
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    {{-- Buyer Request Summary Card --}}
    <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-5 space-y-3">
        <h2 class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Buyer's RFQ Target Specifications</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Requested Quantity</span>
                <span class="text-sm text-[#0c365b] font-bold tabular-nums">{{ number_format((float)$rfq->quantity, 1) }} {{ $rfq->unit }}</span>
            </div>
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Target Unit Price</span>
                <span class="text-sm text-[#0c365b] font-bold tabular-nums">
                    {{ $rfq->target_price_per_unit ? '₹'.number_format((float)$rfq->target_price_per_unit, 2).' / '.$rfq->unit : 'Open / Unspecified' }}
                </span>
            </div>
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Delivery Destination</span>
                <span class="text-sm text-slate-800 font-semibold">{{ $rfq->delivery_district }}</span>
            </div>
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Required By Date</span>
                <span class="text-sm text-slate-800 font-semibold tabular-nums">{{ $rfq->target_delivery_date?->format('d M Y') ?? 'Flexible' }}</span>
            </div>
        </div>

        @if($rfq->specifications)
            <div class="pt-3 border-t border-slate-100">
                <span class="text-[11px] font-medium text-slate-500 block">Buyer Quality &amp; Packaging Specifications:</span>
                <p class="text-xs text-slate-700 mt-1">{{ $rfq->specifications }}</p>
            </div>
        @endif
    </div>

    {{-- Quotation Submission Form --}}
    <form action="{{ route('quotations.store', $rfq->id) }}" method="POST" class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-5 sm:p-6 space-y-5" id="quotationForm">
        @csrf

        <h2 class="text-[14px] font-semibold text-[#0c365b] border-b border-slate-100 pb-3">Your Commercial Proposal</h2>

        @if(isset($eligibleOrganizations) && $eligibleOrganizations->count() > 1)
            <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-1.5">
                <label for="organization_id" class="block text-xs font-bold uppercase tracking-wider text-[#0c365b]">
                    Submitting Organization <span class="text-rose-700">*</span>
                </label>
                <select id="organization_id" name="organization_id" required class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2.5 text-sm text-[#0c365b]">
                    <option value="">Select eligible approved organization…</option>
                    @foreach($eligibleOrganizations as $org)
                        <option value="{{ $org->id }}" @selected((int) old('organization_id') === (int) $org->id)>{{ $org->name }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-600">Only active, approved organizations eligible for this RFQ are listed.</p>
            </div>
        @elseif(isset($eligibleOrganizations) && $eligibleOrganizations->count() === 1)
            <input type="hidden" name="organization_id" value="{{ $eligibleOrganizations->first()->id }}">
            <div class="px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                Submitting on behalf of: <strong class="text-[#0c365b]">{{ $eligibleOrganizations->first()->name }}</strong>
            </div>
        @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Quoted Quantity --}}
                <div>
                    <label for="quoted_quantity" class="block text-sm font-medium text-slate-700 mb-1">
                        Quoted Quantity <span class="text-rose-700">*</span>
                    </label>
                    <div class="flex gap-2">
                        <input type="number" step="0.01" name="quoted_quantity" id="quoted_quantity" value="{{ old('quoted_quantity', $rfq->quantity) }}" required min="0.1" max="10000000"
                            class="flex-1 rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm">
                        <input aria-label="Unit" type="text" name="unit" id="unit" value="{{ old('unit', $rfq->unit) }}" required
                            class="w-28 rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-3 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm text-center">
                    </div>
                    <span class="text-xs text-slate-500 mt-1 block">Specify how much volume you are committing to supply.</span>
                </div>

                {{-- Unit Price --}}
                <div>
                    <label for="unit_price" class="block text-sm font-medium text-slate-700 mb-1">
                        Offered Unit Price (₹) <span class="text-rose-700">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-sm">₹</span>
                        <input type="number" step="0.01" name="unit_price" id="unit_price" value="{{ old('unit_price', $rfq->target_price_per_unit) }}" required min="0.01" max="1000000"
                            class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] pl-8 pr-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm" placeholder="0.00">
                    </div>
                    <span class="text-xs text-slate-500 mt-1 block">Base price per unit excluding taxes & freight.</span>
                </div>

                {{-- Additional Charges --}}
                <div>
                    <label for="additional_charges" class="block text-sm font-medium text-slate-700 mb-1">
                        Freight, Handling & Packaging (₹)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-sm">₹</span>
                        <input type="number" step="0.01" name="additional_charges" id="additional_charges" value="{{ old('additional_charges', 0) }}" min="0" max="1000000"
                            class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] pl-8 pr-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm" placeholder="0.00">
                    </div>
                    <span class="text-xs text-slate-500 mt-1 block">Logistics, loading, or grading charges if applicable.</span>
                </div>

                {{-- Tax Amount --}}
                <div>
                    <label for="tax_amount" class="block text-sm font-medium text-slate-700 mb-1">
                        Applicable GST / Taxes (₹)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 text-sm">₹</span>
                        <input type="number" step="0.01" name="tax_amount" id="tax_amount" value="{{ old('tax_amount', 0) }}" min="0" max="1000000"
                            class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] pl-8 pr-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm" placeholder="0.00">
                    </div>
                    <span class="text-xs text-slate-500 mt-1 block">Applicable statutory taxes (if non-exempt produce).</span>
                </div>

                {{-- Estimated Delivery Date --}}
                <div>
                    <label for="estimated_delivery_date" class="block text-sm font-medium text-slate-700 mb-1">
                        Estimated Delivery Date <span class="text-rose-700">*</span>
                    </label>
                    <input type="date" name="estimated_delivery_date" id="estimated_delivery_date" value="{{ old('estimated_delivery_date', $rfq->target_delivery_date?->format('Y-m-d') ?? date('Y-m-d', strtotime('+7 days'))) }}" required min="{{ date('Y-m-d') }}"
                        class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm">
                    <span class="text-xs text-slate-500 mt-1 block">When can the goods reach buyer's destination?</span>
                </div>

                {{-- Valid Until Date --}}
                <div>
                    <label for="valid_until" class="block text-sm font-medium text-slate-700 mb-1">
                        Quotation Validity <span class="text-rose-700">*</span>
                    </label>
                    <input type="date" name="valid_until" id="valid_until" value="{{ old('valid_until', date('Y-m-d', strtotime('+14 days'))) }}" required min="{{ date('Y-m-d') }}"
                        class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm">
                    <span class="text-xs text-slate-500 mt-1 block">Date after which this pricing offer expires automatically.</span>
                </div>
            </div>

            {{-- Live Total Calculation Preview Box --}}
            <div class="p-5 rounded-xl bg-[#f8f9fb] border border-emerald-500/40 flex flex-col md:flex-row items-center justify-between gap-4">
                <div>
                    <span class="text-xs uppercase tracking-wider text-emerald-700 font-bold">Estimated Quotation Value</span>
                    <p class="text-xs text-slate-500 mt-0.5">Calculated as (Qty &times; Unit Price) + Freight + GST</p>
                </div>
                <div class="text-right">
                    <span class="text-2xl font-extrabold text-emerald-800" id="liveTotalDisplay">₹0.00</span>
                    <span class="text-xs text-slate-500 block" id="liveSubtotalBreakdown">0 &times; ₹0.00</span>
                </div>
            </div>

            {{-- Quality Notes --}}
            <div>
                <label for="quality_notes" class="block text-sm font-medium text-slate-700 mb-1">
                    Quality, Moisture, Variety & Packaging Notes
                </label>
                <textarea name="quality_notes" id="quality_notes" rows="3"
                    class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm"
                    placeholder="e.g. Moisture below 10%, graded uniform size, packed in 50kg new HDPE gunny bags...">{{ old('quality_notes') }}</textarea>
            </div>

            {{-- Terms & Conditions --}}
            <div>
                <label for="terms_and_conditions" class="block text-sm font-medium text-slate-700 mb-1">
                    Payment & Fulfilment Terms
                </label>
                <textarea name="terms_and_conditions" id="terms_and_conditions" rows="3"
                    class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-4 py-2.5 text-[#0c365b] focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm"
                    placeholder="e.g. 50% advance on PO confirmation, balance upon APMC weighment inspection...">{{ old('terms_and_conditions') }}</textarea>
            </div>

            <div class="pt-4 border-t border-[#e3e5e8] flex items-center justify-end gap-3">
                <a href="{{ route('rfqs.show', $rfq->id) }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-white text-slate-700 hover:bg-slate-100 border border-[#d6d9de] transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-bold bg-emerald-700 text-white hover:bg-emerald-800 shadow-lg shadow-emerald-900/30 transition">
                    Submit Quotation &rarr;
                </button>
            </div>
        </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const qtyInput = document.getElementById('quoted_quantity');
    const priceInput = document.getElementById('unit_price');
    const chargesInput = document.getElementById('additional_charges');
    const taxInput = document.getElementById('tax_amount');
    const totalDisplay = document.getElementById('liveTotalDisplay');
    const breakdownDisplay = document.getElementById('liveSubtotalBreakdown');

    function updateLiveTotal() {
        const qty = parseFloat(qtyInput?.value) || 0;
        const price = parseFloat(priceInput?.value) || 0;
        const charges = parseFloat(chargesInput?.value) || 0;
        const tax = parseFloat(taxInput?.value) || 0;

        const subtotal = qty * price;
        const total = subtotal + charges + tax;

        if (totalDisplay) {
            totalDisplay.textContent = '₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        if (breakdownDisplay) {
            breakdownDisplay.textContent = `${qty} units @ ₹${price.toFixed(2)} + ₹${charges.toFixed(2)} extra + ₹${tax.toFixed(2)} tax`;
        }
    }

    [qtyInput, priceInput, chargesInput, taxInput].forEach(el => {
        el?.addEventListener('input', updateLiveTotal);
    });

    updateLiveTotal();
});
</script>
@endsection
