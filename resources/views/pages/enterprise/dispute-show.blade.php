@extends('layouts.app')

@section('title', 'Dispute #'.$dispute->dispute_number)

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-4xl mx-auto px-4 sm:px-6 space-y-6">
        <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black text-[#0c365b]">Dispute #{{ $dispute->dispute_number }}</h1>
                    <p class="text-xs text-slate-600">Level {{ $dispute->current_level }} &bull; Category: {{ ucfirst($dispute->category) }} &bull; SLA Due: {{ $dispute->sla_due_at?->format('d M Y H:i') }}</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 uppercase">{{ $dispute->status }}</span>
            </div>

            @if(session('success'))
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">{{ $errors->first() }}</div>
            @endif

            @if($dispute->resolution_summary)
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                    <strong>Resolution:</strong> {{ $dispute->resolution_summary }}
                </div>
            @endif

            <div class="space-y-2">
                <h2 class="text-sm font-bold text-[#0c365b]">Audit Timeline</h2>
                @foreach($dispute->logs as $log)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <span class="font-bold uppercase">Level {{ $log->level }} ({{ $log->action }}):</span> {{ $log->notes }}
                    </div>
                @endforeach
            </div>

            @if(! in_array($dispute->status, ['resolved', 'closed'], true))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-200">
                    @if($dispute->current_level < 3)
                        @can('escalate', $dispute)
                            <form action="{{ route('disputes.escalate', $dispute->id) }}" method="POST" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-2">
                                @csrf
                                <h3 class="text-xs font-bold text-amber-900">Escalate to Level {{ $dispute->current_level + 1 }}</h3>
                                <input type="text" name="reason" required placeholder="Escalation reason" class="w-full rounded-xl border border-amber-300 px-3 py-2 text-xs bg-white">
                                <button type="submit" class="px-3 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold">Escalate Dispute</button>
                            </form>
                        @endcan
                    @endif

                    @can('proposeSettlement', $dispute)
                        <form action="{{ route('disputes.propose', $dispute->id) }}" method="POST" class="p-4 rounded-2xl bg-blue-50 border border-blue-200 space-y-2">
                            @csrf
                            <h3 class="text-xs font-bold text-blue-900">Propose Settlement (Requires Counterparty Consent)</h3>
                            <input type="number" name="proposed_amount_paise" min="0" required placeholder="Proposed settlement (paise)" class="w-full rounded-xl border border-blue-300 px-3 py-2 text-xs bg-white">
                            <input type="text" name="proposal_summary" required placeholder="Proposal terms" class="w-full rounded-xl border border-blue-300 px-3 py-2 text-xs bg-white">
                            <button type="submit" class="px-3 py-2 rounded-xl bg-blue-700 text-white text-xs font-bold">Submit Proposal</button>
                        </form>
                    @endcan

                    @can('resolve', $dispute)
                        <form action="{{ route('disputes.resolve', $dispute->id) }}" method="POST" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-2">
                            @csrf
                            <h3 class="text-xs font-bold text-emerald-900">Resolve Dispute</h3>
                            <input type="text" name="resolution_summary" required placeholder="Resolution summary" class="w-full rounded-xl border border-emerald-300 px-3 py-2 text-xs bg-white">
                            <input type="number" name="resolved_amount_paise" min="0" placeholder="Settlement (paise, optional)" class="w-full rounded-xl border border-emerald-300 px-3 py-2 text-xs bg-white">
                            <button type="submit" class="px-3 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold">Resolve &amp; Close</button>
                        </form>
                    @endcan
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
