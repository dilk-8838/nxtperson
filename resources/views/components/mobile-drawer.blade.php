@props(['items', 'currentRole', 'currentLocale', 'roleLabels'])

<div id="mobile-drawer" 
     class="hidden xl:hidden border-t border-stone-200 bg-white/98 backdrop-blur-xl px-4 py-5 shadow-2xl transition-all max-h-[85vh] overflow-y-auto"
     role="dialog"
     aria-modal="true"
     aria-label="{{ __('l3.mobile_nav.drawer_aria') }}">

    <!-- Mobile Navigation List -->
    <div class="space-y-2 mb-6">
        <!-- Direct Mobile Download App Link -->
        <a href="{{ route('download-app') }}" 
           class="flex items-center justify-between px-3.5 py-3 rounded-2xl text-sm font-bold text-orange-900 bg-orange-50 hover:bg-orange-100 transition-colors border border-orange-200/90 {{ request()->routeIs('download-app') ? 'ring-2 ring-orange-500 bg-orange-100 font-extrabold' : '' }}">
            <div class="flex items-center gap-2.5">
                <x-icon name="smartphone" class="w-5 h-5 text-orange-600" />
                <div class="flex items-center gap-1.5">
                    <span>{{ __('l3.mobile_nav.download_app') }}</span>
                    <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded-full bg-orange-200 text-orange-950 uppercase">{{ __('l3.mobile_nav.mobile_app_badge') }}</span>
                </div>
            </div>
            <span class="text-orange-600 font-bold" aria-hidden="true">→</span>
        </a>

        <!-- Direct Mobile Notifications Link -->
        <a href="{{ route('notifications.index') }}" 
           class="flex items-center justify-between px-3.5 py-3 rounded-2xl text-sm font-bold text-[#0c365b] bg-slate-50 hover:bg-slate-100 transition-colors border border-slate-200/80 {{ request()->routeIs('notifications.*') ? 'bg-emerald-50 text-emerald-900 font-extrabold' : '' }}">
            <div class="flex items-center gap-2.5">
                <x-icon name="bell" class="w-5 h-5 text-[#0c365b]" />
                <span>{{ __('l3.mobile_nav.notifications') }}</span>
            </div>
            <span class="text-stone-500" aria-hidden="true">→</span>
        </a>

        @if(\Illuminate\Support\Facades\Auth::check())
            <!-- Direct Mobile Dashboard, Profile & Enterprise Shortcuts -->
            <a href="{{ \Illuminate\Support\Facades\Auth::user()->authorizedDashboardUrl() }}"
               id="mobile-drawer-dashboard-link"
               class="flex items-center justify-between px-3.5 py-3 rounded-2xl text-sm font-bold text-emerald-900 bg-emerald-50 hover:bg-emerald-100 transition-colors border border-emerald-200/80">
                <div class="flex items-center gap-2.5">
                    <x-icon name="home" class="w-4 h-4 text-emerald-700" />
                    <span>{{ __('l3.mobile_nav.my_dashboard') }}</span>
                </div>
                <span class="text-emerald-700" aria-hidden="true">→</span>
            </a>

            <a href="{{ route('profile.show') }}" 
               class="flex items-center justify-between px-3.5 py-3 rounded-2xl text-sm font-bold text-slate-800 bg-slate-50 hover:bg-slate-100 transition-colors border border-slate-200/80 {{ request()->routeIs('profile.*') ? 'bg-emerald-50 text-emerald-900 font-extrabold' : '' }}">
                <div class="flex items-center gap-2.5">
                    <x-icon name="user" class="w-5 h-5 text-[#0c365b]" />
                    <span>{{ __('l3.mobile_nav.my_profile') }}</span>
                </div>
                <span class="text-stone-500" aria-hidden="true">→</span>
            </a>

            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('enterprise.index') }}"
                   class="flex items-center justify-center px-3 py-2.5 rounded-xl text-xs font-bold text-[#0c365b] bg-slate-100 hover:bg-slate-200 transition-colors">
                    {{ __('l3.mobile_nav.enterprise_portal') }}
                </a>
                <a href="{{ route('disputes.index') }}"
                   class="flex items-center justify-center px-3 py-2.5 rounded-xl text-xs font-bold text-[#0c365b] bg-slate-100 hover:bg-slate-200 transition-colors">
                    {{ __('l3.mobile_nav.disputes') }}
                </a>
            </div>
            @if($currentRole === 'admin')
                <a href="{{ route('admin.enterprise.index') }}"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition-colors">
                    <span>Admin Enterprise Operations</span>
                    <span>→</span>
                </a>
            @endif
        @endif

        <!-- Direct Mobile Auth Links (Logout or Login & Register) -->
        @if(\Illuminate\Support\Facades\Auth::check())
            <form action="{{ route('logout') }}" method="POST" class="pt-1 pb-1">
                @csrf
                <button type="submit"
                        id="mobile-drawer-logout-btn"
                        class="w-full flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold border border-rose-200 text-rose-700 bg-rose-50 hover:bg-rose-100 transition-colors shadow-2xs cursor-pointer">
                    <span>{{ __('l3.mobile_nav.logout') }}</span>
                </button>
            </form>
        @elseif(!request()->routeIs('home'))
            <div class="grid grid-cols-2 gap-2 pt-1 pb-1">
                <a href="{{ route('login') }}" 
                   id="mobile-drawer-login-btn"
                   class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold border border-slate-300 text-[#0c365b] bg-white hover:bg-slate-50 transition-colors shadow-2xs">
                    <x-icon name="user" class="w-3.5 h-3.5 text-[#0c365b]" />
                    <span>{{ __('l3.mobile_nav.login') }}</span>
                </a>
                <a href="{{ route('register') }}" 
                   id="mobile-drawer-register-btn"
                   class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold bg-[#0c365b] hover:bg-[#071f37] text-white transition-colors shadow-2xs">
                    <x-icon name="user" class="w-3.5 h-3.5 text-white" />
                    <span>{{ __('l3.mobile_nav.register') }}</span>
                </a>
            </div>
        @endif
        @foreach($items as $item)
            @php
                $label = isset($item['label_key']) && \Illuminate\Support\Facades\Lang::has($item['label_key']) 
                    ? __($item['label_key']) 
                    : ($item['default_label'] ?? $item['id']);

                $isMega = ($item['type'] ?? '') === 'mega';
                $itemId = $item['id'] ?? 'mobile-item';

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
                } elseif ($itemId === 'products' || $itemId === 'marketplace' || $itemId === 'agri-products' || $itemId === 'manufacturers') {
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
                <!-- Direct Mobile Link -->
                @php
                    $mobileLinkUrl = ($itemId === 'home' && \Illuminate\Support\Facades\Auth::check())
                        ? \Illuminate\Support\Facades\Auth::user()->authorizedDashboardUrl()
                        : (isset($item['route']) ? route($item['route']) : '/');
                @endphp
                <a href="{{ $mobileLinkUrl }}" 
                   class="flex items-center justify-between px-3.5 py-3 rounded-2xl text-sm font-bold text-stone-800 hover:bg-emerald-50 hover:text-emerald-900 transition-colors {{ $isActive ? 'bg-emerald-50 text-emerald-900 font-extrabold' : '' }}">
                    <div class="flex items-center gap-2.5">
                        @if(!empty($item['icon']))
                            <x-icon :name="$item['icon']" class="w-4 h-4 text-emerald-800" />
                        @endif
                        <span>{{ $label }}</span>
                    </div>
                    <span class="text-stone-500">→</span>
                </a>
            @else
                <!-- Mobile Accordion Section -->
                <div class="mobile-accordion-group rounded-2xl border border-stone-200/80 overflow-hidden bg-stone-50/50">
                    <button type="button" 
                            class="mobile-accordion-trigger w-full flex items-center justify-between px-3.5 py-3 text-sm font-bold text-stone-800 hover:bg-stone-100 transition-colors cursor-pointer {{ $isActive ? 'text-emerald-900 bg-emerald-50/70' : '' }}" 
                            aria-expanded="false" 
                            aria-controls="accordion-panel-{{ $itemId }}">
                        <div class="flex items-center gap-2.5">
                            @if(!empty($item['icon']))
                                <x-icon :name="$item['icon']" class="w-4 h-4 text-emerald-800" />
                            @endif
                            <span>{{ $label }}</span>
                            @if(!empty($item['badge']) || !empty($item['badge_key']))
                                <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    {{ (!empty($item['badge_key']) && \Illuminate\Support\Facades\Lang::has($item['badge_key'])) ? __($item['badge_key']) : ($item['badge'] ?? '') }}
                                </span>
                            @endif
                        </div>
                        <svg class="accordion-chevron w-4 h-4 text-stone-500 transition-transform duration-200" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.25a.75.75 0 01-1.06 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <!-- Accordion Collapsible Content -->
                    <div id="accordion-panel-{{ $itemId }}" class="mobile-accordion-content hidden px-3 pt-2 pb-3 bg-white border-t border-stone-200/70 space-y-3">
                        @foreach($item['columns'] ?? [] as $col)
                            @php
                                $colTitle = isset($col['title_key']) && \Illuminate\Support\Facades\Lang::has($col['title_key'])
                                    ? __($col['title_key'])
                                    : ($col['default_title'] ?? '');
                            @endphp
                            @php
                                $colRouteUrl = (!empty($col['route']) && \Illuminate\Support\Facades\Route::has($col['route']))
                                    ? route($col['route'])
                                    : null;
                            @endphp
                            <div class="space-y-1">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-stone-500 px-2 pt-1 flex items-center gap-1.5">
                                    @if(!empty($col['icon']))
                                        <x-icon :name="$col['icon']" class="w-3 h-3 text-stone-500" />
                                    @endif
                                    @if($colRouteUrl)
                                        <a href="{{ $colRouteUrl }}" class="hover:text-emerald-800 transition-colors">{{ $colTitle }} →</a>
                                    @else
                                        <span>{{ $colTitle }}</span>
                                    @endif
                                </div>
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
                                    @endphp
                                    <a href="{{ $url }}" class="flex items-start gap-2.5 p-2 rounded-xl text-xs hover:bg-emerald-50 text-stone-700 hover:text-emerald-900 transition-colors">
                                        @if(!empty($link['icon']))
                                            <x-icon :name="$link['icon']" class="w-3.5 h-3.5 shrink-0 text-emerald-700 mt-0.5" />
                                        @endif
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-stone-800 leading-tight">{{ $linkLabel }}</span>
                                                @if(!empty($link['badge']) || !empty($link['badge_key']))
                                                    <span class="text-[8px] font-bold px-1 rounded bg-emerald-100 text-emerald-800">
                                                        {{ (!empty($link['badge_key']) && \Illuminate\Support\Facades\Lang::has($link['badge_key'])) ? __($link['badge_key']) : ($link['badge'] ?? '') }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if($linkDesc !== '')
                                                <span class="text-[10px] text-stone-500 block leading-tight mt-0.5 line-clamp-1">{{ $linkDesc }}</span>
                                            @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <!-- Mobile Language Selector & Role Switcher Section -->
    <div class="pt-4 border-t border-stone-200">
        <!-- Language Switcher -->
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-stone-500 uppercase tracking-wider">{{ __('l3.mobile_nav.select_language') }}</span>
            <div class="flex items-center gap-1 bg-stone-100 p-0.5 rounded-lg text-xs">
                <a href="{{ route('locale.set', 'en') }}" class="px-2 py-1 rounded-md font-semibold {{ $currentLocale === 'en' ? 'bg-white text-emerald-900 shadow-2xs' : 'text-stone-600' }}">English</a>
                <a href="{{ route('locale.set', 'hi') }}" class="px-2 py-1 rounded-md font-semibold {{ $currentLocale === 'hi' ? 'bg-white text-emerald-900 shadow-2xs' : 'text-stone-600' }}">हिंदी</a>
                <a href="{{ route('locale.set', 'gu') }}" class="px-2 py-1 rounded-md font-semibold {{ $currentLocale === 'gu' ? 'bg-white text-emerald-900 shadow-2xs' : 'text-stone-600' }}">ગુજરાતી</a>
            </div>
        </div>

        @if(config('app.demo_mode', false) && ! app()->environment('production'))
        <!-- Role Switcher -->
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-stone-500 uppercase tracking-wider">Active Demo Persona</span>
            <span class="text-xs px-2.5 py-0.5 rounded-full font-bold flex items-center gap-1.5 {{ $roleLabels[$currentRole]['color'] ?? '' }}">
                <x-icon :name="$roleLabels[$currentRole]['icon'] ?? 'leaf'" class="w-3.5 h-3.5" />
                <span>{{ $roleLabels[$currentRole]['label'] ?? 'Farmer' }}</span>
            </span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-center text-xs">
            <form action="{{ route('demo.switch-role') }}" method="POST">
                @csrf
                <input type="hidden" name="role" value="farmer">
                <button type="submit" class="w-full py-2 px-1 rounded-xl border text-stone-700 bg-stone-50 hover:bg-emerald-50 flex items-center justify-center gap-1.5 {{ $currentRole === 'farmer' ? 'border-emerald-600 bg-emerald-50 font-bold text-emerald-900' : 'border-stone-200' }}">
                    <x-icon name="leaf" class="w-3.5 h-3.5" />
                    <span>Farmer</span>
                </button>
            </form>
            <form action="{{ route('demo.switch-role') }}" method="POST">
                @csrf
                <input type="hidden" name="role" value="supplier">
                <button type="submit" class="w-full py-2 px-1 rounded-xl border text-stone-700 bg-stone-50 hover:bg-amber-50 flex items-center justify-center gap-1.5 {{ in_array($currentRole, ['supplier', 'distributor']) ? 'border-amber-600 bg-amber-50 font-bold text-amber-900' : 'border-stone-200' }}">
                    <x-icon name="store" class="w-3.5 h-3.5" />
                    <span>Supplier</span>
                </button>
            </form>
            <form action="{{ route('demo.switch-role') }}" method="POST">
                @csrf
                <input type="hidden" name="role" value="buyer">
                <button type="submit" class="w-full py-2 px-1 rounded-xl border text-stone-700 bg-stone-50 hover:bg-blue-50 flex items-center justify-center gap-1.5 {{ $currentRole === 'buyer' ? 'border-blue-600 bg-blue-50 font-bold text-blue-900' : 'border-stone-200' }}">
                    <x-icon name="shopping-cart" class="w-3.5 h-3.5" />
                    <span>Buyer</span>
                </button>
            </form>
            <form action="{{ route('demo.switch-role') }}" method="POST">
                @csrf
                <input type="hidden" name="role" value="fpo">
                <button type="submit" class="w-full py-2 px-1 rounded-xl border text-stone-700 bg-stone-50 hover:bg-teal-50 flex items-center justify-center gap-1.5 {{ in_array($currentRole, ['fpo', 'cooperative']) ? 'border-teal-600 bg-teal-50 font-bold text-teal-900' : 'border-stone-200' }}">
                    <x-icon name="users" class="w-3.5 h-3.5" />
                    <span>FPO / Coop</span>
                </button>
            </form>
            @if(config('app.demo_admin_enabled', false) || session('preview_admin_authorized') || (\Illuminate\Support\Facades\Auth::user()?->hasRole('admin')))
            <form action="{{ route('demo.switch-role') }}" method="POST" class="col-span-2 sm:col-span-1">
                @csrf
                <input type="hidden" name="role" value="admin">
                <button type="submit" class="w-full py-2 px-1 rounded-xl border text-stone-700 bg-stone-50 hover:bg-purple-50 flex items-center justify-center gap-1.5 {{ $currentRole === 'admin' ? 'border-purple-600 bg-purple-50 font-bold text-purple-900' : 'border-stone-200' }}">
                    <x-icon name="shield-check" class="w-3.5 h-3.5" />
                    <span>Admin</span>
                </button>
            </form>
            @endif
        </div>
        @endif


    </div>
</div>
