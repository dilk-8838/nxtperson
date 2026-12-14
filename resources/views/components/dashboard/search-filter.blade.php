@props([
    'action' => '',
    'placeholder' => 'Search...',
])

<form action="{{ $action }}" method="GET" class="flex items-center flex-wrap gap-2 text-xs">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs min-w-[180px] focus:ring-2 focus:ring-[#0c365b]/20 focus:outline-hidden">
    {{ $slot }}
    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0c365b] text-white font-bold hover:bg-[#071f37] cursor-pointer">Filter</button>
</form>
