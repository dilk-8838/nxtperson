@extends('layouts.app')

@section('title', __('pages.login.title'))

@section('content')
<div class="py-10 sm:py-14 bg-[#f4f7fa] min-h-[70vh]">
    <div class="agri-container flex justify-center">
        <div class="w-full max-w-4xl bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Visual Brand Panel (Desktop) -->
            <div class="hidden lg:flex lg:col-span-5 relative bg-[#071f37] text-white flex-col justify-between p-8 overflow-hidden">
                <img src="{{ asset('images/generated/hero-collaboration.webp') }}" alt="" width="1344" height="756" loading="eager" decoding="async" class="absolute inset-0 w-full h-full object-cover object-center opacity-35" aria-hidden="true">
                <div class="absolute inset-0 bg-gradient-to-t from-[#071f37] via-[#071f37]/75 to-[#0c365b]/60" aria-hidden="true"></div>
                <div class="relative z-10">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#00875a]/30 border border-[#00875a]/60 text-[#dcfce7] text-[11px] font-bold uppercase tracking-wider">{{ __('pages.login.panel_badge') }}</span>
                    <h2 class="text-2xl font-extrabold text-white mt-4 leading-snug">{{ __('pages.login.panel_heading') }}</h2>
                    <p class="text-sm text-slate-200/90 mt-3 leading-relaxed">{{ __('pages.login.panel_desc') }}</p>
                </div>
                <div class="relative z-10 pt-6 border-t border-white/15 text-xs text-slate-300 space-y-1">
                    <div class="font-semibold text-white">{{ __('pages.login.panel_help') }}</div>
                    <a href="{{ route('contact.index') }}" class="text-[#86efac] hover:underline">{{ __('pages.login.panel_contact') }}</a>
                </div>
            </div>

            <!-- Right Form Column -->
            <div class="lg:col-span-7 p-6 sm:p-9">
            <div class="text-center mb-6">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[#eaf1f8] text-[#0c365b] mb-3 shadow-xs">
                    <x-icon name="shield-check" class="w-6 h-6" />
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">{{ __('messages.nav.login') }}</h1>
                <p class="text-xs sm:text-sm text-stone-500 mt-1">
                    @if(! app()->isProduction() && config('app.demo_mode', false))
                        {{ __('pages.login.subtitle_demo') }}
                    @else
                        {{ __('pages.login.subtitle_prod') }}
                    @endif
                </p>
            </div>

            @if(! app()->isProduction() && config('app.demo_mode', false))
            <!-- Prominent Demonstration Notice -->
            <x-alert variant="amber" title="Demonstration Onboarding Policy:" class="mb-6">
                Mobile authentication below uses a simulated demonstration engine. <strong>No commercial SMS gateway is connected and no carrier text messages are dispatched.</strong> Use simulated OTP: <code class="bg-amber-200 px-1.5 py-0.5 rounded font-mono font-bold">123456</code>.
            </x-alert>
            @endif

            @if(session('otp_sent'))
                <x-alert variant="emerald" title="Simulated OTP Dispatched:" class="mb-6">
                    {{ session('otp_sent') }}
                </x-alert>
            @endif

            @if($errors->any())
                <x-alert variant="rose" title="{{ __('pages.login.error_title') }}" class="mb-6">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <!-- Standard Email / Phone & Password Login Form -->
            <form action="{{ route('login.submit') }}" method="POST" class="space-y-4 mb-6">
                @csrf
                <div>
                    <label for="login-identifier" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1">
                        {{ __('pages.login.label_identifier') }}
                    </label>
                    <input id="login-identifier" type="text" name="login" value="{{ old('login') }}" required autocomplete="username" placeholder="{{ __('pages.login.placeholder_identifier') }}" class="w-full rounded-xl border border-stone-300 bg-white py-2.5 px-3.5 text-sm font-medium text-stone-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="login-password" class="block text-xs font-bold text-stone-700 uppercase tracking-wider">
                            {{ __('pages.login.label_password') }}
                        </label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#0c365b] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded">
                            {{ __('pages.login.forgot_password') }}
                        </a>
                    </div>
                    <div class="relative">
                        <input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="{{ __('pages.login.placeholder_password') }}" class="w-full rounded-xl border border-stone-300 bg-white py-2.5 pl-3.5 pr-11 text-sm font-medium text-stone-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                        <button type="button" data-toggle-password="login-password" data-label-show="{{ __('pages.login.show_password') }}" data-label-hide="{{ __('pages.login.hide_password') }}" aria-label="{{ __('pages.login.show_password') }}" aria-pressed="false" class="absolute inset-y-0 right-0 flex items-center px-3 text-stone-500 hover:text-[#0c365b] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded-r-xl">
                            <span class="pw-show"><x-icon name="eye" class="w-4 h-4" /></span>
                            <span class="pw-hide hidden"><x-icon name="eye-off" class="w-4 h-4" /></span>
                        </button>
                    </div>
                </div>

                <button type="submit" data-loading-action="signing_in" class="w-full py-3 px-4 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-sm transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                    {{ __('pages.login.submit') }}
                </button>
            </form>

            <p class="text-center text-xs text-slate-600 pb-2 border-b border-slate-100">
                {{ __('pages.login.new_here') }}
                <a href="{{ route('register') }}" class="font-semibold text-[#0c365b] hover:underline">{{ __('pages.login.create_account') }}</a>
            </p>

            @if(! app()->isProduction() && config('app.demo_mode', false))
            <!-- 2-Step Simulated OTP Form -->
            <form action="{{ route('demo.verify-otp') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-stone-700 uppercase tracking-wider mb-1.5">
                        Gujarat Farmer Mobile Number
                    </label>
                    <div class="flex">
                        <span class="inline-flex items-center px-3.5 rounded-l-xl border border-r-0 border-stone-300 bg-stone-100 text-stone-600 text-xs font-mono font-bold">+91</span>
                        <input aria-label="Gujarat Farmer Mobile Number" type="text" name="phone" value="{{ session('simulated_phone', '9876543210') }}" class="w-full rounded-r-xl border border-stone-300 bg-white py-2.5 px-3 text-sm text-stone-900 font-mono focus:ring-2 focus:ring-emerald-600 focus:outline-hidden" placeholder="Enter 10-digit mobile">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-stone-700 uppercase tracking-wider">
                            Simulated Demonstration OTP
                        </label>
                        <span class="text-[11px] text-emerald-700 font-semibold">Demo Code: 123456</span>
                    </div>
                    <input aria-label="Simulated Demonstration OTP" type="text" name="otp" value="123456" maxlength="6" class="w-full rounded-xl border border-stone-300 bg-stone-50 py-2.5 px-4 text-center text-lg font-mono font-bold tracking-widest text-emerald-900 focus:bg-white focus:ring-2 focus:ring-emerald-600 focus:outline-hidden" placeholder="123456">
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm shadow-md transition-all flex items-center justify-center gap-2">
                    <span><x-icon name="crop" class="w-4 h-4 inline-block" /></span>
                    <span>Verify Simulated OTP & Access Farmer Portal</span>
                </button>
            </form>

            <!-- Quick Single-Click Demo Switcher -->
            <div class="mt-8 pt-6 border-t border-stone-200">
                <span class="block text-xs font-semibold text-stone-500 uppercase tracking-wider text-center mb-3">
                    Or Instant 1-Click Role Perspective:
                </span>
                <div class="grid grid-cols-3 gap-2">
                    <form action="{{ route('demo.switch-role') }}" method="POST">
                        @csrf
                        <input type="hidden" name="role" value="farmer">
                        <button type="submit" class="w-full py-2 px-1 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-900 text-xs font-bold hover:bg-emerald-100 transition-colors">
                            <x-icon name="crop" class="w-4 h-4 inline-block" /> Farmer (Rajkot)
                        </button>
                    </form>
                    <form action="{{ route('demo.switch-role') }}" method="POST">
                        @csrf
                        <input type="hidden" name="role" value="distributor">
                        <button type="submit" class="w-full py-2 px-1 rounded-lg border border-amber-300 bg-amber-50 text-amber-900 text-xs font-bold hover:bg-amber-100 transition-colors">
                            <x-icon name="building" class="w-4 h-4 inline-block" /> Distributor (Anand)
                        </button>
                    </form>
                    @if(config('app.demo_admin_enabled', false) || session('preview_admin_authorized') || (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->hasRole('admin')))
                    <form action="{{ route('demo.switch-role') }}" method="POST">
                        @csrf
                        <input type="hidden" name="role" value="admin">
                        <button type="submit" class="w-full py-2 px-1 rounded-lg border border-purple-300 bg-purple-50 text-purple-900 text-xs font-bold hover:bg-purple-100 transition-colors">
                            <x-icon name="shield-check" class="w-4 h-4 inline-block" /> Admin (Lead)
                        </button>
                    </form>
                    @else
                    <form action="{{ route('demo.switch-role') }}" method="POST">
                        @csrf
                        <input type="hidden" name="role" value="buyer">
                        <button type="submit" class="w-full py-2 px-1 rounded-lg border border-blue-300 bg-blue-50 text-blue-900 text-xs font-bold hover:bg-blue-100 transition-colors">
                            <x-icon name="shopping-cart" class="w-4 h-4 inline-block" /> Buyer (Saurashtra Agro)
                        </button>
                    </form>
                    @endif
                </div>

                @if(!empty(config('app.preview_admin_key')) && !session('preview_admin_authorized'))
                <details class="mt-4 pt-3 border-t border-stone-200 text-left">
                    <summary class="text-[11px] font-semibold text-stone-500 cursor-pointer hover:text-stone-700">
                        Authorized Demonstrator Access (Unlock Admin Persona)
                    </summary>
                    <form action="{{ route('demo.admin-unlock') }}" method="POST" class="mt-2.5 flex gap-2">
                        @csrf
                        <input aria-label="Enter preview passkey" type="password" name="admin_key" placeholder="Enter preview passkey" class="text-xs px-2.5 py-1.5 rounded-lg border border-stone-300 bg-white focus:ring-1 focus:ring-emerald-600 focus:outline-hidden flex-1">
                        <button type="submit" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-stone-800 hover:bg-stone-900 text-white transition-colors">
                            Unlock
                        </button>
                    </form>
                </details>
                @endif
            </div>
            @endif
            </div>
        </div>
    </div>
</div>
<script>
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? (btn.dataset.labelHide || 'Hide password') : (btn.dataset.labelShow || 'Show password'));
            btn.querySelector('.pw-show')?.classList.toggle('hidden', show);
            btn.querySelector('.pw-hide')?.classList.toggle('hidden', !show);
        });
    });
</script>
@endsection
