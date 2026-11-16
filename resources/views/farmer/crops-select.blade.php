@extends('layouts.farmer-app')

@section('title', __('messages.farmer_app.select_crops_title') . ' — NxtPerson')

@section('content')
<div class="max-w-4xl mx-auto py-2 sm:py-6">

    <!-- Header Section -->
    <div class="bg-gradient-to-br from-emerald-800 to-emerald-950 rounded-3xl p-6 sm:p-8 text-white shadow-md relative overflow-hidden mb-6">
        <div class="absolute -right-8 -bottom-8 w-48 h-48 bg-emerald-600/20 rounded-full blur-2xl"></div>
        <div class="relative z-10">
            <div class="inline-flex items-center gap-2 bg-emerald-700/60 backdrop-blur-xs text-emerald-200 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider mb-3">
                <span><x-icon name="leaf" class="w-4 h-4 inline-block" /></span> Personalization Hub
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                {{ __('messages.farmer_app.select_crops_title') }}
            </h1>
            <p class="text-emerald-100/90 text-sm sm:text-base mt-2 max-w-2xl leading-relaxed">
                {{ __('messages.farmer_app.select_crops_subtitle') }}
            </p>

            <!-- Real-time Crop Search Input -->
            <div class="mt-6 relative max-w-lg">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </span>
                <input type="text" 
                       id="cropSearchInput" 
                       placeholder="Search by crop name (કપાસ, મરચા, Wheat, Tomato)..." 
                       class="w-full pl-10 pr-4 py-3 bg-white/95 text-slate-800 placeholder-stone-400 rounded-2xl text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-400 shadow-inner">
            </div>
        </div>
    </div>

    <!-- Multi-Crop Selection Form -->
    <form action="{{ route('farmer.crops.update') }}" method="POST" id="cropSelectForm">
        @csrf

        <!-- Summary & Counter -->
        <div class="flex items-center justify-between px-1 mb-4">
            <div class="text-sm font-semibold text-stone-700">
                Available Gujarat & Indian Crops (<span id="visibleCropCount">{{ $allCrops->count() }}</span>)
            </div>
            <div class="text-xs font-bold bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full">
                <span id="selectedCountBadge">{{ count($selectedCrops) }}</span> Selected
            </div>
        </div>

        @if($errors->has('crops'))
            <div class="bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm p-3.5 rounded-2xl mb-4">
                {{ $errors->first('crops') }}
            </div>
        @endif

        <!-- 20-Crop Responsive Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 sm:gap-4" id="cropsGrid">
            @foreach($allCrops as $crop)
                @php
                    $isSelected = in_array($crop->slug, $selectedCrops, true);
                @endphp
                <label class="crop-card cursor-pointer group relative rounded-2xl p-4 border transition-all duration-200 flex flex-col justify-between select-none
                              {{ $isSelected ? 'bg-emerald-50/70 border-emerald-500 ring-2 ring-emerald-500/80 shadow-xs' : 'bg-white border-stone-200 hover:border-emerald-300 hover:shadow-xs' }}"
                       data-crop-slug="{{ $crop->slug }}"
                       data-search-terms="{{ strtolower($crop->en_name . ' ' . $crop->hi_name . ' ' . $crop->gu_name . ' ' . $crop->category) }}">

                    <!-- Hidden Actual Checkbox -->
                    <input type="checkbox" 
                           name="crops[]" 
                           value="{{ $crop->slug }}" 
                           class="crop-checkbox sr-only" 
                           {{ $isSelected ? 'checked' : '' }}>

                    <!-- Top Bar: Season Tag & Check Indicator -->
                    <div class="flex items-center justify-between gap-1 w-full">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md uppercase tracking-wider {{ $isSelected ? 'bg-emerald-200/70 text-emerald-900' : 'bg-stone-100 text-stone-600' }}">
                            {{ $crop->season ?? 'Kharif' }}
                        </span>

                        <div class="check-indicator w-5 h-5 rounded-full border flex items-center justify-center transition-all {{ $isSelected ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-stone-300 bg-white text-transparent group-hover:border-emerald-400' }}">
                            <svg class="w-3 h-3 stroke-current stroke-2 fill-none" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- Center: Icon & Name -->
                    <div class="py-3 text-center">
                        <div class="flex items-center justify-center mb-2 filter drop-shadow-xs group-hover:scale-110 transition-transform">
                            <x-icon :name="$crop->icon ?? 'crop'" class="w-12 h-12 text-emerald-600" />
                        </div>
                        <h3 class="font-bold text-slate-900 text-base leading-snug">
                            {{ $crop->localized_name }}
                        </h3>
                        <p class="text-xs text-stone-500 mt-0.5 font-medium">
                            {{ $crop->en_name }}
                        </p>
                    </div>

                    <!-- Bottom: APMC Benchmark Rate Preview -->
                    <div class="mt-1 pt-2 border-t border-stone-100 text-center">
                        <span class="text-[11px] font-semibold text-emerald-800">
                            {{ $crop->mandi_price ?: 'APMC Benchmark' }}
                        </span>
                    </div>
                </label>
            @endforeach
        </div>

        <!-- Sticky Bottom Action Footer -->
        <div class="sticky bottom-16 sm:bottom-4 inset-x-0 mt-8 z-30">
            <div class="bg-white/95 backdrop-blur-md border border-stone-200/90 rounded-2xl p-4 shadow-xl flex items-center justify-between gap-3 max-w-xl mx-auto">
                <a href="{{ route('farmer.dashboard') }}" 
                   class="px-4 py-2.5 rounded-xl border border-stone-200 text-stone-600 hover:text-stone-900 hover:bg-stone-50 text-xs sm:text-sm font-semibold transition-colors">
                    Cancel
                </a>
                <button type="submit" 
                        class="flex-1 sm:flex-initial px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 active:scale-95 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                    <span><x-icon name="check-circle" class="w-4 h-4 inline-block" /></span>
                    <span>{{ __('messages.farmer_app.save_preferences') }}</span>
                    <span class="bg-emerald-800/80 px-2 py-0.5 rounded-full text-xs font-extrabold" id="submitCountBadge">
                        {{ count($selectedCrops) }}
                    </span>
                </button>
            </div>
        </div>

    </form>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('cropSearchInput');
    const cropCards = document.querySelectorAll('.crop-card');
    const visibleCount = document.getElementById('visibleCropCount');
    const selectedBadge = document.getElementById('selectedCountBadge');
    const submitBadge = document.getElementById('submitCountBadge');

    function updateCount() {
        const checked = document.querySelectorAll('.crop-checkbox:checked').length;
        selectedBadge.textContent = checked;
        submitBadge.textContent = checked;
    }

    // Toggle card visual styling when clicked
    cropCards.forEach(card => {
        const checkbox = card.querySelector('.crop-checkbox');
        const indicator = card.querySelector('.check-indicator');
        const seasonTag = card.querySelector('span');

        card.addEventListener('click', function (e) {
            // Checkbox triggers automatically by label click
            setTimeout(() => {
                const isChecked = checkbox.checked;
                if (isChecked) {
                    card.classList.add('bg-emerald-50/70', 'border-emerald-500', 'ring-2', 'ring-emerald-500/80', 'shadow-xs');
                    card.classList.remove('bg-white', 'border-stone-200');
                    indicator.classList.add('bg-emerald-600', 'border-emerald-600', 'text-white');
                    indicator.classList.remove('border-stone-300', 'bg-white', 'text-transparent');
                } else {
                    card.classList.remove('bg-emerald-50/70', 'border-emerald-500', 'ring-2', 'ring-emerald-500/80', 'shadow-xs');
                    card.classList.add('bg-white', 'border-stone-200');
                    indicator.classList.remove('bg-emerald-600', 'border-emerald-600', 'text-white');
                    indicator.classList.add('border-stone-300', 'bg-white', 'text-transparent');
                }
                updateCount();
            }, 10);
        });
    });

    // Real-time client search filter
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.trim().toLowerCase();
            let visible = 0;

            cropCards.forEach(card => {
                const terms = card.dataset.searchTerms || '';
                if (query === '' || terms.includes(query)) {
                    card.style.display = 'flex';
                    visible++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (visibleCount) {
                visibleCount.textContent = visible;
            }
        });
    }
});
</script>
@endpush
@endsection

