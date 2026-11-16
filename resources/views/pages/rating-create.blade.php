@extends('layouts.app')

@section('title', 'Submit Verified Rating — NxtPerson Agritech')

@section('content')
<div class="bg-stone-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-3xl space-y-8">

        {{-- Breadcrumb Navigation --}}
        <nav class="flex items-center gap-2 text-xs text-stone-500 mb-2">
            <a href="{{ route('orders.index') }}" class="hover:text-emerald-800">Orders</a>
            <span>/</span>
            <a href="{{ route('orders.show', $transactionId) }}" class="hover:text-emerald-800">Order #{{ $transaction->po_number ?? $transaction->id }}</a>
            <span>/</span>
            <span class="text-stone-900 font-semibold">Submit Verified Rating</span>
        </nav>

        {{-- Header Card --}}
        <div class="rounded-3xl bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 text-white p-6 sm:p-8 shadow-md">
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Verified Commercial Transaction
                </span>
                <span class="text-xs text-slate-300">Immutable Audit Trail</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                Submit Verified Transaction Rating
            </h1>
            <p class="text-slate-300 text-xs sm:text-sm mt-1 max-w-xl">
                Your rating directly influences commercial trust in the agricultural ecosystem. Genuine completed transaction verification is required for all public ratings.
            </p>
            <div class="mt-4 pt-3 border-t border-white/10 flex flex-wrap items-center gap-3 text-xs text-slate-300">
                <span>Contract Ref: <strong class="text-white">{{ $transaction->po_number ?? ('#' . $transaction->id) }}</strong></span>
                <span>&bull;</span>
                <span>Value: <strong class="text-emerald-300">₹{{ number_format($transaction->total_amount ?? $transaction->total_price ?? 0) }}</strong></span>
                <span>&bull;</span>
                <span>Status: <strong class="text-white capitalize">{{ str_replace('_', ' ', $transaction->status) }}</strong></span>
            </div>
        </div>

        {{-- Flash / Error messages --}}
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-xs space-y-1">
                <div class="font-bold text-sm">Please resolve the following:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Target Entity Selection Tabs (If multiple eligible entities exist) --}}
        @if(count($eligibleTargets) > 1)
            <div class="bg-white rounded-2xl p-4 border border-stone-200/90 shadow-xs space-y-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-stone-500">
                    Select Entity to Rate on this Transaction:
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($eligibleTargets as $tgt)
                        @php
                            $isSelected = $selectedTarget['type'] === $tgt['type'] && (int)$selectedTarget['id'] === (int)$tgt['id'];
                        @endphp
                        <a href="{{ route('ratings.create', ['transaction_type' => $transactionType, 'transaction_id' => $transactionId, 'target_type' => $tgt['type'], 'target_id' => $tgt['id']]) }}"
                           class="p-3 rounded-xl border text-xs font-bold transition flex items-center justify-between {{ $isSelected ? 'bg-emerald-50 border-emerald-600 text-emerald-950 shadow-xs' : 'bg-stone-50 border-stone-200 text-stone-700 hover:bg-white' }} {{ $tgt['already_rated'] ? 'opacity-60 cursor-not-allowed' : '' }}">
                            <div class="flex items-center gap-2">
                                <span class="text-base">
                                    @if($tgt['entity_category'] === 'produce_lot')
                                        <x-icon name="crop" class="w-4 h-4 inline-block text-emerald-600" />
                                    @elseif($tgt['entity_category'] === 'farmer')
                                        <x-icon name="user" class="w-4 h-4 inline-block text-emerald-600" />
                                    @elseif($tgt['entity_category'] === 'supplier')
                                        <x-icon name="building" class="w-4 h-4 inline-block text-emerald-600" />
                                    @elseif($tgt['entity_category'] === 'product')
                                        <x-icon name="flask" class="w-4 h-4 inline-block text-emerald-600" />
                                    @else
                                        <x-icon name="box" class="w-4 h-4 inline-block text-emerald-600" />
                                    @endif
                                </span>
                                <div>
                                    <span class="block">{{ $tgt['name'] }}</span>
                                    <span class="text-[10px] font-normal text-stone-500 capitalize">{{ str_replace('_', ' ', $tgt['entity_category']) }}</span>
                                </div>
                            </div>
                            @if($tgt['already_rated'])
                                <span class="px-2 py-0.5 bg-stone-200 text-stone-600 rounded text-[10px]">Already Rated</span>
                            @elseif($isSelected)
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Rating Submission Form --}}
        <form action="{{ route('ratings.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-sm space-y-6" id="rating-form">
            @csrf
            <input type="hidden" name="transaction_type" value="{{ $transactionType }}">
            <input type="hidden" name="transaction_id" value="{{ $transactionId }}">
            <input type="hidden" name="target_type" value="{{ $selectedTarget['type'] }}">
            <input type="hidden" name="target_id" value="{{ $selectedTarget['id'] }}">

            {{-- 1. Overall Star Rating --}}
            <div class="space-y-2 pb-5 border-b border-stone-100">
                <label class="block text-sm font-extrabold text-stone-900">
                    Overall Satisfaction Score <span class="text-red-500">*</span>
                </label>
                <p class="text-xs text-stone-500">
                    Select from 1 to 5 stars. Note: Ratings of 1 or 2 stars require supporting photographic evidence.
                </p>

                <div class="flex items-center gap-3 pt-2">
                    <div class="flex items-center gap-1.5" id="star-container">
                        @for($i = 1; $i <= 5; $i++)
                            <button type="button" onclick="setOverallRating({{ $i }})" class="star-btn p-1 text-stone-300 hover:text-amber-400 transition-colors focus:outline-none" data-value="{{ $i }}" aria-label="Rate {{ $i }} star">
                                <x-icon name="star" class="w-8 h-8 pointer-events-none text-current" />
                            </button>
                        @endfor
                    </div>
                    <input type="hidden" name="overall_rating" id="overall_rating" value="{{ old('overall_rating', 5) }}">
                    <span id="rating-label" class="text-sm font-black text-emerald-800 bg-emerald-50 px-3 py-1 rounded-xl border border-emerald-200">
                        5 Stars — Excellent
                    </span>
                </div>
            </div>

            {{-- 2. Category-by-Category Scores --}}
            @if($categories->isNotEmpty())
                <div class="space-y-4 pb-5 border-b border-stone-100">
                    <div>
                        <label class="block text-sm font-extrabold text-stone-900">
                            Category-Specific Performance Scores
                        </label>
                        <p class="text-xs text-stone-500">
                            Rate specific operational aspects from 1 (Poor) to 5 (Outstanding).
                        </p>
                    </div>

                    <div class="space-y-3">
                        @foreach($categories as $cat)
                            <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="max-w-md">
                                    <span class="text-xs font-bold text-stone-800 block">{{ $cat->name }}</span>
                                    <span class="text-[11px] text-stone-500">{{ $cat->description }}</span>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    @for($score = 1; $score <= 5; $score++)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="category_scores[{{ $cat->id }}]" value="{{ $score }}" class="sr-only peer" {{ old("category_scores.{$cat->id}", 5) == $score ? 'checked' : '' }}>
                                            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold border border-stone-300 peer-checked:bg-emerald-700 peer-checked:text-white peer-checked:border-emerald-700 transition hover:bg-stone-200 text-stone-700">
                                                {{ $score }}<x-icon name="star" class="w-3 h-3 inline-block ml-0.5" />
                                            </span>
                                        </label>
                                    @endfor
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- 3. Predefined Reason Chips --}}
            @if(!empty($predefinedReasons))
                <div class="space-y-2 pb-5 border-b border-stone-100">
                    <label class="block text-sm font-extrabold text-stone-900">
                        Highlight Key Observations (Optional)
                    </label>
                    <p class="text-xs text-stone-500">
                        Select applicable operational tags describing this transaction.
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach($predefinedReasons as $reason)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="predefined_reasons[]" value="{{ $reason }}" class="sr-only peer">
                                <span class="inline-block px-3 py-1.5 rounded-xl text-xs font-medium bg-stone-100 text-stone-700 border border-stone-200 peer-checked:bg-emerald-700 peer-checked:text-white peer-checked:border-emerald-700 transition">
                                    {{ $reason }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- 4. Written Explanation Textarea --}}
            <div class="space-y-2 pb-5 border-b border-stone-100">
                <label for="review_text" class="block text-sm font-extrabold text-stone-900">
                    Detailed Review &amp; Transaction Notes
                </label>
                <p class="text-xs text-stone-500">
                    Describe your experience with clarity and factual accuracy.
                </p>
                <textarea name="review_text" id="review_text" rows="3" placeholder="Explain the quality, delivery condition, or commercial conduct observed during this transaction..."
                    class="w-full rounded-2xl bg-stone-50 border border-stone-300 px-4 py-3 text-stone-900 text-xs focus:ring-2 focus:ring-emerald-600 focus:bg-white focus:outline-none">{{ old('review_text') }}</textarea>
            </div>

            {{-- 5. Supporting Evidence Dropzone (Strictly Required for 1-2 Stars) --}}
            <div class="space-y-3 pb-5 border-b border-stone-100">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="block text-sm font-extrabold text-stone-900 flex items-center gap-2">
                            <span><x-icon name="camera" class="w-4 h-4 inline-block" /></span> Supporting Evidence Attachments
                            <span id="evidence-mandatory-badge" class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300 hidden">
                                Mandatory for 1-2 Stars
                            </span>
                        </label>
                        <p class="text-xs text-stone-500">
                            Upload photos of produce condition, damaged packaging, or weighbridge receipts (JPG, PNG, WEBP, MP4, up to 5MB each).
                        </p>
                    </div>
                </div>

                <!-- Conditional Evidence Alert for 1-2 stars -->
                <div id="negative-rating-warning" class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-start gap-2.5 hidden">
                    <span class="text-lg shrink-0"><x-icon name="info" class="w-5 h-5 inline-block" /></span>
                    <div>
                        <strong>Evidence Verification Rule:</strong> Platform policies strictly require supporting photographic evidence for 1-star and 2-star reviews before they can be processed. Reviews without evidence will be rejected.
                    </div>
                </div>

                <div class="border-2 border-dashed border-stone-300 hover:border-emerald-600 rounded-2xl p-6 text-center bg-stone-50/50 transition">
                    <input type="file" name="evidence[]" id="evidence-input" multiple accept="image/jpeg,image/png,image/webp,video/mp4" class="sr-only" onchange="previewEvidenceFiles(this)">
                    <label for="evidence-input" class="cursor-pointer space-y-2 block">
                        <div class="w-12 h-12 mx-auto rounded-full bg-emerald-50 text-emerald-800 flex items-center justify-center text-xl">
                            <x-icon name="camera" class="w-4 h-4 inline-block" />
                        </div>
                        <span class="text-xs font-bold text-emerald-800 hover:underline block">
                            Click to Browse or Take Photographs
                        </span>
                        <span class="text-[11px] text-stone-400 block">
                            Attach up to 5 files (Maximum 5MB per image, 15MB for video)
                        </span>
                    </label>
                    <div id="evidence-previews" class="flex flex-wrap gap-2 mt-4 justify-center"></div>
                </div>
            </div>

            {{-- 6. Anti-Manipulation & Truthfulness Confirmation --}}
            <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200 text-xs text-stone-700 flex items-start gap-3">
                <input type="checkbox" id="confirmation" required class="mt-0.5 rounded text-emerald-700 focus:ring-emerald-600">
                <label for="confirmation" class="cursor-pointer">
                    I solemnly confirm that this review and all attached photographs reflect my genuine commercial experience from this transaction. I understand that submitting fraudulent reviews or false evidence violates NxtPerson platform terms.
                </label>
            </div>

            {{-- 7. Submit Button --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('orders.show', $transactionId) }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-stone-600 hover:bg-stone-100 border border-stone-200 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-600 shadow-md transition active:scale-95">
                    Submit Verified Rating &rarr;
                </button>
            </div>
        </form>

    </div>
</div>

<script>
    const ratingLabels = {
        1: '1 Star — Extremely Unsatisfactory',
        2: '2 Stars — Below Agreed Quality',
        3: '3 Stars — Acceptable / Fair',
        4: '4 Stars — Good Quality & Reliable',
        5: '5 Stars — Outstanding & Highly Recommended',
    };

    function setOverallRating(value) {
        document.getElementById('overall_rating').value = value;
        document.getElementById('rating-label').textContent = ratingLabels[value];

        // Update star visuals
        document.querySelectorAll('.star-btn').forEach(btn => {
            const v = parseInt(btn.getAttribute('data-value'));
            if (v <= value) {
                btn.classList.add('text-amber-400');
                btn.classList.remove('text-stone-300');
            } else {
                btn.classList.remove('text-amber-400');
                btn.classList.add('text-stone-300');
            }
        });

        // Evidence enforcement UI feedback
        const warning = document.getElementById('negative-rating-warning');
        const badge = document.getElementById('evidence-mandatory-badge');
        const evidenceInput = document.getElementById('evidence-input');

        if (value <= 2) {
            warning.classList.remove('hidden');
            badge.classList.remove('hidden');
            evidenceInput.required = true;
        } else {
            warning.classList.add('hidden');
            badge.classList.add('hidden');
            evidenceInput.required = false;
        }
    }

    function previewEvidenceFiles(input) {
        const container = document.getElementById('evidence-previews');
        container.innerHTML = '';

        if (input.files) {
            Array.from(input.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'w-20 h-20 rounded-xl overflow-hidden border border-stone-200 shadow-xs relative bg-black';
                    if (file.type.startsWith('image/')) {
                        div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                    } else {
                        div.innerHTML = `<div class="w-full h-full flex items-center justify-center text-xs text-white"> Video</div>`;
                    }
                    container.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        }
    }

    // Initialize state
    document.addEventListener('DOMContentLoaded', () => {
        setOverallRating(parseInt(document.getElementById('overall_rating').value) || 5);
    });
</script>
@endsection

