@extends('layouts.app')

@section('title', 'Enterprise Organizations & Warehouses — NxtPerson Agritech')

@section('content')
<div class="bg-slate-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-6xl mx-auto px-4 sm:px-6 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-black text-[#0c365b]">Enterprise Supply Chain Portal</h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">Manage Corporate Buyer Organizations, 3PL Logistics Entities, and Warehouse Facilities.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-bold text-[#0c365b] hover:bg-slate-100">Purchase Orders</a>
                <a href="{{ route('disputes.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-bold text-[#0c365b] hover:bg-slate-100">Disputes</a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm font-semibold">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs space-y-4">
                <h2 class="text-lg font-black text-[#0c365b]">Your Buyer Organizations ({{ $buyerOrgs->count() }})</h2>
                @forelse($buyerOrgs as $org)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-[#0c365b]">{{ $org->name }}</div>
                            <div class="text-xs text-slate-500">Role: {{ $org->pivot->role_in_org }} &bull; Status: {{ ucfirst($org->status) }} &bull; {{ $org->district }}</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">{{ ucfirst($org->verification_status) }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No active buyer organization memberships yet.</p>
                @endforelse

                <form action="{{ route('enterprise.buyer-orgs.store') }}" method="POST" class="pt-4 border-t border-slate-200 space-y-3">
                    @csrf
                    <h3 class="text-xs font-bold uppercase text-slate-600">Create Buyer Organization</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="name" required placeholder="Company Name" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="buyer_type" value="processor" required placeholder="Type (processor/exporter)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="email" name="contact_email" required placeholder="Corporate Email" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="contact_phone" required placeholder="Phone" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="operating_address" required placeholder="Address" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="district" required placeholder="District" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold hover:bg-emerald-700">Create Buyer Org</button>
                </form>
            </div>

            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs space-y-4">
                <h2 class="text-lg font-black text-[#0c365b]">Your 3PL Logistics Organizations ({{ $logisticsOrgs->count() }})</h2>
                @forelse($logisticsOrgs as $org)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-[#0c365b]">{{ $org->name }}</div>
                            <div class="text-xs text-slate-500">Role: {{ $org->pivot->role_in_org }} &bull; Status: {{ ucfirst($org->status) }} &bull; {{ $org->district }}</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800">{{ ucfirst($org->verification_status) }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No active logistics organization memberships yet.</p>
                @endforelse

                <form action="{{ route('enterprise.logistics-orgs.store') }}" method="POST" class="pt-4 border-t border-slate-200 space-y-3">
                    @csrf
                    <h3 class="text-xs font-bold uppercase text-slate-600">Create Logistics / 3PL Organization</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="name" required placeholder="3PL Company Name" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="gst_number" placeholder="GSTIN (Optional)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="email" name="contact_email" required placeholder="Ops Email" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="contact_phone" required placeholder="Phone" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="operating_address" required placeholder="Hub Address" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="district" required placeholder="District" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0c365b] text-white text-xs font-bold hover:bg-[#071f37]">Create Logistics Org</button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs space-y-4">
            <h2 class="text-lg font-black text-[#0c365b]">Associated Warehouse Facilities ({{ $allWarehouses->count() }})</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($allWarehouses as $wh)
                    <a href="{{ route('enterprise.warehouses.show', $wh->id) }}" class="block p-4 rounded-2xl bg-slate-50 border border-slate-200 hover:border-emerald-500 transition">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm text-[#0c365b]">{{ $wh->name }} ({{ $wh->code }})</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">{{ ucfirst($wh->status) }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">{{ $wh->address }}, {{ $wh->district }}</p>
                    </a>
                @empty
                    <p class="text-xs text-slate-500">No warehouses linked yet.</p>
                @endforelse
            </div>

            @if($buyerOrgs->isNotEmpty() || $logisticsOrgs->isNotEmpty())
                <form action="{{ route('enterprise.warehouses.store') }}" method="POST" class="pt-4 border-t border-slate-200 space-y-3">
                    @csrf
                    <h3 class="text-xs font-bold uppercase text-slate-600">Register Warehouse Facility</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="text" name="name" required placeholder="Warehouse Name" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="address" required placeholder="Facility Address" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="district" required placeholder="District" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <select name="owner_type" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <option value="buyer">Owner: Buyer Org</option>
                            <option value="logistics">Owner: Logistics Org</option>
                        </select>
                        <input type="number" name="owner_id" required placeholder="Owner Org ID" value="{{ $buyerOrgs->first()?->id ?? $logisticsOrgs->first()?->id }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <select name="operator_type" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <option value="buyer">Operator: Buyer Org</option>
                            <option value="logistics">Operator: Logistics Org</option>
                        </select>
                        <input type="number" name="operator_id" required placeholder="Operator Org ID" value="{{ $buyerOrgs->first()?->id ?? $logisticsOrgs->first()?->id }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <input type="number" step="0.01" name="total_capacity_kg" placeholder="Capacity (kg)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#00875a] text-white text-xs font-bold hover:bg-emerald-700">Create Warehouse</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
