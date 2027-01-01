@extends('layouts.dashboard')

@section('title', 'Dispute #' . $dispute->dispute_number)

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $dispute->dispute_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Level {{ $dispute->current_level }} &bull; {{ ucfirst($dispute->status) }}</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="'Dispute #' . $dispute->dispute_number"
        :status="str_replace('_', ' ', ucfirst($dispute->status))"
        :status-tone="$dispute->status"
        :context="'Level ' . $dispute->current_level . ' • Category: ' . ucfirst(str_replace('_', ' ', $dispute->category)) . ' • SLA Due: ' . ($dispute->sla_due_at?->format('d M Y H:i') ?? '—')"
        :breadcrumbs="[
            ['label' => 'Disputes', 'url' => route('disputes.index')],
            ['label' => '#' . $dispute->dispute_number],
        ]">
        <x-slot:actions>
            <a href="{{ route('disputes.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] transition-colors">
                Back to Disputes
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    @if($dispute->resolution_summary)
        <x-dashboard.alert-banner
            variant="info"
            title="Resolution Recorded:"
            :message="$dispute->resolution_summary" />
    @endif

    @if($dispute->financial_consequence)
        <x-dashboard.alert-banner
            :variant="$dispute->appliedAdjustment?->status === 'issued' ? 'warning' : 'info'"
            title="Financial Outcome:"
            :message="$dispute->financial_consequence" />
    @endif

    @if($dispute->appliedAdjustment?->invoice)
        @can('view', $dispute->appliedAdjustment->invoice)
            <a href="{{ route('invoices.show', $dispute->appliedAdjustment->invoice_id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-[#0c365b] hover:bg-[#f6f7f9] transition-colors">
                View credit note on invoice #{{ $dispute->appliedAdjustment->invoice->invoice_number }}
            </a>
        @endcan
    @endif

    <section class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#e3e5e8]">
            <h2 class="text-[14px] font-semibold text-[#0c365b]">Audit Timeline</h2>
            <span class="text-[11px] text-slate-500 tabular-nums">{{ $dispute->logs->count() }} event(s)</span>
        </div>

        <ol class="relative border-l-2 border-slate-200 ml-2 space-y-4 pl-5">
            @forelse($dispute->logs as $log)
                <li class="relative">
                    <span class="absolute -left-[25px] top-1.5 w-2.5 h-2.5 rounded-full bg-[#0c365b] ring-4 ring-white" aria-hidden="true"></span>
                    <div class="p-3 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] text-[12px] space-y-0.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-[#0c365b] uppercase text-[11px] tracking-wide tabular-nums">Level {{ $log->level }} &bull; {{ str_replace('_', ' ', $log->action) }}</span>
                            @if($log->created_at)
                                <span class="text-[10.5px] text-slate-500 tabular-nums">{{ $log->created_at->format('d M Y, H:i') }}</span>
                            @endif
                        </div>
                        <p class="text-slate-700 leading-relaxed">{{ $log->notes }}</p>
                    </div>
                </li>
            @empty
                <li class="text-[12px] text-slate-500">No audit events recorded yet.</li>
            @endforelse
        </ol>
    </section>

    @if(! in_array($dispute->status, ['resolved', 'closed'], true))
        <section aria-label="Dispute resolution actions" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @if($dispute->current_level < 3)
                @can('escalate', $dispute)
                    <form action="{{ route('disputes.escalate', $dispute->id) }}" method="POST" class="bg-white rounded-2xl border border-amber-300 p-4 sm:p-5 space-y-3">
                        @csrf
                        <h3 class="text-[13px] font-semibold text-amber-950">Escalate to Level {{ $dispute->current_level + 1 }}</h3>
                        <div>
                            <label for="dispute-escalate-reason" class="block text-[11px] font-medium text-slate-700 mb-1">Escalation Reason</label>
                            <input id="dispute-escalate-reason" type="text" name="reason" required placeholder="Escalation reason" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600/30">
                        </div>
                        <button type="submit" class="w-full h-9 px-3 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-[12px] font-semibold cursor-pointer">Escalate Dispute</button>
                    </form>
                @endcan
            @endif

            @can('proposeSettlement', $dispute)
                <form action="{{ route('disputes.propose', $dispute->id) }}" method="POST" class="bg-white rounded-2xl border border-blue-300 p-4 sm:p-5 space-y-3">
                    @csrf
                    <h3 class="text-[13px] font-semibold text-[#0c365b]">Propose Settlement</h3>
                    <p class="text-[11px] text-slate-500">Requires counterparty consent before applying.</p>
                    <div>
                        <label for="dispute-propose-amount" class="block text-[11px] font-medium text-slate-700 mb-1">Proposed amount (₹)</label>
                        <input id="dispute-propose-amount" type="number" name="proposed_amount" min="0" step="0.01" required placeholder="e.g. 100.00" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] font-mono tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div>
                        <label for="dispute-propose-summary" class="block text-[11px] font-medium text-slate-700 mb-1">Proposal Terms</label>
                        <input id="dispute-propose-summary" type="text" name="proposal_summary" required placeholder="Proposal terms" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <button type="submit" class="w-full h-9 px-3 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white text-[12px] font-semibold cursor-pointer">Submit Proposal</button>
                </form>
            @endcan

            @can('resolve', $dispute)
                @php $offer = in_array($dispute->proposed_side, ['buyer', 'seller'], true) && ! auth()->user()->isAdmin(); @endphp
                <form action="{{ route('disputes.resolve', $dispute->id) }}" method="POST" class="bg-white rounded-2xl border border-emerald-300 p-4 sm:p-5 space-y-3">
                    @csrf
                    <h3 class="text-[13px] font-semibold text-emerald-950">{{ $offer ? 'Accept the offer' : 'Resolve Dispute' }}</h3>
                    @if($offer)
                        <p class="text-[12px] text-slate-700">The {{ $dispute->proposed_side }} offered <strong>₹{{ number_format($dispute->proposed_amount_paise / 100, 2) }}</strong>. Accepting settles the dispute at this amount.</p>
                    @endif
                    <div>
                        <label for="dispute-resolve-summary" class="block text-[11px] font-medium text-slate-700 mb-1">Resolution Summary</label>
                        <input id="dispute-resolve-summary" type="text" name="resolution_summary" required placeholder="Resolution summary" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/30">
                    </div>
                    <div>
                        <label for="dispute-resolve-amount" class="block text-[11px] font-medium text-slate-700 mb-1">Settlement (₹, optional)</label>
                        <input id="dispute-resolve-amount" type="number" name="resolved_amount" min="0" step="0.01" value="{{ $offer ? number_format($dispute->proposed_amount_paise / 100, 2, '.', '') : '' }}" @readonly($offer) placeholder="e.g. 100.00" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] font-mono tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/30">
                    </div>
                    <button type="submit" class="w-full h-9 px-3 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold cursor-pointer">{{ $offer ? 'Accept and settle' : 'Resolve & Close' }}</button>
                </form>
            @endcan
        </section>
    @endif
@endsection
