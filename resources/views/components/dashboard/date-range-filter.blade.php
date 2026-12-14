@props([
    'action' => '',
    'from' => null,
    'to' => null,
])

<form action="{{ $action }}" method="GET" class="flex items-center flex-wrap gap-2 text-xs">
    <label class="inline-flex items-center gap-1.5 text-slate-600 font-semibold">
        <span>From</span>
        <input type="date" name="from" value="{{ $from ?? request('from') }}" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
    </label>
    <label class="inline-flex items-center gap-1.5 text-slate-600 font-semibold">
        <span>To</span>
        <input type="date" name="to" value="{{ $to ?? request('to') }}" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">
    </label>
    <button type="submit" class="px-3 py-1 rounded-lg bg-[#0c365b] text-white font-bold hover:bg-[#071f37] cursor-pointer">Apply</button>
</form>
