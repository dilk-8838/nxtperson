@extends('layouts.app')

@section('title', 'Sell Your Produce — Nxtperson Private Limited')

@section('content')
@php
    $isSellDemo = config('app.demo_mode', false) && ! app()->isProduction();
@endphp
<div class="bg-[#fafcf7] min-h-screen py-8 sm:py-10">
    <div class="agri-container max-w-6xl">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-slate-600 mb-5" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#14532d]">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('farmer.lots.index') }}" class="hover:text-[#14532d]">Farmer Produce</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">Sell Your Produce</span>
        </nav>

        <header class="mb-6 space-y-2">
            @if($isSellDemo)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-amber-50 text-amber-900 border border-amber-200 text-[12px] font-bold">
                    Demonstration Engine v1.0 · Simulated Grading
                </span>
            @endif
            <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">
                Sell Your Harvest Lot
            </h1>
            <p class="text-slate-600 text-sm sm:text-base max-w-2xl">
                Submit harvest details and photographs for quality grading review, reference pricing, and marketplace listing.
            </p>
        </header>

        @if($isSellDemo)
        <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm flex items-start gap-3">
            <x-icon name="microscope" class="w-5 h-5 shrink-0 mt-0.5 text-amber-800" />
            <div>
                <strong class="font-bold">Transparent Demonstration Advisory:</strong>
                <p class="text-amber-800 mt-0.5 text-xs leading-relaxed">
                    Initial grading uses the Nxtperson Demonstration Rule-Engine. Final procurement includes physical sorting, moisture calibration, and quality confirmation by authorized agronomists.
                </p>
            </div>
        </div>
        @endif

        @if($errors->any())
            <div role="alert" class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <p class="font-bold mb-1">Please correct the following errors:</p>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 8/4 WORKBENCH --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            <form action="{{ route('farmer.sell.store') }}" method="POST" enctype="multipart/form-data" class="lg:col-span-8 bg-white rounded-xl border border-[#d4e4d0] divide-y divide-[#d4e4d0] overflow-hidden">
                @csrf

                {{-- Step 1: Crop & Variety --}}
                <fieldset class="p-6 space-y-4">
                    <legend class="text-base font-extrabold text-[#0c365b] flex items-center gap-2.5">
                        <span class="h-8 w-8 rounded-full bg-[#14532d] text-white inline-flex items-center justify-center shrink-0"><x-icon name="crop" class="nxi-plain w-4 h-4" /></span>
                        <span>Crop &amp; Variety Details</span>
                    </legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="crop_slug" class="block text-xs font-bold text-slate-700 mb-1">Select Crop <span class="text-rose-700">*</span></label>
                            <select name="crop_slug" id="crop_slug" required @error('crop_slug') aria-invalid="true" aria-describedby="err-crop_slug" @enderror class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                                <option value="">-- Choose Crop --</option>
                                @foreach($crops as $crop)
                                    <option value="{{ $crop->slug }}" {{ old('crop_slug') === $crop->slug ? 'selected' : '' }}>
                                        {{ $crop->en_name }} ({{ $crop->gu_name }} / {{ $crop->hi_name }})
                                    </option>
                                @endforeach
                            </select>
                            @error('crop_slug')<p id="err-crop_slug" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="variety" class="block text-xs font-bold text-slate-700 mb-1">Crop Variety <span class="text-rose-700">*</span></label>
                            <input type="text" name="variety" id="variety" value="{{ old('variety', $isSellDemo ? 'Shankar-6 Bt' : '') }}" required @error('variety') aria-invalid="true" aria-describedby="err-variety" @enderror placeholder="e.g. Shankar-6, Grand Naine, Kufri Jyoti" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                            @error('variety')<p id="err-variety" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                {{-- Step 2: Quantity, Pricing & Harvest --}}
                <fieldset class="p-6 space-y-4">
                    <legend class="text-base font-extrabold text-[#0c365b] flex items-center gap-2.5">
                        <span class="h-8 w-8 rounded-full bg-[#14532d] text-white inline-flex items-center justify-center shrink-0"><x-icon name="scale" class="nxi-plain w-4 h-4" /></span>
                        <span>Quantity, Pricing &amp; Harvest Date</span>
                    </legend>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="quantity" class="block text-xs font-bold text-slate-700 mb-1">Quantity <span class="text-rose-700">*</span></label>
                            <input type="number" step="0.01" name="quantity" id="quantity" value="{{ old('quantity', $isSellDemo ? '25' : '') }}" required min="0.1" @error('quantity') aria-invalid="true" aria-describedby="err-quantity" @enderror class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm tabular-nums focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                            @error('quantity')<p id="err-quantity" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="unit" class="block text-xs font-bold text-slate-700 mb-1">Unit <span class="text-rose-700">*</span></label>
                            <select name="unit" id="unit" required class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                                <option value="quintal" {{ old('unit', 'quintal') === 'quintal' ? 'selected' : '' }}>Quintal (100 kg)</option>
                                <option value="tonne" {{ old('unit') === 'tonne' ? 'selected' : '' }}>Tonne (1,000 kg)</option>
                                <option value="kg" {{ old('unit') === 'kg' ? 'selected' : '' }}>Kilogram (kg)</option>
                            </select>
                        </div>
                        <div>
                            <label for="harvest_date" class="block text-xs font-bold text-slate-700 mb-1">Harvest Date <span class="text-rose-700">*</span></label>
                            <input type="date" name="harvest_date" id="harvest_date" value="{{ old('harvest_date', now()->toDateString()) }}" required class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="expected_price_per_kg" class="block text-xs font-bold text-slate-700 mb-1">Expected Price (₹ / kg) <span class="font-normal text-slate-500">(Optional)</span></label>
                            <input type="number" step="0.01" name="expected_price_per_kg" id="expected_price_per_kg" value="{{ old('expected_price_per_kg') }}" placeholder="e.g. 72.00" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm tabular-nums focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                        </div>
                        <div>
                            <label for="farming_method" class="block text-xs font-bold text-slate-700 mb-1">Farming Method <span class="text-rose-700">*</span></label>
                            <select name="farming_method" id="farming_method" required class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                                <option value="conventional" {{ old('farming_method') === 'conventional' ? 'selected' : '' }}>Conventional GAP</option>
                                <option value="organic" {{ old('farming_method') === 'organic' ? 'selected' : '' }}>Certified Organic</option>
                                <option value="natural" {{ old('farming_method') === 'natural' ? 'selected' : '' }}>Natural Farming (ZBNF / Prakritik Kheti)</option>
                                <option value="ipm" {{ old('farming_method') === 'ipm' ? 'selected' : '' }}>Integrated Pest Management (IPM)</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                {{-- Step 3: Gujarat Location --}}
                <fieldset class="p-6 space-y-4">
                    <legend class="text-base font-extrabold text-[#0c365b] flex items-center gap-2.5">
                        <span class="h-8 w-8 rounded-full bg-[#14532d] text-white inline-flex items-center justify-center shrink-0"><x-icon name="map-pin" class="nxi-plain w-4 h-4" /></span>
                        <span>Produce Location</span>
                    </legend>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="district" class="block text-xs font-bold text-slate-700 mb-1">District <span class="text-rose-700">*</span></label>
                            <select name="district" id="district" required class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                                @foreach($districts as $dist)
                                    <option value="{{ $dist }}" {{ old('district', $farmer->district ?? ($isSellDemo ? 'Rajkot' : '')) === $dist ? 'selected' : '' }}>{{ $dist }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="taluka" class="block text-xs font-bold text-slate-700 mb-1">Taluka / Village</label>
                            <input type="text" name="taluka" id="taluka" value="{{ old('taluka', $isSellDemo ? 'Gondal' : '') }}" placeholder="e.g. Gondal, Deesa, Petlad" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                        </div>
                        <div>
                            <label for="pincode" class="block text-xs font-bold text-slate-700 mb-1">6-Digit Pincode <span class="text-rose-700">*</span></label>
                            <input type="text" name="pincode" id="pincode" value="{{ old('pincode', $farmer->pincode ?? ($isSellDemo ? '360001' : '')) }}" required pattern="[0-9]{6}" maxlength="6" @error('pincode') aria-invalid="true" aria-describedby="err-pincode" @enderror class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2.5 px-3 text-sm font-mono tabular-nums focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                            @error('pincode')<p id="err-pincode" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                {{-- Step 4: Accessible Multi-Photo Upload --}}
                <fieldset class="p-6 space-y-3">
                    <legend class="text-base font-extrabold text-[#0c365b] flex items-center gap-2.5">
                        <span class="h-8 w-8 rounded-full bg-[#14532d] text-white inline-flex items-center justify-center shrink-0"><x-icon name="camera" class="nxi-plain w-4 h-4" /></span>
                        <span>Upload Produce Photographs (1 to 5 Images) <span class="text-rose-700">*</span></span>
                    </legend>
                    <p class="text-xs text-slate-600">Natural lighting photos (top, side, cross-section). Max 10 MB per file (JPG, PNG, WEBP).</p>

                    <input type="file" name="images[]" id="images" multiple accept="image/jpeg,image/png,image/jpg,image/webp" required class="sr-only peer" onchange="previewImages(this)">
                    <label for="images" class="block border-2 border-dashed border-slate-300 hover:border-[#15803d] peer-focus-visible:ring-2 peer-focus-visible:ring-[#15803d] peer-focus-visible:border-[#15803d] rounded-xl p-6 text-center bg-[#fafcf7] hover:bg-[#eaf4e8]/30 transition-colors cursor-pointer">
                        <x-icon name="camera" class="w-7 h-7 text-[#15803d] mx-auto mb-2" />
                        <span class="block text-sm font-bold text-[#14532d]">Select photographs from your device</span>
                        <span id="images-status" aria-live="polite" class="block text-xs text-slate-500 mt-1">Press Enter or Space when focused to browse files</span>
                    </label>
                    @error('images')<p class="text-[12px] text-rose-700">{{ $message }}</p>@enderror
                    <div id="image-preview-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-3 hidden pt-2"></div>
                </fieldset>

                {{-- Step 5: Notes & Submit --}}
                <fieldset class="p-6 space-y-5 bg-[#fafcf7]/60">
                    <legend class="text-base font-extrabold text-[#0c365b] flex items-center gap-2.5">
                        <span class="h-8 w-8 rounded-full bg-[#14532d] text-white inline-flex items-center justify-center shrink-0"><x-icon name="file-text" class="nxi-plain w-4 h-4" /></span>
                        <span>Harvest Notes &amp; Submission</span>
                    </legend>
                    <div>
                        <label for="description" class="block text-xs font-bold text-slate-700 mb-1">Additional Harvest Notes &amp; Quality Declarations</label>
                        <textarea name="description" id="description" rows="3" placeholder="Describe harvest conditions, sorting, packaging, or storage status." class="w-full bg-white border border-slate-300 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-[#15803d]">{{ old('description', $isSellDemo ? 'Clean hand-picked produce, protected from rain, stored on clean tarpaulin with minimal moisture.' : '') }}</textarea>
                    </div>
                    <div class="pt-3 border-t border-[#d4e4d0] flex flex-col sm:flex-row items-center justify-between gap-4">
                        <a href="{{ route('farmer.lots.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#14532d]">← Cancel &amp; Back to Lots</a>
                        <button type="submit" class="w-full sm:w-auto min-h-[46px] px-7 py-3 bg-[#14532d] hover:bg-[#0d3b20] text-white font-extrabold rounded-lg text-sm transition-colors inline-flex items-center justify-center gap-2 cursor-pointer">
                            <x-icon name="microscope" class="w-4 h-4" />
                            <span>Assess Quality &amp; Submit Lot</span>
                        </button>
                    </div>
                </fieldset>
            </form>

            {{-- RIGHT STICKY CHECKLIST --}}
            <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
                <div class="bg-white rounded-xl border border-[#d4e4d0] p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-[#14532d]">Submission Checklist</h2>
                    <ul class="space-y-2.5 text-xs text-slate-600">
                        <li class="flex gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0" /><span>Use daylight photographs without heavy shadows or filters.</span></li>
                        <li class="flex gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0" /><span>Confirm unit conversion: <strong class="text-slate-800">1 Quintal = 100 kg</strong>, <strong class="text-slate-800">1 Tonne = 1,000 kg</strong>.</span></li>
                        <li class="flex gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0" /><span>Final buyer pricing requires physical weighing and quality confirmation.</span></li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</div>

<script>
    function previewImages(input) {
        const grid = document.getElementById('image-preview-grid');
        const status = document.getElementById('images-status');
        grid.innerHTML = '';
        if (input.files && input.files.length > 0) {
            grid.classList.remove('hidden');
            if (status) status.textContent = input.files.length + ' photograph(s) selected';
            Array.from(input.files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const card = document.createElement('div');
                    card.className = 'relative rounded-lg overflow-hidden border border-[#d4e4d0] bg-white h-24';
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.alt = 'Selected produce photo ' + (index + 1) + ': ' + file.name;
                    img.className = 'w-full h-full object-cover';
                    const tag = document.createElement('span');
                    tag.className = 'absolute bottom-1 right-1 bg-stone-900/80 text-white text-[12px] px-1.5 py-0.5 rounded font-mono';
                    tag.textContent = '#' + (index + 1);
                    card.appendChild(img);
                    card.appendChild(tag);
                    grid.appendChild(card);
                };
                reader.readAsDataURL(file);
            });
        } else {
            grid.classList.add('hidden');
            if (status) status.textContent = 'Press Enter or Space when focused to browse files';
        }
    }
</script>
@endsection
