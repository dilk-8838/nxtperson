@props(['title' => 'Reports & Exports'])

<div class="flex items-center flex-wrap gap-2">
    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mr-1">{{ $title }}</span>
    {{ $slot }}
</div>
