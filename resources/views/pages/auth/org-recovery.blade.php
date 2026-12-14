@extends('layouts.app')

@section('title', 'Organization Owner Recovery — NxtPerson Agritech')

@section('content')
<div class="py-14 bg-stone-50 min-h-[70vh]">
    <div class="agri-container flex justify-center">
        <div class="w-full max-w-lg bg-white rounded-3xl border border-stone-200 p-8 shadow-sm space-y-6">
            <div>
                <h1 class="text-2xl font-black text-[#0c365b]">Organization Owner Recovery</h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">
                    If an organization's sole owner has lost access to their registered email, submit an authorized recovery request with official incorporation/GST proof for NxtPerson Administrator verification.
                </p>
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

            <form action="{{ route('org.recovery.submit') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Organization Type</label>
                        <select name="organization_type" required class="w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm">
                            <option value="buyer">Corporate Buyer</option>
                            <option value="logistics">Logistics / 3PL</option>
                            <option value="supplier">Supplier</option>
                            <option value="fpo">FPO / Cooperative</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Org Slug / CIN / GST</label>
                        <input type="text" name="organization_identifier" value="{{ old('organization_identifier') }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm" placeholder="e.g. 24AAACA1234A1Z5">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Authorized Requester Name</label>
                    <input type="text" name="requester_name" value="{{ old('requester_name') }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">New Contact Email</label>
                        <input type="email" name="requester_email" value="{{ old('requester_email') }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Contact Phone</label>
                        <input type="text" name="requester_phone" value="{{ old('requester_phone') }}" class="w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Reason for Recovery</label>
                    <textarea name="reason" rows="3" required class="w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm">{{ old('reason') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Board Resolution / Authorization Document (PDF/JPG/PNG)</label>
                    <input type="file" name="supporting_document" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-sm transition">
                    Submit Recovery Request
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
