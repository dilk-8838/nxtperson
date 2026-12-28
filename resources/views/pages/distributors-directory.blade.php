@extends('layouts.app')

@section('title', 'Distributor Directory - Nxtperson Private Limited')
@section('meta_description', 'Search Nxtperson Verified contracted distributors and public distributor listings by state, district, city, pincode, and category.')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container space-y-6">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47]" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">Distributor Directory</span>
        </nav>

        {{-- Two-Tier Trust Policy Notice --}}
        <section aria-label="Verification policy" class="p-4 sm:p-5 rounded-xl bg-[#eaf4e8] border border-[#b6d1b0] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1 text-xs sm:text-sm text-[#14281b] leading-relaxed">
                <p>
                    <strong class="text-[#14532d]">Directory Trust Policy:</strong>
                    Only internal distributors with approved verification and an active, non-expired contract display the <strong class="text-[#15803d]">NxtPerson Verified</strong> badge.
                </p>
                <p class="text-xs text-[#3f5a47]">
                    Publicly sourced listings are clearly separated below. External ratings, listing presence, or popularity never qualify as NxtPerson verification.
                </p>
            </div>
        </section>

        {{-- Header & Search Toolbar --}}
        <section aria-label="Search distributors" class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden">
            <div class="px-5 sm:px-6 py-5 border-b border-[#d4e4d0] flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight">
                        Find Distributors &amp; Local Agro Stores
                    </h1>
                    <p class="text-xs sm:text-sm text-[#3f5a47] mt-1 tabular-nums">
                        Showing {{ $distributors->total() }} listing(s) across NxtPerson Verified and Public Directory categories.
                    </p>
                </div>
                @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                    <a href="{{ route('distributors.index') }}" class="text-xs font-bold text-[#14532d] hover:underline">
                        Clear all filters
                    </a>
                @endif
            </div>

            <details open>
                <summary class="px-5 sm:px-6 py-3 bg-[#fafcf7] border-b border-[#d4e4d0] text-xs font-bold uppercase tracking-wider text-[#14532d] cursor-pointer">
                    Filter by Pincode, Location &amp; Verification Status
                </summary>
                <form action="{{ route('distributors.index') }}" method="GET" class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-3">
                        <label for="dist-search" class="block text-xs font-bold text-slate-700 mb-1">Search</label>
                        <input id="dist-search" type="text" name="search" value="{{ request('search') }}" placeholder="Business name, city, or taluka..." class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="dist-pincode" class="block text-xs font-bold text-slate-700 mb-1">Pincode</label>
                        <input id="dist-pincode" type="text" name="pincode" maxlength="6" value="{{ request('pincode') }}" placeholder="e.g. 360001" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm font-mono tabular-nums focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="dist-state" class="block text-xs font-bold text-slate-700 mb-1">State</label>
                        <select id="dist-state" name="state" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                            <option value="">All States</option>
                            @foreach($states as $st)
                                <option value="{{ $st }}" {{ request('state') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label for="dist-district" class="block text-xs font-bold text-slate-700 mb-1">District</label>
                        <select id="dist-district" name="district" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                            <option value="">All Districts</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist }}" {{ request('district') === $dist ? 'selected' : '' }}>{{ $dist }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <label for="dist-category" class="block text-xs font-bold text-slate-700 mb-1">Category</label>
                        <select id="dist-category" name="category" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-6 flex items-center gap-2 pt-1">
                        <input id="dist-verified-only" type="checkbox" name="verified_only" value="1" {{ $verifiedOnly ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 text-[#15803d] focus:ring-[#15803d]">
                        <label for="dist-verified-only" class="text-xs sm:text-sm font-semibold text-slate-700 cursor-pointer">
                            Show NxtPerson Verified contracted distributors only
                        </label>
                    </div>
                    <div class="lg:col-span-6 flex items-center justify-end gap-2">
                        <button type="submit" class="min-h-[44px] px-5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-sm transition-colors cursor-pointer">
                            Apply Filters
                        </button>
                        @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                            <a href="{{ route('distributors.index') }}" class="min-h-[44px] px-4 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </details>
        </section>

        @if($distributors->count() === 0)
            <div class="bg-white rounded-xl border border-[#d4e4d0] p-10 text-center space-y-3">
                <h2 class="text-lg font-bold text-[#0c365b]">No matching distributors found</h2>
                <p class="text-sm text-slate-600 max-w-lg mx-auto">
                    @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                        No listings matched your current search or filter criteria. Try clearing filters or searching another 6-digit pincode.
                    @else
                        Distributor listings are currently unavailable in this directory. Please check back later or contact our team for assistance locating regional agro stores.
                    @endif
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                    @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                        <a href="{{ route('distributors.index') }}" class="inline-flex min-h-[44px] items-center justify-center px-5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-xs font-bold transition-colors">
                            Clear Filters &amp; View All
                        </a>
                    @endif
                    <a href="{{ route('contact.index') }}" class="inline-flex min-h-[44px] items-center justify-center px-5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[#0c365b] text-xs font-bold transition-colors">
                        Contact Nxtperson Team
                    </a>
                </div>
            </div>
        @else
            @php
                $verifiedItems = $distributors->getCollection()->filter(fn ($d) => $hasVerificationSchema ? $d->isNxtPersonVerified() : false);
                $publicItems = $distributors->getCollection()->reject(fn ($d) => $hasVerificationSchema ? $d->isNxtPersonVerified() : false);
            @endphp

            {{-- SECTION 1: NXT PERSON VERIFIED CONTRACTED DISTRIBUTORS --}}
            @if($verifiedItems->isNotEmpty())
                <section aria-labelledby="verified-dist-heading" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="verified-dist-heading" class="text-lg sm:text-xl font-extrabold text-[#14532d] flex items-center gap-2">
                            <x-verification-badge variant="verified" />
                            <span>Contracted Distributors ({{ $verifiedItems->count() }} on this page)</span>
                        </h2>
                        <span class="text-xs text-[#3f5a47]">Active verified NxtPerson contract</span>
                    </div>

                    <div class="space-y-3">
                        @foreach($verifiedItems as $dist)
                            @php
                                $showContact = $hasVerificationSchema ? (bool) ($dist->contact_public ?? true) : true;
                            @endphp
                            <article class="bg-white border-2 border-[#15803d]/40 rounded-xl p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                                <div class="md:col-span-5 space-y-1">
                                    <div class="flex items-center gap-2">
                                        <x-verification-badge variant="verified" />
                                        <span class="text-[11px] font-bold text-[#15803d]">Active Contract</span>
                                    </div>
                                    <h3 class="text-lg font-extrabold text-[#0c365b]">{{ $dist->business_name }}</h3>
                                    <p class="text-xs text-slate-600">{{ $dist->name }}</p>
                                </div>
                                <div class="md:col-span-5 text-xs text-slate-600 space-y-1">
                                    <p>{{ $dist->address }}, {{ $dist->city ?: $dist->taluka }}, {{ $dist->district }}{{ $dist->state ? ', '.$dist->state : '' }} - <span class="font-mono tabular-nums font-bold text-slate-800">{{ $dist->pincode }}</span></p>
                                    @if($showContact && $dist->phone)
                                        <p class="font-semibold text-slate-800 tabular-nums">Contact: {{ $dist->phone }}</p>
                                    @endif
                                </div>
                                <div class="md:col-span-2 flex md:justify-end">
                                    <a href="{{ $dist->directions_url }}" target="_blank" rel="noopener noreferrer" class="min-h-[40px] inline-flex items-center justify-center px-4 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-xs font-bold whitespace-nowrap">
                                        Directions<span class="sr-only"> (opens in new tab)</span>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- SECTION 2: PUBLIC DIRECTORY LISTINGS (NOT NXT PERSON VERIFIED) --}}
            @if($publicItems->isNotEmpty())
                <section aria-labelledby="public-dist-heading" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="public-dist-heading" class="text-lg sm:text-xl font-extrabold text-[#0c365b] flex items-center gap-2">
                            <x-verification-badge variant="public" />
                            <span>Public Directory Listings ({{ $publicItems->count() }} on this page)</span>
                        </h2>
                        <span class="text-xs text-slate-500">Not NxtPerson Verified</span>
                    </div>

                    <div class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden">
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left text-xs text-slate-600">
                                <caption class="sr-only">Publicly listed agricultural distributors (not NxtPerson verified)</caption>
                                <thead class="bg-[#fafcf7] text-slate-700 font-bold uppercase text-[10px] tracking-wider border-b border-[#d4e4d0]">
                                    <tr>
                                        <th scope="col" class="py-3 px-5">Business / Contact</th>
                                        <th scope="col" class="py-3 px-4">Address &amp; Pincode</th>
                                        <th scope="col" class="py-3 px-4">Status</th>
                                        <th scope="col" class="py-3 px-4">Phone</th>
                                        <th scope="col" class="py-3 px-5 text-right">Map</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($publicItems as $dist)
                                        @php
                                            $showContact = $hasVerificationSchema ? (bool) ($dist->contact_public ?? true) : true;
                                        @endphp
                                        <tr class="hover:bg-[#fafcf7] transition-colors">
                                            <td class="py-3.5 px-5">
                                                <div class="text-sm font-bold text-[#0c365b]">{{ $dist->business_name }}</div>
                                                <div class="text-[11px] text-slate-500">{{ $dist->name }}</div>
                                            </td>
                                            <td class="py-3.5 px-4 max-w-xs">
                                                {{ $dist->address }}, {{ $dist->city ?: $dist->taluka }}, {{ $dist->district }}{{ $dist->state ? ', '.$dist->state : '' }}
                                                <span class="block font-mono tabular-nums text-[11px] text-slate-500">PIN {{ $dist->pincode }}</span>
                                            </td>
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                <x-verification-badge variant="public" />
                                            </td>
                                            <td class="py-3.5 px-4 font-mono tabular-nums whitespace-nowrap text-slate-700">
                                                {{ ($showContact && $dist->phone) ? $dist->phone : '—' }}
                                            </td>
                                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                                <a href="{{ $dist->directions_url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#1d4ed8] hover:underline">
                                                    Directions<span class="sr-only"> (opens in new tab)</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="md:hidden divide-y divide-[#d4e4d0]">
                            @foreach($publicItems as $dist)
                                @php
                                    $showContact = $hasVerificationSchema ? (bool) ($dist->contact_public ?? true) : true;
                                @endphp
                                <article class="p-4 space-y-2.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <x-verification-badge variant="public" />
                                        <span class="text-[11px] font-mono tabular-nums text-slate-500">{{ $dist->pincode }}</span>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-[#0c365b]">{{ $dist->business_name }}</h3>
                                        <p class="text-xs text-slate-500">{{ $dist->name }}</p>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        {{ $dist->address }}, {{ $dist->city ?: $dist->taluka }}, {{ $dist->district }}{{ $dist->state ? ', '.$dist->state : '' }}
                                    </p>
                                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                                        <span class="font-mono tabular-nums text-slate-700">{{ ($showContact && $dist->phone) ? $dist->phone : '—' }}</span>
                                        <a href="{{ $dist->directions_url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#1d4ed8] hover:underline">
                                            Directions<span class="sr-only"> (opens in new tab)</span>
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <div class="pt-2">
                {{ $distributors->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
