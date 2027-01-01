@extends('layouts.dashboard')

@section('title', "Edit Product — {$product->name}")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $product->name }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ $organization->name }}</p>
@endsection

@section('dashboard-content')
<div class="max-w-3xl space-y-5">
    <x-dashboard.page-header
        title="Edit Product & Stock Level"
        :status="$product->isAvailable() ? 'Active in Stock' : 'Inactive / Out of Stock'"
        :status-tone="$product->isAvailable() ? 'active' : 'inactive'"
        :context="$product->name . ' • ' . $organization->name"
        :breadcrumbs="[
            ['label' => 'Inventory', 'url' => route('supplier.products.index')],
            ['label' => $product->name],
        ]">
        <x-slot:actions>
            <a href="{{ route('supplier.products.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Back to Inventory
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        <div class="bg-white rounded-2xl p-6 sm:p-8 shadow-xs border border-[#e3e5e8]">
            <form action="{{ route('supplier.products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Product Name & Brand -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Product Name <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Product Name" type="text" name="name" value="{{ old('name', $product->name) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Brand Name
                        </label>
                        <input aria-label="Brand Name" type="text" name="brand_name" value="{{ old('brand_name', $product->brand_name) }}"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Category & Unit -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Category <span class="text-red-500">*</span>
                        </label>
                        <select aria-label="Category" name="category_slug" required class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ old('category_slug', $product->category_slug) === $cat->slug ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Sales Unit <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Sales Unit" type="text" name="unit" value="{{ old('unit', $product->unit) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Price & Stock -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Unit Price before GST (₹)
                        </label>
                        <input aria-label="Unit Price before GST (₹)" type="number" step="0.01" min="0.01" name="unit_price" value="{{ old('unit_price', $product->unit_price) }}"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                        <p class="text-[11px] text-stone-500 mt-1">{{ __('messages.farmer_app.price_optional_hint') }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Min Order Qty <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Min Order Qty" type="number" step="1" name="min_order_quantity" value="{{ old('min_order_quantity', $product->min_order_quantity) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Current Stock Quantity <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Current Stock Quantity" type="number" step="1" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Description & Specs -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Description <span class="text-red-500">*</span>
                    </label>
                    <textarea aria-label="Description" name="description" rows="3" required class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">{{ old('description', $product->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Specifications
                    </label>
                    <textarea aria-label="Specifications" name="specifications" rows="2" class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">{{ old('specifications', $product->specifications) }}</textarea>
                </div>

                <!-- Availability toggle -->
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_available" value="1" id="is_available" {{ old('is_available', $product->is_available) ? 'checked' : '' }}
                           class="w-4 h-4 rounded text-emerald-700 focus:ring-emerald-500 border-stone-300">
                    <label for="is_available" class="text-xs font-bold text-stone-800">
                        Mark product as available for purchase and procurement requests
                    </label>
                </div>

                <div class="flex items-center justify-between pt-6 border-t border-stone-200">
                    <a href="{{ route('supplier.products.index') }}" class="px-5 py-2.5 rounded-xl border border-stone-300 text-stone-700 font-bold text-xs hover:bg-stone-100">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#00875a] hover:bg-[#00704a] text-white font-bold text-xs shadow-md transition-all">
                        Update Product
                    </button>
                </div>
            </form>
        </div>
</div>
@endsection
