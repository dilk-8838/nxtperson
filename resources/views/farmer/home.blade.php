@extends('layouts.farmer-app')

@section('title', 'Farmer Dashboard — NxtPerson')

@section('content')
<div class="space-y-5 sm:space-y-6">

    <!-- 1. Personalized Welcome Card -->
    <div class="bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-800 rounded-3xl p-5 sm:p-7 text-white shadow-md relative overflow-hidden">
        <div class="absolute -right-6 -bottom-6 w-44 h-44 bg-emerald-500/20 rounded-full blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            
            <div>
                <div class="inline-flex items-center gap-1.5 bg-emerald-900/60 backdrop-blur-xs text-emerald-200 text-xs font-bold px-3 py-1 rounded-full mb-2">
                    <span><x-icon name="crop" class="w-4 h-4 inline-block" /></span> NxtPerson Agri Companion
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    {{ __('messages.farmer_app.greeting_prefix') }}, {{ $user->name }}!
                </h1>
                <p class="text-emerald-100/90 text-xs sm:text-sm mt-1 max-w-xl">
                    {{ __('messages.farmer_app.welcome_subtitle') }}
                </p>

                <!-- Contextual Tags -->
                <div class="flex flex-wrap items-center gap-2 mt-3 text-xs">
                    <span class="bg-white/15 px-2.5 py-1 rounded-lg font-medium flex items-center gap-1">
                        <span><x-icon name="map-pin" class="w-4 h-4 inline-block" /></span> {{ $profile->village ?? 'Gondal' }}, {{ $profile->district ?? 'Rajkot' }}
                    </span>
                    <span class="bg-white/15 px-2.5 py-1 rounded-lg font-medium flex items-center gap-1">
                        <span><x-icon name="tractor" class="w-4 h-4 inline-block" /></span> {{ $profile->total_acreage ?? 12.5 }} Acres
                    </span>
                    <span class="bg-white/15 px-2.5 py-1 rounded-lg font-medium flex items-center gap-1">
                        <span><x-icon name="cloud-sun" class="w-4 h-4 inline-block" /></span> {{ ucfirst($profile->irrigation_type ?? 'Drip') }} Irrigation
                    </span>
                </div>
            </div>

            <!-- Weather Widget Mini Summary -->
            @if(isset($weather) && is_array($weather))
                <div class="bg-white/10 backdrop-blur-md rounded-2xl p-3.5 sm:p-4 border border-white/15 min-w-[200px]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-emerald-100">Live Zone Telemetry</span>
                        <span class="text-[10px] bg-emerald-900/80 px-2 py-0.5 rounded-full font-bold text-emerald-200">
                            {{ $weather['zone'] ?? $profile->district ?? 'Rajkot' }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3 mt-2">
                        <span class="text-3xl">@if(!empty($weather['icon'])){{ $weather['icon'] }}@else<x-icon name="sun" class="w-6 h-6 inline-block" />@endif</span>
                        <div>
                            <div class="text-xl font-extrabold">{{ $weather['temperature'] ?? '31°C' }}</div>
                            <div class="text-[11px] text-emerald-100/90">{{ $weather['condition'] ?? 'Clear Agro Sky' }}</div>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-t border-white/10 text-[10px] text-emerald-100 flex items-center justify-between">
                        <span>Humidity: {{ $weather['humidity'] ?? '58%' }}</span>
                        <span class="font-bold text-emerald-200">{{ $weather['spray_window'] ?? 'Ideal Spray Window' }}</span>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <!-- 2. My Crops Horizontal Chip Bar (Personalized) -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs">
        <div class="flex items-center justify-between mb-3 px-1">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="leaf" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                    {{ __('messages.farmer_app.my_crops') }} ({{ $myCrops->count() }})
                </h2>
            </div>
            <a href="{{ route('farmer.crops.select') }}" 
               class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-xl transition-colors">
                <span><x-icon name="gear" class="w-4 h-4 inline-block" /></span> {{ __('messages.farmer_app.manage_crops') }}
            </a>
        </div>

        <!-- Horizontal Scrollable Container -->
        <div class="flex items-center gap-3 overflow-x-auto pb-2 scrollbar-none -mx-1 px-1">
            @foreach($myCrops as $crop)
                <a href="{{ route('farmer.crop-info', ['crop' => $crop->slug]) }}" 
                   class="flex-shrink-0 group flex items-center gap-2.5 bg-stone-50 hover:bg-emerald-50/80 border border-stone-200/80 hover:border-emerald-300 rounded-2xl p-2.5 pr-4 transition-all duration-150">
                    <div class="w-10 h-10 rounded-xl bg-white shadow-xs border border-stone-100 flex items-center justify-center group-hover:scale-110 transition-transform">
                        <x-icon :name="$crop->icon ?? 'leaf'" class="w-5 h-5 text-emerald-600 inline-block" />
                    </div>
                    <div class="flex flex-col">
                        <span class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-emerald-800 transition-colors">
                            {{ $crop->localized_name }}
                        </span>
                        <span class="text-[10px] text-stone-500 font-medium">
                            {{ $crop->mandi_price ?: 'APMC Benchmark' }}
                        </span>
                    </div>
                </a>
            @endforeach

            <!-- Add More Crops Button -->
            <a href="{{ route('farmer.crops.select') }}" 
               class="flex-shrink-0 flex items-center gap-2 bg-dashed border-2 border-dashed border-stone-300 hover:border-emerald-500 hover:bg-emerald-50/50 rounded-2xl p-2.5 px-4 text-xs font-bold text-stone-600 hover:text-emerald-800 transition-all">
                <span class="text-emerald-600 font-extrabold text-base">+</span>
                <span>{{ __('messages.farmer_app.add_crop') }}</span>
            </a>
        </div>
    </div>

    <!-- 3. Prominent Quick Action Cards (6 Core Working Workflows) -->
    <div class="space-y-2">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <span><x-icon name="bolt" class="w-4 h-4 inline-block" /></span> {{ __('messages.farmer_app.quick_actions') }}
            </h2>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            
            <!-- Action 1: Advisory -->
            <a href="{{ route('farmer.advisory') }}" 
               class="bg-white hover:bg-emerald-50/70 border border-stone-200/90 hover:border-emerald-400 rounded-2xl p-3.5 sm:p-4 text-center group transition-all duration-150 shadow-xs flex flex-col items-center justify-between">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform shadow-xs">
                    <x-icon name="microscope" class="w-6 h-6 text-amber-600 inline-block" />
                </div>
                <div class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-800 leading-tight">
                    {{ __('messages.farmer_app.action_advisory') }}
                </div>
                <span class="text-[10px] text-stone-500 mt-1">Diagnosis & Care</span>
            </a>

            <!-- Action 2: Sell Produce -->
            <a href="{{ route('farmer.sell.create') }}" 
               class="bg-white hover:bg-emerald-50/70 border border-stone-200/90 hover:border-emerald-400 rounded-2xl p-3.5 sm:p-4 text-center group transition-all duration-150 shadow-xs flex flex-col items-center justify-between">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform shadow-xs">
                    <x-icon name="box" class="w-4 h-4 inline-block" />
                </div>
                <div class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-800 leading-tight">
                    {{ __('messages.farmer_app.action_sell') }}
                </div>
                <span class="text-[10px] text-stone-500 mt-1">Direct to Buyers</span>
            </a>

            <!-- Action 3: Agri Shop -->
            <a href="{{ route('farmer.shop') }}" 
               class="bg-white hover:bg-emerald-50/70 border border-stone-200/90 hover:border-emerald-400 rounded-2xl p-3.5 sm:p-4 text-center group transition-all duration-150 shadow-xs flex flex-col items-center justify-between">
                <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-700 flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform shadow-xs">
                    <x-icon name="store" class="w-4 h-4 inline-block" />
                </div>
                <div class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-800 leading-tight">
                    {{ __('messages.farmer_app.action_shop') }}
                </div>
                <span class="text-[10px] text-stone-500 mt-1">Seeds & Inputs</span>
            </a>

            <!-- Action 4: Mandi Prices -->
            <a href="{{ route('farmer.crop-info') }}#mandi" 
               class="bg-white hover:bg-emerald-50/70 border border-stone-200/90 hover:border-emerald-400 rounded-2xl p-3.5 sm:p-4 text-center group transition-all duration-150 shadow-xs flex flex-col items-center justify-between">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform shadow-xs">
                    <x-icon name="bar-chart" class="w-4 h-4 inline-block" />
                </div>
                <div class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-800 leading-tight">
                    {{ __('messages.farmer_app.action_mandi') }}
                </div>
                <span class="text-[10px] text-stone-500 mt-1">Live APMC Rates</span>
            </a>

            <!-- Action 5: Krishi Charcha -->
            <a href="{{ route('farmer.charcha.create') }}" 
               class="bg-white hover:bg-emerald-50/70 border border-stone-200/90 hover:border-emerald-400 rounded-2xl p-3.5 sm:p-4 text-center group transition-all duration-150 shadow-xs flex flex-col items-center justify-between">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform shadow-xs">
                    <x-icon name="chat" class="w-4 h-4 inline-block" />
                </div>
                <div class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-800 leading-tight">
                    {{ __('messages.farmer_app.action_charcha') }}
                </div>
                <span class="text-[10px] text-stone-500 mt-1">Ask Agronomists</span>
            </a>

            <!-- Action 6: My Lots -->
            <a href="{{ route('farmer.my-farm') }}#lots" 
               class="bg-white hover:bg-emerald-50/70 border border-stone-200/90 hover:border-emerald-400 rounded-2xl p-3.5 sm:p-4 text-center group transition-all duration-150 shadow-xs flex flex-col items-center justify-between">
                <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-700 flex items-center justify-center text-2xl mb-2 group-hover:scale-110 transition-transform shadow-xs">
                    <x-icon name="file-text" class="w-4 h-4 inline-block" />
                </div>
                <div class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-800 leading-tight">
                    {{ __('messages.farmer_app.action_listings') }}
                </div>
                <span class="text-[10px] text-stone-500 mt-1">Reservations & Sales</span>
            </a>

        </div>
    </div>

    <!-- 4. Mandi Rates for Farmer's Selected Crops -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs">
        <div class="flex items-center justify-between mb-3 px-1">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="trending-up" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                    APMC Mandi Benchmarks for Your Crops
                </h2>
            </div>
            <a href="{{ route('farmer.crop-info') }}#mandi" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
                View All →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($mandiPrices as $price)
                <div class="bg-stone-50/80 border border-stone-200/80 rounded-2xl p-3.5 flex items-center justify-between">
                    <div>
                        <div class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">
                            {{ $price->yard_name }} • {{ $price->district }}
                        </div>
                        <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5 truncate max-w-[180px]">
                            {{ $price->commodity_name }}
                        </div>
                        <div class="text-[10px] text-stone-500 mt-0.5">
                            Range: ₹{{ number_format($price->min_price) }} – ₹{{ number_format($price->max_price) }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm sm:text-base font-extrabold text-emerald-800">
                            ₹{{ number_format($price->modal_price) }}
                        </div>
                        <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded {{ str_starts_with($price->trend_percentage ?? '+', '+') ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                            {{ $price->trend_percentage ?? '+2.1%' }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-4 text-xs text-stone-500">
                    No mandi rates recorded yet for selected crops.
                </div>
            @endforelse
        </div>
    </div>

    <!-- 4.1 Enrolled Farm Plots Section -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs space-y-3">
        <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="tractor" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                    Enrolled Farm Plots ({{ count($plots ?? []) }})
                </h2>
            </div>
            <a href="{{ route('farmer.my-farm') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
                View Farm →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach($plots ?? [] as $plot)
                <div class="p-3.5 bg-stone-50/70 border border-stone-200/70 rounded-2xl flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-white border border-stone-200 flex items-center justify-center text-xl shadow-2xs">
                            {{ $plot['icon'] }}
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ $plot['name'] }}</h3>
                            <p class="text-[11px] text-stone-500">{{ $plot['crop'] }} • {{ $plot['area'] }} ({{ $plot['stage'] }})</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                        {{ $plot['health'] }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 5. Krishi Charcha Community Highlights (AgroStar-style Social Feed Preview) -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs">
        <div class="flex items-center justify-between mb-3 px-1">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="chat" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                    {{ __('messages.farmer_app.tab_charcha') }} Highlights
                </h2>
            </div>
            <a href="{{ route('farmer.charcha') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
                Explore Community →
            </a>
        </div>

        <div class="space-y-3">
            @forelse($recentDiscussions as $post)
                <div class="p-3.5 bg-stone-50/70 border border-stone-200/70 rounded-2xl hover:border-emerald-300 transition-colors">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-full bg-emerald-700 text-white font-bold text-xs flex items-center justify-center">
                                {{ substr($post->user->name ?? 'Farmer', 0, 1) }}
                            </div>
                            <span class="text-xs font-bold text-slate-900">{{ $post->user->name ?? 'Kisan Member' }}</span>
                            @if($post->crop)
                                <span class="bg-emerald-100 text-emerald-800 text-[10px] font-semibold px-2 py-0.5 rounded-full">
                                    {{ $post->crop->localized_name }}
                                </span>
                            @endif
                        </div>
                        <span class="text-[10px] text-stone-400">{{ $post->created_at->diffForHumans() }}</span>
                    </div>
                    <a href="{{ route('farmer.charcha.show', $post) }}" class="block">
                        <h3 class="text-xs sm:text-sm font-bold text-slate-800 hover:text-emerald-800 line-clamp-2">
                            {{ $post->title ?: $post->content }}
                        </h3>
                    </a>
                    
                    <!-- Check for expert reply -->
                    @php
                        $expertComment = $post->comments->firstWhere('is_expert_response', true);
                    @endphp
                    @if($expertComment)
                        <div class="mt-2 p-2 bg-emerald-50 rounded-xl border border-emerald-200/80 text-[11px] text-emerald-900">
                            <div class="flex items-center gap-1 font-bold text-emerald-800 mb-0.5">
                                <span><x-icon name="building" class="w-4 h-4 inline-block" /></span> {{ $expertComment->expert_title ?? __('messages.farmer_app.expert_badge') }}
                            </div>
                            <p class="line-clamp-2">{{ $expertComment->content }}</p>
                        </div>
                    @endif

                    <div class="flex items-center gap-4 mt-2.5 text-[11px] text-stone-500 font-medium">
                        <span><x-icon name="star" class="w-4 h-4 inline-block" />️ {{ $post->likes_count }} {{ __('messages.farmer_app.like') }}</span>
                        <span><x-icon name="chat" class="w-4 h-4 inline-block" /> {{ $post->comments_count }} {{ __('messages.farmer_app.comment') }}</span>
                    </div>
                </div>
            @empty
                <div class="text-center py-6 text-xs text-stone-500">
                    {{ __('messages.farmer_app.empty_charcha') }}
                </div>
            @endforelse
        </div>
    </div>

    <!-- 6. Recommended Inputs & Local Agro Store Discovery -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        
        <!-- Recommended Agricultural Inputs -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3 px-1">
                    <div class="flex items-center gap-2">
                        <span class="text-base"><x-icon name="store" class="w-5 h-5 inline-block" /></span>
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                            Recommended for Your Crops
                        </h2>
                    </div>
                    <a href="{{ route('farmer.shop') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
                        Agri Shop →
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    @foreach($recommendedProducts->take(2) as $product)
                        <div class="border border-stone-200 rounded-2xl p-3 flex flex-col justify-between bg-stone-50/50">
                            <div>
                                <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-1.5 py-0.5 rounded">
                                    {{ $product->brand_name }}
                                </span>
                                <h3 class="text-xs font-bold text-slate-900 mt-1 line-clamp-2">
                                    {{ $product->name }}
                                </h3>
                                <div class="text-[10px] text-stone-500 mt-0.5">
                                    Pkg: {{ $product->package_size ?? '1 Unit' }}
                                </div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-stone-200/60 flex items-center justify-between">
                                <span class="text-xs font-extrabold text-emerald-800">₹{{ number_format($product->unit_price) }}</span>
                                <form action="{{ route('farmer.cart.add', $product) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="p-1.5 rounded-lg bg-emerald-700 text-white hover:bg-emerald-800 text-xs">
                                        <x-icon name="shopping-cart" class="w-4 h-4 inline-block" /> +
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Local Partner Agricultural Stores -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3 px-1">
                    <div class="flex items-center gap-2">
                        <span class="text-base"><x-icon name="store" class="w-5 h-5 inline-block" /></span>
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                            {{ __('messages.farmer_app.local_stores') }}
                        </h2>
                    </div>
                    <a href="{{ route('farmer.shop') }}#stores" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
                        View All →
                    </a>
                </div>

                <div class="space-y-2.5">
                    @foreach($localStores as $store)
                        <div class="p-3 bg-stone-50 border border-stone-200/80 rounded-2xl flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ $store->business_name }}</h3>
                                    <span class="text-[9px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.2 rounded">Demo Partner</span>
                                </div>
                                <p class="text-[11px] text-stone-500 mt-0.5 line-clamp-1"><x-icon name="map-pin" class="w-4 h-4 inline-block" /> {{ $store->address }}</p>
                            </div>
                            <a href="{{ route('farmer.shop.store', $store) }}" 
                               class="flex-shrink-0 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold transition-colors">
                                {{ __('messages.farmer_app.view_store') }}
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
