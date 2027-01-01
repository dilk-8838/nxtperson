@props([
    'reputation' => null,
    'title' => 'Verified Ratings & Reputation',
    'entityType' => 'entity',
    'showRecentReviews' => true,
])

@if($reputation)
<div class="bg-white rounded-3xl p-6 sm:p-7 border border-stone-200/90 shadow-sm space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-stone-100">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                    Verified Commercial Trust
                </span>
                <span class="text-xs text-stone-500 font-medium">100% Transaction Linked</span>
            </div>
            <h3 class="text-lg font-extrabold text-stone-900 tracking-tight mt-1">
                {{ $title }}
            </h3>
        </div>

        @if($reputation['has_ratings'])
            <div class="flex items-center gap-3 bg-emerald-50/70 border border-emerald-200/80 px-4 py-2 rounded-2xl">
                <div class="text-right">
                    <div class="text-2xl font-black text-emerald-900 leading-none">
                        {{ number_format($reputation['average_rating'], 1) }}
                    </div>
                    <span class="text-[10px] uppercase font-bold text-emerald-700 tracking-wider">
                        Bayesian {{ number_format($reputation['bayesian_score'], 1) }}
                    </span>
                </div>
                <div>
                    <div class="flex text-amber-400 text-sm gap-0.5">
                        @for($i = 1; $i <= 5; $i++)
                            @if($i <= round($reputation['average_rating']))
                                <x-icon name="star" class="w-4 h-4 text-amber-400" />
                            @else
                                <x-icon name="star-outline" class="w-4 h-4 text-stone-300" />
                            @endif
                        @endfor
                    </div>
                    <div class="text-[11px] text-stone-600 font-semibold mt-0.5">
                        {{ $reputation['total_reviews'] }} verified {{ Str::plural('review', $reputation['total_reviews']) }}
                    </div>
                </div>
            </div>
        @else
            <span class="text-xs text-stone-500 italic bg-stone-50 px-3 py-1.5 rounded-xl border border-stone-200">
                Awaiting first completed transaction review
            </span>
        @endif
    </div>

    @if($reputation['has_ratings'])
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1 to 5 Star Distribution -->
            <div class="space-y-2 bg-stone-50/70 p-4 rounded-2xl border border-stone-200/60">
                <span class="text-xs font-bold uppercase tracking-wider text-stone-600 block mb-3">Rating Distribution</span>
                @foreach([5, 4, 3, 2, 1] as $star)
                    @php
                        $count = $reputation['distribution'][$star] ?? 0;
                        $pct = $reputation['percentages'][$star] ?? 0;
                    @endphp
                    <div class="flex items-center gap-2 text-xs">
                        <span class="w-12 font-semibold text-stone-700 flex items-center gap-0.5">
                            {{ $star }} <x-icon name="star" class="w-3.5 h-3.5 text-amber-400" />
                        </span>
                        <div class="flex-1 h-2 rounded-full bg-stone-200 overflow-hidden">
                            <div class="h-full bg-emerald-600 rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="w-12 text-right text-stone-500 font-mono text-[11px]">{{ $count }} ({{ $pct }}%)</span>
                    </div>
                @endforeach
            </div>

            <!-- Specific Category Breakdown -->
            @if(!empty($reputation['categories']))
                <div class="space-y-2.5 bg-stone-50/70 p-4 rounded-2xl border border-stone-200/60">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-600 block mb-3">Category Breakdown</span>
                    @foreach($reputation['categories'] as $slug => $cat)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-medium text-stone-700">{{ $cat['name'] }}</span>
                                <span class="font-bold text-emerald-800">{{ number_format($cat['average'], 1) }} / 5.0</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-stone-200 overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ ($cat['average'] / 5) * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Recent Reviews Gallery with Supporting Evidence -->
        @if($showRecentReviews && !empty($reputation['recent_reviews']))
            <div class="space-y-4 pt-4 border-t border-stone-100">
                <span class="text-xs font-bold uppercase tracking-wider text-stone-600 block">Recent Verified Reviews</span>
                <div class="space-y-4">
                    @foreach($reputation['recent_reviews'] as $rev)
                        <div class="p-4 rounded-2xl bg-white border border-stone-200/80 shadow-xs space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-900 font-bold flex items-center justify-center text-xs">
                                        {{ substr($rev['reviewer']['name'] ?? 'U', 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-stone-900">
                                            {{ $rev['reviewer']['name'] ?? 'Verified Buyer' }}
                                        </div>
                                        <div class="text-[11px] text-stone-500">
                                            {{ \Carbon\Carbon::parse($rev['created_at'])->format('d M Y') }} &bull; 
                                            <span class="text-emerald-700 font-semibold inline-flex items-center gap-1"><x-icon name="shield-check" class="w-3.5 h-3.5 text-emerald-700" /> Verified Transaction</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex text-amber-400 text-xs">
                                    @for($s = 1; $s <= 5; $s++)
                                        @if($s <= $rev['overall_rating'])
                                            <x-icon name="star" class="w-3.5 h-3.5 text-amber-400" />
                                        @else
                                            <x-icon name="star-outline" class="w-3.5 h-3.5 text-stone-300" />
                                        @endif
                                    @endfor
                                </div>
                            </div>

                            @if(!empty($rev['predefined_reasons']))
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($rev['predefined_reasons'] as $reason)
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-stone-100 text-stone-700 border border-stone-200">
                                            {{ $reason }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if(!empty($rev['review_text']))
                                <p class="text-xs text-stone-700 leading-relaxed break-words">
                                    "{{ $rev['review_text'] }}"
                                </p>
                            @endif

                            <!-- Evidence Photos Gallery -->
                            @if(!empty($rev['evidence']))
                                <div class="pt-2 border-t border-stone-100">
                                    <span class="text-[10px] uppercase font-bold text-stone-500 tracking-wider block mb-1.5">
                                        Attached Evidence ({{ count($rev['evidence']) }}):
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($rev['evidence'] as $ev)
                                            @php
                                                $evId = is_array($ev) ? ($ev['id'] ?? null) : ($ev->id ?? null);
                                                $evUrl = $evId ? route('ratings.evidence.show', $evId) : (is_array($ev) ? asset($ev['storage_path'] ?? '') : ($ev->url ?? ''));
                                            @endphp
                                            <a href="{{ $evUrl }}" target="_blank" class="block w-16 h-16 rounded-xl overflow-hidden border border-stone-200 hover:border-emerald-600 transition shadow-xs group relative">
                                                <img src="{{ $evUrl }}" alt="Review evidence" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                                <span class="absolute bottom-0 inset-x-0 bg-stone-900/70 text-white text-[8px] text-center font-bold py-0.5">View</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Rated Party Right of Reply Response -->
                            @if(!empty($rev['response']))
                                <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/70 text-xs space-y-1">
                                    <div class="flex items-center gap-1.5 text-emerald-900 font-bold text-[11px]">
                                        <x-icon name="chat" class="w-3.5 h-3.5 text-emerald-700" /> Official Response from {{ $rev['response']['responder']['name'] ?? 'Seller' }}:
                                    </div>
                                    <p class="text-stone-700 text-xs italic pl-4 border-l-2 border-emerald-600 break-words">
                                        "{{ $rev['response']['response_text'] }}"
                                    </p>
                                    <span class="text-[10px] text-stone-500 block text-right">
                                        {{ \Carbon\Carbon::parse($rev['response']['created_at'])->format('d M Y') }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>
@endif

