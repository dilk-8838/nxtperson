@extends('layouts.app')

@section('hide_mobile_dock', 'true')
@section('theme', \App\Support\VerticalTheme::forDashboardContext(auth()->check() ? auth()->user()->operationalContext() : 'corporate'))

@section('content')
@php
    $dashUser = \Illuminate\Support\Facades\Auth::user();
    $dashContext = $dashUser ? $dashUser->operationalContext() : 'corporate';
    $dashTheme = \App\Support\VerticalTheme::forDashboardContext($dashContext);
    $dashRoleLabel = $dashUser ? $dashUser->operationalRoleLabel() : 'Guest';
    $dashBadgeClasses = $dashUser ? $dashUser->operationalBadgeClasses() : 'bg-slate-100 text-slate-700';
    $dashOrgName = $dashUser ? $dashUser->operationalOrganizationName() : null;
    $sidebarGroups = config("dashboards.sidebars.{$dashContext}", []);
@endphp

<div class="dash-shell min-h-[calc(100vh-4.5rem)] {{ $dashTheme === 'agriculture' ? 'bg-[#f4f7f2]' : 'bg-[#f1f2f4]' }} flex flex-col lg:flex-row relative text-[#1a1f24]" id="dashboard-shell" data-dashboard-theme="{{ $dashTheme }}">
    <a href="#dashboard-workspace" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:px-3 focus:py-2 focus:rounded-lg focus:bg-[#0c365b] focus:text-white focus:text-xs focus:font-bold">Skip to workspace</a>
    <!-- Mobile/Tablet Workspace Trigger Bar -->
    <div class="lg:hidden bg-white border-b border-[#e3e5e8] px-4 py-2 flex items-center justify-between gap-3 sticky top-0 z-30">
        <button type="button"
                id="dash-sidebar-mobile-open"
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-xs font-semibold text-[#0c365b] hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30"
                aria-controls="dash-sidebar"
                aria-expanded="false">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/>
            </svg>
            <span>Workspace</span>
        </button>
        <div class="flex items-center gap-2 min-w-0">
            @if($dashOrgName)
                <span class="hidden sm:inline text-[11px] font-medium text-slate-500 truncate max-w-[180px]">{{ $dashOrgName }}</span>
            @endif
            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide {{ $dashBadgeClasses }} truncate">
                {{ $dashRoleLabel }}
            </span>
        </div>
    </div>

    <!-- Mobile Backdrop -->
    <div id="dash-sidebar-backdrop" class="hidden fixed inset-0 bg-[#071f37]/40 backdrop-blur-[1px] z-40 lg:hidden"></div>

    <!-- Collapsible Shopify-Inspired Navigation Rail -->
    <aside id="dash-sidebar"
           class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full lg:translate-x-0 lg:static lg:z-auto lg:w-60 bg-[#f8f9fb] border-r border-[#e3e5e8] flex flex-col transition-[width,transform] duration-200 ease-out shrink-0"
           aria-label="Workspace Sidebar">
        <!-- Context Header -->
        <div class="px-3.5 py-3 border-b border-[#e3e5e8]/80 flex items-start justify-between gap-2">
            <div class="min-w-0 dash-sidebar-text flex-1">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                    <span class="text-[10px] font-bold uppercase tracking-[0.06em] text-slate-600 truncate">{{ $dashRoleLabel }}</span>
                </div>
                @hasSection('sidebar-context')
                    <div class="mt-2">@yield('sidebar-context')</div>
                @elseif($dashOrgName)
                    <p class="text-[12px] font-semibold text-[#0c365b] truncate mt-1" title="{{ $dashOrgName }}">{{ $dashOrgName }}</p>
                @endif
            </div>
            <button type="button"
                    id="dash-sidebar-collapse-btn"
                    class="hidden lg:inline-flex items-center justify-center w-7 h-7 rounded-md text-slate-500 hover:text-[#0c365b] hover:bg-white hover:shadow-[0_1px_2px_rgba(0,0,0,0.05)] border border-transparent hover:border-[#e3e5e8] transition-all cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30"
                    title="Collapse or expand sidebar"
                    aria-label="Collapse or expand sidebar"
                    aria-expanded="true">
                <svg class="w-3.5 h-3.5 transition-transform duration-200" id="dash-sidebar-collapse-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                </svg>
            </button>
            <button type="button"
                    id="dash-sidebar-mobile-close"
                    class="lg:hidden inline-flex items-center justify-center w-7 h-7 rounded-md text-slate-500 hover:bg-white hover:text-slate-900 cursor-pointer shrink-0 text-lg leading-none"
                    aria-label="Close workspace menu">
                &times;
            </button>
        </div>

        <!-- Navigation Groups -->
        <nav aria-label="Workspace Navigation" class="flex-1 overflow-y-auto px-2.5 py-3 space-y-4">
            @yield('sidebar-extra')

            @foreach($sidebarGroups as $group)
                <div class="space-y-0.5">
                    <p class="dash-sidebar-text px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.07em] text-slate-600">
                        {{ $group['heading'] }}
                    </p>
                    @foreach($group['items'] as $navItem)
                        @php
                            $href = \Illuminate\Support\Facades\Route::has($navItem['route'])
                                ? route($navItem['route'])
                                : null;
                            $isCurrent = isset($navItem['match']) && request()->routeIs($navItem['match']);
                        @endphp
                        @if($href)
                            <a href="{{ $href }}"
                               title="{{ $navItem['label'] }}"
                               @if($isCurrent && ! \Illuminate\Support\Facades\View::hasSection('sidebar-extra')) aria-current="page" @endif
                               @class([
                                   'group relative flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30',
                                   'bg-white text-[#0c365b] font-semibold shadow-[0_1px_2px_rgba(16,24,40,0.06)] ring-1 ring-[#e3e5e8]' => $isCurrent,
                                   'text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]' => ! $isCurrent,
                               ])>
                                @if($isCurrent)
                                    <span class="hidden lg:block absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-full bg-emerald-600" aria-hidden="true"></span>
                                @endif
                                <x-icon :name="$navItem['icon'] ?? 'home'" @class(['w-4 h-4 shrink-0', 'text-[#0c365b]' => $isCurrent, 'text-slate-500 group-hover:text-[#0c365b]' => ! $isCurrent]) />
                                <span class="dash-sidebar-text truncate">{{ $navItem['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>

        <!-- Sidebar Footer -->
        <div class="px-2.5 py-2.5 border-t border-[#e3e5e8]/80 space-y-1">
            <a href="{{ route('home') }}"
               title="Public Website"
               class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12px] font-medium text-slate-600 hover:text-[#0c365b] hover:bg-white/80 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                <x-icon name="globe" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" />
                <span class="dash-sidebar-text truncate">Public Website</span>
            </a>
        </div>
    </aside>

    <!-- Main Workspace Canvas -->
    <div id="dashboard-workspace" role="region" aria-label="Dashboard Workspace" class="flex-1 min-w-0 px-4 sm:px-6 lg:px-7 py-5 space-y-4">
        @if(auth()->user()?->approvalNotice())
            <x-dashboard.alert-banner variant="warning" :message="auth()->user()->approvalNotice()" />
        @endif
        @if(session('success'))
            <x-dashboard.alert-banner variant="success" :message="session('success')" />
        @endif
        @if(session('info'))
            <x-dashboard.alert-banner variant="info" :message="session('info')" />
        @endif
        @if(session('warning'))
            <x-dashboard.alert-banner variant="warning" :message="session('warning')" />
        @endif
        @if(session('error'))
            <x-dashboard.alert-banner variant="danger" :message="session('error')" />
        @endif
        @if($errors->any())
            <x-dashboard.error-state :errors="$errors->all()" />
        @endif

        <div class="max-w-[1440px] w-full mx-auto space-y-4">
            @yield('dashboard-content')
        </div>
    </div>
</div>

<script>
(() => {
    const sidebar = document.getElementById('dash-sidebar');
    const backdrop = document.getElementById('dash-sidebar-backdrop');
    const openBtn = document.getElementById('dash-sidebar-mobile-open');
    const closeBtn = document.getElementById('dash-sidebar-mobile-close');
    const collapseBtn = document.getElementById('dash-sidebar-collapse-btn');
    const collapseIcon = document.getElementById('dash-sidebar-collapse-icon');
    if (!sidebar) return;

    const applyCollapsed = (collapsed) => {
        sidebar.classList.toggle('lg:w-16', collapsed);
        sidebar.classList.toggle('lg:w-60', !collapsed);
        sidebar.querySelectorAll('.dash-sidebar-text').forEach(el => {
            el.classList.toggle('lg:hidden', collapsed);
        });
        if (collapseBtn) collapseBtn.setAttribute('aria-expanded', String(!collapsed));
        if (collapseIcon) collapseIcon.classList.toggle('rotate-180', collapsed);
    };

    try {
        if (localStorage.getItem('nxt_dash_sidebar_collapsed') === '1') {
            applyCollapsed(true);
        }
    } catch {}

    collapseBtn?.addEventListener('click', () => {
        const next = !sidebar.classList.contains('lg:w-16');
        applyCollapsed(next);
        try { localStorage.setItem('nxt_dash_sidebar_collapsed', next ? '1' : '0'); } catch {}
    });

    const toggleMobile = (open) => {
        const wasOpen = !sidebar.classList.contains('-translate-x-full');
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop?.classList.toggle('hidden', !open);
        openBtn?.setAttribute('aria-expanded', String(open));
        if (open) {
            closeBtn?.focus();
        } else if (wasOpen) {
            openBtn?.focus();
        }
    };
    openBtn?.addEventListener('click', () => toggleMobile(true));
    closeBtn?.addEventListener('click', () => toggleMobile(false));
    backdrop?.addEventListener('click', () => toggleMobile(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') toggleMobile(false);
    });
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form instanceof HTMLFormElement && form.dataset.confirm) {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        }
    });
})();
</script>
@endsection
