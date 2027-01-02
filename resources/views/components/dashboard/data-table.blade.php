@props([
    'title' => null,
    'subtitle' => null,
    'headers' => [],
    'emptyTitle' => 'No records yet',
    'emptyMessage' => 'Records will appear here once operations are logged.',
    'emptyIcon' => 'package',
])

<section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] overflow-hidden">
    @if($title || isset($toolbar))
        <div class="px-4 py-3 border-b border-[#eceef1] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="min-w-0">
                @if($title)
                    <h2 class="text-[13px] font-semibold text-[#0c365b] tracking-[-0.01em]">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="text-[12px] text-slate-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($toolbar)
                <div class="flex items-center flex-wrap gap-2 shrink-0">{{ $toolbar }}</div>
            @endisset
        </div>
    @endif

    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="{{ $title ?? 'Table' }}">
        <table class="w-full text-left border-collapse text-[12px]">
            @if(!empty($title))
                <caption class="sr-only">{{ $title }}</caption>
            @endif
            @if(!empty($headers))
                <thead>
                    <tr class="bg-[#f9fafb] border-b border-[#e3e5e8] text-[12px] font-semibold uppercase tracking-[0.04em] text-slate-600">
                        @foreach($headers as $header)
                            <th scope="col" class="px-4 py-2 whitespace-nowrap">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-[#f0f1f3] text-slate-700">
                @if(trim((string) $slot) !== '')
                    {{ $slot }}
                @else
                    <tr>
                        <td colspan="{{ max(count($headers), 1) }}" class="px-4 py-6">
                            <x-dashboard.empty-state :title="$emptyTitle" :message="$emptyMessage" :icon="$emptyIcon" />
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="px-4 py-2.5 border-t border-[#eceef1] bg-[#f9fafb]/80 flex items-center justify-between gap-2 text-[12px] text-slate-600">
            {{ $footer }}
        </div>
    @endisset
</section>
