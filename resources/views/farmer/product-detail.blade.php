@extends('layouts.farmer-app')

@section('title', $product->name . ' — Agri Shop NxtPerson')

@section('content')
<div class="max-w-4xl mx-auto py-2 sm:py-4 space-y-5">

    <!-- Back Navigation -->
    <div>
        <a href="{{ route('farmer.shop') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-600 hover:text-emerald-700 bg-white px-3 py-1.5 rounded-xl border border-stone-200">
            ← Back to Agri Shop
        </a>
    </div>

    <!-- Product Main Card -->
    <div class="bg-white rounded-3xl p-5 sm:p-8 border border-stone-200/90 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
        
        <!-- Product Image Placeholder / Visual -->
        <div class="bg-stone-50 rounded-2xl p-8 border border-stone-200 flex flex-col items-center justify-center text-center">
            <div class="w-32 h-32 sm:w-40 sm:h-40 rounded-3xl bg-emerald-50 text-emerald-800 flex items-center justify-center text-6xl shadow-inner mb-4">
                <x-icon name="leaf" class="w-4 h-4 inline-block" />
            </div>
            @if($product->brand_name)
            <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-3 py-1 rounded-full">
                {{ $product->brand_name }}
            </span>
            @endif
            @if($product->active_ingredient)
                <p class="text-xs text-stone-500 mt-2 italic max-w-xs">
                    {{ $product->active_ingredient }}
                </p>
            @endif
        </div>

        <!-- Details & Add to Cart -->
        <div class="flex flex-col justify-between space-y-4">
            <div>
                <div class="flex items-center justify-between gap-2 mb-1">
                    <span class="text-xs font-bold text-stone-500 uppercase tracking-wider">
                        {{ ucfirst(str_replace('-', ' ', $product->category_slug)) }}
                    </span>
                    @if($product->is_available)
                        <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                            <x-icon name="check-circle" class="w-4 h-4 inline-block" /> In Stock
                        </span>
                    @endif
                </div>

                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-snug">
                    {{ $product->name }}
                </h1>

                <!-- Price -->
                <div class="mt-3 flex items-baseline gap-2">
                    @if($product->hasAuthoritativePrice())
                        <span class="text-2xl sm:text-3xl font-extrabold text-emerald-800">
                            ₹{{ number_format((float) $product->unit_price, 2) }}
                        </span>
                        <span class="text-xs text-stone-500">inclusive of all agri taxes</span>
                    @else
                        <span class="text-lg sm:text-xl font-extrabold text-amber-800">
                            {{ __('messages.farmer_app.price_on_request') }}
                        </span>
                    @endif
                </div>
                @if(!empty($product->price_guide))
                    <p class="text-[11px] text-stone-500 mt-1">{{ $product->price_guide }}</p>
                @endif

                <div class="text-xs text-stone-500 mt-1">
                    Standard Pack: <strong class="text-stone-800">{{ $product->package_size ?? '1 Unit' }}</strong>
                </div>

                <!-- Description -->
                <p class="text-xs sm:text-sm text-stone-700 mt-4 leading-relaxed">
                    {{ $product->description }}
                </p>

                <!-- Target Crops -->
                @if(!empty($product->target_crops))
                    <div class="mt-4 pt-4 border-t border-stone-100">
                        <span class="text-xs font-bold text-stone-700 block mb-1.5">Target Crops:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($product->target_crops as $tc)
                                <span class="text-xs bg-emerald-50 text-emerald-800 font-bold px-2.5 py-0.5 rounded-full capitalize">
                                    {{ $tc }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Add to Cart Form -->
            @if($product->hasAuthoritativePrice())
                <form action="{{ route('farmer.cart.add', $product) }}" method="POST" class="pt-4 border-t border-stone-200">
                    @csrf
                    <div class="flex items-center gap-3">
                        <div class="w-24">
                            <label class="block text-[10px] font-bold text-stone-500 uppercase mb-0.5">Quantity</label>
                            <input aria-label="Quantity" type="number" name="quantity" value="{{ $product->minimumOrderUnits() }}" min="{{ $product->minimumOrderUnits() }}" max="{{ max(50, $product->minimumOrderUnits()) }}" class="w-full px-3 py-2 border border-stone-200 rounded-xl text-center text-sm font-bold bg-stone-50">
                        </div>
                        <button type="submit" class="flex-1 py-3 bg-emerald-700 hover:bg-emerald-800 active:scale-98 text-white font-extrabold text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2 mt-3.5">
                            <span><x-icon name="shopping-cart" class="w-4 h-4 inline-block" /></span>
                            <span>{{ __('messages.farmer_app.add_to_cart') }}</span>
                        </button>
                    </div>
                    @if($product->minimumOrderUnits() > 1)
                        <p class="text-[11px] font-semibold text-stone-600 mt-2">{{ __('messages.farmer_app.minimum_order_label', ['minimum' => $product->minimumOrderUnits()]) }}</p>
                    @endif
                </form>
            @else
                <div class="pt-4 border-t border-stone-200 space-y-2.5">
                    <p class="text-xs text-amber-800 font-semibold" role="note">{{ __('messages.farmer_app.price_unavailable') }}</p>
                    <a href="{{ route('contact.index', ['product' => $product->name]) }}" class="w-full py-3 bg-[#0c365b] hover:bg-[#082640] text-white font-extrabold text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                        <span>{{ __('messages.farmer_app.product_enquiry') }}</span>
                    </a>
                </div>
            @endif

        </div>

    </div>

    <!-- Specifications, Usage & Safety -->
    <div class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        <h2 class="text-base font-extrabold text-slate-900 border-b border-stone-100 pb-2">
            Usage Instructions & Guidelines
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs sm:text-sm">
            <div class="bg-stone-50 rounded-2xl p-4 border border-stone-200">
                <span class="font-bold text-slate-900 block mb-1"><x-icon name="file-text" class="w-4 h-4 inline-block" /> Specifications & Dose</span>
                <p class="text-stone-700 leading-relaxed">
                    {{ $product->specifications ?: 'Consult manufacturer label for recommended water dilution ratio and foliar spray equipment.' }}
                </p>
                @if($product->usage_instructions)
                    <p class="text-stone-700 mt-2 leading-relaxed">
                        {{ $product->usage_instructions }}
                    </p>
                @endif
            </div>

            <div class="bg-stone-50 rounded-2xl p-4 border border-stone-200">
                <span class="font-bold text-slate-900 block mb-1"><x-icon name="info" class="w-4 h-4 inline-block" /> Safety & Storage Guidance</span>
                <p class="text-stone-700 leading-relaxed">
                    {{ $product->safety_guidelines ?: 'Keep in original packaging away from children and livestock. Store in cool, dry place. Wash hands thoroughly after application.' }}
                </p>
            </div>
        </div>
    </div>

    <!-- Verified Product Ratings & Farmer Field Reviews -->
    <x-verified-rating-summary :reputation="$productReputation" title="Verified Farmer Field Reviews & Ratings" entity-type="product" />

    <!-- Related Products -->
    @if($relatedProducts->isNotEmpty())
        <div class="bg-white rounded-3xl p-5 border border-stone-200/90 shadow-sm space-y-3">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                Related Agricultural Inputs
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($relatedProducts as $rel)
                    <div class="border border-stone-200 rounded-2xl p-3 bg-stone-50/50 flex flex-col justify-between">
                        <div>
                            @if($rel->brand_name)
                            <span class="text-[9px] font-bold text-emerald-800 uppercase bg-emerald-100 px-1.5 py-0.2 rounded">
                                {{ $rel->brand_name }}
                            </span>
                            @endif
                            <a href="{{ route('farmer.shop.product', $rel) }}" class="block">
                                <h3 class="text-xs font-bold text-slate-900 mt-1 line-clamp-2 hover:text-emerald-800">
                                    {{ $rel->name }}
                                </h3>
                            </a>
                        </div>
                        <div class="mt-2 pt-2 border-t border-stone-200 flex items-center justify-between gap-1">
                            @if($rel->hasAuthoritativePrice())
                                <span class="text-xs font-extrabold text-emerald-800">₹{{ number_format((float) $rel->unit_price, 2) }}</span>
                            @else
                                <span class="text-[10px] font-bold text-amber-800">{{ __('messages.farmer_app.price_on_request') }}</span>
                            @endif
                            <a href="{{ route('farmer.shop.product', $rel) }}" class="text-[11px] font-bold text-emerald-700 hover:text-emerald-800">
                                View →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection

