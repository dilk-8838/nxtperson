<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title', 'NxtPerson Farmer App — Digitising Agriculture, Empowering Farmers')</title>
    <meta name="description" content="@yield('meta_description', 'Mobile-first agricultural operating companion for Indian farmers with crop personalization, expert advisory, local agro stores, and farming community discussions.')">

    <!-- PWA & Mobile Viewport Configuration -->
    <meta name="theme-color" content="#00875a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="NxtPerson Farmer">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Noto+Sans+Gujarati:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo-mark.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Styles & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col bg-[#f7f8f6] text-slate-800 font-sans antialiased selection:bg-emerald-200 selection:text-emerald-900 pb-24 lg:pb-8">

    @php
        $activeFarmer = auth()->user() ?? \App\Models\User::where('role', 'farmer')->first();
        $farmerProfile = $activeFarmer?->farmerProfile;
        $farmerDistrict = $farmerProfile?->district ?? $activeFarmer?->district ?? 'Rajkot';
        $cartCount = $activeFarmer ? \App\Models\FarmerCartItem::where('user_id', $activeFarmer->id)->sum('quantity') : 0;
        $unreadNotificationCount = $activeFarmer ? $activeFarmer->unreadNotifications()->count() : 0;
        $currentLocale = app()->getLocale();
    @endphp

    <!-- Top Farmer Header (Mobile & Desktop) -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-stone-200 shadow-sm transition-all duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-14 sm:h-16 gap-3">
                
                <!-- Left: Logo & App Switcher -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('farmer.dashboard') }}" class="flex items-center gap-2 group">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-700 to-emerald-500 flex items-center justify-center text-white shadow-sm ring-1 ring-emerald-600/20 group-hover:scale-105 transition-transform">
                            <span class="text-xl"><x-icon name="leaf" class="w-5 h-5 inline-block" /></span>
                        </div>
                        <div class="flex flex-col">
                            <div class="flex items-center gap-1.5">
                                <span class="font-extrabold text-base sm:text-lg tracking-tight text-slate-900">NxtPerson</span>
                                <span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-1.5 py-0.5 rounded-full uppercase tracking-wider">Farmer</span>
                            </div>
                            <span class="text-[10px] text-stone-500 font-medium hidden sm:inline">{{ __('messages.tagline') }}</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Tabs (Hidden on mobile, mobile uses bottom dock) -->
                <nav class="hidden lg:flex items-center gap-1 xl:gap-2">
                    <a href="{{ route('farmer.dashboard') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-colors flex items-center gap-1.5 {{ request()->routeIs('farmer.dashboard') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80 shadow-xs' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        <span><x-icon name="home" class="w-4 h-4 inline-block" /></span> {{ __('messages.farmer_app.tab_home') }}
                    </a>
                    <a href="{{ route('farmer.shop') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-colors flex items-center gap-1.5 {{ request()->routeIs('farmer.shop*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80 shadow-xs' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        <span><x-icon name="store" class="w-4 h-4 inline-block" /></span> {{ __('messages.farmer_app.tab_shop') }}
                    </a>
                    <a href="{{ route('farmer.charcha') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-colors flex items-center gap-1.5 {{ request()->routeIs('farmer.charcha*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80 shadow-xs' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        <span><x-icon name="chat" class="w-4 h-4 inline-block" /></span> {{ __('messages.farmer_app.tab_charcha') }}
                    </a>
                    <a href="{{ route('farmer.crop-info') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-colors flex items-center gap-1.5 {{ request()->routeIs('farmer.crop-info*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80 shadow-xs' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        <span><x-icon name="crop" class="w-4 h-4 inline-block" /></span> {{ __('messages.farmer_app.tab_crop_info') }}
                    </a>
                    <a href="{{ route('farmer.my-farm') }}" 
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold transition-colors flex items-center gap-1.5 {{ request()->routeIs('farmer.my-farm*') ? 'bg-emerald-50 text-emerald-800 font-bold border border-emerald-200/80 shadow-xs' : 'text-stone-600 hover:text-emerald-700 hover:bg-stone-50' }}">
                        <span><x-icon name="tractor" class="w-4 h-4 inline-block" /></span> {{ __('messages.farmer_app.tab_my_farm') }}
                    </a>
                </nav>

                <!-- Right: Location, Language, Notifications, Cart & Farmer Profile -->
                <div class="flex items-center gap-2 sm:gap-3">
                    
                    <!-- Location Pill -->
                    <div class="flex items-center gap-1 bg-stone-100 hover:bg-stone-200/80 text-stone-700 text-xs font-semibold px-2.5 py-1.5 rounded-full border border-stone-200/70 transition-colors cursor-pointer"
                         title="Active Agronomic District">
                        <span class="text-emerald-600"><x-icon name="map-pin" class="w-5 h-5 inline-block" /></span>
                        <span class="max-w-[80px] sm:max-w-none truncate">{{ $farmerDistrict }}</span>
                    </div>

                    <!-- Language Switcher Pill -->
                    <div class="relative" x-data="{ open: false }">
                        <div class="flex items-center bg-emerald-50 border border-emerald-200 rounded-full p-0.5 text-xs font-bold text-emerald-800">
                            <a href="{{ url('/locale/en') }}" class="px-2 py-1 rounded-full transition-all {{ $currentLocale === 'en' ? 'bg-emerald-700 text-white shadow-xs' : 'hover:text-emerald-950' }}">EN</a>
                            <a href="{{ url('/locale/hi') }}" class="px-2 py-1 rounded-full transition-all {{ $currentLocale === 'hi' ? 'bg-emerald-700 text-white shadow-xs' : 'hover:text-emerald-950' }}">हिंदी</a>
                            <a href="{{ url('/locale/gu') }}" class="px-2 py-1 rounded-full transition-all {{ $currentLocale === 'gu' ? 'bg-emerald-700 text-white shadow-xs' : 'hover:text-emerald-950' }}">ગુજ</a>
                        </div>
                    </div>

                    <!-- Cart Icon with Count -->
                    <a href="{{ route('farmer.cart') }}" 
                       class="relative p-2 rounded-full text-stone-600 hover:text-emerald-700 hover:bg-stone-100 transition-colors"
                       title="{{ __('messages.farmer_app.cart') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        @if($cartCount > 0)
                            <span class="absolute top-0.5 right-0.5 w-4 h-4 bg-emerald-600 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center animate-pulse">
                                {{ $cartCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Notification Bell -->
                    <a href="{{ route('notifications.index') }}" 
                       class="relative p-2 rounded-full text-stone-600 hover:text-emerald-700 hover:bg-stone-100 transition-colors"
                       title="Notifications">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                        @if($unreadNotificationCount > 0)
                            <span class="absolute top-0.5 right-0.5 w-4 h-4 bg-amber-500 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center">
                                {{ $unreadNotificationCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Farmer Avatar / Profile Link -->
                    <a href="{{ route('farmer.my-farm') }}" class="flex items-center gap-1.5 pl-1" title="{{ $activeFarmer?->name ?? 'Farmer Profile' }}">
                        <div class="relative w-8 h-8 rounded-full bg-emerald-700 text-white font-bold text-xs flex items-center justify-center ring-2 ring-emerald-200">
                            {{ substr($activeFarmer?->name ?? 'Suresh Patel', 0, 1) }}
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 border-2 border-white rounded-full"></span>
                        </div>
                    </a>

                    <!-- Back to Main Website link (Subtle for convenience) -->
                    <a href="{{ route('home') }}" class="hidden md:inline-flex text-xs text-stone-500 hover:text-stone-800 font-medium ml-2 px-2 py-1 rounded border border-stone-200/60" title="Visit Corporate Portal">
                        Site ↗
                    </a>
                </div>

            </div>
        </div>
    </header>

    <!-- Flash Status Messages -->
    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3 w-full">
            <div class="bg-emerald-700 text-white text-xs sm:text-sm py-2.5 px-4 rounded-xl shadow-xs flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="font-bold"><x-icon name="check-circle" class="w-5 h-5 inline-block" /></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-emerald-200 hover:text-white"><x-icon name="info" class="w-4 h-4 inline-block" /></button>
            </div>
        </div>
    @endif

    @if(session('warning'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-3 w-full">
            <div class="bg-amber-600 text-white text-xs sm:text-sm py-2.5 px-4 rounded-xl shadow-xs flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="font-bold"><x-icon name="info" class="w-5 h-5 inline-block" /></span>
                    <span>{{ session('warning') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-amber-200 hover:text-white"><x-icon name="info" class="w-4 h-4 inline-block" /></button>
            </div>
        </div>
    @endif

    <!-- Main Dynamic Canvas -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 py-3 sm:py-6">
        @yield('content')
    </main>

    <!-- Mobile Bottom Navigation Dock (Fixed at bottom on phones and small screens) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-stone-200/90 py-1.5 px-2 z-50 shadow-[0_-4px_20px_rgba(0,0,0,0.06)]"
         style="padding-bottom: max(env(safe-area-inset-bottom), 0.375rem);">
        <div class="grid grid-cols-5 gap-1 items-center max-w-md mx-auto">
            
            <!-- Tab 1: Home -->
            <a href="{{ route('farmer.dashboard') }}" 
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 {{ request()->routeIs('farmer.dashboard') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="home" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_home') }}</span>
            </a>

            <!-- Tab 2: Agri Shop -->
            <a href="{{ route('farmer.shop') }}" 
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 relative {{ request()->routeIs('farmer.shop*') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="store" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_shop') }}</span>
                @if($cartCount > 0)
                    <span class="absolute top-0.5 right-2 w-3.5 h-3.5 bg-emerald-600 text-white text-[9px] font-extrabold rounded-full flex items-center justify-center">
                        {{ $cartCount }}
                    </span>
                @endif
            </a>

            <!-- Tab 3: Krishi Charcha -->
            <a href="{{ route('farmer.charcha') }}" 
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 {{ request()->routeIs('farmer.charcha*') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="chat" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_charcha') }}</span>
            </a>

            <!-- Tab 4: Crop Info -->
            <a href="{{ route('farmer.crop-info') }}" 
               class="flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all duration-150 {{ request()->routeIs('farmer.crop-info*') ? 'text-emerald-700 font-bold bg-emerald-50/80 scale-105' : 'text-stone-500 hover:text-emerald-600' }}">
                <span class="text-xl leading-none"><x-icon name="crop" class="w-5 h-5 inline-block" /></span>
                <span class="text-[10px] tracking-tight mt-1 line-clamp-1">{{ __('messages.farmer_app.tab_crop_info') }}</span>
            </a>

            <!-- Tab 5: My Farm -->
            <a href="{{ route('farmer.my-farm') }}" 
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
                <span class="font-bold text-slate-800">NxtPerson Private Limited</span>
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
</body>
</html>

