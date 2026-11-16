@extends('layouts.app')

@section('title', 'Verified Commercial Agricultural Suppliers Directory - NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-12 bg-stone-50 min-h-screen">
    <div class="agri-container space-y-8">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-stone-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
            <span>/</span>
            <a href="{{ route('buyer.marketplace') }}" class="hover:text-emerald-700 transition-colors">Marketplace</a>
            <span>/</span>
            <span class="text-emerald-800 font-semibold">Supplier Directory</span>
        </nav>

        {{-- Hero Header --}}
        <div class="rounded-3xl bg-gradient-to-r from-[#0c365b] via-[#071f37] to-[#051627] text-white p-6 sm:p-10 shadow-md relative overflow-hidden">
            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#00875a]/20 text-[#34d399] border border-[#00875a]/40 mb-3">
                    <x-icon name="check-circle" class="w-4 h-4 inline-block" /> Verified Enterprise Agricultural Sellers
                </span>
                <h1 class="text-2xl sm:text-4xl font-black tracking-tight">
                    Commercial Supplier Directory
                </h1>
                <p class="text-slate-200 text-sm sm:text-base mt-2 leading-relaxed">
                    Browse approved agricultural input manufacturers, bulk seed companies, crop nutrient providers, and machinery distributors verified by the platform administration.
                </p>

                <div class="flex flex-wrap items-center gap-3 mt-6 text-xs text-slate-200">
                    <span class="flex items-center gap-1.5 bg-white/10 backdrop-blur-xs px-3.5 py-1.5 rounded-full border border-white/15 font-semibold">
                        <x-icon name="building" class="w-4 h-4 inline-block" /> <strong>{{ $suppliers->total() }}</strong> Approved Suppliers
                    </span>
                    <span class="flex items-center gap-1.5 bg-white/10 backdrop-blur-xs px-3.5 py-1.5 rounded-full border border-white/15 font-semibold">
                        <x-icon name="shield-check" class="w-4 h-4 inline-block" /> Mandatory GST &amp; Trade Verification
                    </span>
                </div>
            </div>
        </div>

        {{-- Filter & Search Form --}}
        <div class="bg-white rounded-3xl border border-stone-200/80 p-6 shadow-xs">
            <form action="{{ route('suppliers.directory') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                {{-- Keyword Search --}}
                <div class="md:col-span-2">
                    <label for="search" class="block text-xs font-bold text-stone-700 mb-1">Search Suppliers</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-stone-400"><x-icon name="search" class="w-4 h-4 inline-block" /></span>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Search company name, license, or representative..." class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 pl-9 pr-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                    </div>
                </div>

                {{-- Category Filter --}}
                <div>
                    <label for="category" class="block text-xs font-bold text-stone-700 mb-1">Category</label>
                    <select name="category" id="category" class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white cursor-pointer">
                        <option value="">All Categories</option>
                        @foreach($categories as $catKey => $catLabel)
                            <option value="{{ $catKey }}" {{ request('category') === $catKey ? 'selected' : '' }}>{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- District Filter --}}
                <div>
                    <label for="district" class="block text-xs font-bold text-stone-700 mb-1">Operating District</label>
                    <select name="district" id="district" class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white cursor-pointer">
                        <option value="">All Gujarat Districts</option>
                        @foreach($districts as $d)
                            <option value="{{ $d }}" {{ request('district') === $d ? 'selected' : '' }}>{{ $d }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4 flex items-center justify-end gap-3 pt-2">
                    @if(request()->hasAny(['search', 'category', 'district']))
                        <a href="{{ route('suppliers.directory') }}" class="px-4 py-2 text-xs font-semibold text-stone-500 hover:text-stone-800 transition">
                            Reset Filters
                        </a>
                    @endif
                    <button type="submit" class="px-6 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition shadow-xs">
                        Filter Directory
                    </button>
                </div>
            </form>
        </div>

        {{-- Supplier Cards Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($suppliers as $supplier)
                <div class="bg-white rounded-3xl border border-stone-200/80 p-6 shadow-xs hover:shadow-md transition flex flex-col justify-between group">
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 mb-2">
                                    {{ $categories[$supplier->category] ?? ucfirst(str_replace('_', ' ', $supplier->category)) }}
                                </span>
                                <h3 class="text-base font-bold text-stone-900 group-hover:text-emerald-700 transition">
                                    <a href="{{ route('suppliers.directory.show', $supplier->slug) }}">
                                        {{ $supplier->name }}
                                    </a>
                                </h3>
                            </div>
                            <div class="w-10 h-10 rounded-2xl bg-stone-100 flex items-center justify-center text-stone-600 shrink-0">
                                <x-icon name="building" class="w-5 h-5" />
                            </div>
                        </div>

                        <p class="text-xs text-stone-600 line-clamp-3 leading-relaxed">
                            {{ $supplier->description ?: 'Verified commercial agricultural distributor offering certified seeds, fertilizer, and crop nutrients.' }}
                        </p>

                        <div class="space-y-1.5 text-xs text-stone-600 pt-2 border-t border-stone-100">
                            <div class="flex items-center gap-2">
                                <x-icon name="map-pin" class="w-3.5 h-3.5 text-stone-400 shrink-0" />
                                <span>{{ $supplier->district }}, {{ $supplier->state }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-icon name="user" class="w-3.5 h-3.5 text-stone-400 shrink-0" />
                                <span>Rep: {{ $supplier->authorized_representative_name }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-icon name="shield-check" class="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                <span class="font-semibold text-emerald-800">Verified Platform Seller</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-stone-100 flex items-center justify-between">
                        <span class="text-xs font-semibold text-stone-500">
                            {{ $supplier->products_count }} {{ Str::plural('Product', $supplier->products_count) }}
                        </span>
                        <a href="{{ route('suppliers.directory.show', $supplier->slug) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-stone-900 hover:bg-emerald-700 text-white font-bold text-xs transition">
                            <span>View Profile</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 lg:col-span-3 bg-white rounded-3xl border border-dashed border-stone-300 p-12 text-center space-y-3">
                    <x-icon name="building" class="w-12 h-12 text-stone-300 mx-auto" />
                    <h3 class="text-base font-bold text-stone-800">No verified suppliers match your filters</h3>
                    <p class="text-xs text-stone-500 max-w-md mx-auto">
                        Try clearing or adjusting your search parameters, category selections, or district filters to discover suppliers across Gujarat.
                    </p>
                    <a href="{{ route('suppliers.directory') }}" class="inline-block px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold text-xs rounded-xl transition">
                        Reset Filters
                    </a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div>
            {{ $suppliers->links() }}
        </div>
    </div>
</div>
@endsection

