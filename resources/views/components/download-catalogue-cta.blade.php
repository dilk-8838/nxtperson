@props([
    'heading' => null,
    'description' => null,
    'accent' => 'green',
])

@php
    $heading = $heading ?? __('extra.catalogue.default_heading');
    $description = $description ?? __('extra.catalogue.default_desc');
    $accentStyles = match ($accent) {
        'blue' => [
            'btn' => 'bg-[#1d4ed8] hover:bg-blue-800 focus-visible:ring-blue-400',
            'badge' => 'text-blue-300 bg-blue-500/15 border-blue-400/30',
        ],
        'orange' => [
            'btn' => 'bg-[#c2410c] hover:bg-[#9a3412] focus-visible:ring-orange-400',
            'badge' => 'text-orange-300 bg-orange-500/15 border-orange-400/30',
        ],
        default => [
            'btn' => 'bg-[#00875a] hover:bg-[#065f46] focus-visible:ring-emerald-400',
            'badge' => 'text-[#34d399] bg-[#00875a]/20 border-[#00875a]/40',
        ],
    };
@endphp

<section class="bg-[#071f37] text-white border-b border-white/10 py-12 sm:py-14">
    <div class="agri-container flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="max-w-2xl space-y-2">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight leading-snug">
                {{ $heading }}
            </h2>
            <p class="text-sm text-slate-300 leading-relaxed">
                {{ $description }}
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ route('products.catalogue') }}"
               class="min-h-[44px] px-6 py-3 rounded-xl text-white font-bold text-sm inline-flex items-center justify-center gap-2 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-[#071f37] {{ $accentStyles['btn'] }}">
                <x-icon name="file-text" class="w-4 h-4" />
                <span>{{ __('extra.catalogue.button') }}</span>
            </a>
        </div>
    </div>
</section>
