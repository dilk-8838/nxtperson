@extends('layouts.app')

@section('title', 'Organization Owner Recovery — NxtPerson Agritech')

@section('content')
<div class="py-12 sm:py-14 bg-[#f4f7fa] min-h-[70vh]">
    <div class="agri-container flex justify-center">
        <div class="w-full max-w-lg bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="h-1.5 bg-[#0c365b]" aria-hidden="true"></div>
            <div class="p-6 sm:p-8 space-y-6">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0c365b]">Organization Owner Recovery</h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        If an organization's sole owner has lost access to their registered email, submit an authorized recovery request with official incorporation/GST proof for NxtPerson Administrator verification.
                    </p>
                </div>

                @if(session('status'))
                    <div role="status" aria-live="polite" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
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
                            <label for="org_recovery_type" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Organization Type</label>
                            <select id="org_recovery_type" name="organization_type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                                <option value="buyer" @selected(old('organization_type') === 'buyer')>Corporate Buyer</option>
                                <option value="logistics" @selected(old('organization_type') === 'logistics')>Logistics / 3PL</option>
                                <option value="supplier" @selected(old('organization_type') === 'supplier')>Supplier</option>
                                <option value="fpo" @selected(old('organization_type') === 'fpo')>FPO / Cooperative</option>
                            </select>
                        </div>
                        <div>
                            <label for="org_recovery_identifier" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Org Slug / CIN / GST</label>
                            <input id="org_recovery_identifier" type="text" name="organization_identifier" value="{{ old('organization_identifier') }}" required autocomplete="organization" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-mono uppercase focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]" placeholder="e.g. 24AAACA1234A1Z5">
                        </div>
                    </div>
                    <div>
                        <label for="org_recovery_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Authorized Requester Name</label>
                        <input id="org_recovery_name" type="text" name="requester_name" value="{{ old('requester_name') }}" required autocomplete="name" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="org_recovery_email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">New Contact Email</label>
                            <input id="org_recovery_email" type="email" name="requester_email" value="{{ old('requester_email') }}" required autocomplete="email" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                        </div>
                        <div>
                            <label for="org_recovery_phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Contact Phone</label>
                            <input id="org_recovery_phone" type="tel" name="requester_phone" value="{{ old('requester_phone') }}" autocomplete="tel" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-mono tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                        </div>
                    </div>
                    <div>
                        <label for="org_recovery_mode" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Recovery Mode</label>
                        <select id="org_recovery_mode" name="recovery_mode" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">
                            <option value="additional_owner" @selected(old('recovery_mode', 'additional_owner') === 'additional_owner')>Additional Owner Access (preserves existing legitimate owners)</option>
                            <option value="compromised_owner" @selected(old('recovery_mode') === 'compromised_owner')>Confirmed Compromised-Owner Recovery (revokes only the specified owner)</option>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">Recovery never auto-approves a pending or rejected organization, and never revokes all existing owners automatically.</p>
                    </div>
                    <div id="compromised_owner_field" class="{{ old('recovery_mode') === 'compromised_owner' ? '' : 'hidden' }}">
                        <label for="org_compromised_email" class="block text-xs font-bold text-rose-800 uppercase tracking-wider mb-1">Compromised Owner Email (Only Account to Revoke)</label>
                        <input id="org_compromised_email" type="email" name="compromised_owner_email" value="{{ old('compromised_owner_email') }}" class="w-full rounded-xl border border-rose-300 bg-rose-50/40 px-3 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/30 focus-visible:border-rose-600" placeholder="compromised-owner@organization.com">
                        <p class="text-[11px] text-rose-700 mt-1">Only this specifically named account's ownership and active sessions will be revoked upon administrator approval.</p>
                    </div>
                    <div>
                        <label for="org_recovery_reason" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Reason for Recovery</label>
                        <textarea id="org_recovery_reason" name="reason" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 focus-visible:border-[#0c365b]">{{ old('reason') }}</textarea>
                    </div>
                    <div>
                        <label for="org_recovery_doc" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Board Resolution / Authorization Document</label>
                        <input id="org_recovery_doc" type="file" name="supporting_document" required accept=".pdf,.jpg,.jpeg,.png" aria-describedby="org_recovery_doc_hint" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#eaf1f8] file:text-[#0c365b] file:font-semibold file:cursor-pointer">
                        <p id="org_recovery_doc_hint" class="text-[11px] text-slate-500 mt-1">Accepted formats: PDF, JPG, PNG up to 5MB.</p>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-sm transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                        Submit Recovery Request
                    </button>
                </form>

                <div class="pt-4 border-t border-slate-200 flex items-center justify-between text-xs">
                    <a href="{{ route('password.request') }}" class="text-slate-600 font-semibold hover:text-[#0c365b] hover:underline">Forgot Password?</a>
                    <a href="{{ route('login') }}" class="text-[#0c365b] font-semibold hover:underline">&larr; Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(() => {
    const mode = document.getElementById('org_recovery_mode');
    const field = document.getElementById('compromised_owner_field');
    const email = document.getElementById('org_compromised_email');
    if (!mode || !field || !email) return;
    const sync = () => {
        const isComp = mode.value === 'compromised_owner';
        field.classList.toggle('hidden', !isComp);
        email.required = isComp;
    };
    mode.addEventListener('change', sync);
    sync();
})();
</script>
@endsection
