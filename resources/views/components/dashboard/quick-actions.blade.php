@props(['title' => 'Quick Actions', 'subtitle' => null])

<section class="bg-white border border-[#e3e5e8] rounded-xl p-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] space-y-3">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-[12.5px] font-semibold text-[#0c365b]">{{ $title }}</h2>
        @if($subtitle)
            <span class="text-[11px] text-slate-400">{{ $subtitle }}</span>
        @endif
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
        {{ $slot }}
    </div>
</section>
