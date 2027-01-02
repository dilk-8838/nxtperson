@php
    $__themeOverride = trim($__env->yieldContent('theme'));
    $__activeTheme = \App\Support\VerticalTheme::resolve(request(), $__themeOverride !== '' ? $__themeOverride : null);
    $__activeThemeMeta = \App\Support\VerticalTheme::meta($__activeTheme);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" data-theme="{{ $__activeTheme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title', __('site.meta.default_title', ['brand' => config('brand.name')]))</title>
    <meta name="description" content="@yield('meta_description', __('site.meta.default_description', ['brand' => config('brand.name')]))">
    <meta property="og:site_name" content="{{ config('brand.name') }}">
    <meta property="og:title" content="@yield('title', __('site.meta.default_title', ['brand' => config('brand.name')]))">
    @php
        $__canonicalBase = rtrim((string) config('app.url'), '/');
        $__canonicalHost = parse_url($__canonicalBase, PHP_URL_HOST) ?: '';
        $__isPublicOrigin = str_starts_with($__canonicalBase, 'https://')
            && ! in_array(strtolower($__canonicalHost), ['localhost', '127.0.0.1', '::1'], true);
    @endphp
    @if($__isPublicOrigin)
        <link rel="canonical" href="{{ $__canonicalBase . (request()->getPathInfo() === '/' ? '/' : rtrim(request()->getPathInfo(), '/')) }}">
    @endif

    <!-- Fonts: self-hosted variable WOFF2 bundled via Vite (resources/css/fonts.css) -->

    <!-- Favicon & Brand Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo-mark.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    <!-- Progressive Web App Meta & Manifest -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="{{ $__activeThemeMeta['theme_color'] }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ config('brand.short_name') }}">

    <!-- Organization Structured Data -->
    @php
        $__orgJsonLd = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('brand.name'),
            'url' => url('/'),
            'sameAs' => [
                config('brand.social.linkedin'),
                config('brand.social.instagram'),
                config('brand.social.youtube'),
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    @endphp
    <script type="application/ld+json">
        {!! $__orgJsonLd !!}
    </script>

    <!-- Localized JS UI Strings (K38-L) -->
    @php
        $__nxtI18nJson = json_encode([
            'saving' => __('site.progress.saving'),
            'uploading' => __('site.progress.uploading'),
            'signing_in' => __('site.progress.signing_in'),
            'creating' => __('site.progress.creating'),
            'submitting' => __('site.progress.submitting'),
            'processing' => __('site.progress.processing'),
            'load_error' => __('site.progress.load_error'),
            'retry' => __('site.progress.retry'),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    @endphp
    <script>window.__nxtI18n = {!! $__nxtI18nJson !!};</script>

    <!-- Styles & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $__showFarmerMobileDock = trim($__env->yieldContent('hide_mobile_dock')) !== 'true'
        && (! auth()->check() || auth()->user()->operationalContext() === 'farmer');
@endphp
<body data-theme="{{ $__activeTheme }}" class="min-h-full flex flex-col theme-canvas selection:bg-emerald-100 selection:text-emerald-900 {{ $__showFarmerMobileDock ? 'pb-16 lg:pb-0' : '' }} overflow-x-hidden">

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[60] focus:rounded-lg focus:bg-[#0c365b] focus:px-4 focus:py-3 focus:font-bold focus:text-white">{{ __('sections.skip') }}</a>

    <!-- Navbar Component -->
    @include('components.navbar')

    <!-- Flash Status Messages -->
    @if(session('role_message'))
        <div class="bg-emerald-800 text-white text-xs sm:text-sm py-2 px-4 shadow-sm border-b border-emerald-900 animate-fadeIn">
            <div class="agri-container flex items-center justify-between">
                <span class="flex items-center gap-2 font-medium">
                    <span class="text-base"><x-icon name="check-circle" class="w-5 h-5 inline-block" /></span> {{ session('role_message') }}
                </span>
                <button type="button" onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss message" class="text-emerald-100 hover:text-white text-base font-bold">✕</button>
            </div>
        </div>
    @endif
    @if(session('notice'))
        <div class="bg-amber-800 text-white text-xs sm:text-sm py-2 px-4 shadow-sm border-b border-amber-900 animate-fadeIn">
            <div class="agri-container flex items-center justify-between">
                <span class="flex items-center gap-2 font-medium">
                    <span class="text-base"><x-icon name="info" class="w-5 h-5 inline-block" /></span> {{ session('notice') }}
                </span>
                <button type="button" onclick="this.parentElement.parentElement.remove()" aria-label="Dismiss notice" class="text-amber-100 hover:text-white text-base font-bold">✕</button>
            </div>
        </div>
    @endif

    <!-- Main Content Canvas -->
    <main id="main" tabindex="-1" class="flex-grow focus:outline-none">
        @yield('content')
    </main>

    <!-- Real-Time Buyer Notification Popup Toast -->
    @include('components.realtime-notification-popup')

    <!-- Footer Component -->
    @include('components.footer')

    @if($__showFarmerMobileDock)
    <!-- Mobile Bottom Navigation Dock (Farmer & Public contexts only — NAV-004) -->
    <nav aria-label="{{ __('site.mobile_dock.aria_label') }}" class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-stone-200 py-1.5 px-3 flex justify-around items-center shadow-lg text-[12px] font-medium text-stone-600">
        <a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 p-1 touch-target justify-center {{ request()->routeIs('home') ? 'text-emerald-800 font-bold' : 'hover:text-emerald-700' }}">
            <span class="text-lg"><x-icon name="crop" class="w-5 h-5 inline-block" /></span>
            <span>{{ __('site.mobile_dock.home') }}</span>
        </a>
        <a href="{{ route('advisory.index') }}" class="flex flex-col items-center gap-0.5 p-1 touch-target justify-center {{ request()->routeIs('advisory.*') ? 'text-emerald-800 font-bold' : 'hover:text-emerald-700' }}">
            <span class="text-lg"><x-icon name="microscope" class="w-5 h-5 inline-block" /></span>
            <span>{{ __('site.mobile_dock.advisory') }}</span>
        </a>
        <a href="{{ route('weather.index') }}" class="flex flex-col items-center gap-0.5 p-1 touch-target justify-center {{ request()->routeIs('weather.*') ? 'text-emerald-800 font-bold' : 'hover:text-emerald-700' }}">
            <span class="text-lg"><x-icon name="cloud-sun" class="w-5 h-5 inline-block" /></span>
            <span>{{ __('site.mobile_dock.weather') }}</span>
        </a>
        <a href="{{ route('mandi.index') }}" class="flex flex-col items-center gap-0.5 p-1 touch-target justify-center {{ request()->routeIs('mandi.*') ? 'text-emerald-800 font-bold' : 'hover:text-emerald-700' }}">
            <span class="text-lg"><x-icon name="trending-up" class="w-5 h-5 inline-block" /></span>
            <span>{{ __('site.mobile_dock.mandi') }}</span>
        </a>
        <a href="{{ route('satellite.index') }}" class="flex flex-col items-center gap-0.5 p-1 touch-target justify-center {{ request()->routeIs('satellite.*') ? 'text-emerald-800 font-bold' : 'hover:text-emerald-700' }}">
            <span class="text-lg"><x-icon name="satellite" class="w-5 h-5 inline-block" /></span>
            <span>{{ __('site.mobile_dock.ndvi') }}</span>
        </a>
    </nav>
    @endif

    <!-- Micro JS for Interactive Elements & PWA Registration -->
    <script>
        // Smooth scroll helper
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // Register Service Worker for PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
