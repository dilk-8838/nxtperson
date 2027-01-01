{{-- Illustrated style only: "Our Philosophy" and "Our Core Values" as in the client's sample of 1 January 2027. --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
    <div class="lg:col-span-5 space-y-6">
        <div class="space-y-2">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">{{ __('l3.about_story.tbl_eyebrow') }}</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">{{ __('extra.about.philosophy_heading') }}</h2>
            <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.philosophy_lead') }}</p>
        </div>

        <ol class="space-y-4">
            @foreach(['people' => 'users', 'profit' => 'bar-chart', 'planet' => 'globe'] as $pillar => $icon)
                <li class="flex items-center gap-4 rounded-2xl border border-slate-100 border-l-4 border-l-[#15803d] bg-white p-4 shadow-sm">
                    <x-icon-badge :name="$icon" />
                    <span class="self-start flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#15803d] text-xs font-extrabold text-white tabular-nums">0{{ $loop->iteration }}</span>
                    <div class="min-w-0 space-y-1">
                        <h3 class="text-base font-extrabold text-[#0c365b]">{{ __("extra.about.pillar_{$pillar}_t") }}</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ __("extra.about.pillar_{$pillar}_d") }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <blockquote class="border-l-4 border-[#15803d] pl-4 text-sm italic text-slate-700 leading-relaxed">{{ __('extra.about.philosophy_quote') }}</blockquote>
    </div>

    <div class="lg:col-span-7 space-y-6">
        <div class="space-y-2">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#0c365b]">{{ __('extra.about.values_eyebrow') }}</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">{{ __('extra.about.values_heading') }}</h2>
            <p class="text-sm text-slate-600">{{ __('extra.about.values_lead') }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach([
                'integrity' => ['shield-check', 'border-b-[#16a34a]'],
                'transparency' => ['handshake', 'border-b-[#2563eb]'],
                'sustainability' => ['leaf', 'border-b-[#16a34a]'],
                'innovation' => ['lightbulb', 'border-b-[#f59e0b]'],
            ] as $value => [$icon, $border])
                <div class="rounded-2xl border border-slate-100 border-b-4 {{ $border }} bg-white p-6 shadow-sm space-y-3">
                    <div class="flex items-center gap-4">
                        <x-icon-badge :name="$icon" />
                        <h3 class="text-lg font-extrabold text-[#0c365b]">{{ __("extra.about.val_{$value}_t") }}</h3>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ __("extra.about.val_{$value}_d") }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
