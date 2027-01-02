@extends('layouts.app')

@section('title', 'AI Crop Advisory Hub & Leaf Diagnostics - NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47] mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">Crop Advisory Hub</span>
        </nav>

        @if(config('app.demo_mode', false) && ! app()->isProduction())
        <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
            <x-icon name="info" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" />
            <div class="text-xs sm:text-sm text-amber-900">
                <span class="font-bold">{{ __('messages.simulated_tag') }}:</span>
                Diagnostic analyses, biological remedy recommendations, and agronomist triage escalations are simulated demonstration outputs for Gujarat agro-ecological zones. No outbound carrier SMS is dispatched.
            </div>
        </div>
        @endif

        @if(session('success'))
            <div role="status" aria-live="polite" class="mb-6 p-4 rounded-xl bg-[#eaf4e8] border border-[#b6d1b0] text-[#14532d] text-xs sm:text-sm flex items-center justify-between gap-3">
                <span>{{ session('success') }}</span>
                <span class="text-[#15803d] font-bold inline-flex items-center gap-1 shrink-0">
                    <x-icon name="check-circle" class="w-4 h-4" />
                    <span>Ticket Active</span>
                </span>
            </div>
        @endif

        {{-- COMPACT WORKBENCH HEADER --}}
        <header class="mb-8 flex flex-col lg:flex-row lg:items-end justify-between gap-4 border-b border-[#d4e4d0] pb-6">
            <div class="space-y-2 max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d] inline-flex items-center gap-1.5">
                    <x-icon name="microscope" class="w-4 h-4" />
                    <span>Neural Agronomic Diagnostic Engine</span>
                </p>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">
                    Submit Crop Symptoms for AI Diagnosis
                </h1>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Follow the four steps below to describe crop symptoms, attach an optional field photo, and submit for diagnostic triage and agronomist review.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('advisory.expert') }}" class="px-4 py-2 rounded-lg bg-white border border-[#b6d1b0] hover:bg-[#eaf4e8] text-[#14532d] text-xs font-bold transition-colors">
                    Agronomist Panel
                </a>
                <a href="{{ route('advisory.history') }}" class="px-4 py-2 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-xs font-bold transition-colors">
                    Advisory History
                </a>
            </div>
        </header>

        {{-- 2-COLUMN DIAGNOSTIC WORKBENCH (8/4) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- LEFT (8 cols): 4-STEP DIAGNOSTIC FORM --}}
            <div class="lg:col-span-8 bg-white rounded-xl border border-[#d4e4d0] overflow-hidden">
                <form action="{{ route('advisory.store') }}" method="POST" enctype="multipart/form-data" class="divide-y divide-[#d4e4d0]">
                    @csrf

                    {{-- STEP 01: TARGET CROP --}}
                    <fieldset class="p-6 sm:p-7 space-y-4">
                        <div class="flex items-start gap-3">
                            <span class="h-9 w-9 rounded-full bg-[#14532d] text-white flex items-center justify-center shrink-0"><x-icon name="crop" class="nxi-plain w-4 h-4" /></span>
                            <div>
                                <legend class="text-base font-extrabold text-[#0c365b]">Select Target Gujarat Crop <span class="text-rose-700">*</span></legend>
                                <p class="text-xs text-slate-500 mt-0.5">Choose the crop showing symptoms.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pl-0 sm:pl-10">
                            @foreach($crops as $c)
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-[#d4e4d0] bg-[#fafcf7] hover:bg-[#eaf4e8]/60 cursor-pointer transition-colors has-[:checked]:border-[#15803d] has-[:checked]:bg-[#eaf4e8] has-[:checked]:text-[#14532d] focus-within:ring-2 focus-within:ring-[#15803d]">
                                    <input type="radio" name="crop_slug" value="{{ $c->slug }}" {{ (old('crop_slug') ? old('crop_slug') === $c->slug : $loop->first) ? 'checked' : '' }} class="text-[#15803d] focus:ring-[#15803d]">
                                    <span class="text-xs font-bold truncate">{{ $c->en_name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('crop_slug')
                            <p id="err-crop_slug" class="text-xs text-rose-700 sm:pl-10">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    {{-- STEP 02: SYMPTOM PATTERN & DESCRIPTION --}}
                    <fieldset class="p-6 sm:p-7 space-y-4">
                        <div class="flex items-start gap-3">
                            <span class="h-9 w-9 rounded-full bg-[#14532d] text-white flex items-center justify-center shrink-0"><x-icon name="microscope" class="nxi-plain w-4 h-4" /></span>
                            <div>
                                <legend class="text-base font-extrabold text-[#0c365b]">Describe Observed Symptoms <span class="text-rose-700">*</span></legend>
                                <p class="text-xs text-slate-500 mt-0.5">Pick an optional symptom pattern, then describe what you see in the field.</p>
                            </div>
                        </div>

                        <div class="space-y-4 sm:pl-10">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-[#d4e4d0] text-xs font-semibold cursor-pointer hover:bg-[#fafcf7] has-[:checked]:border-[#15803d] has-[:checked]:bg-[#eaf4e8] focus-within:ring-2 focus-within:ring-[#15803d]">
                                    <input type="radio" name="symptom_key" value="bollworm" class="text-[#15803d]">
                                    <span>Bollworm / Larval holes</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-[#d4e4d0] text-xs font-semibold cursor-pointer hover:bg-[#fafcf7] has-[:checked]:border-[#15803d] has-[:checked]:bg-[#eaf4e8] focus-within:ring-2 focus-within:ring-[#15803d]">
                                    <input type="radio" name="symptom_key" value="curl" class="text-[#15803d]">
                                    <span>Leaf curling / Yellow veins</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-lg border border-[#d4e4d0] text-xs font-semibold cursor-pointer hover:bg-[#fafcf7] has-[:checked]:border-[#15803d] has-[:checked]:bg-[#eaf4e8] focus-within:ring-2 focus-within:ring-[#15803d]">
                                    <input type="radio" name="symptom_key" value="blight" class="text-[#15803d]">
                                    <span>Water-soaked blight spots</span>
                                </label>
                            </div>

                            <div>
                                <label for="issue_description" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Detailed Symptom Description <span class="text-rose-700">*</span>
                                </label>
                                <textarea name="issue_description" id="issue_description" rows="3" @error('issue_description') aria-invalid="true" aria-describedby="err-issue_description" @enderror class="w-full rounded-lg border border-slate-300 bg-white p-3.5 text-sm text-slate-900 focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden" placeholder="Describe symptoms, e.g.: Leaves are curling upward with sticky honeydew on underside; observed whiteflies on cotton squares...">{{ old('issue_description', (config('app.demo_mode', false) && ! app()->isProduction()) ? 'Observed green bolls dropping with tiny entry holes and pinkish larvae inside flowers.' : '') }}</textarea>
                                @error('issue_description')
                                    <p id="err-issue_description" class="text-xs text-rose-700 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>

                    {{-- STEP 03: KEYBOARD-ACCESSIBLE FIELD PHOTO UPLOAD --}}
                    <fieldset class="p-6 sm:p-7 space-y-4">
                        <div class="flex items-start gap-3">
                            <span class="h-9 w-9 rounded-full bg-[#14532d] text-white flex items-center justify-center shrink-0"><x-icon name="camera" class="nxi-plain w-4 h-4" /></span>
                            <div>
                                <legend class="text-base font-extrabold text-[#0c365b]">Field Photo Evidence (Optional)</legend>
                                <p class="text-xs text-slate-500 mt-0.5">JPEG, PNG, or WEBP up to 10 MB. Daylight close-ups work best.</p>
                            </div>
                        </div>

                        <div class="sm:pl-10">
                            <input type="file" name="image" id="leaf-file-input" class="sr-only peer" accept="image/*" onchange="previewUpload(this)">
                            <label for="leaf-file-input" class="block border-2 border-dashed border-slate-300 hover:border-[#15803d] peer-focus-visible:ring-2 peer-focus-visible:ring-[#15803d] peer-focus-visible:border-[#15803d] rounded-xl p-5 sm:p-6 text-center bg-[#fafcf7] hover:bg-[#eaf4e8]/30 transition-colors cursor-pointer">
                                <x-icon name="camera" class="w-6 h-6 text-[#15803d] mx-auto mb-2" />
                                <span class="block text-xs sm:text-sm font-bold text-slate-800" id="upload-label" aria-live="polite">
                                    Select or attach field photo from your phone or device
                                </span>
                                <span class="block text-[11px] text-slate-500 mt-1">
                                    Press Enter or Space when focused to browse files
                                </span>
                            </label>
                            @error('image')
                                <p id="err-image" class="text-xs text-rose-700 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </fieldset>

                    {{-- STEP 04: CONTACT & SUBMIT --}}
                    <fieldset class="p-6 sm:p-7 space-y-5 bg-[#fafcf7]/60">
                        <div class="flex items-start gap-3">
                            <span class="h-9 w-9 rounded-full bg-[#14532d] text-white flex items-center justify-center shrink-0"><x-icon name="users" class="nxi-plain w-4 h-4" /></span>
                            <div>
                                <legend class="text-base font-extrabold text-[#0c365b]">Farmer Details &amp; Submit</legend>
                                <p class="text-xs text-slate-500 mt-0.5">Optional contact details for ticket tracking and follow-up.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:pl-10">
                            <div>
                                <label for="farmer_name" class="block text-xs font-bold text-slate-700 mb-1">Farmer Name</label>
                                <input id="farmer_name" type="text" name="farmer_name" value="{{ Auth::user() ? Auth::user()->name : ((config('app.demo_mode', false) && ! app()->isProduction()) ? 'Suresh Patel' : '') }}" class="w-full rounded-lg border border-slate-300 py-2.5 px-3 text-xs bg-white focus:ring-2 focus:ring-[#15803d]">
                            </div>
                            <div>
                                <label for="farmer_phone" class="block text-xs font-bold text-slate-700 mb-1">Mobile Number</label>
                                <input id="farmer_phone" type="text" name="farmer_phone" value="{{ Auth::user() ? Auth::user()->phone : ((config('app.demo_mode', false) && ! app()->isProduction()) ? '9876543210' : '') }}" class="w-full rounded-lg border border-slate-300 py-2.5 px-3 text-xs bg-white font-mono tabular-nums focus:ring-2 focus:ring-[#15803d]">
                            </div>
                            <div>
                                <label for="farmer_district" class="block text-xs font-bold text-slate-700 mb-1">Gujarat District</label>
                                <select id="farmer_district" name="farmer_district" class="w-full rounded-lg border border-slate-300 py-2.5 px-3 text-xs bg-white focus:ring-2 focus:ring-[#15803d]">
                                    <option value="Rajkot" selected>Rajkot (Saurashtra)</option>
                                    <option value="Anand">Anand (Charotar)</option>
                                    <option value="Banaskantha">Banaskantha (Deesa)</option>
                                    <option value="Surat">Surat (South Gujarat)</option>
                                    <option value="Mehsana">Mehsana (North Gujarat)</option>
                                </select>
                            </div>
                        </div>

                        <div class="pt-3 sm:pl-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <span class="text-xs text-slate-600 inline-flex items-center gap-1.5">
                                <x-icon name="shield-check" class="w-4 h-4 text-[#15803d]" />
                                <span>{{ (config('app.demo_mode', false) && ! app()->isProduction()) ? 'Simulated AI Inference Engine • SLA: < 5s' : 'Agronomic Triage Engine' }}</span>
                            </span>
                            <button type="submit" class="min-h-[46px] px-6 py-3 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-extrabold text-sm transition-colors inline-flex items-center justify-center gap-2 focus-visible:ring-2 focus-visible:ring-[#15803d] cursor-pointer">
                                <x-icon name="leaf" class="w-4 h-4" />
                                <span>Generate AI Diagnosis</span>
                            </button>
                        </div>
                    </fieldset>
                </form>
            </div>

            {{-- RIGHT (4 cols): STICKY SUPPORT RAIL --}}
            <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
                @if(config('app.demo_mode', false) && ! app()->isProduction())
                <div class="bg-white rounded-xl border border-[#d4e4d0] p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-[#14532d] flex items-center gap-2">
                        <x-icon name="bolt" class="w-4 h-4 text-[#b0511a]" />
                        <span>Fast Demo Test Cases</span>
                    </h2>
                    <p class="text-xs text-slate-600">Select a sample scenario to populate the form:</p>
                    <div class="divide-y divide-[#d4e4d0] border-y border-[#d4e4d0]">
                        <button type="button" onclick="setPreset('cotton', 'bollworm', 'Observed green bolls dropping with tiny entry holes and pinkish larvae inside flowers in Gondal taluka.')" class="w-full text-left py-3 hover:bg-[#fafcf7] transition-colors text-xs cursor-pointer px-2 -mx-2 rounded">
                            <strong class="font-bold text-[#0c365b] block">Cotton Pink Bollworm</strong>
                            <span class="text-[11px] text-slate-500">Saurashtra cotton belt case</span>
                        </button>
                        <button type="button" onclick="setPreset('potato', 'blight', 'Water-soaked brown necrotic patches spreading on lower potato foliage after heavy morning fog in Deesa.')" class="w-full text-left py-3 hover:bg-[#fafcf7] transition-colors text-xs cursor-pointer px-2 -mx-2 rounded">
                            <strong class="font-bold text-[#0c365b] block">Potato Late Blight</strong>
                            <span class="text-[11px] text-slate-500">Banaskantha cold-fog case</span>
                        </button>
                        <button type="button" onclick="setPreset('banana', 'blight', 'Sigatoka leaf streaks with yellow halo turning necrotic across Grand Naine banana lower fronds.')" class="w-full text-left py-3 hover:bg-[#fafcf7] transition-colors text-xs cursor-pointer px-2 -mx-2 rounded">
                            <strong class="font-bold text-[#0c365b] block">Banana Black Sigatoka</strong>
                            <span class="text-[11px] text-slate-500">Anand Charotar basin case</span>
                        </button>
                    </div>
                </div>
                @endif

                <div class="bg-[#14532d] text-white rounded-xl p-5 space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#86efac]">Human Agronomist Review</p>
                    <h2 class="text-base font-extrabold text-white">Need Agronomic Guidance?</h2>
                    <p class="text-xs text-emerald-100/90 leading-relaxed">
                        Every ticket can be escalated to our panel of agronomists and crop protection specialists for verification.
                    </p>
                    <a href="{{ route('advisory.expert') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white text-[#14532d] text-xs font-bold hover:bg-[#eaf4e8] transition-colors">
                        <x-icon name="user" class="w-4 h-4" />
                        <span>View Agronomist Panel</span>
                    </a>
                </div>

                <div class="p-4 rounded-xl bg-white border border-[#d4e4d0] flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-[#0c365b] text-xs">Advisory History</div>
                        <div class="text-[11px] text-slate-500">Browse past tickets &amp; resolutions</div>
                    </div>
                    <a href="{{ route('advisory.history') }}" class="px-3.5 py-2 rounded-lg bg-[#fafcf7] border border-[#b6d1b0] hover:bg-[#eaf4e8] text-[#14532d] font-bold text-xs shrink-0">
                        View Records
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>

<script>
    function previewUpload(input) {
        if (input.files && input.files[0]) {
            document.getElementById('upload-label').innerText = 'Photo attached: ' + input.files[0].name;
        }
    }

    function setPreset(crop, symptom, desc) {
        const cropRadio = document.querySelector(`input[name="crop_slug"][value="${crop}"]`);
        if (cropRadio) cropRadio.checked = true;

        const symRadio = document.querySelector(`input[name="symptom_key"][value="${symptom}"]`);
        if (symRadio) symRadio.checked = true;

        const textarea = document.getElementById('issue_description');
        textarea.value = desc;
        textarea.focus();
        textarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
</script>
@endsection
