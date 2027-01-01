@extends('layouts.app')

@section('title', $supplierOrganization->name . ' — Verified Supplier Profile - NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-12 bg-stone-50 min-h-screen">
    <div class="agri-container space-y-8">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-stone-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
            <span>/</span>
            <a href="{{ route('buyer.marketplace') }}" class="hover:text-emerald-700 transition-colors">Marketplace</a>
            <span>/</span>
            <a href="{{ route('suppliers.directory') }}" class="hover:text-emerald-700 transition-colors">Suppliers</a>
            <span>/</span>
            <span class="text-emerald-800 font-semibold">{{ $supplierOrganization->name }}</span>
        </nav>

        {{-- Alert notification --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm font-semibold flex items-center gap-2">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-700 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Supplier Header Card --}}
        <div class="bg-white rounded-3xl border border-stone-200/80 p-6 sm:p-10 shadow-xs relative overflow-hidden">
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-6">
                <div class="space-y-4 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                            {{ ucfirst(str_replace('_', ' ', $supplierOrganization->category)) }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 flex items-center gap-1">
                            <x-icon name="shield-check" class="w-3.5 h-3.5" /> Verified Supplier
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black text-stone-900 tracking-tight">
                        {{ $supplierOrganization->name }}
                    </h1>

                    <p class="text-stone-600 text-sm leading-relaxed">
                        {{ $supplierOrganization->description ?: 'Verified commercial agricultural supplier operating within the state of Gujarat, registered for platform trade transactions.' }}
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-stone-100 text-xs text-stone-700">
                        <div class="flex items-center gap-2">
                            <x-icon name="map-pin" class="w-4 h-4 text-stone-500 shrink-0" />
                            <div>
                                <span class="text-[10px] text-stone-500 block uppercase font-semibold">Location</span>
                                <strong>{{ $supplierOrganization->district }}, {{ $supplierOrganization->state }}</strong>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <x-icon name="user" class="w-4 h-4 text-stone-500 shrink-0" />
                            <div>
                                <span class="text-[10px] text-stone-500 block uppercase font-semibold">Authorized Representative</span>
                                <strong>{{ $supplierOrganization->authorized_representative_name }}</strong>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <x-icon name="check-circle" class="w-4 h-4 text-emerald-700 shrink-0" />
                            <div>
                                <span class="text-[10px] text-stone-500 block uppercase font-semibold">Compliance</span>
                                <strong>GST &amp; License Verified</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Panel --}}
                <div class="shrink-0 flex flex-col gap-3 sm:w-64">
                    <a href="#enquiry-form" class="w-full text-center py-2.5 px-4 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition shadow-xs">
                        Send Commercial Enquiry
                    </a>
                    <a href="{{ route('rfqs.create') }}" class="w-full text-center py-2.5 px-4 bg-stone-900 hover:bg-stone-800 text-white font-bold rounded-xl text-xs transition">
                        Create Targeted RFQ &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Main Grid: Catalog + Enquiry Form --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Product Catalog Column (2 Cols) --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-black text-stone-900 tracking-tight">Authorized Product Catalog</h2>
                        <p class="text-xs text-stone-500">Commercial agricultural inputs available directly from this verified supplier</p>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full bg-stone-100 text-stone-700">
                        {{ $products->total() }} Products
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse($products as $product)
                        <div class="bg-white rounded-3xl border border-stone-200/80 p-5 shadow-xs hover:shadow-md transition flex flex-col justify-between">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">
                                            {{ $product->category->name ?? 'Agri Input' }}
                                        </span>
                                        <h3 class="text-sm font-bold text-stone-900 mt-0.5">
                                            {{ $product->name }}
                                        </h3>
                                    </div>
                                    @if($product->brand_name)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-stone-100 text-stone-700 shrink-0">
                                            {{ $product->brand_name }}
                                        </span>
                                    @endif
                                </div>

                                <p class="text-xs text-stone-600 line-clamp-2 leading-relaxed">
                                    {{ $product->description }}
                                </p>

                                <div class="pt-2 border-t border-stone-100 flex items-center justify-between text-xs">
                                    <div>
                                        <span class="text-[10px] text-stone-500 block">Unit Price</span>
                                        <strong class="text-stone-900 font-bold">
                                            @if($product->unit_price)
                                                ₹{{ number_format((float)$product->unit_price, 2) }} <span class="text-[10px] font-normal text-stone-500">/ {{ $product->unit ?? 'unit' }}</span>
                                            @else
                                                Price on Enquiry
                                            @endif
                                        </strong>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-[10px] text-stone-500 block">Available Stock</span>
                                        <span class="font-semibold text-stone-700">{{ number_format((float)$product->stock_quantity, 0) }} {{ $product->unit ?? 'units' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-stone-100 flex items-center gap-2">
                                <a href="{{ route('products.show', $product->slug) }}" class="flex-1 text-center py-1.5 px-3 bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold text-xs rounded-xl transition">
                                    Details
                                </a>
                                <a href="{{ route('rfqs.create') }}?product_id={{ $product->id }}" class="flex-1 text-center py-1.5 px-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl transition">
                                    Request Quote
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="sm:col-span-2 bg-white rounded-3xl border border-dashed border-stone-300 p-8 text-center space-y-2">
                            <x-icon name="package" class="w-8 h-8 text-stone-300 mx-auto" />
                            <p class="text-xs text-stone-500">No active products currently published by this supplier organization.</p>
                        </div>
                    @endforelse
                </div>

                <div>
                    {{ $products->links() }}
                </div>
            </div>

            {{-- Enquiry Form Column (1 Col) --}}
            <div class="lg:col-span-1">
                <div id="enquiry-form" class="bg-white rounded-3xl border border-stone-200/80 p-6 shadow-xs sticky top-8 space-y-5">
                    <div class="flex items-center gap-2 pb-3 border-b border-stone-100">
                        <x-icon name="mail" class="w-5 h-5 text-emerald-700" />
                        <div>
                            <h3 class="text-sm font-bold text-stone-900">Send Commercial Enquiry</h3>
                            <p class="text-[11px] text-stone-500">Direct message to supplier team</p>
                        </div>
                    </div>

                    @auth
                        <form action="{{ route('suppliers.enquiries.store', $supplierOrganization->slug) }}" method="POST" class="space-y-4">
                            @csrf

                            {{-- Product association --}}
                            <div>
                                <label for="product_id" class="block text-xs font-bold text-stone-700 mb-1">Specific Product (Optional)</label>
                                <select name="product_id" id="product_id" class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white cursor-pointer">
                                    <option value="">General Trade Enquiry</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}" {{ old('product_id') == $p->id ? 'selected' : '' }}>
                                            {{ $p->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Subject --}}
                            <div>
                                <label for="subject" class="block text-xs font-bold text-stone-700 mb-1">Subject</label>
                                <input type="text" name="subject" id="subject" value="{{ old('subject') }}" required placeholder="e.g. Bulk order pricing for certified seeds" class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                                @error('subject')
                                    <span class="text-[11px] text-rose-700 font-semibold">{{ $message }}</span>
                                @enderror
                            </div>

                            {{-- Target Quantity & Unit --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="target_quantity" class="block text-xs font-bold text-stone-700 mb-1">Target Volume</label>
                                    <input type="number" step="0.01" min="0.01" name="target_quantity" id="target_quantity" value="{{ old('target_quantity') }}" placeholder="e.g. 50" class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                                </div>
                                <div>
                                    <label for="target_unit" class="block text-xs font-bold text-stone-700 mb-1">Unit</label>
                                    <input type="text" name="target_unit" id="target_unit" value="{{ old('target_unit', 'units') }}" placeholder="bags, litres..." class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                                </div>
                            </div>

                            {{-- Message --}}
                            <div>
                                <label for="message" class="block text-xs font-bold text-stone-700 mb-1">Commercial Specifications / Message</label>
                                <textarea name="message" id="message" rows="4" required placeholder="Specify delivery timeline, delivery district, test requirements, or terms..." class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">{{ old('message') }}</textarea>
                                @error('message')
                                    <span class="text-[11px] text-rose-700 font-semibold">{{ $message }}</span>
                                @enderror
                            </div>

                            <button type="submit" class="w-full py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition shadow-xs">
                                Submit Trade Enquiry
                            </button>
                        </form>
                    @else
                        <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200 text-center space-y-3">
                            <p class="text-xs text-stone-600 leading-relaxed">
                                Please sign in with your verified buyer or business account to submit commercial enquiries.
                            </p>
                            <a href="{{ route('login') }}" class="inline-block px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition">
                                Sign In to Enquire
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

