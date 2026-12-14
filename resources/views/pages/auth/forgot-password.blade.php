@extends('layouts.app')

@section('title', 'Forgot Password — NxtPerson Agritech')

@section('content')
<div class="py-14 bg-stone-50 min-h-[70vh]">
    <div class="agri-container flex justify-center">
        <div class="w-full max-w-md bg-white rounded-3xl border border-stone-200 p-8 shadow-sm space-y-6">
            <div>
                <h1 class="text-2xl font-black text-[#0c365b]">Reset Your Password</h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">Enter your registered email address to receive password recovery instructions.</p>
            </div>

            @if(session('status'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Registered Email Address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-hidden" placeholder="you@company.com">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-[#00875a] hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition">
                    Send Password Reset Link
                </button>
            </form>

            <div class="pt-4 border-t border-stone-200 text-center space-y-2 text-xs">
                <p class="text-slate-600">
                    Sole organization owner locked out of email?
                    <a href="{{ route('org.recovery.request') }}" class="text-[#0c365b] font-bold underline">Request Organization Owner Recovery</a>
                </p>
                <p>
                    <a href="{{ route('login') }}" class="text-emerald-700 font-semibold hover:underline">&larr; Back to Login</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
