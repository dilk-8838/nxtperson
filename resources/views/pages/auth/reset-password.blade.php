@extends('layouts.app')

@section('title', 'Set New Password — NxtPerson Agritech')

@section('content')
<div class="py-12 sm:py-14 bg-[#f4f7fa] min-h-[70vh]">
    <div class="agri-container flex justify-center">
        <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1.5 bg-[#0c365b]" aria-hidden="true"></div>
            <div class="p-6 sm:p-8 space-y-6">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0c365b]">Create New Password</h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">Enter your registered email and choose a strong new password.</p>
                </div>

                @if($errors->any())
                    <div role="alert" class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Registered Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                    </div>
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">New Password</label>
                        <div class="relative">
                            <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="reset-pw-hint" class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                            <button type="button" data-toggle-password="password" aria-label="Show password" aria-pressed="false" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-[#0c365b] cursor-pointer rounded-r-xl">
                                <span class="pw-show"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span class="pw-hide hidden"><x-icon name="eye-off" class="w-4 h-4" /></span>
                            </button>
                        </div>
                        <p id="reset-pw-hint" class="text-[12px] text-slate-500 mt-1">Minimum 8 characters.</p>
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirm Password</label>
                        <div class="relative">
                            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                            <button type="button" data-toggle-password="password_confirmation" aria-label="Show confirm password" aria-pressed="false" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-[#0c365b] cursor-pointer rounded-r-xl">
                                <span class="pw-show"><x-icon name="eye" class="w-4 h-4" /></span>
                                <span class="pw-hide hidden"><x-icon name="eye-off" class="w-4 h-4" /></span>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-sm transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                        Reset Password
                    </button>
                </form>

                <div class="pt-4 border-t border-slate-200 text-center text-xs">
                    <a href="{{ route('login') }}" class="text-[#0c365b] font-semibold hover:underline">&larr; Back to Login</a>
                </div>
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
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.querySelector('.pw-show')?.classList.toggle('hidden', show);
            btn.querySelector('.pw-hide')?.classList.toggle('hidden', !show);
        });
    });
</script>
@endsection
