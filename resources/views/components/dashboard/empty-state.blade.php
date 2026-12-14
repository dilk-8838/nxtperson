@props([
    'title' => 'No records yet',
    'message' => 'Records will appear here once operations are logged.',
    'icon' => 'package',
])

<div class="text-center py-7 px-4 flex flex-col items-center justify-center gap-1.5">
    <span class="w-9 h-9 rounded-lg bg-[#f4f6f8] border border-[#e3e5e8] text-slate-400 flex items-center justify-center mb-0.5">
        <x-icon :name="$icon" class="w-4 h-4" />
    </span>
    <p class="text-[12.5px] font-semibold text-slate-700">{{ $title }}</p>
    <p class="text-[11.5px] text-slate-500 max-w-sm leading-relaxed">{{ $message }}</p>
    @if(trim((string) $slot) !== '')
        <div class="mt-2.5 flex items-center justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
