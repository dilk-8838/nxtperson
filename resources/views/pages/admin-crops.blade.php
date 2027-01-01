@extends('layouts.dashboard')

@section('title', 'Crops & Prices | NxTPerson')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Crops &amp; Prices</p>
    <p class="text-[10.5px] text-slate-600 truncate">Website content</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Crops & Prices"
        context="Changes appear on the website at once."
        :breadcrumbs="[['label' => 'Admin Portal', 'url' => route('admin.index')], ['label' => 'Crops & Prices']]">
        <x-slot:actions>
            <a href="{{ route('admin.crops.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#0c365b] hover:bg-[#071f37] text-white text-xs font-bold">Add a crop</a>
        </x-slot:actions>
    </x-dashboard.page-header>

    @if($errors->any())
        <x-dashboard.alert-banner variant="danger" :message="$errors->first()" />
    @endif

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm divide-y divide-slate-100" aria-label="All crops">
        @forelse($crops as $crop)
            @php $price = $crop->priceParts(); @endphp
            <div class="p-4 flex flex-wrap items-center gap-4 {{ $crop->is_active ? '' : 'bg-slate-50' }}">
                <img src="{{ $crop->imageUrl() }}" alt="" width="64" height="48" loading="lazy" class="w-16 h-12 rounded-lg object-cover bg-slate-100 shrink-0">
                <div class="min-w-0 flex-1 basis-40">
                    <p class="text-sm font-bold text-slate-900">{{ $crop->en_name }}
                        @unless($crop->is_active)<span class="ml-1 px-2 py-0.5 rounded-full bg-slate-200 text-slate-800 text-[10px]">Hidden</span>@endunless
                    </p>
                    <p class="text-xs text-slate-600">{{ $crop->category }} · {{ $crop->season }}</p>
                    <p class="text-[11px] text-slate-600">{{ $crop->mandi_price ?: 'No price yet' }}{{ $crop->mandi_trend ? ' ('.$crop->mandi_trend.')' : '' }}{{ $crop->price_updated_at ? ', updated '.$crop->price_updated_at->timezone('Asia/Kolkata')->format('d M Y') : '' }}</p>
                </div>
                <form action="{{ route('admin.crops.price', $crop) }}" method="POST" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <span class="text-sm text-slate-700" aria-hidden="true">₹</span>
                    <input aria-label="Price of {{ $crop->en_name }} in rupees" type="number" name="price" value="{{ $price['amount'] }}" required min="0.01" max="10000000" step="0.01" inputmode="decimal" class="w-28 rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    <select aria-label="Price unit of {{ $crop->en_name }}" name="price_unit" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                        @foreach(\App\Models\Crop::PRICE_UNITS as $unit => $label)
                            <option value="{{ $unit }}" @selected($price['unit'] === $unit)>per {{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer">Save price</button>
                </form>
                <a href="{{ route('admin.crops.edit', $crop) }}" class="px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-[#0c365b] text-xs font-semibold" aria-label="Edit {{ $crop->en_name }}">Edit</a>
            </div>
        @empty
            <p class="p-8 text-center text-sm text-slate-600">No crops yet. Add the first one.</p>
        @endforelse
    </section>
</div>
@endsection
