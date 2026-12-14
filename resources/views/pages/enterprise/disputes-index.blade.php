@extends('layouts.app')

@section('title', 'Disputes & Mediation — NxtPerson Agritech')

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-5xl mx-auto px-4 sm:px-6 space-y-6">
        <h1 class="text-2xl font-black text-[#0c365b]">Dispute Resolution &amp; Mediation</h1>
        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">{{ $errors->first() }}</div>
        @endif
        <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-3">
            @forelse($disputes as $dispute)
                <a href="{{ route('disputes.show', $dispute->id) }}" class="block p-4 rounded-2xl bg-slate-50 border border-slate-200 hover:border-[#0c365b]">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-sm text-[#0c365b]">#{{ $dispute->dispute_number }} — {{ ucfirst(str_replace('_', ' ', $dispute->category)) }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Level {{ $dispute->current_level }} &bull; {{ ucfirst($dispute->status) }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">PO #{{ $dispute->purchaseOrder?->po_number }} &bull; SLA Due: {{ $dispute->sla_due_at?->format('d M Y') }}</p>
                </a>
            @empty
                <p class="text-xs text-slate-500">No active disputes.</p>
            @endforelse
            {{ $disputes->links() }}
        </div>
    </div>
</div>
@endsection
