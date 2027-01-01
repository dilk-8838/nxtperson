@props([
    'label',
    'value',
    'unit' => null,
    'subtitle' => null,
    'icon' => null,
    'tone' => 'default', // default, emerald, amber, rose, blue
    'href' => null,
    'comparison' => null,
    'calculation' => null,
])

@php
    $iconTone = match($tone) {
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'rose' => 'bg-rose-50 text-rose-700',
        'blue' => 'bg-blue-50 text-blue-700',
        default => 'bg-[#f4f6f8] text-[#0c365b]',
    };
    $dotTone = match($tone) {
        'emerald' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'blue' => 'bg-blue-500',
        default => 'bg-[#0c365b]/40',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    @if($calculation) title="{{ $calculation }}" @endif
    class="group block bg-white border border-[#e3e5e8] rounded-xl px-4 py-3.5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] {{ $href ? 'hover:border-[#0c365b]/30 hover:shadow-[0_2px_6px_rgba(12,54,91,0.07)] transition-all cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30' : '' }}">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full {{ $dotTone }} shrink-0"></span>
                <p class="text-[11px] font-medium text-slate-500 truncate">{{ $label }}</p>
            </div>
            <div class="flex items-baseline gap-1.5 mt-1.5">
                <p class="text-[22px] font-bold text-[#0c365b] leading-none tracking-[-0.02em] tabular-nums">{{ $value }}</p>
                @if($unit)
                    <span class="text-[11px] font-medium text-slate-500">{{ $unit }}</span>
                @endif
            </div>
            @if($subtitle || $comparison)
                <div class="flex items-center gap-2 mt-1.5 min-w-0">
                    @if($comparison)
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 shrink-0">{{ $comparison }}</span>
                    @endif
                    @if($subtitle)
                        <p class="text-[11px] text-slate-600 truncate">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
        </div>
        @if($icon)
            <span class="w-8 h-8 rounded-lg {{ $iconTone }} flex items-center justify-center shrink-0 transition-transform {{ $href ? 'group-hover:scale-105' : '' }}">
                <x-icon :name="$icon" class="w-4 h-4" />
            </span>
        @endif
    </div>
</{{ $tag }}>
