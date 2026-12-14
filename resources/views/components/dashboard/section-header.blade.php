@props([
    'title',
    'subtitle' => null,
])

<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 pt-1">
    <div class="min-w-0">
        <h2 class="text-[13.5px] font-semibold text-[#0c365b] tracking-[-0.01em]">{{ $title }}</h2>
        @if($subtitle)
            <p class="text-[11.5px] text-slate-500 mt-0.5">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex items-center flex-wrap gap-2 shrink-0">{{ $actions }}</div>
    @endisset
</div>
