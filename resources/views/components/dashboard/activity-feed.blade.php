@props([
    'title' => 'Recent Activity',
    'subtitle' => null,
    'emptyTitle' => 'No activity recorded',
    'emptyMessage' => 'Operational ledger entries and movements will appear here.',
])

<section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] overflow-hidden">
    <div class="px-4 py-3 border-b border-[#eceef1] flex items-center justify-between gap-2">
        <div class="min-w-0">
            <h2 class="text-[13px] font-semibold text-[#0c365b] truncate">{{ $title }}</h2>
            @if($subtitle)
                <p class="text-[11px] text-slate-500 truncate">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="shrink-0">{{ $actions }}</div>
        @endisset
    </div>
    <div class="divide-y divide-[#f0f1f3]">
        @if(trim((string) $slot) !== '')
            {{ $slot }}
        @else
            <x-dashboard.empty-state :title="$emptyTitle" :message="$emptyMessage" icon="file-text" />
        @endif
    </div>
</section>
