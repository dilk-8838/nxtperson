@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_number . ' — NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-12 bg-stone-50 min-h-screen">
    <div class="agri-container space-y-8">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-stone-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
            <span>/</span>
            <a href="{{ route('orders.index') }}" class="hover:text-emerald-700 transition-colors">Orders</a>
            <span>/</span>
            <a href="{{ route('invoices.index') }}" class="hover:text-emerald-700 transition-colors">Invoices</a>
            <span>/</span>
            <span class="text-emerald-800 font-semibold">{{ $invoice->invoice_number }}</span>
        </nav>

        {{-- Flash Alerts --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm font-semibold flex items-center gap-2">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-600 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('info'))
            <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-900 text-xs sm:text-sm font-semibold flex items-center gap-2">
                <x-icon name="info" class="w-5 h-5 text-blue-600 shrink-0" />
                <span>{{ session('info') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs sm:text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Invoice Header Card --}}
        <div class="bg-white rounded-3xl border border-stone-200/80 p-6 sm:p-8 shadow-xs">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-stone-100">
                <div class="space-y-1">
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl sm:text-3xl font-black text-stone-900">
                            Invoice #{{ $invoice->invoice_number }}
                        </h1>
                        <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $invoice->getStatusBadgeClass() }}">
                            {{ $invoice->getStatusLabel() }}
                        </span>
                    </div>
                    <p class="text-xs text-stone-500">
                        Purchase Order Ref: 
                        <a href="{{ route('orders.show', $invoice->purchase_order_id) }}" class="text-emerald-700 font-bold hover:underline">
                            #{{ $invoice->purchaseOrder->po_number }}
                        </a>
                        &bull; Generated on {{ $invoice->created_at->format('d M Y, h:i A') }}
                    </p>
                </div>

                <div class="flex items-center gap-3 flex-wrap">
                    <a href="{{ route('invoices.print', $invoice->id) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-stone-900 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition shadow-xs">
                        <x-icon name="printer" class="w-4 h-4" />
                        <span>Print Invoice</span>
                    </a>
                    <a href="{{ route('orders.show', $invoice->purchase_order_id) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 font-bold rounded-xl text-xs transition">
                        <span>View Purchase Order</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
            </div>

            {{-- Trading Counterparty Information --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-6 text-xs text-stone-700">
                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/70 space-y-2">
                    <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Seller / Vendor Details</span>
                    <strong class="text-sm font-black text-stone-900 block">{{ $invoice->getSellerDisplayName() }}</strong>
                    <div class="text-stone-600">Channel Role: <span class="capitalize font-semibold">{{ $invoice->seller_type }}</span></div>
                    @if($invoice->sellerUser)
                        <div class="text-stone-600">Contact: {{ $invoice->sellerUser->phone ?? '—' }} &bull; {{ $invoice->sellerUser->email ?? '' }}</div>
                        <div class="text-stone-600">Location: {{ $invoice->sellerUser->district ?? 'Gujarat' }}</div>
                    @endif
                </div>

                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/70 space-y-2">
                    <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Billed To (Buyer)</span>
                    <strong class="text-sm font-black text-stone-900 block">{{ $invoice->buyer?->name ?? 'Verified Buyer' }}</strong>
                    <div class="text-stone-600">Contact: {{ $invoice->buyer?->phone ?? '—' }} &bull; {{ $invoice->buyer?->email ?? '' }}</div>
                    <div class="text-stone-600">Delivery District: {{ $invoice->purchaseOrder?->delivery_district ?? 'Gujarat' }}</div>
                    <div class="text-stone-600">Delivery Address: {{ $invoice->purchaseOrder?->delivery_address ?? '—' }}</div>
                </div>
            </div>

            {{-- Itemized Table --}}
            <div class="mt-8 border border-stone-200/80 rounded-2xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-stone-100/70 border-b border-stone-200 text-stone-600 font-bold uppercase tracking-wider">
                            <th class="py-3 px-4">Item Description</th>
                            <th class="py-3 px-4 text-center">Billed Quantity</th>
                            <th class="py-3 px-4 text-right">Unit Rate</th>
                            <th class="py-3 px-4 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-stone-100">
                            <td class="py-4 px-4">
                                <strong class="text-stone-900 font-bold block">{{ $invoice->item_description }}</strong>
                                <span class="text-[11px] text-stone-500">Order Ref #{{ $invoice->purchaseOrder?->po_number }}</span>
                            </td>
                            <td class="py-4 px-4 text-center font-semibold text-stone-800">
                                {{ number_format((float)$invoice->quantity, 2) }} {{ $invoice->unit }}
                            </td>
                            <td class="py-4 px-4 text-right font-semibold text-stone-800">
                                ₹{{ number_format((float)$invoice->unit_price, 2) }} / {{ $invoice->unit }}
                            </td>
                            <td class="py-4 px-4 text-right font-black text-stone-900">
                                ₹{{ number_format((float)$invoice->subtotal, 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="p-4 sm:p-6 bg-stone-50/60 border-t border-stone-100 flex flex-col sm:flex-row justify-between gap-6">
                    <div class="space-y-1 text-xs text-stone-500 max-w-sm">
                        <strong class="text-stone-800 font-bold block">Commercial Settlement Terms:</strong>
                        <p>Accepted settlement channels: Bank NEFT/RTGS, APMC mandi challan, escrow deposit, or verified commercial cheque.</p>
                        <p>Payment Due Date: <strong class="text-stone-800">{{ $invoice->due_date?->format('d M Y') ?? 'Immediate' }}</strong></p>
                    </div>

                    <div class="w-full sm:w-72 space-y-2 text-xs">
                        <div class="flex justify-between text-stone-600">
                            <span>Subtotal:</span>
                            <span class="font-bold text-stone-900">₹{{ number_format((float)$invoice->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <span>Taxes &amp; Statutory Levies:</span>
                            <span class="font-bold text-stone-900">₹{{ number_format((float)$invoice->tax_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <span>Freight &amp; Handling Charges:</span>
                            <span class="font-bold text-stone-900">₹{{ number_format((float)$invoice->additional_charges, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm font-black text-stone-900 pt-2 border-t border-stone-200">
                            <span>Total Invoice Value:</span>
                            <span class="text-base text-emerald-800">₹{{ number_format((float)$invoice->total_amount, 2) }}</span>
                        </div>
                        @if($invoice->netAdjustmentsPaise() !== 0)
                            <div class="flex justify-between text-xs font-bold {{ $invoice->netAdjustmentsPaise() < 0 ? 'text-amber-700' : 'text-blue-700' }}">
                                <span>Net Adjustments:</span>
                                <span>{{ $invoice->netAdjustmentsPaise() < 0 ? '-' : '+' }}₹{{ number_format(abs($invoice->netAdjustmentsPaise()) / 100, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-sm font-black text-stone-900">
                                <span>Adjusted Invoice Total:</span>
                                <span class="text-emerald-900">₹{{ number_format($invoice->adjustedTotalPaise() / 100, 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-xs text-emerald-700 font-bold">
                            <span>Total Verified Paid:</span>
                            <span>₹{{ number_format((float)$invoice->totalVerifiedPaid(), 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm font-black text-stone-900 pt-1 border-t border-dashed border-stone-200">
                            <span>Outstanding Balance:</span>
                            <span class="{{ $invoice->balanceDue() > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                ₹{{ number_format((float)$invoice->balanceDue(), 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Offline Payment Settlement Section --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Recorded Payments History (2 cols) --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-black text-stone-900">Offline Payment References</h2>
                        <p class="text-xs text-stone-500">Commercial payment entries recorded against this invoice</p>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full bg-stone-100 text-stone-700">
                        {{ $invoice->payments->count() }} Recorded
                    </span>
                </div>

                <div class="bg-white rounded-3xl border border-stone-200/80 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="bg-stone-100/70 border-b border-stone-200 text-stone-600 font-bold uppercase tracking-wider">
                                    <th class="py-3 px-4">Payment #</th>
                                    <th class="py-3 px-4">Method &amp; Ref</th>
                                    <th class="py-3 px-4 text-right">Amount</th>
                                    <th class="py-3 px-4">Payment Date</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @forelse($invoice->payments as $payment)
                                    <tr class="hover:bg-stone-50 transition">
                                        <td class="py-4 px-4 font-bold text-stone-900">
                                            {{ $payment->payment_number }}
                                        </td>
                                        <td class="py-4 px-4 text-stone-700">
                                            <strong class="block">{{ $payment->getMethodLabel() }}</strong>
                                            <span class="text-[10px] text-stone-500 font-mono">Ref: {{ $payment->transaction_reference }}</span>
                                        </td>
                                        <td class="py-4 px-4 text-right font-black text-stone-900">
                                            ₹{{ number_format((float)$payment->amount, 2) }}
                                        </td>
                                        <td class="py-4 px-4 text-stone-600">
                                            {{ $payment->payment_date?->format('d M Y') ?? '—' }}
                                        </td>
                                        <td class="py-4 px-4 text-center">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $payment->getStatusBadgeClass() }}">
                                                {{ $payment->getStatusLabel() }}
                                            </span>
                                            @if($payment->rejection_reason)
                                                <span class="text-[10px] text-rose-600 block mt-1" title="{{ $payment->rejection_reason }}">
                                                    Reason: {{ Str::limit($payment->rejection_reason, 20) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-4 text-right space-y-1">
                                            @if($payment->proof_document_path)
                                                <a href="{{ route('payments.proof', $payment->id) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:underline">
                                                    <x-icon name="file" class="w-3 h-3" />
                                                    <span>View Proof</span>
                                                </a>
                                            @endif

                                            {{-- Verification Actions for Seller / Admin --}}
                                            @if($payment->status === 'pending_verification' && ($user->isAdmin() || $invoice->seller_user_id === $user->id || ($invoice->supplier_organization_id && $user->supplierOrganizations()->where('supplier_organizations.id', $invoice->supplier_organization_id)->exists()) || ($invoice->fpo_organization_id && $user->fpoOrganizations()->where('fpo_organizations.id', $invoice->fpo_organization_id)->exists())))
                                                <div class="flex items-center justify-end gap-1.5 pt-1">
                                                    <form action="{{ route('payments.verify', $payment->id) }}" method="POST" onsubmit="return confirm('Verify and settle payment #{{ $payment->payment_number }} of ₹{{ number_format((float)$payment->amount, 2) }}?')">
                                                        @csrf
                                                        <input type="hidden" name="decision" value="verify">
                                                        <button type="submit" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-lg text-[10px] transition">
                                                            Verify
                                                        </button>
                                                    </form>

                                                    <form action="{{ route('payments.verify', $payment->id) }}" method="POST" onsubmit="return confirm('Reject payment #{{ $payment->payment_number }}?')">
                                                        @csrf
                                                        <input type="hidden" name="decision" value="reject">
                                                        <input type="hidden" name="rejection_reason" value="Payment reference could not be verified in bank records.">
                                                        <button type="submit" class="px-2.5 py-1 bg-rose-100 hover:bg-rose-200 text-rose-800 font-bold rounded-lg text-[10px] transition">
                                                            Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                            {{-- 3-Stage Refund Request Workflow for Verified Positive Payments --}}
                                            @if($payment->status === 'verified' && (float) $payment->amount > 0)
                                                @can('initiateRefundRequest', [\App\Models\InvoiceAdjustment::class, $payment])
                                                    <details class="mt-2 text-left">
                                                        <summary class="cursor-pointer text-[10px] font-bold text-amber-700 hover:underline">Request Refund / Reversal</summary>
                                                        <form action="{{ route('payments.refund-requests.store', $payment->id) }}" method="POST" enctype="multipart/form-data" class="mt-1.5 p-2.5 rounded-xl bg-amber-50 border border-amber-200 space-y-1.5">
                                                            @csrf
                                                            <select name="transaction_type" class="w-full rounded-lg border border-amber-300 px-2 py-1 text-[10px] bg-white">
                                                                <option value="refund">Refund Request</option>
                                                                <option value="reversal">Reversal Request</option>
                                                            </select>
                                                            <input type="number" step="0.01" min="0.01" max="{{ (float) $payment->amount }}" name="amount" required placeholder="Amount (₹)" class="w-full rounded-lg border border-amber-300 px-2 py-1 text-[10px] bg-white">
                                                            <input type="text" name="reason" required placeholder="Audit reason" class="w-full rounded-lg border border-amber-300 px-2 py-1 text-[10px] bg-white">
                                                            <input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[10px]">
                                                            <button type="submit" class="w-full py-1 rounded-lg bg-amber-700 text-white text-[10px] font-bold">Submit Refund Request</button>
                                                        </form>
                                                    </details>
                                                @endcan
                                                @php $refundRequests = \App\Models\RefundRequest::where('commercial_payment_id', $payment->id)->latest('id')->get(); @endphp
                                                @foreach($refundRequests as $rfr)
                                                    <div class="mt-1.5 p-2 rounded-lg bg-stone-50 border border-stone-200 text-[10px] text-left space-y-1">
                                                        <div class="font-bold">#{{ $rfr->request_number }} ({{ strtoupper($rfr->status) }} &bull; {{ $rfr->approval_tier }}) &mdash; ₹{{ number_format($rfr->amount_paise / 100, 2) }}</div>
                                                        @can('approveRefundRequest', $rfr)
                                                            <div class="flex gap-1">
                                                                <form action="{{ route('refund-requests.approve', $rfr->id) }}" method="POST">@csrf <button type="submit" class="px-2 py-0.5 rounded bg-emerald-600 text-white font-bold">Approve</button></form>
                                                                <form action="{{ route('refund-requests.reject', $rfr->id) }}" method="POST" class="flex gap-1">@csrf <input type="text" name="rejection_reason" required placeholder="Reason" class="w-20 border rounded px-1"> <button type="submit" class="px-2 py-0.5 rounded bg-rose-600 text-white font-bold">Reject</button></form>
                                                            </div>
                                                        @endcan
                                                        @can('executeRefundRequest', $rfr)
                                                            <form action="{{ route('refund-requests.execute', $rfr->id) }}" method="POST">@csrf <button type="submit" class="px-2 py-0.5 rounded bg-[#0c365b] text-white font-bold">Execute Refund</button></form>
                                                        @endcan
                                                    </div>
                                                @endforeach
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 px-4 text-center text-stone-400">
                                            No payment references recorded yet for this invoice.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Order-Level Financial Reconciliation & Applied Adjustments --}}
                <div class="bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs space-y-4">
                    @if(isset($reconciliationSummary))
                        <div>
                            <h3 class="text-sm font-black text-stone-900 mb-2">Order Financial Reconciliation Summary</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-500">Net Due</div>
                                    <div class="font-bold text-stone-900">₹{{ number_format($reconciliationSummary['net_due_paise'] / 100, 2) }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-500">Credit Notes / Deductions</div>
                                    <div class="font-bold text-amber-700">₹{{ number_format($reconciliationSummary['credit_notes_paise'] / 100, 2) }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-500">Net Verified Paid</div>
                                    <div class="font-bold text-emerald-700">₹{{ number_format($reconciliationSummary['net_paid_paise'] / 100, 2) }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                                    <div class="text-stone-500">Order Remaining Balance</div>
                                    <div class="font-bold text-rose-700">₹{{ number_format($reconciliationSummary['remaining_balance_paise'] / 100, 2) }}</div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div>
                        <h3 class="text-sm font-black text-stone-900 mb-2">Invoice Adjustments ({{ $invoice->adjustments->count() }})</h3>
                        <div class="space-y-2 text-xs">
                            @forelse($invoice->adjustments as $adj)
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold text-stone-900">#{{ $adj->adjustment_number }} ({{ ucfirst(str_replace('_', ' ', $adj->adjustment_type)) }})</span>
                                        <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $adj->status === 'applied' ? 'bg-emerald-100 text-emerald-800' : ($adj->status === 'voided' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ strtoupper($adj->status) }}
                                        </span>
                                        <span class="text-stone-600 ml-2">{{ $adj->reason }}</span>
                                        @if($adj->ca_sop_approved)
                                            <span class="ml-2 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">CA-SOP Approved</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold {{ in_array($adj->adjustment_type, \App\Models\InvoiceAdjustment::REDUCING_TYPES, true) ? 'text-amber-700' : 'text-blue-700' }}">
                                            ₹{{ number_format($adj->amount_paise / 100, 2) }}
                                        </span>
                                        @if($adj->status === 'issued')
                                            @can('approveAdjustment', $adj)
                                                <form action="{{ route('invoices.adjustments.approve', $adj->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#00875a] text-white text-[10px] font-bold">Approve</button>
                                                </form>
                                                <form action="{{ route('invoices.adjustments.reject', $adj->id) }}" method="POST" class="flex items-center gap-1">
                                                    @csrf
                                                    <input type="text" name="rejection_reason" required placeholder="Reject reason" class="w-28 rounded-lg border border-rose-300 px-2 py-1 text-[10px] bg-white">
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[10px] font-bold">Reject</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-stone-400 italic">No credit notes, debit notes, or deductions recorded.</p>
                            @endforelse
                        </div>
                    </div>

                    @can('createAdjustment', [\App\Models\InvoiceAdjustment::class, $invoice])
                        <form action="{{ route('invoices.adjustments.store', $invoice->id) }}" method="POST" enctype="multipart/form-data" class="pt-3 border-t border-stone-200 space-y-3 text-xs">
                            @csrf
                            <h4 class="font-bold text-stone-800 uppercase tracking-wider">Issue Credit / Debit / Quality Adjustment</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                                <select name="adjustment_type" required class="rounded-xl border border-stone-300 px-3 py-2 bg-stone-50">
                                    <option value="typographical_correction">Typographical Correction (₹0)</option>
                                    <option value="calculation_correction">Calculation Correction</option>
                                    <option value="credit_note">Credit Note</option>
                                    <option value="debit_note">Debit Note</option>
                                    <option value="quality_deduction">Quality Deduction</option>
                                    <option value="shortage_deduction">Shortage Deduction</option>
                                    <option value="pricing_correction">Pricing Correction</option>
                                    <option value="write_off">Write-Off (Senior Approver)</option>
                                    @if($user->isAdmin())
                                        <option value="tax_adjustment">Tax Adjustment (CA SOP)</option>
                                    @endif
                                </select>
                                <input type="number" step="0.01" min="0" name="amount" required placeholder="Amount (₹)" class="rounded-xl border border-stone-300 px-3 py-2 bg-stone-50">
                                <input type="text" name="reason" required placeholder="Adjustment Reason" class="rounded-xl border border-stone-300 px-3 py-2 bg-stone-50">
                                <input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png" class="rounded-xl border border-stone-300 px-2 py-1.5 bg-stone-50">
                            </div>
                            @if($user->isAdmin())
                                <label class="inline-flex items-center gap-2 text-stone-700">
                                    <input type="checkbox" name="ca_sop_approved" value="1"> Explicit CA SOP Approval Verified
                                </label>
                            @endif
                            <div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0c365b] text-white font-bold">Submit Adjustment Request</button>
                            </div>
                        </form>
                    @endcan

                    @if(isset($allocatablePayments) && $allocatablePayments->isNotEmpty() && $invoice->balanceDue() > 0)
                        @can('allocatePayment', [\App\Models\InvoiceAdjustment::class, $invoice])
                            <div class="pt-3 border-t border-stone-200 space-y-3 text-xs">
                                <h4 class="font-bold text-stone-800 uppercase tracking-wider">Allocate Verified Advance / Cross-Invoice Payment</h4>
                                @foreach($allocatablePayments as $allocPay)
                                    <form action="{{ route('payments.allocate', $allocPay->id) }}" method="POST" class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                                        <span class="font-bold text-emerald-900">#{{ $allocPay->payment_number }} (Available: ₹{{ number_format($allocPay->remaining_unallocated_paise / 100, 2) }})</span>
                                        <input type="number" step="0.01" min="0.01" max="{{ min($allocPay->remaining_unallocated_paise / 100, $invoice->balanceDue()) }}" name="amount" required placeholder="Allocate (₹)" class="w-32 rounded-lg border border-emerald-300 px-2 py-1 bg-white">
                                        <input type="text" name="notes" placeholder="Allocation note" class="rounded-lg border border-emerald-300 px-2 py-1 bg-white">
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-[#00875a] text-white font-bold">Allocate</button>
                                    </form>
                                @endforeach
                            </div>
                        @endcan
                    @endif
                </div>
            </div>

            {{-- Record New Offline Payment (Buyer Column) --}}
            <div class="lg:col-span-1">
                @if($invoice->balanceDue() > 0 && ($user->isBuyer() && $invoice->buyer_id === $user->id || $user->isAdmin()))
                    <div class="bg-white rounded-3xl border border-stone-200/80 p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-2 pb-3 border-b border-stone-100">
                            <x-icon name="credit-card" class="w-5 h-5 text-emerald-700" />
                            <div>
                                <h3 class="text-sm font-bold text-stone-900">Record Offline Payment</h3>
                                <p class="text-[11px] text-stone-500">Submit transaction reference &amp; proof</p>
                            </div>
                        </div>

                        <form action="{{ route('invoices.payments.store', $invoice->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                            @csrf

                            <div>
                                <label for="amount" class="block font-bold text-stone-700 mb-1">Payment Amount (₹)</label>
                                <input type="number" step="0.01" min="0.01" max="{{ $invoice->balanceDue() }}" name="amount" id="amount" value="{{ old('amount', $invoice->balanceDue()) }}" required class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                                <span class="text-[10px] text-stone-400">Outstanding: ₹{{ number_format($invoice->balanceDue(), 2) }}</span>
                            </div>

                            <div>
                                <label for="payment_method" class="block font-bold text-stone-700 mb-1">Settlement Channel</label>
                                <select name="payment_method" id="payment_method" required class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white cursor-pointer">
                                    <option value="bank_transfer_neft" {{ old('payment_method') === 'bank_transfer_neft' ? 'selected' : '' }}>Bank Transfer (NEFT)</option>
                                    <option value="rtgs" {{ old('payment_method') === 'rtgs' ? 'selected' : '' }}>RTGS Real-Time Gross Settlement</option>
                                    <option value="escrow_deposit" {{ old('payment_method') === 'escrow_deposit' ? 'selected' : '' }}>Commercial Escrow Deposit</option>
                                    <option value="apmc_challan" {{ old('payment_method') === 'apmc_challan' ? 'selected' : '' }}>APMC Mandi Challan / Receipt</option>
                                    <option value="cheque" {{ old('payment_method') === 'cheque' ? 'selected' : '' }}>Commercial Cheque</option>
                                    <option value="offline_cash" {{ old('payment_method') === 'offline_cash' ? 'selected' : '' }}>Cash on Verified Delivery</option>
                                </select>
                            </div>

                            <div>
                                <label for="transaction_reference" class="block font-bold text-stone-700 mb-1">UTR / Cheque / Challan Ref #</label>
                                <input type="text" name="transaction_reference" id="transaction_reference" value="{{ old('transaction_reference') }}" required placeholder="e.g. UTR1234567890 / CHQ-44912" class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white font-mono">
                            </div>

                            <div>
                                <label for="payment_date" class="block font-bold text-stone-700 mb-1">Payment Date</label>
                                <input type="date" name="payment_date" id="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                            </div>

                            <div>
                                <label for="proof_document" class="block font-bold text-stone-700 mb-1">Proof Document (PDF, JPG, PNG &le; 5MB)</label>
                                <input type="file" name="proof_document" id="proof_document" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-stone-100 file:text-stone-700 hover:file:bg-stone-200">
                            </div>

                            <div>
                                <label for="notes" class="block font-bold text-stone-700 mb-1">Notes (Optional)</label>
                                <textarea name="notes" id="notes" rows="2" placeholder="Bank branch name, cheque deposit date..." class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">{{ old('notes') }}</textarea>
                            </div>

                            <button type="submit" class="w-full py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition shadow-xs">
                                Submit Payment Reference &rarr;
                            </button>
                        </form>
                    </div>
                @elseif($invoice->balanceDue() <= 0)
                    <div class="bg-white rounded-3xl border border-stone-200/80 p-6 shadow-xs text-center space-y-2">
                        <x-icon name="check-circle" class="w-8 h-8 text-emerald-600 mx-auto" />
                        <h3 class="text-sm font-bold text-stone-900">Invoice Fully Settled</h3>
                        <p class="text-xs text-stone-500">
                            No outstanding balance remains on this commercial invoice.
                        </p>
                    </div>
                @else
                    <div class="bg-white rounded-3xl border border-amber-200/80 p-6 shadow-xs text-center space-y-2">
                        <x-icon name="clock" class="w-8 h-8 text-amber-600 mx-auto" />
                        <h3 class="text-sm font-bold text-stone-900">Awaiting Buyer Payment</h3>
                        <p class="text-xs text-stone-500">
                            Outstanding balance due: ₹{{ number_format($invoice->balanceDue(), 2) }}.
                        </p>
                    </div>
                @endif
            </div>

        </div>

    </div>
</div>
@endsection

