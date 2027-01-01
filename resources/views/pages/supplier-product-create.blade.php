@extends('layouts.dashboard')

@section('title', "Add Agricultural Input Product — {$organization->name}")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $organization->name }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">New Input Product</p>
@endsection

@section('dashboard-content')
<div class="max-w-3xl space-y-5">
    <x-dashboard.page-header
        title="Add Agricultural Input Product"
        :context="'Register seeds, bio-fertilizers, chemicals, or equipment into ' . $organization->name . '\'s verified catalogue.'"
        :breadcrumbs="[
            ['label' => 'Inventory', 'url' => route('supplier.products.index')],
            ['label' => 'New Product'],
        ]">
        <x-slot:actions>
            <a href="{{ route('supplier.products.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Back to Inventory
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        <div class="bg-white rounded-2xl p-6 sm:p-8 shadow-xs border border-[#e3e5e8]">
            <form action="{{ route('supplier.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- Product Name & Brand -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Product Name <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Product Name" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Bio-NPK Granular Fertilizer"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Brand / Manufacturer Name
                        </label>
                        <input aria-label="Brand / Manufacturer Name" type="text" name="brand_name" value="{{ old('brand_name', $organization->name) }}" placeholder="e.g. Kisan Seva Bio"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Category & Unit -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Product Category <span class="text-red-500">*</span>
                        </label>
                        <select aria-label="Product Category" name="category_slug" required class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ old('category_slug') === $cat->slug ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Packaging / Sales Unit <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Packaging / Sales Unit" type="text" name="unit" value="{{ old('unit', 'bag') }}" required placeholder="e.g. 50kg bag, 1L bottle, packet"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Pricing, Min Order & Stock Quantity -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Unit Price before GST (₹)
                        </label>
                        <input aria-label="Unit Price before GST (₹)" type="number" step="0.01" min="0.01" name="unit_price" value="{{ old('unit_price') }}" placeholder="e.g. 850.00"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                        <p class="text-[11px] text-stone-500 mt-1">{{ __('messages.farmer_app.price_optional_hint') }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Min Order Qty <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Min Order Qty" type="number" step="1" name="min_order_quantity" value="{{ old('min_order_quantity', 1) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Initial Stock <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Initial Stock" type="number" step="1" name="stock_quantity" value="{{ old('stock_quantity', 50) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Technical Specs -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Active Ingredients / Technical Content
                        </label>
                        <input aria-label="Active Ingredients / Technical Content" type="text" name="active_ingredient" value="{{ old('active_ingredient') }}" placeholder="e.g. Azotobacter + PSB + KMB"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Pack Size / Dimensions
                        </label>
                        <input aria-label="Pack Size / Dimensions" type="text" name="package_size" value="{{ old('package_size') }}" placeholder="e.g. 50 kg HDPE Bag"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Description & Specifications -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Product Description <span class="text-red-500">*</span>
                    </label>
                    <textarea aria-label="Product Description" name="description" rows="3" required placeholder="Detailed product composition, crop benefits, and agronomic application..."
                              class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Specifications & Dosage Guide
                    </label>
                    <textarea aria-label="Specifications & Dosage Guide" name="specifications" rows="2" placeholder="Recommended dosage, water dilution, or application guidelines..."
                              class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">{{ old('specifications') }}</textarea>
                </div>

                <!-- Product Photo -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Product Packaging Photo
                    </label>
                    <input aria-label="Product Packaging Photo" type="file" name="image" accept="image/*"
                           class="w-full px-4 py-2 rounded-xl border border-stone-300 text-xs">
                </div>

                <div class="flex items-center justify-between pt-6 border-t border-stone-200">
                    <a href="{{ route('supplier.products.index') }}" class="px-5 py-2.5 rounded-xl border border-stone-300 text-stone-700 font-bold text-xs hover:bg-stone-100">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#00875a] hover:bg-[#00704a] text-white font-bold text-xs shadow-md transition-all">
                        Publish Product to Inventory
                    </button>
                </div>
            </form>
        </div>
</div>
@endsection
