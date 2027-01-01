@extends('layouts.dashboard')

@section('title', 'Admin Enterprise Oversight — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Enterprise Oversight</p>
    <p class="text-[10.5px] text-slate-500 truncate">Governance &amp; Recovery</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Enterprise Oversight & Governance"
        context="Corporate Enquiries, Owner Recovery Requests, Buyer & 3PL Organizations, and Warehouse Operator Continuity."
        :breadcrumbs="[
            ['label' => 'Admin Portal', 'url' => route('admin.index')],
            ['label' => 'Enterprise Oversight'],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Admin Dashboard
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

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
                            <select aria-label="Status" name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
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
                        <div class="text-[11px] text-slate-600">
                            Mode: <span class="font-semibold uppercase">{{ str_replace('_', ' ', $rec->recovery_mode ?? 'additional_owner') }}</span>
                            @if($rec->compromised_owner_email)
                                &bull; Target Revoke: <span class="font-mono text-rose-700">{{ $rec->compromised_owner_email }}</span>
                            @endif
                            @if($rec->granted_user_id)
                                &bull; Granted User ID: <span class="font-mono text-emerald-700">#{{ $rec->granted_user_id }}</span>
                            @endif
                        </div>
                        @if($rec->status === 'pending')
                            <form action="{{ route('admin.enterprise.recovery.review', $rec->id) }}" method="POST" class="flex flex-wrap gap-2" data-confirm="Process organization owner recovery request #{{ $rec->request_number }}? Compromised-owner mode revokes only the specified account and its sessions.">
                                @csrf
                                <select name="decision" aria-label="Decision" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <option value="approve">Approve</option>
                                    <option value="reject">Reject</option>
                                </select>
                                <select name="recovery_mode" aria-label="Recovery Mode" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <option value="additional_owner" @selected(($rec->recovery_mode ?? 'additional_owner') === 'additional_owner')>Additional Owner</option>
                                    <option value="compromised_owner" @selected($rec->recovery_mode === 'compromised_owner')>Compromised Owner</option>
                                </select>
                                <input type="email" name="target_user_email" value="{{ $rec->requester_email }}" placeholder="Target Grant Email" aria-label="Target Grant Email" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <input type="email" name="compromised_owner_email" value="{{ $rec->compromised_owner_email }}" placeholder="Compromised Email (if revoking)" aria-label="Compromised Owner Email" class="rounded-lg border border-rose-300 px-2 py-1 text-xs">
                                <input type="text" name="resolution_notes" required placeholder="Resolution notes" aria-label="Resolution notes" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-[#00875a] text-white font-bold cursor-pointer">Process</button>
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
                            <select aria-label="Operator type" name="operator_type" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <option value="buyer">Buyer Org</option>
                                <option value="logistics">Logistics Org</option>
                            </select>
                            <input aria-label="New Operator ID" type="number" name="operator_id" required placeholder="New Operator ID" class="w-32 rounded-lg border border-slate-300 px-2 py-1 text-xs">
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
                            <select aria-label="Status" name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['active', 'suspended', 'deactivated'] as $st)
                                    <option value="{{ $st }}" @selected($org->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <select aria-label="Verification status" name="verification_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['pending', 'verified', 'rejected'] as $vst)
                                    <option value="{{ $vst }}" @selected($org->verification_status === $vst)>{{ ucfirst($vst) }}</option>
                                @endforeach
                            </select>
                            <input aria-label="Reason (optional)" type="text" name="rejection_reason" placeholder="Reason (optional)" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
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
                            <select aria-label="Status" name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['active', 'suspended', 'deactivated'] as $st)
                                    <option value="{{ $st }}" @selected($org->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <select aria-label="Verification status" name="verification_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['pending', 'verified', 'rejected'] as $vst)
                                    <option value="{{ $vst }}" @selected($org->verification_status === $vst)>{{ ucfirst($vst) }}</option>
                                @endforeach
                            </select>
                            <input aria-label="Reason (optional)" type="text" name="rejection_reason" placeholder="Reason (optional)" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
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
@endsection
