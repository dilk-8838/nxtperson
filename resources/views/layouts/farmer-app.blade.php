<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" data-theme="agriculture">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title', 'NxTPerson Farmer App — Digitising Agriculture, Empowering Farmers')</title>
    <meta name="description" content="@yield('meta_description', 'Mobile-first agricultural operating companion for Indian farmers with crop personalization, expert advisory, local agro stores, and farming community discussions.')">

    <!-- PWA & Mobile Viewport Configuration -->
    <meta name="theme-color" content="#14532d">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="NxTPerson Farmer">

    <!-- Fonts: self-hosted variable WOFF2 bundled via Vite (resources/css/fonts.css) -->

    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo-mark.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Styles & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col bg-[#f7f8f6] text-slate-800 font-sans antialiased selection:bg-emerald-200 selection:text-emerald-900 pb-24 lg:pb-8">
    <a href="#farmer-main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:px-3 focus:py-2 focus:rounded-lg focus:bg-[#14532d] focus:text-white focus:text-xs focus:font-bold">Skip to main content</a>

    @php
        $activeFarmer = auth()->user();
        $farmerProfile = $activeFarmer?->farmerProfile;
        $farmerDistrict = $farmerProfile?->district ?? $activeFarmer?->district ?? 'District unset';
        $cartCount = $activeFarmer ? \App\Models\FarmerCartItem::where('user_id', $activeFarmer->id)->sum('quantity') : 0;
        $unreadNotificationCount = $activeFarmer ? $activeFarmer->unreadNotifications()->count() : 0;
        $currentLocale = app()->getLocale();
    @endphp

    <!-- Shared Global Navbar (unified across all role dashboards) -->
    <x-navbar />

    <!-- Compact Farmer-Specific Sub-Navigation Strip (tabs, district, cart) -->
    <div class="bg-white border-b border-stone-200/90">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3 h-11 overflow-x-auto">
                <nav class="hidden lg:flex items-center gap-1 shrink-0" aria-label="Farmer Portal Tabs">
                    <span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider mr-1.5">Farmer</span>
                    <a href="{{ route('farmer.dashboard') }}"
                       @if(request()->routeIs('farmer.dashboard')) aria-current="page" @endif
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap {{ request()->routeIs('farmer.dashboard') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        {{ __('messages.farmer_app.tab_home') }}
                    </a>
                    <a href="{{ route('farmer.shop') }}"
                       @if(request()->routeIs('farmer.shop*')) aria-current="page" @endif
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap {{ request()->routeIs('farmer.shop*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        {{ __('messages.farmer_app.tab_shop') }}
                    </a>
                    <a href="{{ route('farmer.charcha') }}"
                       @if(request()->routeIs('farmer.charcha*')) aria-current="page" @endif
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap {{ request()->routeIs('farmer.charcha*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        {{ __('messages.farmer_app.tab_charcha') }}
                    </a>
                    <a href="{{ route('farmer.crop-info') }}"
                       @if(request()->routeIs('farmer.crop-info*')) aria-current="page" @endif
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap {{ request()->routeIs('farmer.crop-info*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        {{ __('messages.farmer_app.tab_crop_info') }}
                    </a>
                    <a href="{{ route('farmer.my-farm') }}"
                       @if(request()->routeIs('farmer.my-farm*')) aria-current="page" @endif
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap {{ request()->routeIs('farmer.my-farm*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        {{ __('messages.farmer_app.tab_my_farm') }}
                    </a>
                </nav>

                <div class="flex items-center justify-between lg:justify-end gap-2 w-full lg:w-auto shrink-0">
                    <span class="lg:hidden bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider shrink-0">Farmer Portal</span>
                    <div class="flex items-center gap-2 shrink-0">
                        <div class="inline-flex items-center gap-1 bg-stone-100 text-stone-700 text-xs font-semibold px-2.5 py-1 rounded-full border border-stone-200/70" title="Active Agronomic District">
                            <x-icon name="map-pin" class="w-3.5 h-3.5 text-emerald-700 shrink-0" />
                            <span class="max-w-[100px] sm:max-w-none truncate">{{ $farmerDistrict }}</span>
                        </div>
                        <a href="{{ route('farmer.cart') }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold text-stone-700 hover:text-emerald-800 bg-stone-100 hover:bg-emerald-50 border border-stone-200/70 transition-colors whitespace-nowrap shrink-0"
                           title="{{ __('messages.farmer_app.cart') }}">
                            <x-icon name="shopping-cart" class="w-3.5 h-3.5 text-emerald-700 shrink-0" />
                            <span class="hidden sm:inline">{{ __('messages.farmer_app.cart') }}</span>
                            @if($cartCount > 0)
                                <span class="px-1.5 py-0.5 bg-emerald-700 text-white text-[10px] font-extrabold rounded-full">{{ $cartCount }}</span>
                            @endif
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Flash Status Messages -->
    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3 w-full">
            <div role="status" aria-live="polite" class="bg-emerald-700 text-white text-xs sm:text-sm py-2.5 px-4 rounded-xl shadow-xs flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold"><x-icon name="check-circle" class="w-5 h-5 inline-block" /></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss notification" class="text-emerald-100 hover:text-white font-bold text-lg leading-none px-1">&times;</button>
            </div>
        </div>
    @endif

    @if(auth()->user()?->approvalNotice())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3 w-full">
            <x-dashboard.alert-banner variant="warning" :message="auth()->user()->approvalNotice()" />
        </div>
    @endif

    @if(session('warning'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3 w-full">
            <div role="alert" class="bg-amber-700 text-white text-xs sm:text-sm py-2.5 px-4 rounded-xl shadow-xs flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold"><x-icon name="info" class="w-5 h-5 inline-block" /></span>
                    <span>{{ session('warning') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss notification" class="text-amber-100 hover:text-white font-bold text-lg leading-none px-1">&times;</button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3 w-full">
            <div role="alert" class="bg-rose-700 text-white text-xs sm:text-sm py-2.5 px-4 rounded-xl shadow-xs flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-bold"><x-icon name="info" class="w-5 h-5 inline-block" /></span>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss notification" class="text-rose-100 hover:text-white font-bold text-lg leading-none px-1">&times;</button>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3 w-full">
            <div role="alert" class="bg-rose-50 border border-rose-200 text-rose-900 text-xs sm:text-sm py-2.5 px-4 rounded-xl shadow-xs space-y-1">
                <p class="font-bold">Please review the highlighted validation errors:</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- Main Dynamic Canvas -->
    <main id="farmer-main" class="flex-grow max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 py-3 sm:py-6">
        @yield('content')
    </main>

    <!-- Mobile Bottom Navigation Dock (Fixed at bottom on phones and small screens) -->
    <nav aria-label="Farmer Mobile Navigation" class="lg:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-stone-200/90 py-1.5 px-2 z-50 shadow-[0_-4px_20px_rgba(0,0,0,0.06)]"
         style="padding-bottom: max(env(safe-area-inset-bottom), 0.375rem);">
        <div class="grid grid-cols-5 gap-1 items-center max-w-md mx-auto">
            
            <!-- Tab 1: Home -->
            <a href="{{ route('farmer.dashboard') }}" 
               @if(request()->routeIs('farmer.dashboard')) aria-current="page" @endif
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 {{ request()->routeIs('farmer.dashboard') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="home" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_home') }}</span>
            </a>

            <!-- Tab 2: Agri Shop -->
            <a href="{{ route('farmer.shop') }}" 
               @if(request()->routeIs('farmer.shop*')) aria-current="page" @endif
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 relative {{ request()->routeIs('farmer.shop*') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="store" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_shop') }}</span>
                @if($cartCount > 0)
                    <span class="absolute top-0.5 right-2 w-3.5 h-3.5 bg-emerald-700 text-white text-[9px] font-extrabold rounded-full flex items-center justify-center">
                        {{ $cartCount }}
                    </span>
                @endif
            </a>

            <!-- Tab 3: Krishi Charcha -->
            <a href="{{ route('farmer.charcha') }}" 
               @if(request()->routeIs('farmer.charcha*')) aria-current="page" @endif
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 {{ request()->routeIs('farmer.charcha*') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="chat" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_charcha') }}</span>
            </a>

            <!-- Tab 4: Crop Info -->
            <a href="{{ route('farmer.crop-info') }}" 
               @if(request()->routeIs('farmer.crop-info*')) aria-current="page" @endif
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 {{ request()->routeIs('farmer.crop-info*') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="crop" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_crop_info') }}</span>
            </a>

            <!-- Tab 5: My Farm -->
            <a href="{{ route('farmer.my-farm') }}" 
               @if(request()->routeIs('farmer.my-farm*')) aria-current="page" @endif
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 {{ request()->routeIs('farmer.my-farm*') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="tractor" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_my_farm') }}</span>
            </a>

        </div>
    </nav>

    <!-- Footer for Desktop Only -->
    <footer class="hidden lg:block border-t border-stone-200 mt-12 py-6 text-center text-xs text-stone-500 bg-white">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="font-bold text-slate-800">NxTPerson Private Limited</span>
                <span>•</span>
                <span>{{ __('messages.tagline') }}</span>
            </div>
            <div class="flex items-center gap-4 text-xs text-stone-500">
                <a href="{{ route('farmer.crops.select') }}" class="hover:text-emerald-700 font-medium"><x-icon name="crop" class="w-4 h-4 inline-block" /> {{ __('messages.farmer_app.manage_crops') }}</a>
                <a href="{{ route('farmer.advisory') }}" class="hover:text-emerald-700 font-medium"><x-icon name="microscope" class="w-4 h-4 inline-block" /> {{ __('messages.farmer_app.action_advisory') }}</a>
                <a href="{{ route('farmer.sell.create') }}" class="hover:text-emerald-700 font-medium"><x-icon name="box" class="w-4 h-4 inline-block" /> {{ __('messages.farmer_app.action_sell') }}</a>
                <a href="{{ route('home') }}" class="hover:text-emerald-700">Corporate Portal ↗</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
    @unless(auth()->user()?->isAdmin())
        <x-chat-assistant />
    @endunless
</body>
</html>

