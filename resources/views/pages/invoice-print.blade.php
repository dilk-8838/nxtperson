@php
    // Each of these re-reads the ledger, so work them out once per page.
    $netAdjustmentsPaise = $invoice->netAdjustmentsPaise();
    $adjustedTotalPaise = max(0, $invoice->totalAmountPaise() + $netAdjustmentsPaise);
    $totalVerifiedPaidPaise = $invoice->totalVerifiedPaidPaise();
    $balanceDue = max(0, $adjustedTotalPaise - $totalVerifiedPaidPaise) / 100;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} — NxtPerson AgriTech</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; color: black !important; padding: 0 !important; }
            .print-shadow-none { box-shadow: none !important; border-color: #cbd5e1 !important; }
        }
    </style>
</head>
<body class="bg-stone-100 text-stone-900 font-sans p-4 sm:p-8 antialiased">

    {{-- Top Action Bar (hidden in print) --}}
    <div class="max-w-4xl mx-auto mb-6 flex items-center justify-between no-print">
        <a href="{{ route('invoices.show', $invoice->id) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-600 hover:text-stone-900 transition">
            &larr; Back to Invoice Details
        </a>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                Print Invoice (or Save as PDF)
            </button>
        </div>
    </div>

    {{-- Printable Invoice Document --}}
    <div class="max-w-4xl mx-auto bg-white border border-stone-200 p-8 sm:p-12 rounded-3xl shadow-sm print-shadow-none space-y-8">

        {{-- Invoice Header --}}
        <div class="flex items-start justify-between border-b border-stone-200 pb-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 block mb-1">{{ $invoice->isTaxInvoice() ? 'Tax Invoice' : 'Commercial Invoice' }}</span>
                <h1 class="text-3xl font-black text-stone-900 tracking-tight">NxtPerson AgriTech</h1>
                <p class="text-xs text-stone-500 mt-1 max-w-sm">
                    Verified B2B Agricultural Commercial Trading Exchange<br>
                    State of Gujarat, India
                </p>
            </div>
            <div class="text-right space-y-1">
                <div class="text-xl font-black text-stone-900">#{{ $invoice->invoice_number }}</div>
                <div class="text-xs text-stone-600"><strong>Date of Issue:</strong> {{ $invoice->issue_date?->format('d M Y') ?? date('d M Y') }}</div>
                <div class="text-xs text-stone-600"><strong>Payment Due:</strong> {{ $invoice->due_date?->format('d M Y') ?? 'Immediate' }}</div>
                <div class="text-xs text-stone-600"><strong>Order Ref:</strong> #{{ $invoice->purchaseOrder?->po_number }}</div>
                <div class="inline-block mt-2 px-3 py-0.5 rounded-full text-[11px] font-bold border {{ $invoice->getStatusBadgeClass() }}">
                    {{ $invoice->getStatusLabel() }}
                </div>
            </div>
        </div>

        {{-- Counterparty Grid --}}
        <div class="grid grid-cols-2 gap-8 text-xs border-b border-stone-200 pb-8">
            <div>
                <span class="font-bold uppercase tracking-wider text-stone-400 block mb-2">Seller / Vendor</span>
                <strong class="text-sm font-black text-stone-900 block">{{ $invoice->getSellerDisplayName() }}</strong>
                <div class="text-stone-600 mt-1">Category: {{ ucfirst($invoice->seller_type) }}</div>
                @if($invoice->supplierOrganization?->gst_number)
                    <div class="text-stone-600">GSTIN: {{ $invoice->supplierOrganization->gst_number }}</div>
                @endif
                @if($invoice->sellerUser)
                    <div class="text-stone-600">Representative: {{ $invoice->sellerUser->name }}</div>
                    <div class="text-stone-600">Contact: {{ $invoice->sellerUser->phone ?? '—' }} &bull; {{ $invoice->sellerUser->email ?? '' }}</div>
                    <div class="text-stone-600">District: {{ $invoice->sellerUser->district ?? 'Gujarat' }}</div>
                @endif
            </div>

            <div>
                <span class="font-bold uppercase tracking-wider text-stone-400 block mb-2">Billed To (Buyer)</span>
                <strong class="text-sm font-black text-stone-900 block">{{ $invoice->buyer?->name ?? 'Verified Buyer' }}</strong>
                @if($invoice->purchaseOrder?->buyerOrganization?->gst_number)
                    <div class="text-stone-600 mt-1">GSTIN: {{ $invoice->purchaseOrder->buyerOrganization->gst_number }}</div>
                @endif
                @if($invoice->buyer)
                    <div class="text-stone-600 mt-1">Contact: {{ $invoice->buyer->phone ?? '—' }} &bull; {{ $invoice->buyer->email ?? '' }}</div>
                    <div class="text-stone-600">Delivery Address: {{ $invoice->purchaseOrder?->delivery_address ?? '—' }}</div>
                    <div class="text-stone-600">Destination: {{ $invoice->purchaseOrder?->delivery_district ?? 'Gujarat' }}</div>
                @endif
            </div>
        </div>

        {{-- Itemized Table --}}
        <div>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b-2 border-stone-800 text-stone-800 font-black uppercase tracking-wider">
                        <th class="py-3 px-2">#</th>
                        <th class="py-3 px-4">Item &amp; Specifications</th>
                        <th class="py-3 px-4 text-center">HSN</th>
                        <th class="py-3 px-4 text-center">Billed Quantity</th>
                        <th class="py-3 px-4 text-right">Unit Rate (₹)</th>
                        <th class="py-3 px-4 text-right">Total Amount (₹)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    <tr>
                        <td class="py-4 px-2 font-bold text-stone-500">1</td>
                        <td class="py-4 px-4">
                            <strong class="text-stone-900 font-bold block">{{ $invoice->item_description }}</strong>
                            <span class="text-[11px] text-stone-500">Under Purchase Order #{{ $invoice->purchaseOrder?->po_number }}</span>
                        </td>
                        <td class="py-4 px-4 text-center text-stone-800">{{ $invoice->hsn_code ?? '—' }}</td>
                        <td class="py-4 px-4 text-center font-bold text-stone-800">
                            {{ number_format((float)$invoice->quantity, 2) }} {{ $invoice->unit }}
                        </td>
                        <td class="py-4 px-4 text-right font-bold text-stone-800">
                            ₹{{ number_format((float)$invoice->unit_price, 2) }}
                        </td>
                        <td class="py-4 px-4 text-right font-black text-stone-900">
                            ₹{{ number_format((float)$invoice->subtotal, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Financial Breakdown --}}
        <div class="flex justify-end pt-4 border-t border-stone-200">
            <div class="w-72 space-y-2 text-xs">
                <div class="flex justify-between text-stone-600">
                    <span>Taxable Subtotal:</span>
                    <span class="font-bold text-stone-900">₹{{ number_format((float)$invoice->subtotal, 2) }}</span>
                </div>
                @foreach($invoice->gstLines() as $label => $paise)
                    <div class="flex justify-between text-stone-600">
                        <span>{{ $label }}:</span>
                        <span class="font-bold text-stone-900">₹{{ number_format($paise / 100, 2) }}</span>
                    </div>
                @endforeach
                <div class="flex justify-between text-stone-600">
                    <span>Freight &amp; Handling:</span>
                    <span class="font-bold text-stone-900">₹{{ number_format((float)$invoice->additional_charges, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm font-black text-stone-900 pt-2 border-t-2 border-stone-900">
                    <span>Total Invoice Amount:</span>
                    <span class="text-base text-emerald-800">₹{{ number_format((float)$invoice->total_amount, 2) }}</span>
                </div>
                @if($netAdjustmentsPaise !== 0)
                    <div class="flex justify-between text-xs text-stone-700 font-bold pt-1">
                        <span>Applied {{ $netAdjustmentsPaise < 0 ? 'Credit' : 'Debit' }} Notes (net):</span>
                        <span>{{ $netAdjustmentsPaise < 0 ? '-' : '+' }}₹{{ number_format(abs($netAdjustmentsPaise) / 100, 2) }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-xs text-emerald-700 font-bold pt-1">
                    <span>Verified Settlements:</span>
                    <span>₹{{ number_format($totalVerifiedPaidPaise / 100, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm font-black text-stone-900 pt-1 border-t border-dashed border-stone-300">
                    <span>Net Balance Payable:</span>
                    <span class="{{ $balanceDue > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                        ₹{{ number_format($balanceDue, 2) }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Payment Settlement History --}}
        @if($invoice->payments->count() > 0)
            <div class="border-t border-stone-200 pt-6 space-y-3">
                <span class="font-bold uppercase tracking-wider text-xs text-stone-500 block">Verified Settlement Transactions</span>
                <table class="w-full text-left text-[11px] border border-stone-200 rounded-xl overflow-hidden">
                    <thead class="bg-stone-50 text-stone-600 font-bold">
                        <tr class="border-b border-stone-200">
                            <th class="p-2">Payment Ref</th>
                            <th class="p-2">Method</th>
                            <th class="p-2">Transaction Ref #</th>
                            <th class="p-2">Date</th>
                            <th class="p-2 text-right">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($invoice->payments as $p)
                            <tr>
                                <td class="p-2 font-bold">{{ $p->payment_number }}</td>
                                <td class="p-2">{{ $p->getMethodLabel() }}</td>
                                <td class="p-2 font-mono">{{ $p->transaction_reference }}</td>
                                <td class="p-2">{{ $p->payment_date?->format('d M Y') }}</td>
                                <td class="p-2 text-right font-bold">₹{{ number_format((float)$p->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Signatures & Legal Disclaimer --}}
        <div class="pt-12 border-t border-stone-200 grid grid-cols-2 gap-8 text-xs text-stone-500">
            <div class="space-y-1">
                <strong class="text-stone-800 block">Commercial Terms &amp; Declarations:</strong>
                <p>This is a computer-generated commercial transaction document issued under the NxtPerson Agricultural Trading Platform operating rules.</p>
            </div>
            <div class="text-right space-y-8">
                <div class="font-semibold text-stone-700">For {{ $invoice->getSellerDisplayName() }}</div>
                <div class="pt-10 border-t border-stone-400 inline-block w-48 text-center text-[11px] text-stone-400">
                    Authorised Signatory
                </div>
            </div>
        </div>

    </div>
</body>
</html>

