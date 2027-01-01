{{-- Lets a buyer with a company warehouse receive an order there. Shows nothing to everyone else. --}}
@php $warehouses = auth()->user()?->procurementWarehouses()->orderBy('name')->get() ?? collect(); @endphp
@if($warehouses->isNotEmpty())
    <select name="warehouse_id" aria-label="Deliver to" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px] text-slate-700">
        <option value="">Deliver to my address</option>
        @foreach($warehouses as $warehouse)
            <option value="{{ $warehouse->id }}">Deliver to {{ $warehouse->name }}</option>
        @endforeach
    </select>
@endif
