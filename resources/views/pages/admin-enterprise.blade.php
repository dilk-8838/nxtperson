@extends('layouts.app')

@section('title', 'Admin Enterprise Oversight — NxtPerson Agritech')

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-6xl mx-auto px-4 sm:px-6 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-black text-[#0c365b]">Enterprise Oversight &amp; Governance</h1>
                <p class="text-xs text-slate-600">Corporate Enquiries, Owner Recovery Requests, Buyer &amp; 3PL Organizations, and Warehouse Operator Continuity.</p>
            </div>
            <a href="{{ route('admin.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-bold text-[#0c365b]">&larr; Admin Dashboard</a>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">{{ $errors->first() }}</div>
        @endif

        <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-4">
            <h2 class="text-lg font-black text-[#0c365b]">Corporate Enquiries ({{ $enquiries->total() }})</h2>
            <div class="space-y-2">
                @forelse($enquiries as $enq)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="font-bold text-[#0c365b]">#{{ $enq->enquiry_number }} [{{ strtoupper($enq->type) }}] — {{ $enq->name }} ({{ $enq->email }})</div>
                            <div class="text-slate-600 mt-1">{{ $enq->subject }}: {{ $enq->message }}</div>
                        </div>
                        <form action="{{ route('admin.enterprise.enquiries.status', $enq->id) }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['new', 'in_review', 'responded', 'closed'] as $st)
                                    <option value="{{ $st }}" @selected($enq->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-3 py-1 rounded-lg bg-[#0c365b] text-white font-bold">Update</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No corporate enquiries submitted yet.</p>
                @endforelse
            </div>
            {{ $enquiries->links() }}
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-3">
                <h2 class="text-base font-black text-[#0c365b]">Owner Recovery Requests ({{ $recoveryRequests->count() }})</h2>
                @forelse($recoveryRequests as $rec)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                        <div class="font-bold">#{{ $rec->request_number }} ({{ $rec->organization_type }} #{{ $rec->organization_id }}) — {{ strtoupper($rec->status) }}</div>
                        <div class="text-slate-600">{{ $rec->requester_name }} &bull; {{ $rec->requester_email }}</div>
                        @if($rec->status === 'pending')
                            <form action="{{ route('admin.enterprise.recovery.review', $rec->id) }}" method="POST" class="flex flex-wrap gap-2">
                                @csrf
                                <select name="decision" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <option value="approve">Approve</option>
                                    <option value="reject">Reject</option>
                                </select>
                                <input type="email" name="target_user_email" value="{{ $rec->requester_email }}" placeholder="Target Email" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <input type="text" name="resolution_notes" required placeholder="Resolution notes" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-[#00875a] text-white font-bold">Process</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No recovery requests.</p>
                @endforelse
            </div>

            <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-3">
                <h2 class="text-base font-black text-[#0c365b]">Enterprise Warehouses ({{ $warehouses->count() }})</h2>
                @forelse($warehouses as $wh)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                        <div class="font-bold">{{ $wh->name }} ({{ $wh->code }}) — {{ $wh->district }}</div>
                        <form action="{{ route('admin.enterprise.warehouses.replace-operator', $wh->id) }}" method="POST" class="flex flex-wrap gap-2">
                            @csrf
                            <select name="operator_type" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <option value="buyer">Buyer Org</option>
                                <option value="logistics">Logistics Org</option>
                            </select>
                            <input type="number" name="operator_id" required placeholder="New Operator ID" class="w-32 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="px-3 py-1 rounded-lg bg-[#0c365b] text-white font-bold">Reassign Operator</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No warehouses registered.</p>
                @endforelse
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-3">
                <h2 class="text-base font-black text-[#0c365b]">Buyer Organizations Governance ({{ $buyerOrgs->count() }})</h2>
                @forelse($buyerOrgs as $org)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                        <div class="font-bold">#{{ $org->id }} {{ $org->name }} ({{ $org->district }}) — {{ strtoupper($org->status) }} / {{ strtoupper($org->verification_status) }}</div>
                        <form action="{{ route('admin.enterprise.buyer-orgs.review', $org->id) }}" method="POST" class="flex flex-wrap gap-2">
                            @csrf
                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['active', 'suspended', 'deactivated'] as $st)
                                    <option value="{{ $st }}" @selected($org->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <select name="verification_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['pending', 'verified', 'rejected'] as $vst)
                                    <option value="{{ $vst }}" @selected($org->verification_status === $vst)>{{ ucfirst($vst) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="rejection_reason" placeholder="Reason (optional)" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="px-3 py-1 rounded-lg bg-[#00875a] text-white font-bold">Review Buyer Org</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No buyer organizations registered.</p>
                @endforelse
            </div>

            <div class="bg-white rounded-3xl p-6 border border-slate-200 space-y-3">
                <h2 class="text-base font-black text-[#0c365b]">3PL Logistics Organizations Governance ({{ $logisticsOrgs->count() }})</h2>
                @forelse($logisticsOrgs as $org)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                        <div class="font-bold">#{{ $org->id }} {{ $org->name }} ({{ $org->district }}) — {{ strtoupper($org->status) }} / {{ strtoupper($org->verification_status) }}</div>
                        <form action="{{ route('admin.enterprise.logistics-orgs.review', $org->id) }}" method="POST" class="flex flex-wrap gap-2">
                            @csrf
                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['active', 'suspended', 'deactivated'] as $st)
                                    <option value="{{ $st }}" @selected($org->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <select name="verification_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['pending', 'verified', 'rejected'] as $vst)
                                    <option value="{{ $vst }}" @selected($org->verification_status === $vst)>{{ ucfirst($vst) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="rejection_reason" placeholder="Reason (optional)" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="px-3 py-1 rounded-lg bg-[#0c365b] text-white font-bold">Review 3PL Org</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No logistics organizations registered.</p>
                @endforelse
            </div>
        </div>

        @if(isset($outboxFailures) && $outboxFailures->isNotEmpty())
            <div class="bg-white rounded-3xl p-6 border border-rose-200 space-y-3">
                <h2 class="text-base font-black text-rose-800">Outbox Failed &amp; Permanently Failed Events ({{ $outboxFailures->count() }})</h2>
                @foreach($outboxFailures as $evt)
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-rose-900">#{{ $evt->id }} {{ $evt->event_type }} ({{ $evt->status }}, attempts: {{ $evt->attempts }}/{{ $evt->max_attempts }})</div>
                            <div class="text-rose-700">{{ $evt->last_error }}</div>
                        </div>
                        <form action="{{ route('admin.enterprise.outbox.retry', $evt->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-700 text-white font-bold">Retry Now</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
