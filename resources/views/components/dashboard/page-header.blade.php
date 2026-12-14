@props([
    'title',
    'description' => null,
    'breadcrumbs' => [],
    'context' => null,
    'roleLabel' => null,
    'badgeClasses' => 'bg-slate-100 text-slate-700',
    'status' => null,
    'statusTone' => 'default',
])

<header class="pb-1 flex flex-col gap-2">
    @if(!empty($breadcrumbs))
        <nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-1.5 text-[11px] font-medium text-slate-500">
            @foreach($breadcrumbs as $crumb)
                @if(!$loop->first)
                    <svg class="w-3 h-3 text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                @endif
                @if(!empty($crumb['url']) && !$loop->last)
                    <a href="{{ $crumb['url'] }}" class="hover:text-[#0c365b] transition-colors">{{ $crumb['label'] }}</a>
                @else
                    <span class="text-slate-700 font-semibold">{{ $crumb['label'] }}</span>
                @endif
            @endforeach
        </nav>
    @endif

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="min-w-0 space-y-1">
            <div class="flex items-center flex-wrap gap-2">
                <h1 class="text-lg sm:text-[20px] font-bold text-[#0c365b] tracking-[-0.02em] leading-tight truncate">{{ $title }}</h1>
                @if($status)
                    <x-dashboard.status-badge :label="$status" :status="$statusTone" />
                @endif
                @if($roleLabel)
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide {{ $badgeClasses }}">{{ $roleLabel }}</span>
                @endif
            </div>
            @if($context || $description)
                <div class="flex items-center flex-wrap gap-x-3 gap-y-0.5 text-[12px] text-slate-500">
                    @if($context)
                        <span class="font-medium text-slate-600 truncate">{{ $context }}</span>
                    @endif
                    @if($description)
                        <span class="leading-snug">{{ $description }}</span>
                    @endif
                </div>
            @endif
        </div>

        @if(isset($actions))
            <div class="flex items-center flex-wrap gap-2 shrink-0">
                {{ $actions }}
            </div>
        @endif
    </div>
</header>
