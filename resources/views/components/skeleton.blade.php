@props([
    'variant' => 'card',
    'lines' => 3,
])

@if($variant === 'kpi')
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-5 space-y-3']) }} aria-hidden="true">
        <div class="nxt-skeleton h-3 w-24"></div>
        <div class="nxt-skeleton h-8 w-32"></div>
        <div class="nxt-skeleton h-3 w-20"></div>
    </div>
@elseif($variant === 'row')
    <div {{ $attributes->merge(['class' => 'flex items-center gap-4 py-3 border-b border-slate-100']) }} aria-hidden="true">
        <div class="nxt-skeleton h-10 w-10 rounded-lg shrink-0"></div>
        <div class="flex-1 space-y-2">
            <div class="nxt-skeleton h-3.5 w-2/3"></div>
            <div class="nxt-skeleton h-3 w-1/3"></div>
        </div>
        <div class="nxt-skeleton h-6 w-20 rounded-full shrink-0"></div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white overflow-hidden']) }} aria-hidden="true">
        <div class="nxt-skeleton aspect-[16/10] w-full rounded-none"></div>
        <div class="p-4 space-y-2.5">
            @for($i = 0; $i < max(1, (int) $lines); $i++)
                <div class="nxt-skeleton h-3.5 {{ $i === (int) $lines - 1 ? 'w-1/2' : 'w-full' }}"></div>
            @endfor
        </div>
    </div>
@endif
