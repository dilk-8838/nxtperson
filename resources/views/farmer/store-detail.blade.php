@extends('layouts.farmer-app')

@section('title', $distributor->business_name . ' — Agricultural Store Profile')

@section('content')
<div class="max-w-4xl mx-auto py-2 sm:py-4 space-y-5">

    <!-- Back Navigation -->
    <div>
        <a href="{{ route('farmer.shop') }}#stores" class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-600 hover:text-emerald-700 bg-white px-3 py-1.5 rounded-xl border border-stone-200">
            ← Back to Local Stores
        </a>
    </div>

    <!-- Store Profile Hero Card -->
    <div class="bg-gradient-to-r from-emerald-800 to-teal-900 rounded-3xl p-5 sm:p-8 text-white shadow-md relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="bg-emerald-950/80 text-emerald-200 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                        Licensed Agro Dealer
                    </span>
                    <span class="bg-amber-400 text-amber-950 text-xs font-extrabold px-2.5 py-0.5 rounded-full">
                        {{ __('messages.farmer_app.demo_store_badge') }}
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    {{ $distributor->business_name }}
                </h1>
                <p class="text-emerald-100/90 text-xs sm:text-sm mt-1">
                    Operated by {{ $distributor->name }} • License: <span class="font-mono text-emerald-200">{{ $distributor->license_number }}</span>
                </p>
                <div class="text-xs text-emerald-200/90 mt-2 flex items-center gap-1">
                    <span><x-icon name="map-pin" class="w-4 h-4 inline-block" /></span> {{ $distributor->address }}, {{ $distributor->taluka }}, {{ $distributor->district }} - {{ $distributor->pincode }}
                </div>
            </div>

            <!-- Contact Buttons -->
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="tel:{{ $distributor->phone }}" 
                   class="px-5 py-2.5 bg-white text-emerald-900 hover:bg-emerald-50 active:scale-95 font-extrabold text-xs sm:text-sm rounded-xl shadow-md transition-all flex items-center gap-2">
                    <span><x-icon name="phone" class="w-4 h-4 inline-block" /></span> Call Store
                </a>
                @if($distributor->whatsapp)
                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $distributor->whatsapp) }}" target="_blank"
                       class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs sm:text-sm rounded-xl shadow-md transition-all flex items-center gap-1.5">
                        <span><x-icon name="chat" class="w-4 h-4 inline-block" /></span> WhatsApp
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- Verified Store Commercial Reputation -->
    <x-verified-rating-summary :reputation="$storeReputation" title="Verified Store Commercial Reputation &amp; Service Ratings" entity-type="supplier" />

    <!-- Store Products & Stock -->
    <div class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-stone-100">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                    Products Available at this Store ({{ $distributor->products->count() }})
                </h2>
                <p class="text-xs text-stone-500">Pick up in store or request farm-gate delivery via NxtPerson checkout.</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 sm:gap-4">
            @forelse($distributor->products as $product)
                <div class="border border-stone-200 rounded-2xl p-3.5 bg-stone-50/50 flex flex-col justify-between hover:border-emerald-400 hover:bg-white transition-all">
                    <div>
                        @if($product->brand_name)
                        <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-1.5 py-0.2 rounded">
                            {{ $product->brand_name }}
                        </span>
                        @endif
                        <a href="{{ route('farmer.shop.product', $product) }}" class="block">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900 mt-1 line-clamp-2 hover:text-emerald-800">
                                {{ $product->name }}
                            </h3>
                        </a>
                        <div class="text-[10px] text-stone-500 mt-0.5">
                            Pkg: {{ $product->package_size ?? '1 Unit' }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-t border-stone-200 flex items-center justify-between gap-2">
                        @if($product->hasAuthoritativePrice())
                            <span class="text-xs sm:text-sm font-extrabold text-emerald-800">₹{{ number_format((float) $product->unit_price, 2) }}</span>
                            <form action="{{ route('farmer.cart.add', $product) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 bg-emerald-700 text-white rounded-lg text-xs font-bold hover:bg-emerald-800">
                                    + Cart
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] font-bold text-amber-800">{{ __('messages.farmer_app.price_on_request') }}</span>
                            <a href="{{ route('contact.index', ['product' => $product->name]) }}" class="px-2 py-1 bg-stone-100 text-slate-800 rounded-lg text-[10px] font-bold hover:bg-stone-200">
                                {{ __('messages.farmer_app.product_enquiry') }}
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-8 text-xs text-stone-500">
                    No active product inventory is currently linked to this distributor branch.
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection

