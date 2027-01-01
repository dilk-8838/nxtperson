@props([
    'variant' => 'public', // 'verified' | 'public'
])

@if($variant === 'verified')
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#e6f6ee] text-[#065f46] border border-emerald-300">
        <x-icon name="shield-check" class="w-3.5 h-3.5 text-[#007a51]" />
        <span>{{ __('extra.badges.verified') }}</span>
    </span>
@else
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-300">
        <x-icon name="map-pin" class="w-3.5 h-3.5 text-slate-500" />
        <span>{{ __('extra.badges.public') }}</span>
    </span>
@endif
