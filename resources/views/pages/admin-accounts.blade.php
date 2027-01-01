@extends('layouts.dashboard')

@section('title', 'Admin — '.ucfirst($kind).' Verification Queue')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ ucfirst($kind) }} Accounts</p>
    <p class="text-[10.5px] text-slate-500 truncate">Verification Queue</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="ucfirst($kind).' Verification'"
        :context="'New '.$kind.'s cannot trade until you approve them here.'"
        :breadcrumbs="[
            ['label' => 'Admin Portal', 'url' => route('admin.index')],
            ['label' => ucfirst($kind).' Accounts'],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Return to Admin Overview
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        <!-- Status Filter Tabs -->
        <div class="bg-white rounded-2xl p-2 border border-slate-200/90 shadow-xs flex flex-wrap gap-2">
            <a href="{{ route("admin.{$kind}s") }}" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ !request('status') ? 'bg-[#0c365b] text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                All {{ ucfirst($kind) }}s ({{ $statusCounts['all'] ?? 0 }})
            </a>
            <a href="{{ route("admin.{$kind}s", ['status' => 'pending']) }}" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 {{ request('status') === 'pending' ? 'bg-amber-700 text-white shadow-xs' : 'text-amber-700 bg-amber-50 hover:bg-amber-100' }}">
                <span><x-icon name="clock" class="w-4 h-4 inline-block" /> Pending Review</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('status') === 'pending' ? 'bg-white text-amber-700' : 'bg-amber-200 text-amber-900' }}">
                    {{ $statusCounts['pending'] ?? 0 }}
                </span>
            </a>
            <a href="{{ route("admin.{$kind}s", ['status' => 'verified']) }}" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ request('status') === 'verified' ? 'bg-emerald-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                Verified ({{ $statusCounts['verified'] ?? 0 }})
            </a>
            <a href="{{ route("admin.{$kind}s", ['status' => 'rejected']) }}" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ request('status') === 'rejected' ? 'bg-red-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                Rejected ({{ $statusCounts['rejected'] ?? 0 }})
            </a>
            <a href="{{ route("admin.{$kind}s", ['status' => 'suspended']) }}" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ request('status') === 'suspended' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                Suspended ({{ $statusCounts['suspended'] ?? 0 }})
            </a>
        </div>

        <!-- Buyer Directory Table Card -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <form action="{{ route("admin.{$kind}s") }}" method="GET" class="w-full sm:w-80">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <div class="relative">
                        <input aria-label="Search name, phone or district..." type="text" name="search" value="{{ request('search') }}" placeholder="Search name, phone or district..." 
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#0c365b] outline-none">
                        <span class="absolute left-3 top-2.5 text-slate-500 text-xs"><x-icon name="search" class="w-3.5 h-3.5 inline-block" /></span>
                    </div>
                </form>
                <div class="text-xs text-slate-500 font-semibold self-end sm:self-auto">
                    Displaying {{ $accounts->total() }} {{ $kind }} records
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px] font-bold">
                            <th class="py-3 px-4">{{ $kind === 'buyer' ? 'Enterprise Name' : 'Farm' }}</th>
                            <th class="py-3 px-4">{{ $kind === 'buyer' ? 'Procurement Category' : 'Crops' }}</th>
                            <th class="py-3 px-4">Name / Phone</th>
                            <th class="py-3 px-4">Location</th>
                            <th class="py-3 px-4">{{ $kind === 'buyer' ? 'GST / PAN' : 'Land' }}</th>
                            <th class="py-3 px-4">Document</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Registered</th>
                            <th class="py-3 px-4 text-right">Review Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($accounts as $account)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 font-bold text-slate-900">
                                    <div class="text-sm text-[#0c365b]">{{ ($kind === 'buyer' ? $account->company_name : $account->farm_name) ?? $account->user?->name }}</div>
                                    <div class="text-[11px] text-slate-500 font-normal line-clamp-1">{{ ($kind === 'buyer' ? $account->operating_address : $account->village) ?? '—' }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-semibold capitalize text-slate-700">
                                    {{ $kind === 'buyer' ? str_replace('_', ' ', $account->buyer_type) : (implode(', ', $account->crops_cultivated ?? []) ?: '—') }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <div class="font-bold">{{ $account->user?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $account->user?->phone ?? $account->user?->email }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    {{ $account->district ?? $account->user?->district ?? '—' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px] text-slate-700">
                                    @if($kind === 'buyer')
                                        <div>GST: {{ $account->gst_number ?? '—' }}</div>
                                        <div class="text-slate-500">PAN: {{ $account->pan_number ?? '—' }}</div>
                                    @else
                                        <div>{{ (float) $account->total_acreage }} acres</div>
                                        <div class="text-slate-500">Survey: {{ $account->survey_number ?? '—' }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($account->document_path)
                                        <a href="{{ route('admin.verification-documents.show', ['type' => $kind, 'id' => $account->id]) }}" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 text-[11px] font-bold">
                                            <x-icon name="file-text" class="w-3.5 h-3.5" />
                                            <span>View Doc</span>
                                        </a>
                                    @else
                                        <span class="text-slate-500 text-[11px]">No file</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($account->verification_status === 'verified')
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">Verified</span>
                                    @elseif($account->verification_status === 'pending')
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px] animate-pulse">Pending Review</span>
                                    @elseif($account->verification_status === 'rejected')
                                        <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-800 font-bold text-[10px]" title="{{ $account->rejection_reason }}">Rejected</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px] capitalize">{{ $account->verification_status }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 text-[11px]">
                                    {{ $account->created_at->format('M d, Y') }}
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($account->verification_status !== 'verified')
                                            <form action="{{ route("admin.{$kind}s.review", $account->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-[11px] cursor-pointer">
                                                    Approve
                                                </button>
                                            </form>
                                        @endif

                                        @if($account->verification_status === 'pending')
                                            <form action="{{ route("admin.{$kind}s.review", $account->id) }}" method="POST" onsubmit="return confirm('Reject this application?');" class="flex items-center gap-1">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <input type="text" name="rejection_reason" maxlength="1000" placeholder="Reason" aria-label="Reason for rejecting" class="w-28 px-2 py-1 rounded-lg border border-slate-300 text-[11px]">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-100 hover:bg-red-200 text-red-700 font-bold text-[11px] cursor-pointer">
                                                    Reject
                                                </button>
                                            </form>
                                        @elseif($account->verification_status === 'verified')
                                            <form action="{{ route("admin.{$kind}s.review", $account->id) }}" method="POST" onsubmit="return confirm('Suspend this verified account?');">
                                                @csrf
                                                <input type="hidden" name="action" value="suspend">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-[11px] cursor-pointer">
                                                    Suspend
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-500">
                                    No {{ $kind }} accounts found matching the criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($accounts->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $accounts->links() }}
                </div>
            @endif
        </div>
</div>
@endsection

