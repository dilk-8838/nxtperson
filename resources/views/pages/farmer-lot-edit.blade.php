@extends('layouts.dashboard')

@section('title', "Edit Produce Lot #{$lot->lot_number} — NxtPerson Agritech")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $lot->lot_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ $lot->getStatusLabel() }}</p>
@endsection

@section('dashboard-content')
<div class="max-w-3xl space-y-5">
    <x-dashboard.page-header
        title="Edit Produce Listing"
        :status="$lot->getStatusLabel()"
        :status-tone="$lot->status"
        :context="'Lot Reference: ' . $lot->lot_number . ' • Crop: ' . ($lot->crop->en_name ?? ucfirst($lot->crop_slug))"
        :breadcrumbs="[
            ['label' => 'My Produce Lots', 'url' => route('farmer.lots.index')],
            ['label' => $lot->lot_number, 'url' => route('farmer.lots.show', $lot->id)],
            ['label' => 'Edit'],
        ]">
        <x-slot:actions>
            <a href="{{ route('farmer.lots.show', $lot->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Back to Lot
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        <div class="bg-white rounded-2xl p-6 sm:p-8 shadow-xs border border-[#e3e5e8]">
            <form action="{{ route('farmer.lots.update', $lot->id) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Variety -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Crop Variety / Cultivar <span class="text-red-500">*</span>
                    </label>
                    <input aria-label="Crop Variety / Cultivar" type="text" name="variety" value="{{ old('variety', $lot->variety) }}" required
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                </div>

                <!-- Quantity & Unit -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Available Quantity <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Available Quantity" type="number" step="0.01" name="quantity" value="{{ old('quantity', $lot->quantity) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                        @php
                            $committedKg = (float)$lot->reserved_quantity_kg + (float)$lot->sold_quantity_kg + (float)$lot->aggregated_quantity_kg;
                        @endphp
                        @if($committedKg > 0)
                            <p class="text-[11px] text-amber-700 mt-1">
                                Note: {{ number_format($committedKg, 1) }} kg is already committed or reserved and cannot be deducted.
                            </p>
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Measurement Unit <span class="text-red-500">*</span>
                        </label>
                        <select aria-label="Measurement Unit" name="unit" required
                                class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                            <option value="kg" {{ old('unit', $lot->unit) === 'kg' ? 'selected' : '' }}>Kilograms (kg)</option>
                            <option value="quintal" {{ old('unit', $lot->unit) === 'quintal' ? 'selected' : '' }}>Quintals (100 kg)</option>
                            <option value="tonne" {{ old('unit', $lot->unit) === 'tonne' ? 'selected' : '' }}>Tonnes (1,000 kg)</option>
                        </select>
                    </div>
                </div>

                <!-- Location -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            District <span class="text-red-500">*</span>
                        </label>
                        <select aria-label="District" name="district" required
                                class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                            @foreach($districts as $d)
                                <option value="{{ $d }}" {{ old('district', $lot->district) === $d ? 'selected' : '' }}>{{ $d }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Taluka / Tehsil
                        </label>
                        <input aria-label="Taluka / Tehsil" type="text" name="taluka" value="{{ old('taluka', $lot->taluka) }}"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Pincode <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Pincode" type="text" name="pincode" value="{{ old('pincode', $lot->pincode) }}" required maxlength="6"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Harvest Date & Price Expectation -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Harvest / Picking Date <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Harvest / Picking Date" type="date" name="harvest_date" value="{{ old('harvest_date', $lot->harvest_date->format('Y-m-d')) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Farmer Expected Price (₹/kg)
                        </label>
                        <input aria-label="Farmer Expected Price (₹/kg)" type="number" step="0.01" name="expected_price_per_kg" value="{{ old('expected_price_per_kg', $lot->expected_price_per_kg) }}"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Farming Method -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Cultivation Method <span class="text-red-500">*</span>
                    </label>
                    <select aria-label="Cultivation Method" name="farming_method" required
                            class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                        <option value="conventional" {{ old('farming_method', $lot->farming_method) === 'conventional' ? 'selected' : '' }}>Conventional Agriculture</option>
                        <option value="organic" {{ old('farming_method', $lot->farming_method) === 'organic' ? 'selected' : '' }}>Certified Organic (NPOP)</option>
                        <option value="natural" {{ old('farming_method', $lot->farming_method) === 'natural' ? 'selected' : '' }}>ZBNF / Natural Farming</option>
                        <option value="ipm" {{ old('farming_method', $lot->farming_method) === 'ipm' ? 'selected' : '' }}>Integrated Pest Management (IPM)</option>
                    </select>
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Produce Description & Quality Notes
                    </label>
                    <textarea aria-label="Produce Description & Quality Notes" name="description" rows="3"
                              class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">{{ old('description', $lot->description) }}</textarea>
                </div>

                <div class="flex items-center justify-between pt-6 border-t border-stone-200">
                    <a href="{{ route('farmer.lots.show', $lot->id) }}" class="px-5 py-2.5 rounded-xl border border-stone-300 text-stone-700 font-bold text-xs hover:bg-stone-100">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#00875a] hover:bg-[#00704a] text-white font-bold text-xs shadow-md transition-all">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
</div>
@endsection
