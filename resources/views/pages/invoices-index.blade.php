@extends('layouts.dashboard')

@section('title', 'Commercial Invoices — NxtPerson AgriTech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Commercial Billing</p>
    <p class="text-[10.5px] text-slate-400 truncate">Invoices &amp; Settlements</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Commercial Invoices"
        context="Track formal tax invoices, offline bank settlements, APMC mandi challans, and payment receipts"
        :breadcrumbs="[
            ['label' => 'Orders', 'url' => route('orders.index')],
            ['label' => 'Commercial Invoices'],
        ]">
        <x-slot:actions>
            <a href="{{ route('orders.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                Purchase Orders
            </a>
            <a href="{{ route('disputes.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                Disputes
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <x-dashboard.alert-banner
        variant="info"
        title="Financial Audit Notice:"
        message="Amounts reflect persisted invoice records only. Statutory tax, settlement, and accounting workflows remain NOT CA APPROVED." />

    <x-dashboard.data-table
        title="Invoices Ledger"
        subtitle="Filtered commercial invoices accessible to your account."
        :headers="['Invoice #', 'Order Ref', 'Trading Counterparty', 'Issue / Due Date', 'Total Amount', 'Status', 'Actions']"
        empty-title="No commercial invoices found"
        empty-message="No commercial invoices match your current filter criteria."
        empty-icon="file-text">
        <x-slot:toolbar>
            <form action="{{ route('invoices.index') }}" method="GET" class="flex items-center flex-wrap gap-2">
                <label for="invoice-search" class="sr-only">Search by invoice number or item description</label>
                <input id="invoice-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search invoice # or item..."
                       class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-52 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">

                <label for="invoice-status" class="sr-only">Filter by invoice status</label>
                <select id="invoice-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    <option value="">All Statuses</option>
                    <option value="issued" @selected(request('status') === 'issued')>Issued</option>
                    <option value="partially_paid" @selected(request('status') === 'partially_paid')>Partially Paid</option>
                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                    <option value="overdue" @selected(request('status') === 'overdue')>Overdue</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </select>

                <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                    Filter
                </button>

                @if(request()->filled('search') || request()->filled('status'))
                    <a href="{{ route('invoices.index') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                        Reset
                    </a>
                @endif
            </form>
        </x-slot:toolbar>

        @foreach($invoices as $invoice)
            <tr class="hover:bg-[#f6f7f9]">
                <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b] whitespace-nowrap">
                    <a href="{{ route('invoices.show', $invoice->id) }}" class="hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded">
                        {{ $invoice->invoice_number }}
                    </a>
                </td>
                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap">
                    @if($invoice->purchaseOrder)
                        <a href="{{ route('orders.show', $invoice->purchaseOrder->id) }}" class="font-mono text-[11.5px] text-emerald-700 font-semibold hover:underline">
                            #{{ $invoice->purchaseOrder->po_number }}
                        </a>
                    @else
                        <span class="text-slate-400">—</span>
                    @endif
                </td>
                <td class="px-4 py-2.5 text-slate-700">
                    @if($user->isBuyer())
                        <span class="font-medium block">{{ $invoice->getSellerDisplayName() }}</span>
                        <span class="text-[10.5px] text-slate-400 capitalize">Seller ({{ $invoice->seller_type }})</span>
                    @else
                        <span class="font-medium block">{{ $invoice->buyer?->name ?? 'Buyer' }}</span>
                        <span class="text-[10.5px] text-slate-400">Buyer</span>
                    @endif
                </td>
                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap">
                    <div class="text-[11.5px]">Issued: <span class="tabular-nums">{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</span></div>
                    <div class="text-[10.5px] text-slate-400">Due: <span class="tabular-nums">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</span></div>
                </td>
                <td class="px-4 py-2.5 text-right font-mono font-bold text-[#0c365b] tabular-nums whitespace-nowrap">
                    ₹{{ number_format((float) $invoice->total_amount, 2) }}
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-semibold border {{ $invoice->getStatusBadgeClass() }}">
                        {{ $invoice->getStatusLabel() }}
                    </span>
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <div class="inline-flex items-center gap-2">
                        <a href="{{ route('invoices.show', $invoice->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded">
                            View
                        </a>
                        <a href="{{ route('invoices.print', $invoice->id) }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white text-[11px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                            <x-icon name="printer" class="w-3 h-3" aria-hidden="true" />
                            <span>Print</span>
                        </a>
                    </div>
                </td>
            </tr>
        @endforeach

        @if($invoices->hasPages())
            <x-slot:footer>
                <span>Showing {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} of {{ $invoices->total() }}</span>
                <div>{{ $invoices->links() }}</div>
            </x-slot:footer>
        @endif
    </x-dashboard.data-table>
@endsection
