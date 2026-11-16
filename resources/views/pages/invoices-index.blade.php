@extends('layouts.app')

@section('title', 'Commercial Invoices — NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-12 bg-stone-50 min-h-screen">
    <div class="agri-container space-y-8">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-stone-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
            <span>/</span>
            <a href="{{ route('orders.index') }}" class="hover:text-emerald-700 transition-colors">Orders</a>
            <span>/</span>
            <span class="text-emerald-800 font-semibold">Commercial Invoices</span>
        </nav>

        {{-- Header Card --}}
        <div class="rounded-3xl bg-gradient-to-r from-[#0c365b] via-[#071f37] to-[#051627] text-white p-6 sm:p-10 shadow-md relative overflow-hidden">
            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#00875a]/20 text-[#34d399] border border-[#00875a]/40 mb-3">
                    <x-icon name="file-text" class="w-4 h-4 inline-block" /> Tax &amp; Commercial Billing
                </span>
                <h1 class="text-2xl sm:text-4xl font-black tracking-tight">
                    Commercial Invoices
                </h1>
                <p class="text-slate-200 text-sm sm:text-base mt-2 leading-relaxed">
                    Track formal tax invoices, verified offline bank settlements, APMC mandi challans, and payment receipts.
                </p>
            </div>
        </div>

        {{-- Filters & Search --}}
        <div class="bg-white rounded-3xl border border-stone-200/80 p-6 shadow-xs">
            <form action="{{ route('invoices.index') }}" method="GET" class="flex flex-col sm:flex-row items-center gap-4 justify-between">
                <div class="flex flex-1 items-center gap-3 w-full">
                    <div class="relative flex-1">
                        <span class="absolute left-3.5 top-3 text-stone-400"><x-icon name="search" class="w-4 h-4 inline-block" /></span>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by invoice number or item description..." class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 pl-9 pr-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                    </div>

                    <select name="status" class="bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white cursor-pointer">
                        <option value="">All Statuses</option>
                        <option value="issued" {{ request('status') === 'issued' ? 'selected' : '' }}>Issued</option>
                        <option value="partially_paid" {{ request('status') === 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 self-end sm:self-auto">
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('invoices.index') }}" class="px-4 py-2 text-xs font-semibold text-stone-500 hover:text-stone-800 transition">
                            Reset
                        </a>
                    @endif
                    <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition shadow-xs">
                        Filter Invoices
                    </button>
                </div>
            </form>
        </div>

        {{-- Invoices Table --}}
        <div class="bg-white rounded-3xl border border-stone-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-stone-100/70 border-b border-stone-200 text-stone-600 uppercase font-bold tracking-wider">
                            <th class="py-3.5 px-6">Invoice #</th>
                            <th class="py-3.5 px-4">Order Ref</th>
                            <th class="py-3.5 px-4">Trading Counterparty</th>
                            <th class="py-3.5 px-4">Issue / Due Date</th>
                            <th class="py-3.5 px-4 text-right">Total Amount</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($invoices as $invoice)
                            <tr class="hover:bg-stone-50 transition">
                                <td class="py-4 px-6 font-bold text-stone-900">
                                    <a href="{{ route('invoices.show', $invoice->id) }}" class="hover:text-emerald-700 transition">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                </td>
                                <td class="py-4 px-4 text-stone-600">
                                    @if($invoice->purchaseOrder)
                                        <a href="{{ route('orders.show', $invoice->purchaseOrder->id) }}" class="text-emerald-700 font-semibold hover:underline">
                                            #{{ $invoice->purchaseOrder->po_number }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-stone-700">
                                    @if($user->isBuyer())
                                        <span class="font-semibold block">{{ $invoice->getSellerDisplayName() }}</span>
                                        <span class="text-[10px] text-stone-400 capitalize">Seller ({{ $invoice->seller_type }})</span>
                                    @else
                                        <span class="font-semibold block">{{ $invoice->buyer?->name ?? 'Buyer' }}</span>
                                        <span class="text-[10px] text-stone-400">Buyer</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-stone-600">
                                    <div>Issued: {{ $invoice->issue_date?->format('d M Y') ?? '—' }}</div>
                                    <div class="text-[10px] text-stone-400">Due: {{ $invoice->due_date?->format('d M Y') ?? '—' }}</div>
                                </td>
                                <td class="py-4 px-4 text-right font-black text-stone-900 text-sm">
                                    ₹{{ number_format((float)$invoice->total_amount, 2) }}
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $invoice->getStatusBadgeClass() }}">
                                        {{ $invoice->getStatusLabel() }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right space-x-2">
                                    <a href="{{ route('invoices.show', $invoice->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-800 font-bold rounded-xl transition">
                                        <span>View</span>
                                        <x-icon name="arrow-right" class="w-3 h-3" />
                                    </a>
                                    <a href="{{ route('invoices.print', $invoice->id) }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 bg-stone-900 hover:bg-emerald-700 text-white font-bold rounded-xl transition">
                                        <x-icon name="printer" class="w-3 h-3" />
                                        <span>Print</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-6 text-center text-stone-400 space-y-2">
                                    <x-icon name="file-text" class="w-10 h-10 mx-auto text-stone-300" />
                                    <p class="font-semibold">No commercial invoices found matching your criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($invoices->hasPages())
                <div class="p-6 border-t border-stone-100">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

