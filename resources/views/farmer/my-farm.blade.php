@extends('layouts.farmer-app')

@section('title', __('messages.farmer_app.tab_my_farm') . ' — NxtPerson')

@section('content')
<div class="space-y-6">

    <!-- 1. Farmer Profile Hero Card -->
    <div class="bg-gradient-to-r from-emerald-800 to-teal-900 rounded-3xl p-5 sm:p-7 text-white shadow-md relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-emerald-700 border-4 border-emerald-500/50 flex items-center justify-center text-2xl sm:text-3xl font-extrabold text-white shadow-md">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="bg-emerald-950/80 text-emerald-200 text-xs font-bold px-2.5 py-0.5 rounded-full uppercase">
                            Registered Farmer
                        </span>
                        @if($profile->isVerified())
                            <span class="bg-emerald-400 text-emerald-950 text-xs font-bold px-2 py-0.5 rounded-full flex items-center gap-1">
                                <x-icon name="check-circle" class="w-4 h-4 inline-block" /> Verified
                            </span>
                        @endif
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                        {{ $user->name }}
                    </h1>
                    <p class="text-emerald-100/90 text-xs sm:text-sm mt-0.5">
                        <x-icon name="phone" class="w-4 h-4 inline-block" /> {{ $user->phone }} • <x-icon name="map-pin" class="w-4 h-4 inline-block" /> {{ $profile->village }}, {{ $profile->district }}, Gujarat
                    </p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('farmer.crops.select') }}" class="px-4 py-2 bg-white text-emerald-900 hover:bg-emerald-50 font-bold text-xs rounded-xl shadow-xs transition-colors">
                    <x-icon name="leaf" class="w-4 h-4 inline-block" /> {{ __('messages.farmer_app.manage_crops') }}
                </a>
                <a href="{{ route('farmer.sell.create') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                    <x-icon name="box" class="w-4 h-4 inline-block" /> {{ __('messages.farmer_app.action_sell') }}
                </a>
            </div>
        </div>

        <!-- Metric Counter Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mt-5 pt-4 border-t border-white/15 text-xs">
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 uppercase font-bold block">Farmland Area</span>
                <span class="text-sm font-extrabold text-white">{{ $profile->total_acreage ?? 12.5 }} Acres</span>
            </div>
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 uppercase font-bold block">Selected Crops</span>
                <span class="text-sm font-extrabold text-white">{{ count($profile->crops_cultivated ?? []) }} Crops</span>
            </div>
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 uppercase font-bold block">Produce Listings</span>
                <span class="text-sm font-extrabold text-white">{{ $lots->count() }} Lots</span>
            </div>
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 uppercase font-bold block">Buyer Orders</span>
                <span class="text-sm font-extrabold text-white">{{ $reservations->count() }} Orders</span>
            </div>
            <div class="bg-white/10 rounded-xl p-2.5 col-span-2 sm:col-span-4 flex items-center justify-between">
                <div>
                    <span class="text-[10px] text-emerald-200 uppercase font-bold block">Verified Commercial Trust</span>
                    <span class="text-xs text-emerald-100 font-semibold">
                        @if($farmerReputation['has_ratings'])
                            <x-icon name="star" class="w-4 h-4 inline-block" /> {{ number_format($farmerReputation['average_rating'], 1) }} / 5.0 ({{ $farmerReputation['total_reviews'] }} verified reviews)
                        @else
                            Awaiting first completed buyer trade rating
                        @endif
                    </span>
                </div>
                @if($farmerReputation['has_ratings'])
                    <span class="px-2 py-0.5 rounded-full bg-emerald-400 text-emerald-950 font-bold text-[10px]">
                        Bayesian Score: {{ number_format($farmerReputation['bayesian_score'], 1) }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- 2. Farm Information & Land Holdings -->
    <div class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-stone-100">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                    Farm Information & Cultivation Profile
                </h2>
                <p class="text-xs text-stone-500">Agronomic parameters for satellite analysis and weather advisory.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 text-xs sm:text-sm">
            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200">
                <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Farm Title</span>
                <span class="font-extrabold text-slate-900 mt-0.5 block">{{ $profile->farm_name }}</span>
            </div>
            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200">
                <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Soil Classification</span>
                <span class="font-extrabold text-slate-900 mt-0.5 block">{{ $profile->soil_type ?? 'Medium Black Cotton Soil' }}</span>
            </div>
            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200">
                <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Irrigation Infrastructure</span>
                <span class="font-extrabold text-slate-900 mt-0.5 block capitalize">{{ $profile->irrigation_type ?? 'Drip' }} System</span>
            </div>
            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200">
                <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Estimated Harvest Window</span>
                <span class="font-extrabold text-slate-900 mt-0.5 block">{{ $profile->expected_harvest_date ? $profile->expected_harvest_date->format('M Y') : 'Winter 2026' }}</span>
            </div>
            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200">
                <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Survey / Khata Number</span>
                <span class="font-mono font-extrabold text-slate-900 mt-0.5 block">{{ $profile->survey_number ?? 'SRV-104/2B' }}</span>
            </div>
            <div class="bg-stone-50 rounded-2xl p-3.5 border border-stone-200">
                <span class="text-[10px] font-bold text-stone-400 uppercase tracking-wider block">Kisan Credit Card (KCC)</span>
                <span class="font-mono font-extrabold text-slate-900 mt-0.5 block">{{ $profile->kisan_credit_card ?? 'KCC-GJ-2024-9981' }}</span>
            </div>
        </div>
    </div>

    <!-- 3. My Produce Lots & Listings (ProduceLot) -->
    <div id="lots" class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-stone-100">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                    My Produce Listings ({{ $lots->count() }})
                </h2>
                <p class="text-xs text-stone-500">Harvest lots listed for procurement and direct institutional buyers.</p>
            </div>
            <a href="{{ route('farmer.sell.create') }}" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                + List Produce Lot
            </a>
        </div>

        <div class="space-y-3">
            @forelse($lots as $lot)
                <div class="p-4 bg-stone-50/70 border border-stone-200/80 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center flex-shrink-0">
                            <x-icon :name="$lot->crop->icon ?? 'crop'" class="w-6 h-6 text-emerald-800" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-extrabold text-slate-900">{{ $lot->lot_number }}</span>
                                <span class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.2 rounded-full capitalize">
                                    {{ str_replace('_', ' ', $lot->status) }}
                                </span>
                            </div>
                            <h3 class="text-xs sm:text-sm font-bold text-emerald-950 mt-0.5">
                                {{ $lot->variety_name ?? $lot->crop->localized_name }} ({{ number_format($lot->quantity_in_kg) }} kg)
                            </h3>
                            <div class="text-[11px] text-stone-500 mt-0.5">
                                Asking: ₹{{ number_format($lot->expected_price_per_kg, 2) }}/kg • Available: {{ number_format($lot->available_quantity_in_kg) }} kg
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('farmer.lots.show', $lot) }}" class="px-3.5 py-1.5 bg-white border border-stone-200 hover:border-emerald-300 rounded-xl text-xs font-bold text-stone-700 transition-colors">
                            View Lot Details →
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-xs text-stone-500">
                    {{ __('messages.farmer_app.empty_lots') }}
                    <div class="mt-3">
                        <a href="{{ route('farmer.sell.create') }}" class="px-4 py-2 bg-emerald-700 text-white font-bold text-xs rounded-xl">
                            List Your First Produce Lot
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <!-- 4. Buyer Reservations & Offtake Interest -->
    @if($reservations->isNotEmpty())
        <div class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                Institutional Buyer Reservations
            </h2>

            <div class="space-y-2.5">
                @foreach($reservations as $res)
                    <div class="p-3.5 bg-stone-50 rounded-2xl border border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-slate-900 block">{{ $res->buyer->name ?? 'Institutional Buyer' }}</span>
                            <span class="text-stone-500">Reserved: {{ number_format($res->quantity_in_kg) }} kg on Lot {{ $res->lot->lot_number }}</span>
                        </div>
                        <span class="text-xs font-extrabold text-emerald-800 bg-emerald-100 px-2.5 py-1 rounded-full uppercase">
                            {{ $res->status ?? 'Reserved' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 5. Agricultural Input Orders History -->
    @if($inputOrders->isNotEmpty())
        <div class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                Agri Shop Orders
            </h2>

            <div class="space-y-2.5">
                @foreach($inputOrders as $order)
                    <div class="p-3.5 bg-stone-50 rounded-2xl border border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $order->po_number }}</span>
                                <span class="bg-emerald-100 text-emerald-800 font-bold px-2 py-0.2 rounded text-[10px] uppercase">
                                    {{ $order->status }}
                                </span>
                            </div>
                            <span class="text-stone-700 block mt-0.5">{{ $order->item_description }} (Qty: {{ $order->quantity }})</span>
                            <span class="text-[11px] text-stone-500">{{ $order->payment_terms }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-sm font-extrabold text-emerald-800 block">₹{{ number_format($order->total_amount) }}</span>
                            <span class="text-[10px] text-stone-400">{{ $order->created_at->format('M d, Y') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 6. Verified Farmer Commercial Reputation & Ratings -->
    <x-verified-rating-summary :reputation="$farmerReputation" title="Verified Producer Commercial Reputation" entity-type="farmer" />

    <!-- 7. Language & App Settings -->
    <div class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
            Account Settings & Regional Preferences
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="p-4 bg-stone-50 rounded-2xl border border-stone-200">
                <span class="text-xs font-bold text-stone-700 block mb-2">Display Language</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ url('/locale/en') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ app()->getLocale() === 'en' ? 'bg-emerald-700 text-white' : 'bg-white border border-stone-200 text-stone-700' }}">English</a>
                    <a href="{{ url('/locale/hi') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ app()->getLocale() === 'hi' ? 'bg-emerald-700 text-white' : 'bg-white border border-stone-200 text-stone-700' }}">हिंदी</a>
                    <a href="{{ url('/locale/gu') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ app()->getLocale() === 'gu' ? 'bg-emerald-700 text-white' : 'bg-white border border-stone-200 text-stone-700' }}">ગુજરાતી</a>
                </div>
            </div>

            <div class="p-4 bg-stone-50 rounded-2xl border border-stone-200 flex flex-col justify-between">
                <div>
                    <span class="text-xs font-bold text-stone-700 block mb-1">Crops Personalization</span>
                    <p class="text-[11px] text-stone-500">Add or modify crops for tailored advisory and market alerts.</p>
                </div>
                <a href="{{ route('farmer.crops.select') }}" class="mt-2 text-xs font-bold text-emerald-700 hover:text-emerald-800">
                    Change Farm Crops →
                </a>
            </div>

            <div class="p-4 bg-stone-50 rounded-2xl border border-stone-200 flex flex-col justify-between">
                <div>
                    <span class="text-xs font-bold text-stone-700 block mb-1">Demonstration Platform</span>
                    <p class="text-[11px] text-stone-500">Visit full corporate website or switch stakeholder personas.</p>
                </div>
                <a href="{{ route('home') }}" class="mt-2 text-xs font-bold text-emerald-700 hover:text-emerald-800">
                    Return to Home Site ↗
                </a>
            </div>
        </div>
    </div>

</div>
@endsection

