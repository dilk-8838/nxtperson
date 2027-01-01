@extends('layouts.farmer-app')

@section('title', __('messages.farmer_app.tab_shop') . ' — NxtPerson')

@section('content')
<div class="space-y-6">

    <!-- 1. Agri Shop Header Banner -->
    <div class="bg-[#14532d] rounded-2xl p-5 sm:p-7 text-white border border-[#166534] relative overflow-hidden">
        <div class="relative z-10">
            <div class="inline-flex items-center gap-1.5 bg-emerald-900/60 backdrop-blur-xs text-emerald-200 text-xs font-bold px-3 py-1 rounded-full mb-2">
                <span><x-icon name="store" class="w-4 h-4 inline-block" /></span> Agricultural Inputs Marketplace
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                {{ __('messages.farmer_app.tab_shop') }}
            </h1>
            <p class="text-emerald-100/90 text-xs sm:text-sm mt-1 max-w-xl">
                Order certified seeds, bio-fertilizers, crop protection, and micro-irrigation tools from verified Gujarat distributors.
            </p>

            <!-- Search Bar -->
            <form action="{{ route('farmer.shop') }}" method="GET" class="mt-5 relative max-w-lg">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </span>
                <input aria-label="Q" type="text" 
                       name="q" 
                       value="{{ request('q') }}" 
                       placeholder="Search seeds, pesticides, fertilizers, or brand (e.g. Mahyco, UPL, Neem)..." 
                       class="w-full pl-10 pr-24 py-3 bg-white text-slate-800 placeholder-stone-400 rounded-2xl text-xs sm:text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-400 shadow-inner">
                <button type="submit" class="absolute right-2 top-2 bottom-2 px-4 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition-colors">
                    Search
                </button>
            </form>
        </div>
    </div>

    <!-- 2. Product Categories Filter Chips -->
    <div class="bg-white rounded-2xl p-3 sm:p-4 border border-stone-200/80 shadow-xs">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none text-xs font-bold">
            <a href="{{ route('farmer.shop') }}" 
               class="flex-shrink-0 px-3.5 py-2 rounded-xl transition-all {{ !request('category') ? 'bg-emerald-700 text-white shadow-xs' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                All Products
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('farmer.shop', ['category' => $cat->slug]) }}" 
                   class="flex-shrink-0 px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 {{ request('category') === $cat->slug ? 'bg-emerald-700 text-white shadow-xs' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                    <x-icon :name="$cat->icon ?? 'box'" class="w-4 h-4 inline-block" />
                    <span>{{ $cat->name }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- 3. Local Agricultural Stores Discovery (Section 6.2) -->
    <div id="stores" class="bg-white rounded-3xl p-5 sm:p-6 border border-stone-200/90 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="store" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                    {{ __('messages.farmer_app.local_stores') }}
                </h2>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-stone-500 font-medium">Regional Input Dealers</span>
                <a href="{{ route('distributors.index') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline whitespace-nowrap">
                    Find Local Agro Stores →
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            @foreach($stores as $store)
                <div class="p-4 bg-stone-50/70 border border-stone-200 rounded-2xl flex flex-col justify-between hover:border-emerald-400 hover:shadow-xs transition-all">
                    <div>
                        <div class="flex items-center justify-between gap-1 mb-1">
                            <span class="text-[9px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-full uppercase">
                                {{ $store->district }}
                            </span>
                            <span class="text-[9px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.5 rounded">
                                Demo Partner
                            </span>
                        </div>
                        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 mt-1 leading-snug">
                            {{ $store->business_name }}
                        </h3>
                        <p class="text-[11px] text-stone-500 mt-1 line-clamp-2">
                            <x-icon name="map-pin" class="w-4 h-4 inline-block" /> {{ $store->address }}
                        </p>
                        <div class="text-[11px] text-stone-600 mt-2 font-medium">
                            <x-icon name="phone" class="w-4 h-4 inline-block" /> {{ $store->phone }}
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-stone-200/60 flex items-center justify-between gap-2">
                        <a href="{{ route('farmer.shop.store', $store) }}" 
                           class="flex-1 py-1.5 text-center bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs font-bold transition-colors">
                            {{ __('messages.farmer_app.view_store') }}
                        </a>
                        <a href="tel:{{ $store->phone }}" 
                           class="p-1.5 px-2.5 bg-stone-200 hover:bg-stone-300 text-stone-700 rounded-xl text-xs font-bold"
                           title="{{ __('messages.farmer_app.call_store') }}">
                            <x-icon name="phone" class="w-4 h-4 inline-block" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 4. Recommended Products for Farmer's Crops (if available) -->
    @if($recommendedProducts->isNotEmpty() && !request('q') && !request('category'))
        <div class="bg-emerald-50/50 rounded-3xl p-5 sm:p-6 border border-emerald-200/70 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-base"><x-icon name="star" class="w-5 h-5 inline-block" /></span>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                        Personalized for Your Farm Crops
                    </h2>
                </div>
                <span class="text-xs text-emerald-800 font-bold">Crop Matched</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                @foreach($recommendedProducts as $product)
                    <div class="bg-white rounded-2xl p-3.5 border border-emerald-200/80 shadow-xs flex flex-col justify-between hover:border-emerald-400 transition-colors">
                        <div>
                            @if($product->brand_name)
                            <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-1.5 py-0.5 rounded">
                                {{ $product->brand_name }}
                            </span>
                            @endif
                            <a href="{{ route('farmer.shop.product', $product) }}" class="block">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 mt-1 line-clamp-2 hover:text-emerald-800">
                                    {{ $product->name }}
                                </h3>
                            </a>
                            <div class="text-[10px] text-stone-500 mt-0.5">
                                Size: {{ $product->package_size ?? '1 Unit' }}
                            </div>
                        </div>
                        <div class="mt-3 pt-2 border-t border-stone-100 flex items-center justify-between gap-2">
                            @if($product->hasAuthoritativePrice())
                                <span class="text-xs sm:text-sm font-extrabold text-emerald-800">₹{{ number_format((float) $product->unit_price, 2) }}</span>
                                <form action="{{ route('farmer.cart.add', $product) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold transition-all active:scale-95">
                                        + Cart
                                    </button>
                                </form>
                            @else
                                <span class="text-[11px] font-bold text-amber-800">{{ __('messages.farmer_app.price_on_request') }}</span>
                                <a href="{{ route('contact.index', ['product' => $product->name]) }}" class="px-2.5 py-1 bg-stone-100 hover:bg-stone-200 text-slate-800 rounded-lg text-[11px] font-bold transition-colors">
                                    {{ __('messages.farmer_app.product_enquiry') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 5. All Agricultural Products Grid -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-stone-200/90 shadow-xs space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                All Agricultural Products ({{ $products->total() }})
            </h2>
            <a href="{{ route('farmer.cart') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:text-emerald-800">
                <span><x-icon name="shopping-cart" class="w-4 h-4 inline-block" /> View Cart</span>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 sm:gap-4">
            @forelse($products as $product)
                <div class="border border-stone-200 rounded-2xl p-3.5 bg-stone-50/50 flex flex-col justify-between hover:border-emerald-400 hover:bg-white hover:shadow-xs transition-all duration-150">
                    <div>
                        <!-- Category / Brand Tag -->
                        <div class="flex items-center justify-between gap-1 mb-1">
                            @if($product->brand_name)
                            <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-1.5 py-0.5 rounded truncate max-w-[100px]">
                                {{ $product->brand_name }}
                            </span>
                            @endif
                            @if($product->is_available)
                                <span class="text-[9px] text-emerald-700 font-bold">In Stock</span>
                            @endif
                        </div>

                        <!-- Product Name -->
                        <a href="{{ route('farmer.shop.product', $product) }}" class="block">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900 hover:text-emerald-800 line-clamp-2 leading-snug">
                                {{ $product->name }}
                            </h3>
                        </a>

                        @if($product->active_ingredient)
                            <div class="text-[10px] text-stone-500 mt-1 line-clamp-1 italic">
                                {{ $product->active_ingredient }}
                            </div>
                        @endif

                        <div class="text-[10px] text-stone-500 mt-0.5">
                            Pkg: {{ $product->package_size ?? 'Standard' }}
                        </div>
                    </div>

                    <!-- Price & Add to Cart -->
                    <div class="mt-4 pt-2.5 border-t border-stone-200/60 flex items-center justify-between gap-2">
                        @if($product->hasAuthoritativePrice())
                            <div>
                                <span class="text-xs sm:text-sm font-extrabold text-emerald-800">
                                    ₹{{ number_format((float) $product->unit_price, 2) }}
                                </span>
                                <span class="text-[10px] text-stone-500 block -mt-1">MRP</span>
                            </div>

                            <form action="{{ route('farmer.cart.add', $product) }}" method="POST">
                                @csrf
                                <button type="submit" 
                                        class="px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 active:scale-95 text-white font-bold rounded-xl text-xs transition-all flex items-center gap-1 shadow-2xs">
                                    <span><x-icon name="shopping-cart" class="w-4 h-4 inline-block" /></span>
                                    <span>Add</span>
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] font-bold text-amber-800">{{ __('messages.farmer_app.price_on_request') }}</span>
                            <a href="{{ route('contact.index', ['product' => $product->name]) }}"
                               class="px-2.5 py-1.5 bg-stone-100 hover:bg-stone-200 text-slate-800 font-bold rounded-xl text-[11px] transition-colors">
                                {{ __('messages.farmer_app.product_enquiry') }}
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-8 text-xs text-stone-500">
                    No products matched your search or category filter.
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-3">
            {{ $products->links() }}
        </div>
    </div>

</div>
@endsection

