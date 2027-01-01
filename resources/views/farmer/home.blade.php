@extends('layouts.farmer-app')

@section('title', 'Farmer Dashboard — NxtPerson')

@section('content')
@php
    $isFarmerDemo = config('app.demo_mode', false) && ! app()->isProduction();
@endphp
<div class="space-y-5 sm:space-y-6">

    {{-- 1. COMPACT MOBILE-FIRST CONTEXT STRIP --}}
    <section class="bg-[#14532d] text-white rounded-2xl p-5 sm:p-6 border border-[#0d3b20]">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-2.5">
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight">
                    {{ __('messages.farmer_app.greeting_prefix') }}, {{ $user->name }}
                </h1>
                <p class="text-emerald-100/90 text-xs sm:text-sm max-w-xl">
                    {{ __('messages.farmer_app.welcome_subtitle') }}
                </p>
                <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px] sm:text-xs">
                    <span class="bg-white/12 px-2.5 py-1 rounded-lg font-medium inline-flex items-center gap-1">
                        <x-icon name="map-pin" class="w-3.5 h-3.5 text-[#86efac]" />
                        <span>{{ $profile->village ?? '—' }}, {{ $profile->district ?? $user->district ?? 'Gujarat' }}</span>
                    </span>
                    <span class="bg-white/12 px-2.5 py-1 rounded-lg font-medium inline-flex items-center gap-1 tabular-nums">
                        <x-icon name="tractor" class="w-3.5 h-3.5 text-[#86efac]" />
                        <span>{{ $profile->total_acreage ?? '—' }} Acres</span>
                    </span>
                    <span class="bg-white/12 px-2.5 py-1 rounded-lg font-medium inline-flex items-center gap-1">
                        <x-icon name="cloud-sun" class="w-3.5 h-3.5 text-[#86efac]" />
                        <span>{{ $profile?->irrigation_type ? ucfirst($profile->irrigation_type) . ' Irrigation' : 'Irrigation unset' }}</span>
                    </span>
                </div>
            </div>

            @if(isset($weather) && $weather)
                @php
                    $wZone = is_array($weather) ? ($weather['zone'] ?? $profile?->district ?? 'Zone') : ($weather->zone_name ?? $profile?->district ?? 'Zone');
                    $wSpray = is_array($weather) ? ($weather['spray_window'] ?? 'Unavailable') : ($weather->spray_window ?? 'Unavailable');
                    $wTempRaw = is_array($weather) ? ($weather['temperature'] ?? null) : ($weather->temperature ?? null);
                    $wTemp = $wTempRaw !== null && $wTempRaw !== '' ? (str_contains((string) $wTempRaw, '°') ? $wTempRaw : $wTempRaw . '°C') : '--';
                    $wCond = is_array($weather) ? ($weather['condition'] ?? 'Unavailable') : ($weather->condition ?? 'Unavailable');
                    $wHumRaw = is_array($weather) ? ($weather['humidity'] ?? null) : ($weather->humidity ?? null);
                    $wHum = $wHumRaw !== null && $wHumRaw !== '' ? (str_contains((string) $wHumRaw, '%') ? $wHumRaw : $wHumRaw . '%') : '--';
                    $wIsSample = is_array($weather) ? !empty($weather['is_sample']) : !empty($weather->is_sample);
                @endphp
                <a href="{{ route('weather.index') }}" class="bg-[#0d3b20] hover:bg-[#0a2e19] border border-white/15 rounded-xl p-3.5 sm:p-4 min-w-[220px] transition-colors shrink-0 block">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-semibold text-emerald-200">{{ $wZone }}</span>
                        <span class="inline-flex items-center gap-1">
                            @if($wIsSample)
                                <span class="px-1.5 py-0.5 rounded bg-amber-400/20 text-amber-200 text-[9px] font-bold uppercase">Sample</span>
                            @endif
                            <span class="text-[#86efac] font-bold">{{ $wSpray }}</span>
                        </span>
                    </div>
                    <div class="flex items-center gap-3 mt-2">
                        <x-icon name="cloud-sun" class="w-7 h-7 text-[#86efac] shrink-0" />
                        <div>
                            <div class="text-xl font-extrabold tabular-nums leading-none">{{ $wTemp }}</div>
                            <div class="text-[11px] text-emerald-100/85 mt-1">{{ $wCond }}</div>
                        </div>
                    </div>
                    <div class="mt-2.5 pt-2 border-t border-white/10 text-[10px] text-emerald-200 flex items-center justify-between tabular-nums">
                        <span>Humidity: {{ $wHum }}</span>
                        <span class="font-semibold">Forecast →</span>
                    </div>
                </a>
            @else
                <a href="{{ route('weather.index') }}" class="bg-[#0d3b20] border border-white/15 rounded-xl p-3.5 min-w-[200px] text-xs text-emerald-100 hover:bg-[#0a2e19] transition-colors shrink-0 block">
                    <span class="font-bold text-white block">Weather Telemetry</span>
                    <span class="text-[11px] text-emerald-200/80 block mt-0.5">Unavailable right now</span>
                </a>
            @endif
        </div>
    </section>

    {{-- 2. PRIMARY TASK ACTIONS (2 PROMINENT + 4 UTILITY SHORTCUTS) --}}
    <section aria-label="{{ __('messages.farmer_app.quick_actions') }}" class="space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <a href="{{ route('farmer.advisory') }}" class="min-h-[64px] bg-white hover:bg-[#eaf4e8]/60 border-2 border-[#15803d]/40 hover:border-[#15803d] rounded-xl p-4 flex items-center justify-between gap-3 transition-colors">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-lg bg-[#eaf4e8] text-[#14532d] flex items-center justify-center shrink-0">
                        <x-icon name="microscope" class="w-6 h-6" />
                    </div>
                    <div>
                        <div class="text-sm sm:text-base font-extrabold text-[#14532d]">{{ __('messages.farmer_app.action_advisory') }}</div>
                        <div class="text-xs text-slate-600">Submit symptoms &amp; crop diagnosis</div>
                    </div>
                </div>
                <x-icon name="arrow-right" class="w-5 h-5 text-[#15803d] shrink-0" />
            </a>

            <a href="{{ route('farmer.sell.create') }}" class="min-h-[64px] bg-white hover:bg-[#eaf4e8]/60 border-2 border-[#0c365b]/30 hover:border-[#0c365b] rounded-xl p-4 flex items-center justify-between gap-3 transition-colors">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-lg bg-blue-50 text-[#0c365b] flex items-center justify-center shrink-0">
                        <x-icon name="box" class="w-6 h-6" />
                    </div>
                    <div>
                        <div class="text-sm sm:text-base font-extrabold text-[#0c365b]">{{ __('messages.farmer_app.action_sell') }}</div>
                        <div class="text-xs text-slate-600">List harvest lots for buyers</div>
                    </div>
                </div>
                <x-icon name="arrow-right" class="w-5 h-5 text-[#0c365b] shrink-0" />
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <a href="{{ route('farmer.shop') }}" class="min-h-[48px] bg-white hover:bg-[#fafcf7] border border-[#d4e4d0] hover:border-[#15803d] rounded-xl px-3.5 py-3 flex items-center gap-2.5 text-xs font-bold text-[#14532d] transition-colors">
                <x-icon name="store" class="w-4 h-4 text-[#15803d] shrink-0" />
                <span class="truncate">{{ __('messages.farmer_app.action_shop') }}</span>
            </a>
            <a href="{{ route('farmer.crop-info') }}#mandi" class="min-h-[48px] bg-white hover:bg-[#fafcf7] border border-[#d4e4d0] hover:border-[#15803d] rounded-xl px-3.5 py-3 flex items-center gap-2.5 text-xs font-bold text-[#14532d] transition-colors">
                <x-icon name="bar-chart" class="w-4 h-4 text-blue-700 shrink-0" />
                <span class="truncate">{{ __('messages.farmer_app.action_mandi') }}</span>
            </a>
            <a href="{{ route('farmer.charcha.create') }}" class="min-h-[48px] bg-white hover:bg-[#fafcf7] border border-[#d4e4d0] hover:border-[#15803d] rounded-xl px-3.5 py-3 flex items-center gap-2.5 text-xs font-bold text-[#14532d] transition-colors">
                <x-icon name="chat" class="w-4 h-4 text-indigo-700 shrink-0" />
                <span class="truncate">{{ __('messages.farmer_app.action_charcha') }}</span>
            </a>
            <a href="{{ route('farmer.my-farm') }}#lots" class="min-h-[48px] bg-white hover:bg-[#fafcf7] border border-[#d4e4d0] hover:border-[#15803d] rounded-xl px-3.5 py-3 flex items-center gap-2.5 text-xs font-bold text-[#14532d] transition-colors">
                <x-icon name="file-text" class="w-4 h-4 text-purple-700 shrink-0" />
                <span class="truncate">{{ __('messages.farmer_app.action_listings') }}</span>
            </a>
        </div>
    </section>

    {{-- 3. MY CROPS HORIZONTAL RAIL --}}
    <section class="bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0]">
        <div class="flex items-center justify-between gap-2 mb-3">
            <h2 class="text-sm sm:text-base font-extrabold text-[#14532d] flex items-center gap-2">
                <x-icon name="leaf" class="w-4 h-4 text-[#15803d]" />
                <span>{{ __('messages.farmer_app.my_crops') }} ({{ $myCrops->count() }})</span>
            </h2>
            <a href="{{ route('farmer.crops.select') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#14532d] bg-[#eaf4e8] hover:bg-[#d4e4d0] px-3 py-1.5 rounded-lg transition-colors">
                <x-icon name="gear" class="w-3.5 h-3.5" />
                <span>{{ __('messages.farmer_app.manage_crops') }}</span>
            </a>
        </div>

        <div class="flex items-center gap-2.5 overflow-x-auto pb-1">
            @foreach($myCrops as $crop)
                <a href="{{ route('farmer.crop-info', ['crop' => $crop->slug]) }}"
                   class="shrink-0 flex items-center gap-2.5 bg-[#fafcf7] hover:bg-[#eaf4e8] border border-[#d4e4d0] hover:border-[#15803d] rounded-xl p-2 pr-3.5 transition-colors">
                    <div class="w-9 h-9 rounded-lg bg-white border border-[#d4e4d0] flex items-center justify-center">
                        <x-icon :name="$crop->icon ?? 'leaf'" class="w-4 h-4 text-[#15803d]" />
                    </div>
                    <div>
                        <span class="text-xs sm:text-sm font-bold text-slate-900 block leading-tight">{{ $crop->localized_name }}</span>
                        <span class="text-[10px] text-slate-500 tabular-nums">{{ $crop->mandi_price ?: 'APMC Benchmark' }}</span>
                    </div>
                </a>
            @endforeach

            <a href="{{ route('farmer.crops.select') }}"
               class="shrink-0 flex items-center gap-2 border-2 border-dashed border-[#b6d1b0] hover:border-[#15803d] hover:bg-[#eaf4e8]/50 rounded-xl p-2.5 px-4 text-xs font-bold text-[#14532d] transition-colors">
                <span class="text-base leading-none">+</span>
                <span>{{ __('messages.farmer_app.add_crop') }}</span>
            </a>
        </div>
    </section>

    {{-- 4. ACTIVE PRODUCE LOTS (USES EXISTING $lots VARIABLE) --}}
    <section class="bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0] space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm sm:text-base font-extrabold text-[#14532d] flex items-center gap-2">
                <x-icon name="box" class="w-4 h-4 text-[#15803d]" />
                <span>Active Produce Lots ({{ isset($lots) ? $lots->count() : 0 }})</span>
            </h2>
            <a href="{{ route('farmer.lots.index') }}" class="text-xs font-bold text-[#14532d] hover:underline">Manage All →</a>
        </div>

        @if(isset($lots) && $lots->isNotEmpty())
            <div class="divide-y divide-[#d4e4d0] border-y border-[#d4e4d0]">
                @foreach($lots as $lot)
                    <a href="{{ route('farmer.lots.show', $lot->id) }}" class="py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-[#fafcf7] px-2 -mx-2 rounded-lg transition-colors">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-[#0c365b] truncate">{{ $lot->variety }} <span class="text-xs font-normal text-slate-500">· {{ $lot->crop?->localized_name ?? ucfirst($lot->crop_slug) }}</span></div>
                            <div class="text-[11px] text-slate-500 font-mono tabular-nums">{{ $lot->lot_number }} · {{ number_format((float) ($lot->available_quantity_kg ?? $lot->quantity_in_kg ?? 0), 1) }} kg</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded text-[11px] font-bold bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0] capitalize shrink-0">
                            {{ str_replace('_', ' ', (string) ($lot->status ?? 'active')) }}
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="p-5 text-center rounded-lg bg-[#fafcf7] border border-dashed border-[#b6d1b0]">
                <p class="text-xs text-slate-600">No active produce lots listed yet.</p>
                <a href="{{ route('farmer.sell.create') }}" class="inline-flex mt-2.5 px-4 py-2 rounded-lg bg-[#14532d] text-white text-xs font-bold hover:bg-[#0d3b20]">
                    List Your First Lot
                </a>
            </div>
        @endif
    </section>

    {{-- 5. ASYMMETRIC 7/5 OPERATIONAL SPLIT --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        {{-- MAIN COLUMN (7 cols): MANDI BENCHMARKS + FARM PLOTS --}}
        <div class="lg:col-span-7 space-y-5">
            <section class="bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0] space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#14532d] flex items-center gap-2">
                        <x-icon name="trending-up" class="w-4 h-4 text-[#15803d]" />
                        <span>APMC Mandi Benchmarks for Your Crops</span>
                    </h2>
                    <a href="{{ route('farmer.crop-info') }}#mandi" class="text-xs font-bold text-[#14532d] hover:underline">View All →</a>
                </div>

                <div class="divide-y divide-[#d4e4d0] border-y border-[#d4e4d0]">
                    @forelse($mandiPrices as $price)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold text-[#15803d] uppercase tracking-wider flex items-center gap-1.5">
                                    <span>{{ $price->yard_name }} · {{ $price->district }}</span>
                                    @if(!empty($price->is_sample))
                                        <span class="px-1 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold uppercase">Sample</span>
                                    @endif
                                </div>
                                <div class="text-sm font-extrabold text-slate-900 truncate">{{ $price->commodity_name }}</div>
                                <div class="text-[11px] text-slate-500 tabular-nums">Range: ₹{{ number_format((float) $price->min_price) }} – ₹{{ number_format((float) $price->max_price) }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-base font-extrabold text-[#14532d] tabular-nums">₹{{ number_format((float) $price->modal_price) }}</div>
                                @if(!empty($price->trend_percentage))
                                    <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded tabular-nums {{ str_starts_with((string) $price->trend_percentage, '+') ? 'bg-[#eaf4e8] text-[#14532d]' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $price->trend_percentage }}
                                    </span>
                                @else
                                    <span class="text-[10px] text-slate-400">—</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-5 text-center text-xs text-slate-500">No mandi rates recorded yet for selected crops.</p>
                    @endforelse
                </div>
            </section>

            <section class="bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0] space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#14532d] flex items-center gap-2">
                        <x-icon name="tractor" class="w-4 h-4 text-[#15803d]" />
                        <span>Enrolled Farm Plots ({{ $plots->count() }})</span>
                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold uppercase">Sample</span>
                    </h2>
                    <a href="{{ route('farmer.my-farm') }}" class="text-xs font-bold text-[#14532d] hover:underline">View Farm →</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse($plots as $plot)
                        <article class="p-3.5 bg-[#fafcf7] border border-[#d4e4d0] rounded-xl flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-lg bg-white border border-[#d4e4d0] flex items-center justify-center shrink-0 text-[#15803d]">
                                    <x-icon name="crop" class="w-5 h-5" />
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $plot->farm_name }}</h3>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $plot->crop_name }} · {{ (float) $plot->area_acres }} Acres{{ $plot->crop_stage ? " ({$plot->crop_stage})" : '' }}</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-[#eaf4e8] text-[#14532d] shrink-0">{{ $plot->health_status }}</span>
                        </article>
                    @empty
                        <p class="col-span-full py-4 text-center text-xs text-slate-500">No farm plots enrolled yet.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- SIDE COLUMN (5 cols): CHARCHA, INPUTS & LOCAL STORES --}}
        <div class="lg:col-span-5 space-y-5">
            <section class="bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0] space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#14532d] flex items-center gap-2">
                        <x-icon name="chat" class="w-4 h-4 text-[#15803d]" />
                        <span>{{ __('messages.farmer_app.tab_charcha') }} Highlights</span>
                    </h2>
                    <a href="{{ route('farmer.charcha') }}" class="text-xs font-bold text-[#14532d] hover:underline">Explore →</a>
                </div>

                <div class="divide-y divide-[#d4e4d0] border-y border-[#d4e4d0]">
                    @forelse($recentDiscussions->take(3) as $post)
                        <article class="py-3 space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-bold text-slate-800 truncate">{{ $post->user->name ?? 'Kisan Member' }}</span>
                                <span class="text-slate-400 shrink-0">{{ $post->created_at->diffForHumans() }}</span>
                            </div>
                            <a href="{{ route('farmer.charcha.show', $post) }}" class="block text-xs sm:text-sm font-bold text-[#0c365b] hover:text-[#15803d] line-clamp-2">
                                {{ $post->title ?: $post->content }}
                            </a>
                            <div class="flex items-center gap-4 text-[11px] text-slate-500 tabular-nums">
                                <span class="inline-flex items-center gap-1"><x-icon name="star" class="w-3.5 h-3.5 text-amber-500" />{{ $post->likes_count }} {{ __('messages.farmer_app.like') }}</span>
                                <span class="inline-flex items-center gap-1"><x-icon name="chat" class="w-3.5 h-3.5" />{{ $post->comments_count }} {{ __('messages.farmer_app.comment') }}</span>
                            </div>
                        </article>
                    @empty
                        <p class="py-5 text-center text-xs text-slate-500">{{ __('messages.farmer_app.empty_charcha') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0] space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#14532d]">Recommended for Your Crops</h2>
                    <a href="{{ route('farmer.shop') }}" class="text-xs font-bold text-[#14532d] hover:underline">Agri Shop →</a>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach($recommendedProducts->take(2) as $product)
                        <article class="border border-[#d4e4d0] rounded-lg p-3 flex flex-col justify-between bg-[#fafcf7]">
                            <div>
                                @if($product->brand_name)
                                <span class="text-[9px] font-bold text-[#14532d] uppercase tracking-wider bg-[#eaf4e8] px-1.5 py-0.5 rounded">{{ $product->brand_name }}</span>
                                @endif
                                <h3 class="text-xs font-bold text-slate-900 mt-1 line-clamp-2">{{ $product->name }}</h3>
                                <div class="text-[10px] text-slate-500 mt-0.5">{{ $product->package_size ?? '1 Unit' }}</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-[#d4e4d0] flex items-center justify-between gap-2">
                                @if($product->hasAuthoritativePrice())
                                    <span class="text-xs font-extrabold text-[#14532d] tabular-nums">₹{{ number_format((float) $product->unit_price, 2) }}</span>
                                    <form action="{{ route('farmer.cart.add', $product) }}" method="POST">
                                        @csrf
                                        <button type="submit" aria-label="Add {{ $product->name }} to cart" class="min-w-[34px] min-h-[34px] px-2 rounded-lg bg-[#14532d] text-white hover:bg-[#0d3b20] text-xs font-bold cursor-pointer">+</button>
                                    </form>
                                @else
                                    <span class="text-[11px] font-bold text-amber-800">{{ __('messages.farmer_app.price_on_request') }}</span>
                                    <a href="{{ route('contact.index', ['product' => $product->name]) }}" class="px-2 py-1 rounded-lg bg-stone-100 text-slate-800 hover:bg-stone-200 text-[10px] font-bold">{{ __('messages.farmer_app.product_enquiry') }}</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0] space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#14532d]">{{ __('messages.farmer_app.local_stores') }}</h2>
                    <a href="{{ route('farmer.shop') }}#stores" class="text-xs font-bold text-[#14532d] hover:underline">View All →</a>
                </div>
                <div class="space-y-2">
                    @foreach($localStores as $store)
                        <div class="p-3 bg-[#fafcf7] border border-[#d4e4d0] rounded-lg flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $store->business_name }}</h3>
                                    @if($isFarmerDemo)
                                        <span class="text-[9px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.5 rounded">Demo Partner</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $store->address }}</p>
                            </div>
                            <a href="{{ route('farmer.shop.store', $store) }}" class="shrink-0 px-3 py-1.5 rounded-lg bg-[#eaf4e8] hover:bg-[#d4e4d0] text-[#14532d] text-xs font-bold transition-colors">
                                {{ __('messages.farmer_app.view_store') }}
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
