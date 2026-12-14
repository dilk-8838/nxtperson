@php
    $currentLocale = app()->getLocale();
    $authUser = \Illuminate\Support\Facades\Auth::user();
    $operationalContext = $authUser ? $authUser->operationalContext() : session('demo_role', 'farmer');
    $myDashboardUrl = $authUser ? $authUser->authorizedDashboardUrl() : route('home');
    // Prioritize actual authenticated user role, fallback to demo session role
    $currentRole = $authUser ? $authUser->role : session('demo_role', 'farmer');

    $roleLabels = [
        'farmer' => ['label' => 'Farmer Mode', 'icon' => 'leaf', 'color' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
        'supplier' => ['label' => 'Supplier Mode', 'icon' => 'store', 'color' => 'bg-amber-100 text-amber-800 border-amber-300'],
        'distributor' => ['label' => 'Distributor Mode', 'icon' => 'store', 'color' => 'bg-amber-100 text-amber-800 border-amber-300'],
        'buyer' => ['label' => 'Buyer / Exporter', 'icon' => 'shopping-cart', 'color' => 'bg-blue-100 text-blue-800 border-blue-300'],
        'fpo' => ['label' => 'FPO / Coop Mode', 'icon' => 'users', 'color' => 'bg-teal-100 text-teal-800 border-teal-300'],
        'cooperative' => ['label' => 'FPO / Coop Mode', 'icon' => 'users', 'color' => 'bg-teal-100 text-teal-800 border-teal-300'],
        'logistics' => ['label' => 'Logistics', 'icon' => 'truck', 'color' => 'bg-sky-100 text-sky-800 border-sky-300'],
        'warehouse' => ['label' => 'Warehouse', 'icon' => 'building', 'color' => 'bg-indigo-100 text-indigo-800 border-indigo-300'],
        'finance' => ['label' => 'Finance', 'icon' => 'landmark', 'color' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
        'admin' => ['label' => 'Admin Mode', 'icon' => 'shield-check', 'color' => 'bg-purple-100 text-purple-800 border-purple-300'],
    ];
    $navItems = config('navigation.items', []);

    // Role-specific primary header CTA (mapped strictly to existing authorized routes)
    $ctaConfig = match ($operationalContext) {
        'admin' => [route('admin.index'), 'Admin Console', 'shield-check', 'Admin Console'],
        'fpo', 'cooperative' => [route('fpo.collective.index'), 'Manage Aggregation', 'users', 'Manage FPO Aggregation'],
        'supplier' => [route('supplier.products.index'), 'Manage Products', 'store', 'Manage Supplier Products'],
        'distributor' => [route('distributor.dashboard'), 'Manage Distribution', 'store', 'Manage Distribution'],
        'logistics' => [route('logistics.dashboard'), 'Manage Shipments', 'truck', 'Manage Logistics & Shipments'],
        'warehouse' => [$myDashboardUrl, 'Manage Inventory', 'building', 'Manage Warehouse Inventory'],
        'finance' => [route('invoices.index'), 'Financial Operations', 'landmark', 'Financial Operations'],
        'buyer' => [route('buyer.marketplace'), __('messages.nav.buy_produce') ?: 'Buy Produce', 'shopping-cart', 'Buy Agricultural Produce'],
        default => [route('farmer.sell.create'), __('messages.nav.sell_produce') ?: 'Sell Produce', 'camera', 'Sell Your Produce'],
    };
    [$ctaRoute, $ctaLabel, $ctaIcon, $ctaAriaLabel] = $ctaConfig;
@endphp

<header id="main-header" class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/90 shadow-xs">
    <!-- Top Utility & Role Switcher Bar -->
    <div class="bg-[#071f37] text-slate-200 text-[11px] sm:text-xs py-1.5 px-2.5 sm:px-4 border-b border-[#051627]">
        <div class="w-full max-w-[1440px] mx-auto px-3 sm:px-4 lg:px-4 xl:px-6 flex items-center justify-between gap-1.5 min-w-0">
            <div class="flex items-center gap-2 min-w-0 shrink">
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-[#00875a]/20 text-[#34d399] border border-[#00875a]/40 font-semibold text-[10px] truncate">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#34d399] animate-pulse shrink-0"></span>
                    <span class="truncate">{{ __('messages.simulated_tag') }}</span>
                </span>
                <span class="hidden md:inline text-slate-300 text-[11px] truncate">
                    {{ __('messages.demo_banner') }}
                </span>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @if(config('app.demo_mode', false) && ! app()->environment('production'))
                <!-- Role Switcher Form -->
                <form action="{{ route('demo.switch-role') }}" method="POST" class="hidden sm:flex items-center gap-1.5">
                    @csrf
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Persona:</span>
                    <select name="role" onchange="this.form.submit()" class="bg-[#0c365b] text-white text-[11px] font-semibold rounded-lg border border-slate-600/60 py-0.5 px-2 focus:ring-1 focus:ring-[#34d399] cursor-pointer max-w-[150px] sm:max-w-none truncate" aria-label="Select Demo Persona">
                        <option value="farmer" {{ $currentRole === 'farmer' ? 'selected' : '' }}>Farmer (Suresh)</option>
                        <option value="supplier" {{ in_array($currentRole, ['supplier', 'distributor']) ? 'selected' : '' }}>Supplier (Kisan Seva)</option>
                        <option value="buyer" {{ $currentRole === 'buyer' ? 'selected' : '' }}>Buyer (Adani Agri)</option>
                        <option value="fpo" {{ in_array($currentRole, ['fpo', 'cooperative']) ? 'selected' : '' }}>FPO (Saurashtra Kisan)</option>
                        @if(config('app.demo_admin_enabled', false) || session('preview_admin_authorized') || ($authUser && $authUser->hasRole('admin')))
                            <option value="admin" {{ $currentRole === 'admin' ? 'selected' : '' }}>Admin (Dr. Alok)</option>
                        @endif
                    </select>
                </form>
                @endif

                <!-- Language Switcher -->
                <div class="flex items-center gap-1 border-slate-700 sm:border-l sm:pl-2.5 text-[11px] shrink-0 font-medium">
                    <a href="{{ route('locale.set', 'en') }}" class="px-1.5 py-0.5 rounded transition-colors {{ $currentLocale === 'en' ? 'bg-[#00875a] text-white font-bold' : 'text-slate-300 hover:text-white' }}">EN</a>
                    <span class="text-slate-600">|</span>
                    <a href="{{ route('locale.set', 'hi') }}" class="px-1.5 py-0.5 rounded transition-colors {{ $currentLocale === 'hi' ? 'bg-[#00875a] text-white font-bold' : 'text-slate-300 hover:text-white' }}">हिंदी</a>
                    <span class="text-slate-600">|</span>
                    <a href="{{ route('locale.set', 'gu') }}" class="px-1.5 py-0.5 rounded transition-colors {{ $currentLocale === 'gu' ? 'bg-[#00875a] text-white font-bold' : 'text-slate-300 hover:text-white' }}">ગુજરાતી</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navigation Bar with relative container for full-width mega menu positioning -->
    <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 relative">
        <div class="flex items-center justify-between h-16 sm:h-20 gap-4">
            <!-- Region 1: Brand Logo (fixed, never shrinks) -->
            <a href="{{ route('home') }}" class="flex items-center gap-2 group shrink-0 focus:outline-hidden focus:ring-2 focus:ring-[#0c365b] rounded-lg p-0.5" aria-label="NxtPerson Home">
                <x-logo size="md" />
                <span class="sr-only">NxtPerson</span>
            </a>

            <!-- Region 2: Primary Navigation (5 direct + compact More menu on all desktop widths >=1280px) -->
            @php
                $moreItemIds = ['media', 'career', 'contact-us'];
                $primaryNavItems = array_values(array_filter($navItems, fn ($i) => ! in_array($i['id'] ?? '', $moreItemIds, true)));
                $moreNavItems = array_values(array_filter($navItems, fn ($i) => in_array($i['id'] ?? '', $moreItemIds, true)));
            @endphp
            <nav class="hidden xl:flex flex-1 items-center justify-center gap-1 font-semibold text-slate-700 shrink-0" aria-label="Main Navigation">
                @foreach($primaryNavItems as $item)
                    <x-mega-menu :item="$item" />
                @endforeach

                @if(count($moreNavItems) > 0)
                    <details id="nav-more-dropdown" class="relative shrink-0">
                        <summary class="list-none inline-flex items-center gap-1 px-2.5 py-1.5 text-[13px] font-semibold rounded-xl text-stone-700 hover:text-emerald-800 hover:bg-stone-50 transition-all whitespace-nowrap cursor-pointer select-none focus:outline-hidden focus:ring-2 focus:ring-emerald-600">
                            <span>More</span>
                            <svg class="w-3.5 h-3.5 text-stone-400 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                            </svg>
                        </summary>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 overflow-hidden py-1.5">
                            @foreach($moreNavItems as $item)
                                @php
                                    $moreLabel = isset($item['label_key']) && \Illuminate\Support\Facades\Lang::has($item['label_key'])
                                        ? __($item['label_key'])
                                        : ($item['default_label'] ?? $item['id']);
                                    $moreHref = isset($item['route']) ? route($item['route']) : '/';
                                @endphp
                                <a href="{{ $moreHref }}"
                                   id="nav-link-{{ $item['id'] ?? 'item' }}"
                                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-900 transition-colors">
                                    @if(!empty($item['icon']))
                                        <x-icon :name="$item['icon']" class="w-3.5 h-3.5 text-emerald-700 shrink-0" />
                                    @endif
                                    <span>{{ $moreLabel }}</span>
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
            </nav>

            <!-- Region 3: Right-Side Action Controls (never shrinks, never overlaps nav) -->
            <div class="flex items-center gap-2 shrink-0">
                <!-- Multi-Role Notification Bell & Dropdown Menu -->
                <div class="relative hidden sm:inline-block" id="notification-dropdown-container">
                    <button type="button" 
                            id="notification-bell-btn" 
                            class="relative p-1.5 sm:p-2 rounded-full text-slate-700 hover:text-[#0c365b] hover:bg-slate-100 transition-colors shrink-0 focus:outline-hidden focus:ring-2 focus:ring-[#0c365b] cursor-pointer" 
                            title="Notifications" 
                            aria-label="Notifications"
                            aria-expanded="false"
                            aria-haspopup="true">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span id="notification-unread-badge" class="hidden absolute top-0.5 right-0.5 min-w-[14px] h-3.5 px-0.5 bg-red-600 text-white text-[9px] font-bold rounded-full items-center justify-center animate-pulse">0</span>
                        <span id="buyer-unread-badge" class="hidden"></span>
                        <span id="buyer-bell-btn" class="sr-only">Notifications</span>
                    </button>

                    <!-- Dropdown Panel -->
                    <div id="notification-dropdown-panel" 
                         class="hidden absolute right-0 mt-2 w-72 sm:w-88 md:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200/90 z-50 overflow-hidden"
                         role="region"
                         aria-label="Notifications Panel">
                        <!-- Header -->
                        <div class="p-3 bg-gradient-to-r from-[#0c365b] to-[#071f37] text-white flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-xs sm:text-sm font-bold">Notifications</span>
                                <span id="dropdown-unread-pill" class="text-[10px] bg-[#00875a] text-white font-extrabold px-2 py-0.5 rounded-full hidden">0 Unread</span>
                            </div>
                            <button type="button" 
                                    id="dropdown-mark-all-btn" 
                                    class="text-[11px] text-slate-300 hover:text-white underline font-semibold transition-colors cursor-pointer">
                                Mark all as read
                            </button>
                        </div>

                        <!-- Dropdown Items List -->
                        <div id="dropdown-items-list" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                            <div id="dropdown-empty" class="p-6 text-center text-xs text-slate-500">
                                <div class="mb-2 flex justify-center">
                                    <x-icon name="bell" class="w-8 h-8 text-slate-300" />
                                </div>
                                <p class="font-bold text-slate-700">No unread notifications</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">You're caught up with your updates.</p>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="p-2.5 bg-slate-50 border-t border-slate-100 text-center">
                            <a href="{{ route('notifications.index') }}" 
                               class="text-xs font-bold text-[#0c365b] hover:text-[#00875a] inline-flex items-center gap-1 transition-colors">
                                <span>View all notification history</span>
                                <span>→</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Auth / Compact Account Dropdown -->
                @if($authUser)
                    <details id="nav-account-dropdown" class="relative hidden md:block shrink-0 max-w-full">
                        <summary class="list-none inline-flex items-center gap-1.5 h-9 px-3 text-xs font-semibold rounded-full bg-slate-100 hover:bg-slate-200 text-[#0c365b] border border-slate-200 transition-all whitespace-nowrap cursor-pointer select-none focus:outline-hidden focus:ring-2 focus:ring-[#0c365b]">
                            <x-icon name="user" class="w-3.5 h-3.5 text-[#0c365b] shrink-0" />
                            <span class="max-w-[100px] xl:max-w-[120px] truncate">{{ $authUser->name }}</span>
                            <svg class="w-3 h-3 text-slate-500 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                            </svg>
                        </summary>
                        <div class="absolute right-0 mt-2 w-60 bg-white rounded-2xl shadow-2xl border border-slate-200/90 z-50 overflow-hidden py-1.5">
                            <div class="px-3.5 py-2 border-b border-slate-100">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $authUser->name }}</p>
                                <p class="text-[11px] font-semibold text-emerald-700">{{ $authUser->operationalRoleLabel() }}</p>
                            </div>
                            <a href="{{ $myDashboardUrl }}"
                               id="nav-my-dashboard-link"
                               class="flex items-center gap-2 px-3.5 py-2 text-xs font-bold text-[#0c365b] hover:bg-emerald-50 hover:text-emerald-900 transition-colors">
                                <x-icon name="home" class="w-3.5 h-3.5 text-emerald-700 shrink-0" />
                                <span>My Dashboard</span>
                            </a>
                            <a href="{{ route('profile.show') }}"
                               id="nav-profile-btn"
                               class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                <x-icon name="user" class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                                <span>Profile &amp; Settings</span>
                            </a>
                            @if(in_array($authUser->role, ['buyer', 'admin'], true))
                                <a href="{{ route('enterprise.index') }}"
                                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                    <x-icon name="building" class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                                    <span>Enterprise Portal</span>
                                </a>
                            @endif
                            <a href="{{ route('disputes.index') }}"
                               class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                <x-icon name="shield-check" class="w-3.5 h-3.5 text-slate-500 shrink-0" />
                                <span>Disputes &amp; Mediation</span>
                            </a>
                            @if($authUser->role === 'admin')
                                <a href="{{ route('admin.enterprise.index') }}"
                                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-50 transition-colors">
                                    <x-icon name="shield-check" class="w-3.5 h-3.5 text-amber-700 shrink-0" />
                                    <span>Admin Ops</span>
                                </a>
                            @endif
                            <div class="mt-1 pt-1 border-t border-slate-100 px-2">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            id="nav-logout-btn"
                                            class="w-full flex items-center gap-2 px-2.5 py-2 text-xs font-bold rounded-xl text-rose-700 hover:bg-rose-50 transition-colors cursor-pointer">
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" 
                       id="nav-login-btn" 
                       class="hidden md:inline-flex items-center justify-center h-9 px-3.5 text-xs font-semibold rounded-full border border-slate-300 text-[#0c365b] hover:bg-slate-50 hover:border-slate-400 transition-all whitespace-nowrap shrink-0">
                        Login
                    </a>
                    <a href="{{ route('register') }}" 
                       id="nav-register-btn" 
                       class="hidden sm:inline-flex items-center justify-center h-9 px-3.5 text-xs font-semibold rounded-full border border-emerald-300 text-emerald-800 hover:bg-emerald-50 hover:border-emerald-500 transition-all whitespace-nowrap shrink-0">
                        Register
                    </a>
                @endif

                <!-- Single Primary Header CTA (Sell Produce / Persona CTA) -->
                <a href="{{ $ctaRoute }}" 
                   id="header-primary-cta" 
                   class="inline-flex items-center justify-center gap-1.5 h-9 px-3 sm:px-3.5 text-xs font-bold rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white shadow-xs hover:shadow-md transition-all whitespace-nowrap shrink-0 group" 
                   aria-label="{{ $ctaAriaLabel }}">
                    <x-icon :name="$ctaIcon" class="w-3.5 h-3.5 shrink-0" />
                    <span>{{ $ctaLabel }}</span>
                    <span class="hidden sm:inline group-hover:translate-x-0.5 transition-transform">→</span>
                </a>

                <!-- Mobile Hamburger Toggle Button -->
                <button type="button" 
                        id="mobile-drawer-btn" 
                        class="xl:hidden p-1.5 sm:p-2 rounded-xl text-slate-700 hover:text-slate-900 hover:bg-slate-100 touch-target focus:outline-hidden focus:ring-2 focus:ring-[#0c365b] transition-colors cursor-pointer shrink-0" 
                        aria-label="Toggle Navigation Drawer" 
                        aria-expanded="false" 
                        aria-controls="mobile-drawer">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path id="hamburger-icon" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path id="close-icon" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Drawer Navigation with Accordions -->
    <x-mobile-drawer :items="$navItems" :currentRole="$currentRole" :currentLocale="$currentLocale" :roleLabels="$roleLabels" />
</header>

<style>
    /* Open states for desktop mega menu */
    @media (min-width: 1280px) {
        .mega-menu-item.is-open .mega-menu-panel {
            opacity: 1 !important;
            transform: translateY(0) !important;
            visibility: visible !important;
            pointer-events: auto !important;
        }
        .mega-menu-item.is-open .chevron-icon {
            transform: rotate(180deg);
        }
        .mega-menu-item.is-open .mega-menu-trigger {
            background-color: rgba(240, 253, 244, 0.9);
            color: #065f46;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // --- Desktop Mega Menu Controller ---
        const megaItems = document.querySelectorAll('.mega-menu-item');
        let closeTimer = null;
        let activeItem = null;

        function closeAllMegaMenus() {
            megaItems.forEach(item => {
                item.classList.remove('is-open');
                const trigger = item.querySelector('.mega-menu-trigger');
                if (trigger) {
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
            activeItem = null;
        }

        function openMegaMenu(item) {
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }
            if (activeItem && activeItem !== item) {
                activeItem.classList.remove('is-open');
                const prevTrigger = activeItem.querySelector('.mega-menu-trigger');
                if (prevTrigger) prevTrigger.setAttribute('aria-expanded', 'false');
            }
            item.classList.add('is-open');
            const trigger = item.querySelector('.mega-menu-trigger');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'true');
            }
            activeItem = item;
        }

        megaItems.forEach(item => {
            const trigger = item.querySelector('.mega-menu-trigger');

            // Mouse hover handling with smooth intent bridge
            item.addEventListener('mouseenter', function () {
                if (window.innerWidth >= 1024) {
                    openMegaMenu(item);
                }
            });

            item.addEventListener('mouseleave', function () {
                if (window.innerWidth >= 1024) {
                    closeTimer = setTimeout(function () {
                        closeAllMegaMenus();
                    }, 180);
                }
            });

            // Touch & Click toggle handling
            if (trigger) {
                trigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const isOpen = item.classList.contains('is-open');
                    if (isOpen) {
                        closeAllMegaMenus();
                    } else {
                        openMegaMenu(item);
                    }
                });

                // Keyboard handling for Enter & Space
                trigger.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        const isOpen = item.classList.contains('is-open');
                        if (isOpen) {
                            closeAllMegaMenus();
                        } else {
                            openMegaMenu(item);
                        }
                    }
                });
            }
        });

        // Close when clicking anywhere outside
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.mega-menu-item')) {
                closeAllMegaMenus();
            }
        });

        // Close on Escape key press
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (activeItem) {
                    const trigger = activeItem.querySelector('.mega-menu-trigger');
                    closeAllMegaMenus();
                    if (trigger) trigger.focus();
                }
                const mobileDrawer = document.getElementById('mobile-drawer');
                if (mobileDrawer && !mobileDrawer.classList.contains('hidden')) {
                    toggleMobileDrawer(false);
                }
            }
        });

        // --- Mobile Drawer & Accordion Controller ---
        const drawerBtn = document.getElementById('mobile-drawer-btn');
        const mobileDrawer = document.getElementById('mobile-drawer');
        const hamburgerIcon = document.getElementById('hamburger-icon');
        const closeIcon = document.getElementById('close-icon');

        function toggleMobileDrawer(forceState) {
            if (!mobileDrawer) return;
            const isOpen = forceState !== undefined ? !forceState : mobileDrawer.classList.contains('hidden');
            
            if (isOpen) {
                mobileDrawer.classList.remove('hidden');
                if (hamburgerIcon) hamburgerIcon.classList.add('hidden');
                if (closeIcon) closeIcon.classList.remove('hidden');
                if (drawerBtn) drawerBtn.setAttribute('aria-expanded', 'true');
            } else {
                mobileDrawer.classList.add('hidden');
                if (hamburgerIcon) hamburgerIcon.classList.remove('hidden');
                if (closeIcon) closeIcon.classList.add('hidden');
                if (drawerBtn) drawerBtn.setAttribute('aria-expanded', 'false');
            }
        }

        if (drawerBtn) {
            drawerBtn.addEventListener('click', function () {
                toggleMobileDrawer();
            });
        }

        // Accordion handling inside mobile drawer
        const accordionTriggers = document.querySelectorAll('.mobile-accordion-trigger');
        accordionTriggers.forEach(btn => {
            btn.addEventListener('click', function () {
                const group = btn.closest('.mobile-accordion-group');
                const content = group ? group.querySelector('.mobile-accordion-content') : null;
                const chevron = btn.querySelector('.accordion-chevron');
                
                if (content) {
                    const isExpanded = !content.classList.contains('hidden');
                    if (isExpanded) {
                        content.classList.add('hidden');
                        btn.setAttribute('aria-expanded', 'false');
                        if (chevron) chevron.classList.remove('rotate-180');
                    } else {
                        content.classList.remove('hidden');
                        btn.setAttribute('aria-expanded', 'true');
                        if (chevron) chevron.classList.add('rotate-180');
                    }
                }
            });
        });

        // --- Smart Autohiding Header (Slow, graceful hide on scroll down, reveal on scroll up) ---
        const mainHeader = document.getElementById('main-header');
        if (mainHeader) {
            let lastScrollY = window.pageYOffset || document.documentElement.scrollTop;
            let accumulatedDelta = 0;
            let isTicking = false;

            const MIN_SCROLL_TOP = 150; // Don't hide until scrolled past hero/top banner
            const DOWN_THRESHOLD = 35;  // Meaningful intentional scroll down before hiding
            const UP_THRESHOLD = 15;    // Slight scroll up to reveal immediately

            function handleHeaderScroll() {
                const currentScrollY = window.pageYOffset || document.documentElement.scrollTop;

                // Keep header visible if mobile drawer is open or if keyboard focus is inside header
                if (mobileDrawer && !mobileDrawer.classList.contains('hidden')) {
                    isTicking = false;
                    return;
                }
                if (mainHeader.contains(document.activeElement)) {
                    mainHeader.classList.remove('-translate-y-full');
                    isTicking = false;
                    return;
                }

                // Always keep header visible when near the top of page
                if (currentScrollY <= 80) {
                    mainHeader.classList.remove('-translate-y-full');
                    accumulatedDelta = 0;
                    lastScrollY = currentScrollY;
                    isTicking = false;
                    return;
                }

                const delta = currentScrollY - lastScrollY;

                // Track accumulated scroll in the same direction
                if ((delta > 0 && accumulatedDelta < 0) || (delta < 0 && accumulatedDelta > 0)) {
                    accumulatedDelta = 0;
                }
                accumulatedDelta += delta;

                if (accumulatedDelta >= DOWN_THRESHOLD && currentScrollY > MIN_SCROLL_TOP) {
                    // Sustained scrolling DOWN -> slowly slide header up
                    mainHeader.classList.add('-translate-y-full');
                    closeAllMegaMenus();
                    accumulatedDelta = 0;
                } else if (accumulatedDelta <= -UP_THRESHOLD) {
                    // Scrolling UP -> smoothly slide header back down
                    mainHeader.classList.remove('-translate-y-full');
                    accumulatedDelta = 0;
                }

                lastScrollY = currentScrollY;
                isTicking = false;
            }

            window.addEventListener('scroll', function () {
                if (!isTicking) {
                    window.requestAnimationFrame(handleHeaderScroll);
                    isTicking = true;
                }
            }, { passive: true });

            mainHeader.addEventListener('focusin', function () {
                mainHeader.classList.remove('-translate-y-full');
            });
        }
    });
</script>
