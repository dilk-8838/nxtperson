@extends('layouts.dashboard')

@section('title', "{$lot->variety} ({$lot->approved_grade} Grade) — Produce Exchange")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $lot->lot_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ $lot->crop->en_name ?? ucfirst($lot->crop_slug) }}</p>
@endsection

@section('dashboard-content')
<div class="max-w-5xl space-y-5">
    <x-dashboard.page-header
        :title="($lot->crop->en_name ?? ucfirst($lot->crop_slug)) . ' — ' . $lot->variety"
        :status="'Grade ' . ($lot->approved_grade ?? 'Good')"
        :context="'Lot #' . $lot->lot_number . ' • ' . $lot->district . ', Gujarat (PIN ' . $lot->pincode . ')'"
        :breadcrumbs="[
            ['label' => 'Produce Exchange', 'url' => route('buyer.marketplace')],
            ['label' => $lot->lot_number],
        ]">
        <x-slot:actions>
            <a href="{{ route('buyer.marketplace') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Produce Exchange
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Images & Quality Inspection Certificate -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Main Image Preview Card -->
                <div class="bg-white rounded-3xl p-4 sm:p-6 shadow-sm border border-stone-200/80">
                    <div class="relative aspect-16/10 rounded-2xl overflow-hidden bg-stone-100 border border-stone-200">
                        @php $primary = $lot->primaryImage; @endphp
                        @if($primary)
                            <img id="main-lot-img" src="{{ asset($primary->image_path) }}" alt="{{ $lot->variety }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-emerald-700">
                                <x-icon :name="$lot->crop->icon ?? 'crop'" class="w-16 h-16" />
                            </div>
                        @endif

                        <div class="absolute top-3 left-3">
                            <span class="px-3 py-1 rounded-full text-xs font-black shadow-sm {{ $lot->getGradeBadgeClass() }}">
                                Grade {{ $lot->approved_grade ?? 'Good' }}
                            </span>
                        </div>

                        <div class="absolute top-3 right-3 bg-stone-900/80 backdrop-blur-md text-white text-xs font-semibold px-2.5 py-1 rounded-full">
                            <x-icon name="map-pin" class="w-4 h-4 inline-block" /> {{ $lot->district }}, Gujarat (PIN {{ $lot->pincode }})
                        </div>
                    </div>

                    <!-- Thumbnails row -->
                    @if($lot->images->count() > 1)
                        <div class="flex items-center gap-2 mt-3 overflow-x-auto pb-1">
                            @foreach($lot->images as $img)
                                <button type="button" onclick="document.getElementById('main-lot-img').src='{{ asset($img->image_path) }}'" class="w-16 h-16 rounded-xl overflow-hidden border-2 border-stone-200 hover:border-emerald-600 focus:border-emerald-600 shrink-0 transition-colors cursor-pointer">
                                    <img src="{{ asset($img->image_path) }}" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Certified Quality Assessment Card -->
                @php $assessment = $lot->latestAssessment; @endphp
                <div class="bg-white rounded-3xl p-6 sm:p-7 shadow-sm border border-stone-200/80">
                    <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
                        <h3 class="text-base font-bold text-stone-900 flex items-center gap-2">
                            <span><x-icon name="shield-check" class="w-4 h-4 inline-block" /></span> Certified Quality Assessment Certificate
                        </h3>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Verified Quality
                        </span>
                    </div>

                    @if($assessment)
                        <div class="p-4 rounded-2xl mb-4 {{ $assessment->grade === 'Good' ? 'bg-emerald-50 border border-emerald-200' : 'bg-amber-50 border border-amber-200' }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-stone-800">Assessed Quality Class</span>
                                <span class="text-xs font-extrabold px-2.5 py-0.5 rounded-full {{ $assessment->grade === 'Good' ? 'bg-emerald-700 text-white' : 'bg-amber-700 text-white' }}">
                                    {{ $assessment->getGradeTitle() }}
                                </span>
                            </div>
                            <p class="text-xs text-stone-700 mt-2 leading-relaxed">
                                {{ $assessment->assessment_explanation }}
                            </p>
                        </div>

                        <!-- Defect Analysis -->
                        <div class="mb-4">
                            <span class="text-xs font-bold text-stone-700 uppercase tracking-wider block mb-2">Quality & Visual Assessment Cues</span>
                            @if(!empty($assessment->observed_defects))
                                <ul class="space-y-1.5 text-xs text-stone-700">
                                    @foreach($assessment->observed_defects as $defect)
                                        <li class="flex items-start gap-2">
                                            <span class="text-emerald-700 shrink-0 mt-0.5"><x-icon name="check-circle" class="w-5 h-5 inline-block" /></span>
                                            <span>{{ $defect }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <!-- Grading Specifications -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs bg-stone-50 p-3 rounded-2xl border border-stone-200">
                            <div>
                                <span class="text-[10px] text-stone-500 uppercase block font-bold">Grading Engine</span>
                                <strong class="text-stone-900 text-[11px]">{{ $assessment->engine_version }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-stone-500 uppercase block font-bold">Farming Method</span>
                                <strong class="text-stone-900 text-[11px] capitalize">{{ $lot->farming_method }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-stone-500 uppercase block font-bold">Harvest Date</span>
                                <strong class="text-stone-900 text-[11px]">{{ $lot->harvest_date->format('M d, Y') }}</strong>
                            </div>
                        </div>
                    @endif

                    @if($lot->description)
                        <div class="mt-4 pt-3 border-t border-stone-100">
                            <span class="text-xs font-bold text-stone-700 uppercase tracking-wider block mb-1">Lot Quality & Storage Notes</span>
                            <p class="text-xs text-stone-600 leading-relaxed italic bg-stone-50 p-3 rounded-xl border border-stone-100">
                                "{{ $lot->description }}"
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Lot-Specific Verified Ratings & Field Evidence -->
                <x-verified-rating-summary :reputation="$lotReputation" title="Lot #{{ $lot->lot_number }} Quality Verification & Reviews" entity-type="produce_lot" />
            </div>

            <!-- Right 1 Col: Reservation & Procurement Card -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white rounded-3xl p-6 sm:p-7 shadow-sm border border-stone-200/80 sticky top-24">
                    <div class="pb-4 border-b border-stone-100 mb-5">
                        <span class="text-[10px] font-mono text-stone-500 block">{{ $lot->lot_number }}</span>
                        <h2 class="text-xl font-extrabold text-stone-900 mt-0.5">
                            {{ $lot->variety }}
                        </h2>
                        <span class="text-xs text-stone-500">
                            {{ $lot->crop->en_name ?? ucfirst($lot->crop_slug) }} • {{ $lot->district }}, Gujarat
                        </span>
                    </div>

                    <!-- Price Block -->
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 mb-5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 block">Verified Buyer Rate</span>
                        <div class="flex items-baseline gap-1 mt-1">
                            <span class="text-3xl font-black text-emerald-950">₹{{ number_format((float)($lot->buyer_sale_price_per_kg ?: 0), 2) }}</span>
                            <span class="text-xs text-emerald-800 font-semibold">/ kg</span>
                        </div>
                        <span class="text-[11px] text-emerald-700 mt-1 block">
                            (₹{{ number_format((float)($lot->buyer_sale_price_per_kg ?: 0) * 100, 2) }} / Quintal)
                        </span>
                    </div>

                    <!-- Stock Availability Bar -->
                    <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 mb-6 text-xs">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-stone-500">Available Stock:</span>
                            <strong class="text-stone-900 font-black text-sm">{{ number_format((float)$lot->available_quantity_kg, 1) }} kg</strong>
                        </div>
                        <div class="flex justify-between items-center text-[11px] text-stone-500">
                            <span>Equivalent:</span>
                            <span>{{ number_format((float)$lot->available_quantity_kg / 100, 1) }} Quintals</span>
                        </div>
                    </div>

                    @if($lot->isAvailableForBuyers())
                        <!-- Reservation Form -->
                        <form action="{{ route('buyer.lot.reserve', $lot->id) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label for="quantity_kg" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1">
                                    Reserve Quantity (kg) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" step="1" name="quantity_kg" id="quantity_kg" 
                                       value="{{ old('quantity_kg', min(500, (float)$lot->available_quantity_kg)) }}" 
                                       min="1" max="{{ (float)$lot->available_quantity_kg }}" required 
                                       class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2.5 px-3.5 text-sm font-bold text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white"
                                       oninput="calculateTotal(this.value, {{ (float)($lot->buyer_sale_price_per_kg ?: 0) }})">
                                <span class="text-[11px] text-stone-500 mt-1 block">Max available: {{ number_format((float)$lot->available_quantity_kg, 1) }} kg</span>
                            </div>

                            <!-- Live Total Estimation -->
                            <div class="p-3 rounded-xl bg-stone-100 flex justify-between items-center text-xs">
                                <span class="text-stone-600 font-semibold">Total Estimated Cost:</span>
                                <strong id="calculated-total-cost" class="text-base font-black text-stone-900">
                                    ₹{{ number_format(min(500, (float)$lot->available_quantity_kg) * (float)($lot->buyer_sale_price_per_kg ?: 0), 2) }}
                                </strong>
                            </div>

                            <div>
                                <label for="notes" class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1">
                                    Procurement / Delivery Notes <span class="text-stone-500 font-normal">(Optional)</span>
                                </label>
                                <textarea name="notes" id="notes" rows="2" placeholder="Destination depot, preferred dispatch date, or quality tolerances..." class="w-full bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">{{ old('notes') }}</textarea>
                            </div>

                            <button type="submit" class="w-full py-3.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-2xl shadow-md shadow-emerald-900/15 transition-all text-sm flex items-center justify-center gap-2 hover:shadow-lg">
                                <span><x-icon name="shopping-cart" class="w-4 h-4 inline-block" /></span>
                                <span>Confirm Produce Reservation</span>
                            </button>

                            <p class="text-[10px] text-stone-500 text-center leading-snug">
                                Concurrency-protected transaction. Quantity is atomically reserved upon confirmation.
                            </p>
                        </form>

                        <!-- Express Interest / Direct Inquiry to Farmer -->
                        <div class="mt-4 pt-4 border-t border-stone-200/80">
                            <form action="{{ route('buyer.lot.interest', $lot->id) }}" method="POST" class="space-y-2">
                                @csrf
                                <label for="interest_notes" class="block text-xs font-bold text-stone-700 uppercase tracking-wider">
                                    Express Trade Interest / Inquiry
                                </label>
                                <div class="flex gap-2">
                                    <input type="text" name="notes" id="interest_notes" placeholder="Ask question or state procurement intent..." class="flex-1 min-w-0 bg-stone-50 border border-stone-300 rounded-xl py-2 px-3 text-xs text-stone-900 focus:ring-2 focus:ring-emerald-600 focus:bg-white">
                                    <button type="submit" class="px-3.5 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 font-bold rounded-xl text-xs transition-colors whitespace-nowrap shadow-xs cursor-pointer">
                                        Send Inquiry
                                    </button>
                                </div>
                                <span class="text-[10px] text-stone-500 block">Notifies the producer securely without disclosing private phone numbers.</span>
                            </form>
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-stone-100 text-center text-stone-600 text-xs font-semibold">
                            This produce lot is currently fully reserved or sold out.
                        </div>
                    @endif
                    @if($farmerReputation && $farmerReputation['has_ratings'])
                        <div class="mt-5 p-4 rounded-2xl bg-stone-50 border border-stone-200/90 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-stone-800 flex items-center gap-1.5">
                                    <span><x-icon name="user" class="w-4 h-4 inline-block" /></span> Producer Overall Reputation
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 inline-flex items-center">
                                    {{ number_format($farmerReputation['average_rating'], 1) }}<x-icon name="star" class="w-3 h-3 inline-block ml-0.5 text-amber-700" />
                                </span>
                            </div>
                            <p class="text-[11px] text-stone-500">
                                Historical average across all completed produce transactions by this farmer ({{ $farmerReputation['total_reviews'] }} verified reviews).
                            </p>
                            <div class="flex text-amber-400 text-xs gap-0.5">
                                @for($s = 1; $s <= 5; $s++)
                                    @if($s <= round($farmerReputation['average_rating']))
                                        <x-icon name="star" class="w-3.5 h-3.5 text-amber-400" />
                                    @else
                                        <x-icon name="star-outline" class="w-3.5 h-3.5 text-stone-300" />
                                    @endif
                                @endfor
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
</div>

<script>
    function calculateTotal(qty, pricePerKg) {
        const costEl = document.getElementById('calculated-total-cost');
        const numQty = parseFloat(qty) || 0;
        const total = numQty * pricePerKg;
        costEl.textContent = '₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
</script>
@endsection
