@extends('layouts.farmer-app')

@section('title', 'Ask Farming Question — Krishi Charcha')

@section('content')
<div class="max-w-2xl mx-auto py-2 sm:py-4 space-y-4">

    <!-- Header -->
    <div class="flex items-center gap-3">
        <a href="{{ route('farmer.charcha') }}" class="p-2 rounded-xl bg-white border border-stone-200 text-stone-600 hover:text-emerald-700">
            ←
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                {{ __('messages.farmer_app.create_discussion') }}
            </h1>
            <p class="text-xs text-stone-500">Ask farmers and agronomists across Gujarat for guidance.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm p-4 rounded-2xl">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Discussion Form -->
    <form action="{{ route('farmer.charcha.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        @csrf

        <!-- Crop Selector -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Related Crop <span class="text-stone-500 font-normal">(Optional)</span>
            </label>
            <select aria-label="Related Crop (Optional)" name="crop_slug" class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs sm:text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-500">
                <option value="">-- General Farming / No Specific Crop --</option>
                @foreach($crops as $c)
                    <option value="{{ $c->slug }}" {{ in_array($c->slug, $myCropSlugs, true) ? 'selected' : '' }}>
                        {{ $c->localized_name }} ({{ $c->en_name }})
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Issue Category -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Category <span class="text-red-500">*</span>
            </label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @php
                    $categories = [
                        'pest_disease' => ['icon' => 'info', 'label' => 'Pest & Disease'],
                        'crop_care' => ['icon' => 'leaf', 'label' => 'Growth & Care'],
                        'fertilizer' => ['icon' => 'flask', 'label' => 'Fertilizer & Soil'],
                        'irrigation' => ['icon' => 'cloud-sun', 'label' => 'Water & Drip'],
                        'market' => ['icon' => 'trending-up', 'label' => 'Market & Mandi'],
                        'general' => ['icon' => 'chat', 'label' => 'General Topic'],
                    ];
                @endphp
                @foreach($categories as $key => $cat)
                    <label class="cursor-pointer border border-stone-200 rounded-xl p-2.5 text-center flex items-center justify-center gap-1.5 text-xs font-semibold bg-stone-50 hover:bg-emerald-50 hover:border-emerald-300 has-checked:bg-emerald-100 has-checked:border-emerald-600 has-checked:text-emerald-900 transition-colors">
                        <input type="radio" name="category" value="{{ $key }}" class="sr-only" {{ $key === 'pest_disease' ? 'checked' : '' }}>
                        <span>{{ $cat['icon'] }}</span>
                        <span>{{ $cat['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Title -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Short Question / Headline <span class="text-stone-500 font-normal">(Optional)</span>
            </label>
            <input aria-label="Short Question / Headline (Optional)" type="text" 
                   name="title" 
                   value="{{ old('title') }}" 
                   placeholder="e.g. મારા મરચાના છોડના પાન પીળા થઈ રહ્યા છે. શું કરવું?"
                   class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs sm:text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-500">
        </div>

        <!-- Problem Description -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Detailed Description <span class="text-red-500">*</span>
            </label>
            <textarea aria-label="Detailed Description" name="content" 
                      rows="4" 
                      required
                      placeholder="Describe what you notice on leaves, stems, or soil. Mention crop age, irrigation, and recent sprays..." 
                      class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs sm:text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-500 leading-relaxed">{{ old('content') }}</textarea>
            <span class="text-[11px] text-stone-500">You may write in Gujarati, Hindi or English.</span>
        </div>

        <!-- Photo Upload -->
        <div>
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Upload Field Photos <span class="text-stone-500 font-normal">(Up to 4 images, max 4MB each)</span>
            </label>
            <div class="border-2 border-dashed border-stone-300 rounded-2xl p-4 text-center hover:bg-stone-50 transition-colors">
                <input aria-label="Upload Field Photos (Up to 4 images, max 4MB each)" type="file" name="photos[]" multiple accept="image/*" class="w-full text-xs text-stone-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
                <p class="text-[11px] text-stone-500 mt-1">Clear photos of affected leaves or stems speed up agronomist diagnosis.</p>
            </div>
        </div>

        <!-- Actions -->
        <div class="pt-3 flex items-center justify-end gap-3">
            <a href="{{ route('farmer.charcha') }}" class="px-4 py-2.5 rounded-xl border border-stone-200 text-stone-600 hover:bg-stone-50 text-xs font-bold">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold text-xs sm:text-sm rounded-xl shadow-md transition-all">
                Publish Discussion
            </button>
        </div>

    </form>

</div>
@endsection

