@props(['item'])

@php
    $label = isset($item['label_key']) && \Illuminate\Support\Facades\Lang::has($item['label_key']) 
        ? __($item['label_key']) 
        : ($item['default_label'] ?? $item['id']);

    $isMega = ($item['type'] ?? '') === 'mega';
    $itemId = $item['id'] ?? 'nav-item';

    // Active state calculation
    $isActive = false;
    if ($itemId === 'home') {
        $isActive = request()->routeIs('home');
    } elseif ($itemId === 'about-us') {
        $isActive = request()->routeIs('about*');
    } elseif ($itemId === 'industry-service' || $itemId === 'solutions') {
        $isActive = request()->routeIs(
            'services.*',
            'solutions.*',
            'advisory.*',
            'farmer.advisory*',
            'farmer.dashboard',
            'farmer.charcha*',
            'farmer.shop*',
            'weather.*',
            'satellite.*',
            'soil.*',
            'mandi.*',
            'crops.*'
        );
    } elseif ($itemId === 'products' || $itemId === 'marketplace' || $itemId === 'agri-products') {
        $isActive = request()->routeIs(
            'products.*',
            'marketplace.*',
            'manufacturers.*',
            'distributors.*',
            'farmer.sell.*',
            'buyer.*',
            'farmer.lots.*',
            'rfqs.*',
            'orders.*',
            'fpo.*',
            'supplier.*'
        );
    } elseif ($itemId === 'partner-network') {
        $isActive = request()->routeIs('partner-network.*', 'ecosystem.*');
    } elseif ($itemId === 'media') {
        $isActive = request()->routeIs('media.*');
    } elseif ($itemId === 'career') {
        $isActive = request()->routeIs('careers.*');
    } elseif ($itemId === 'contact-us') {
        $isActive = request()->routeIs('contact.*');
    }
@endphp

@if(!$isMega)
    <!-- Direct Navigation Link -->
    @php
        $linkUrl = ($itemId === 'home' && \Illuminate\Support\Facades\Auth::check())
            ? \Illuminate\Support\Facades\Auth::user()->authorizedDashboardUrl()
            : (isset($item['route']) ? route($item['route']) : '/');
    @endphp
    <a href="{{ $linkUrl }}" 
       class="inline-flex items-center gap-1 px-1.5 2xl:px-2 py-1.5 text-[13px] font-semibold rounded-xl transition whitespace-nowrap shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-emerald-600 {{ $isActive ? 'text-emerald-900 bg-emerald-50/90 font-bold shadow-2xs' : 'text-stone-700 hover:text-emerald-800 hover:bg-stone-50' }}"
       id="nav-link-{{ $itemId }}">
        <span>{{ $label }}</span>
    </a>
@else
    <!-- Mega Menu Dropdown Item -->
    <div class="mega-menu-item static shrink-0" data-menu-id="{{ $itemId }}">
        <button type="button" 
                class="mega-menu-trigger inline-flex items-center gap-1 px-1.5 2xl:px-2 py-1.5 text-[13px] font-semibold rounded-xl text-stone-700 hover:text-emerald-800 hover:bg-stone-50 transition cursor-pointer focus:outline-hidden focus-visible:ring-2 focus-visible:ring-emerald-600 whitespace-nowrap shrink-0 {{ $isActive ? 'text-emerald-900 bg-emerald-50/90 font-bold' : '' }}" 
                id="menu-btn-{{ $itemId }}"
                aria-expanded="false" 
                aria-haspopup="true"
                aria-controls="mega-panel-{{ $itemId }}">
            <span>{{ $label }}</span>
            <svg class="chevron-icon w-3.5 h-3.5 text-stone-500 group-hover:text-emerald-700 transition-transform duration-200 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.25a.75.75 0 01-1.06 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </button>

        <!-- Dropdown Mega Panel (Positioned full container width under navbar with premium rounded corners) -->
        <div id="mega-panel-{{ $itemId }}" 
             role="region"
             aria-labelledby="menu-btn-{{ $itemId }}"
             class="mega-menu-panel absolute left-0 right-0 top-full w-full bg-white border border-stone-200/90 rounded-2xl sm:rounded-3xl shadow-2xl p-6 sm:p-7 mt-2 z-50 opacity-0 translate-y-1.5 invisible pointer-events-none transition duration-200 ease-out overflow-hidden before:content-[''] before:absolute before:-top-3 before:left-0 before:right-0 before:h-3">
            
            @php
                $colCount = count($item['columns'] ?? []);
                $gridClass = ($colCount === 2) ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3';
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-8 items-stretch">
                <!-- Columns Area -->
                <div class="{{ !empty($item['featured']) ? 'md:col-span-8 lg:col-span-9' : 'md:col-span-12' }} grid grid-cols-1 {{ $gridClass }} gap-6">
                    @foreach($item['columns'] ?? [] as $col)
                        @php
                            $colTitle = isset($col['title_key']) && \Illuminate\Support\Facades\Lang::has($col['title_key'])
                                ? __($col['title_key'])
                                : ($col['default_title'] ?? '');
                        @endphp
                        <div class="space-y-3">
                            @php
                                $colRouteUrl = (!empty($col['route']) && \Illuminate\Support\Facades\Route::has($col['route']))
                                    ? route($col['route'])
                                    : null;
                            @endphp
                            <div class="flex items-center gap-2 pb-2 border-b border-stone-100">
                                @if(!empty($col['icon']))
                                    <x-icon :name="$col['icon']" class="w-4 h-4 text-emerald-700 shrink-0" />
                                @endif
                                <h3 class="text-xs font-bold uppercase tracking-wider text-stone-600">
                                    @if($colRouteUrl)
                                        <a href="{{ $colRouteUrl }}" class="hover:text-emerald-800 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-emerald-600 rounded transition-colors inline-flex items-center gap-1">
                                            <span>{{ $colTitle }}</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    @else
                                        {{ $colTitle }}
                                    @endif
                                </h3>
                            </div>

                            <ul class="space-y-1.5" role="menu">
                                @foreach($col['links'] ?? [] as $link)
                                    @php
                                        $linkLabel = isset($link['label_key']) && \Illuminate\Support\Facades\Lang::has($link['label_key'])
                                            ? __($link['label_key'])
                                            : ($link['default_label'] ?? $link['label'] ?? '');
                                        $linkDesc = isset($link['desc_key']) && \Illuminate\Support\Facades\Lang::has($link['desc_key'])
                                            ? __($link['desc_key'])
                                            : ($link['desc'] ?? '');
                                        
                                        $url = isset($link['route']) 
                                            ? route($link['route'], $link['params'] ?? []) . (!empty($link['fragment']) ? '#' . $link['fragment'] : '') 
                                            : ($link['url'] ?? '#');
                                        
                                        $isLinkActive = request()->fullUrl() === $url || (isset($link['route']) && request()->routeIs($link['route']));
                                    @endphp
                                    <li role="none">
                                        <a href="{{ $url }}" 
                                           role="menuitem"
                                           class="group/item flex items-start gap-2.5 p-2 rounded-xl transition {{ $isLinkActive ? 'bg-emerald-50 text-emerald-900 font-semibold' : 'hover:bg-emerald-50/80 text-stone-700 hover:text-emerald-900' }}">
                                            @if(!empty($link['icon']))
                                                <div class="h-8 w-8 rounded-lg bg-stone-100 group-hover/item:bg-emerald-100 group-hover/item:scale-105 flex items-center justify-center shrink-0 transition text-stone-600 group-hover/item:text-emerald-800">
                                                    <x-icon :name="$link['icon']" class="w-4 h-4" />
                                                </div>
                                            @endif
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="text-xs sm:text-sm font-bold text-stone-800 group-hover/item:text-emerald-900 transition-colors leading-tight">
                                                        {{ $linkLabel }}
                                                    </span>
                                                    @if(!empty($link['badge']) || !empty($link['badge_key']))
                                                        <span class="text-[12px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 shrink-0">
                                                            {{ (!empty($link['badge_key']) && \Illuminate\Support\Facades\Lang::has($link['badge_key'])) ? __($link['badge_key']) : ($link['badge'] ?? '') }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($linkDesc !== '')
                                                    <p class="text-[12px] text-stone-500 group-hover/item:text-stone-600 line-clamp-1 leading-snug mt-0.5">
                                                        {{ $linkDesc }}
                                                    </p>
                                                @endif
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>

                <!-- Featured Highlight Card Column -->
                @if(!empty($item['featured']))
                    <div class="md:col-span-4 lg:col-span-3 flex flex-col justify-between p-5 rounded-2xl bg-gradient-to-br from-emerald-900 via-emerald-950 to-stone-900 text-white shadow-md relative overflow-hidden">
                        <div class="absolute -right-6 -bottom-6 text-emerald-800/20 select-none pointer-events-none">
                            <x-icon :name="$item['featured']['icon'] ?? 'leaf'" class="w-24 h-24" />
                        </div>
                        <div class="relative z-10">
                            <div class="flex items-center gap-2 mb-2.5">
                                <span class="h-6 w-6 rounded-lg bg-emerald-800/80 border border-emerald-700 flex items-center justify-center text-xs">
                                    <x-icon :name="$item['featured']['icon'] ?? 'leaf'" class="w-3.5 h-3.5 text-emerald-300" />
                                </span>
                                <span class="text-[12px] font-bold uppercase tracking-wider text-emerald-300">
                                    {{ __('extra.mega_ui.featured_focus') }}
                                </span>
                            </div>
                            <h4 class="text-sm sm:text-base font-bold text-white mb-1.5 leading-snug">
                                {{ $item['featured']['title'] }}
                            </h4>
                            <p class="text-xs text-emerald-100/90 leading-relaxed mb-4">
                                {{ $item['featured']['desc'] }}
                            </p>
                        </div>
                        <div class="relative z-10 pt-3 border-t border-emerald-800/60">
                            @php
                                $ctaUrl = isset($item['featured']['cta_route']) 
                                    ? route($item['featured']['cta_route']) . (!empty($item['featured']['cta_fragment']) ? '#' . $item['featured']['cta_fragment'] : '') 
                                    : '#';
                            @endphp
                            <a href="{{ $ctaUrl }}" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-300 hover:text-white transition-colors group/cta">
                                <span>{{ $item['featured']['cta_label'] }}</span>
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Bottom Sub-bar inside Mega Menu -->
            <div class="mt-5 pt-3 border-t border-stone-100 flex items-center justify-between text-[12px] text-stone-500">
                <span class="flex items-center gap-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    <span>{{ __('extra.mega_ui.bottom_status') }}</span>
                </span>
                <span class="text-stone-500">{{ __('extra.mega_ui.esc_hint') }}</span>
            </div>
        </div>
    </div>
@endif
