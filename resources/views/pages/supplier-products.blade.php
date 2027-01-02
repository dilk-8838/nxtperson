@extends('layouts.dashboard')

@section('title', "Product Catalogue & Inventory — {$organization->name}")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $organization->name }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Catalogue &amp; Inventory</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Agricultural Inputs Catalogue & Inventory"
        :context="'Manage certified hybrid seeds, micronutrients, fertilizers, crop protection, and agricultural machinery stock for ' . $organization->name . '.'"
        :breadcrumbs="[
            ['label' => 'Supplier Dashboard', 'url' => route('supplier.dashboard')],
            ['label' => 'Catalogue & Inventory'],
        ]">
        <x-slot:actions>
            <a href="{{ route('supplier.dashboard') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Supplier Dashboard
            </a>
            <a href="{{ route('supplier.products.create') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#00875a] hover:bg-[#00704a] text-white font-semibold text-[12px]">
                + Add New Product
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        <!-- KPI Grid -->
        <div class="grid grid-cols-1 min-[420px]:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-stone-500 text-xs font-bold uppercase tracking-wider block">Total SKUs</span>
                <div class="text-2xl font-black text-[#0c365b] mt-1">{{ number_format($stats['total_products']) }}</div>
                <span class="text-[11px] text-stone-500">Active catalog listings</span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-stone-500 text-xs font-bold uppercase tracking-wider block">In Stock</span>
                <div class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($stats['in_stock']) }}</div>
                <span class="text-[11px] text-emerald-700">Ready for procurement</span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-stone-500 text-xs font-bold uppercase tracking-wider block">Low / Out of Stock</span>
                <div class="text-2xl font-black text-amber-700 mt-1">{{ number_format($stats['out_of_stock']) }}</div>
                <span class="text-[11px] text-amber-700">Requires stock replenishment</span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-xs">
                <span class="text-stone-500 text-xs font-bold uppercase tracking-wider block">Total Inventory Value</span>
                <div class="text-2xl font-black text-[#0c365b] mt-1">₹{{ number_format((float)$stats['total_stock_value'], 2) }}</div>
                <span class="text-[11px] text-stone-500">Persisted valuation</span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-2xl p-4 border border-stone-200 mb-6">
            <form action="{{ route('supplier.products.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <input aria-label="Search by name or brand..." type="text" name="search" value="{{ request('search') }}" placeholder="Search by name or brand..."
                           class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-1 focus:ring-emerald-600">
                </div>
                <div>
                    <select aria-label="Category" name="category" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-1 focus:ring-emerald-600">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select aria-label="Status" name="status" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-1 focus:ring-emerald-600">
                        <option value="">All Inventory Status</option>
                        <option value="in_stock" {{ request('status') === 'in_stock' ? 'selected' : '' }}>In Stock Only</option>
                        <option value="out_of_stock" {{ request('status') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock / Inactive</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-[#0c365b] text-white font-bold text-xs rounded-xl hover:bg-[#08223a]">
                        Filter
                    </button>
                    <a href="{{ route('supplier.products.index') }}" class="px-3 py-2 bg-stone-100 text-stone-600 font-bold text-xs rounded-xl hover:bg-stone-200">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Products Table -->
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
            @if($products->isEmpty())
                <div class="py-16 text-center">
                    <span class="text-4xl block mb-2"><x-icon name="box" class="w-10 h-10 inline-block" /></span>
                    <h3 class="text-sm font-bold text-stone-800">No products found in supplier inventory</h3>
                    <p class="text-xs text-stone-500 mt-1 max-w-sm mx-auto">
                        Add hybrid seeds, fertilizers, chemicals, or equipment to make them visible to verified buyers.
                    </p>
                    <a href="{{ route('supplier.products.create') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-[#00875a] text-white text-xs font-bold hover:bg-[#00704a]">
                        + Add First Product
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-stone-50 border-b border-stone-200 text-stone-600 font-bold uppercase tracking-wider text-[10px]">
                                <th class="py-3.5 px-4">Product Details</th>
                                <th class="py-3.5 px-4">Category</th>
                                <th class="py-3.5 px-4">Unit Price</th>
                                <th class="py-3.5 px-4">Min Order</th>
                                <th class="py-3.5 px-4">Stock Level</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 text-stone-800">
                            @foreach($products as $prod)
                                <tr class="hover:bg-stone-50/60 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-[#0c365b]">{{ $prod->name }}</div>
                                        <div class="text-[11px] text-stone-500 font-mono">
                                            {{ $prod->brand_name ?? $organization->name }} • Size: {{ $prod->package_size ?? $prod->unit }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-700">
                                            {{ $prod->category->name ?? ucfirst($prod->category_slug) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 font-black text-stone-900">
                                        @if($prod->hasAuthoritativePrice())
                                            ₹{{ number_format((float) $prod->unit_price, 2) }} <span class="font-normal text-[10px] text-stone-500">/ {{ $prod->unit }}</span>
                                        @else
                                            <span class="text-amber-800 font-bold text-xs">{{ __('messages.farmer_app.price_on_request') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-stone-700">
                                        {{ number_format((float)($prod->min_order_quantity ?? 1), 1) }} {{ $prod->unit }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-bold {{ $prod->stock_quantity > 10 ? 'text-emerald-700' : 'text-amber-700 font-black' }}">
                                            {{ number_format((float)$prod->stock_quantity, 1) }} {{ $prod->unit }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($prod->isAvailable())
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                Active (In Stock)
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-200 text-stone-700">
                                                Unavailable
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right space-x-2">
                                        <a href="{{ route('supplier.products.edit', $prod->id) }}" class="font-bold text-emerald-700 hover:text-emerald-900">
                                            Edit
                                        </a>
                                        <form action="{{ route('supplier.products.destroy', $prod->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to deactivate this product?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-bold text-red-600 hover:text-red-800">
                                                Deactivate
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-stone-200">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
</div>
@endsection
