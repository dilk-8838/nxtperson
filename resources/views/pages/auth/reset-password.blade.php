@extends('layouts.app')

@section('title', 'Set New Password — NxtPerson Agritech')

@section('content')
<div class="py-14 bg-stone-50 min-h-[70vh]">
    <div class="agri-container flex justify-center">
        <div class="w-full max-w-md bg-white rounded-3xl border border-stone-200 p-8 shadow-sm space-y-6">
            <div>
                <h1 class="text-2xl font-black text-[#0c365b]">Create New Password</h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">Enter your email and choose a strong new password (minimum 8 characters).</p>
            </div>

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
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
                    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">New Password</label>
                    <input id="password" type="password" name="password" required minlength="8" class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirm Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-[#00875a] hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition">
                    Reset Password
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
