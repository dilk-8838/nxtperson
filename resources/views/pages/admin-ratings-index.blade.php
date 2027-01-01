@extends('layouts.dashboard')

@section('title', 'Rating & Reputation Moderation Console — NxtPerson Admin')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Ratings Oversight</p>
    <p class="text-[10.5px] text-slate-500 truncate">Moderation &amp; Disputes</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Rating Moderation & Dispute Management"
        context="Platform trust integrity and commercial audit console for verified ratings and disputes."
        :breadcrumbs="[
            ['label' => 'Admin Console', 'url' => route('admin.index')],
            ['label' => 'Verified Ratings'],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Admin Overview
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        {{-- 1. Metrics & Statistics Bar --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-[10px] uppercase font-bold text-stone-500 block tracking-wider">Total Ratings</span>
                <span class="text-2xl font-black text-stone-900">{{ $stats['total'] }}</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-[10px] uppercase font-bold text-stone-500 block tracking-wider">Avg Platform Score</span>
                <span class="text-2xl font-black text-emerald-700 inline-flex items-center gap-1">{{ $stats['average_rating'] }}<x-icon name="star" class="w-5 h-5 text-amber-700" /></span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-[10px] uppercase font-bold text-amber-700 block tracking-wider">Pending Moderation</span>
                <span class="text-2xl font-black text-amber-700">{{ $stats['pending_moderation'] }}</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-[10px] uppercase font-bold text-rose-700 block tracking-wider">Disputed Ratings</span>
                <span class="text-2xl font-black text-rose-700">{{ $stats['disputed'] }}</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-[10px] uppercase font-bold text-indigo-600 block tracking-wider">Open Disputes</span>
                <span class="text-2xl font-black text-indigo-700">{{ $stats['open_disputes'] }}</span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-[10px] uppercase font-bold text-stone-500 block tracking-wider">Reported Reviews</span>
                <span class="text-2xl font-black text-stone-800">{{ $stats['reported'] }}</span>
            </div>
        </div>

        {{-- 2. Filter Bar --}}
        <form action="{{ route('admin.ratings.index') }}" method="GET" class="bg-white p-5 rounded-3xl border border-stone-200/90 shadow-xs space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Moderation Status</label>
                    <select aria-label="Moderation Status" name="status" class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2 px-3 text-stone-800">
                        <option value="all">All Statuses</option>
                        <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published (Active in Scores)</option>
                        <option value="pending_moderation" {{ request('status') === 'pending_moderation' ? 'selected' : '' }}>Pending Moderation</option>
                        <option value="disputed" {{ request('status') === 'disputed' ? 'selected' : '' }}>Disputed (Excluded from Scores)</option>
                        <option value="under_review" {{ request('status') === 'under_review' ? 'selected' : '' }}>Under Review / Hidden</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Entity Type</label>
                    <select aria-label="Entity Type" name="entity_type" class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2 px-3 text-stone-800">
                        <option value="all">All Entities</option>
                        <option value="farmer" {{ request('entity_type') === 'farmer' ? 'selected' : '' }}>Farmer Accounts</option>
                        <option value="buyer" {{ request('entity_type') === 'buyer' ? 'selected' : '' }}>Buyer Accounts</option>
                        <option value="produce_lot" {{ request('entity_type') === 'produce_lot' ? 'selected' : '' }}>Produce Lots</option>
                        <option value="supplier" {{ request('entity_type') === 'supplier' ? 'selected' : '' }}>Supplier Businesses</option>
                        <option value="product" {{ request('entity_type') === 'product' ? 'selected' : '' }}>Supplier Products</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Star Score</label>
                    <select aria-label="Star Score" name="score" class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2 px-3 text-stone-800">
                        <option value="">Any Score</option>
                        @for($s = 5; $s >= 1; $s--)
                            <option value="{{ $s }}" {{ request('score') == $s ? 'selected' : '' }}>{{ $s }} {{ Str::plural('Star', $s) }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Evidence Required</label>
                    <select aria-label="Evidence Required" name="has_evidence" class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2 px-3 text-stone-800">
                        <option value="">All Reviews</option>
                        <option value="1" {{ request('has_evidence') === '1' ? 'selected' : '' }}>With Photographic Evidence</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl shadow-xs transition">
                        Apply Filters
                    </button>
                    <a href="{{ route('admin.ratings.index') }}" class="py-2 px-3 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-xl transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        {{-- 3. Ratings Table --}}
        <div class="bg-white rounded-3xl border border-stone-200/90 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-stone-100/70 border-b border-stone-200 text-stone-600 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3 px-4">Ref # &amp; Target</th>
                            <th class="py-3 px-4">Reviewer</th>
                            <th class="py-3 px-4">Overall Score</th>
                            <th class="py-3 px-4">Evidence</th>
                            <th class="py-3 px-4">Review Content</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($ratings as $rating)
                            <tr class="hover:bg-stone-50/80 transition">
                                <td class="py-3.5 px-4">
                                    <div class="font-extrabold text-stone-900">
                                        #{{ $rating->id }} &bull; {{ $rating->getTargetDisplayName() }}
                                    </div>
                                    <span class="text-[10px] text-stone-500 capitalize">
                                        Category: {{ str_replace('_', ' ', $rating->getTargetEntityCategory()) }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-stone-800">
                                        {{ $rating->reviewer?->name ?? 'Verified User' }}
                                    </div>
                                    <span class="text-[10px] text-stone-500">
                                        {{ $rating->reviewer?->role ? ucfirst($rating->reviewer->role) : 'Participant' }} &bull; 
                                        PO #{{ $rating->transaction_id }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="flex text-amber-700 font-bold text-xs gap-0.5">
                                        @for($s = 1; $s <= 5; $s++)
                                            @if($s <= $rating->overall_rating)
                                                <x-icon name="star" class="w-3.5 h-3.5 text-amber-700" />
                                            @else
                                                <x-icon name="star-outline" class="w-3.5 h-3.5 text-stone-300" />
                                            @endif
                                        @endfor
                                    </div>
                                    <span class="text-[10px] font-semibold text-stone-600">{{ $rating->overall_rating }} / 5.0</span>
                                </td>

                                <td class="py-3.5 px-4">
                                    @if($rating->evidence->isNotEmpty())
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                            <x-icon name="camera" class="w-4 h-4 inline-block" /> {{ $rating->evidence->count() }} Attached
                                        </span>
                                    @else
                                        <span class="text-[10px] text-stone-500 italic">No files</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 max-w-xs">
                                    @if($rating->predefined_reasons)
                                        <div class="flex flex-wrap gap-1 mb-1">
                                            @foreach(array_slice($rating->predefined_reasons, 0, 2) as $reason)
                                                <span class="px-1.5 py-0.2 rounded text-[9px] bg-stone-100 text-stone-600 border border-stone-200">{{ $reason }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <p class="text-stone-700 truncate text-[11px]">
                                        {{ $rating->review_text ?: 'No additional notes provided.' }}
                                    </p>
                                </td>

                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $rating->getStatusBadgeClass() }}">
                                        {{ ucfirst(str_replace('_', ' ', $rating->status)) }}
                                    </span>
                                    @if($rating->activeDispute)
                                        <span class="block text-[9px] text-rose-700 font-bold mt-1"><x-icon name="info" class="w-4 h-4 inline-block" /> Active Dispute</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-right">
                                    <a href="{{ route('admin.ratings.show', $rating->id) }}" class="px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-emerald-700 hover:text-white text-stone-800 text-[11px] font-bold transition">
                                        Inspect &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-xs text-stone-500 italic">
                                    No rating records match the specified filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($ratings->hasPages())
                <div class="p-4 border-t border-stone-100">
                    {{ $ratings->links() }}
                </div>
            @endif
        </div>
</div>
@endsection

