@props([
    'variant' => 'info', // info, success, warning, danger
    'message',
    'title' => null,
])

@php
    $classes = match($variant) {
        'success' => 'bg-emerald-50/90 border-emerald-200 text-emerald-900',
        'warning' => 'bg-amber-50/90 border-amber-200 text-amber-900',
        'danger' => 'bg-rose-50/90 border-rose-200 text-rose-900',
        default => 'bg-sky-50/90 border-sky-200 text-sky-900',
    };
    $iconName = match($variant) {
        'success' => 'check-circle',
        'warning' => 'alert-triangle',
        'danger' => 'shield-alert',
        default => 'info',
    };
@endphp

<div role="alert" class="border rounded-xl px-4 py-2.5 text-[12px] font-medium flex items-start gap-2.5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] {{ $classes }}">
    <x-icon :name="$iconName" class="w-4 h-4 shrink-0 mt-0.5" />
    <div class="min-w-0 flex-1">
        @if($title)
            <span class="font-semibold">{{ $title }}</span>
        @endif
        <span>{{ $message }}</span>
    </div>
    @if(trim((string) $slot) !== '')
        <div class="shrink-0">{{ $slot }}</div>
    @endif
</div>
