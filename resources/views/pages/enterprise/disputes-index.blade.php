@extends('layouts.dashboard')

@section('title', 'Disputes & Mediation — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Dispute Resolution</p>
    <p class="text-[10.5px] text-slate-400 truncate">Mediation &amp; SLA Queue</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Dispute Resolution & Mediation"
        context="Track escalated commercial disputes, mediation timelines, and SLA due dates"
        :breadcrumbs="[
            ['label' => 'Disputes'],
        ]" />

    <section class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 border-b border-[#e3e5e8] flex items-center justify-between gap-2">
            <h2 class="text-[14px] font-semibold text-[#0c365b]">Active &amp; Historical Disputes</h2>
            <span class="text-[11.5px] text-slate-500 tabular-nums">{{ $disputes->total() }} total</span>
        </div>

        <div class="divide-y divide-[#e3e5e8]">
            @forelse($disputes as $dispute)
                <a href="{{ route('disputes.show', $dispute->id) }}"
                   class="block px-4 sm:px-5 py-4 hover:bg-[#f6f7f9] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0c365b]/30">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-[13px] text-[#0c365b]">
                            <span class="font-mono">#{{ $dispute->dispute_number }}</span>
                            <span class="text-slate-400 font-normal mx-1">—</span>
                            <span>{{ ucfirst(str_replace('_', ' ', $dispute->category)) }}</span>
                        </span>
                        <div class="inline-flex items-center gap-2 shrink-0">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10.5px] font-semibold tabular-nums">Level {{ $dispute->current_level }}</span>
                            <x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($dispute->status))" :status="$dispute->status" />
                        </div>
                    </div>
                    <p class="text-[11.5px] text-slate-500 mt-1 tabular-nums">
                        PO #{{ $dispute->purchaseOrder?->po_number ?? '—' }}
                        &bull; SLA Due: {{ $dispute->sla_due_at?->format('d M Y') ?? '—' }}
                    </p>
                </a>
            @empty
                <div class="p-8">
                    <x-dashboard.empty-state
                        title="No active disputes"
                        message="No disputes have been escalated against your organization's orders."
                        icon="shield-check" />
                </div>
            @endforelse
        </div>

        @if($disputes->hasPages())
            <div class="px-4 sm:px-5 py-3 border-t border-[#e3e5e8] bg-[#f8f9fb]">
                {{ $disputes->links() }}
            </div>
        @endif
    </section>
@endsection
