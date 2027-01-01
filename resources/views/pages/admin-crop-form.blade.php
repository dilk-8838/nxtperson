@extends('layouts.dashboard')

@php
    $isNew = ! $crop->exists;
    $heading = $isNew ? 'Add a crop' : 'Edit '.$crop->en_name;
    $price = $crop->priceParts();
    $inputClass = 'w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm';
    // field => [label, required, hint]
    $fields = [
        'en_name' => ['Name in English', true, null],
        'hi_name' => ['Name in Hindi', false, 'Empty: the English name is shown.'],
        'gu_name' => ['Name in Gujarati', false, 'Empty: the English name is shown.'],
        'category' => ['Category', true, 'For example Cash Crop or Vegetable.'],
        'season' => ['Season', true, 'For example Kharif (June - Nov).'],
        'optimal_temp' => ['Best temperature', false, 'For example 20°C - 35°C.'],
        'botanical_name' => ['Botanical name', false, null],
        'badge' => ['Short label', false, 'Shown on the crop page, for example High Value.'],
        'mandi_yard' => ['Market yard of the price', false, 'For example APMC Rajkot.'],
    ];
@endphp

@section('title', $heading.' | NxTPerson')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Crops &amp; Prices</p>
    <p class="text-[10.5px] text-slate-600 truncate">{{ $heading }}</p>
@endsection

@section('dashboard-content')
<div class="space-y-5 max-w-4xl">
    <x-dashboard.page-header :title="$heading" context="Fields marked * are required."
        :breadcrumbs="[['label' => 'Crops & Prices', 'url' => route('admin.crops.index')], ['label' => $heading]]" />

    @if($errors->any())
        <x-dashboard.alert-banner variant="danger" :message="$errors->first()" />
    @endif

    <form action="{{ $isNew ? route('admin.crops.store') : route('admin.crops.update', $crop) }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-5">
        @csrf
        @unless($isNew) @method('PUT') @endunless

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($fields as $field => [$label, $required, $hint])
                <div>
                    <label for="crop-{{ $field }}" class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }}{{ $required ? ' *' : '' }}</label>
                    <input id="crop-{{ $field }}" type="text" name="{{ $field }}" value="{{ old($field, $crop->$field) }}" @required($required) @if($field === 'category') list="crop-categories" @endif class="{{ $inputClass }}">
                    @if($hint)<p class="text-[11px] text-slate-600 mt-1">{{ $hint }}</p>@endif
                </div>
            @endforeach
            <datalist id="crop-categories">@foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach</datalist>
            <div>
                <label for="crop-price" class="block text-xs font-semibold text-slate-700 mb-1">Market price (₹)</label>
                <input id="crop-price" type="number" name="price" value="{{ old('price', $price['amount']) }}" min="0.01" max="10000000" step="0.01" inputmode="decimal" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="crop-unit" class="block text-xs font-semibold text-slate-700 mb-1">Price is per</label>
                <select id="crop-unit" name="price_unit" class="{{ $inputClass }}">
                    @foreach(\App\Models\Crop::PRICE_UNITS as $unit => $label)
                        <option value="{{ $unit }}" @selected(old('price_unit', $price['unit']) === $unit)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="crop-pests" class="block text-xs font-semibold text-slate-700 mb-1">Common pests and diseases</label>
            <input id="crop-pests" type="text" name="pests" value="{{ old('pests', implode(', ', $crop->pests ?? [])) }}" maxlength="500" class="{{ $inputClass }}">
            <p class="text-[11px] text-slate-600 mt-1">Separate them with commas.</p>
        </div>
        <div>
            <label for="crop-description" class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
            <textarea id="crop-description" name="description" rows="4" maxlength="2000" class="{{ $inputClass }}">{{ old('description', $crop->description) }}</textarea>
        </div>
        <div class="flex flex-wrap items-center gap-4">
            @unless($isNew)<img src="{{ $crop->imageUrl() }}" alt="Current photo of {{ $crop->en_name }}" width="128" height="80" class="w-32 h-20 rounded-xl object-cover bg-slate-100">@endunless
            <div class="flex-1 basis-60">
                <label for="crop-photo" class="block text-xs font-semibold text-slate-700 mb-1">{{ $isNew ? 'Photo' : 'Change the photo' }}</label>
                <input id="crop-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="w-full text-xs">
                <p class="text-[11px] text-slate-600 mt-1">JPG, PNG or WebP, up to 5 MB, at least 400 × 250 pixels.</p>
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-800">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $crop->is_active) class="h-4 w-4 rounded border-slate-300">
            Show this crop on the website
        </label>

        <div class="flex gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white text-sm font-bold cursor-pointer">{{ $isNew ? 'Add crop' : 'Save changes' }}</button>
            <a href="{{ route('admin.crops.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50">Cancel</a>
        </div>
    </form>
</div>
@endsection
