@props([
    'title',
    'subtitle' => null,
    'emptyTitle' => 'Insufficient data',
    'emptyMessage' => 'No database records available to visualize yet.',
])

<section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] overflow-hidden">
    <div class="px-4 py-3 border-b border-[#eceef1] flex items-center justify-between gap-2">
        <div class="min-w-0">
            <h2 class="text-[13px] font-semibold text-[#0c365b] truncate">{{ $title }}</h2>
            @if($subtitle)
                <p class="text-[12px] text-slate-500 truncate">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="shrink-0">{{ $actions }}</div>
        @endisset
    </div>
    <div class="p-4">
        @if(trim((string) $slot) !== '')
            {{ $slot }}
        @else
            <x-dashboard.empty-state :title="$emptyTitle" :message="$emptyMessage" icon="trending-up" />
        @endif
    </div>
</section>
