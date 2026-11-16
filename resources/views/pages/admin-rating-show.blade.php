@extends('layouts.app')

@section('title', 'Review #' . $rating->id . ' Inspection — NxtPerson Admin')

@section('content')
<div class="bg-stone-50 min-h-screen py-8 sm:py-12">
    <div class="agri-container max-w-5xl space-y-8">

        {{-- Breadcrumb & Back --}}
        <div>
            <nav class="flex items-center gap-2 text-xs text-stone-500 mb-2">
                <a href="{{ route('admin.index') }}" class="hover:text-emerald-800">Admin</a>
                <span>/</span>
                <a href="{{ route('admin.ratings.index') }}" class="hover:text-emerald-800">Ratings Oversight</a>
                <span>/</span>
                <span class="text-stone-900 font-semibold">Review #{{ $rating->id }}</span>
            </nav>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-black text-stone-900 tracking-tight">
                        Rating Record #{{ $rating->id }}
                    </h1>
                    <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $rating->getStatusBadgeClass() }}">
                        {{ ucfirst(str_replace('_', ' ', $rating->status)) }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                        <x-icon name="check-circle" class="w-4 h-4 inline-block" /> Verified Transaction
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.ratings.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-stone-700 hover:bg-stone-100 border border-stone-200 transition">
                        &larr; Back to Moderation List
                    </a>
                </div>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold flex items-center justify-between">
                <span><x-icon name="check-circle" class="w-4 h-4 inline-block" /> {{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-bold"><x-icon name="info" class="w-4 h-4 inline-block" /></button>
            </div>
        @endif

        {{-- 1. Rating Overview & Parties Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Reviewer Info -->
            <div class="bg-white p-5 rounded-3xl border border-stone-200/90 shadow-xs space-y-2">
                <span class="text-[10px] uppercase font-bold text-stone-400 tracking-wider block">Reviewing Party</span>
                <div class="font-extrabold text-stone-900 text-base">{{ $rating->reviewer?->name ?? 'Verified Buyer' }}</div>
                <div class="text-xs text-stone-500">Role: <strong class="capitalize text-stone-700">{{ $rating->reviewer?->role }}</strong></div>
                <div class="text-xs text-stone-500">Contact: {{ $rating->reviewer?->phone ?? '—' }} &bull; {{ $rating->reviewer?->district }}</div>
            </div>

            <!-- Target Entity Info -->
            <div class="bg-white p-5 rounded-3xl border border-stone-200/90 shadow-xs space-y-2">
                <span class="text-[10px] uppercase font-bold text-stone-400 tracking-wider block">Target Entity Being Rated</span>
                <div class="font-extrabold text-stone-900 text-base">{{ $rating->getTargetDisplayName() }}</div>
                <div class="text-xs text-stone-500">Category: <strong class="capitalize text-stone-700">{{ str_replace('_', ' ', $rating->getTargetEntityCategory()) }}</strong></div>
                <div class="text-xs text-stone-500">Type: <span class="font-mono text-[11px]">{{ class_basename($rating->target_type) }} #{{ $rating->target_id }}</span></div>
            </div>

            <!-- Originating Transaction Info -->
            <div class="bg-white p-5 rounded-3xl border border-stone-200/90 shadow-xs space-y-2">
                <span class="text-[10px] uppercase font-bold text-stone-400 tracking-wider block">Completed Transaction Reference</span>
                <div class="font-extrabold text-emerald-900 text-base">
                    <a href="{{ route('orders.show', $rating->transaction_id) }}" class="hover:underline">
                        Order #{{ $rating->transaction?->po_number ?? $rating->transaction_id }} &rarr;
                    </a>
                </div>
                <div class="text-xs text-stone-500">Contract Value: <strong>₹{{ number_format($rating->transaction?->total_amount ?? 0) }}</strong></div>
                <div class="text-xs text-stone-500">Logged on: {{ $rating->created_at->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        {{-- 2. Scores, Reasons & Written Review Card --}}
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-stone-100">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Overall Assigned Rating</span>
                    <div class="flex items-center gap-3 mt-1">
                        <div class="flex text-amber-400 text-2xl font-bold gap-0.5">
                            @for($s = 1; $s <= 5; $s++)
                                @if($s <= $rating->overall_rating)
                                    <x-icon name="star" class="w-6 h-6 text-amber-400" />
                                @else
                                    <x-icon name="star-outline" class="w-6 h-6 text-stone-300" />
                                @endif
                            @endfor
                        </div>
                        <span class="text-xl font-black text-stone-900">{{ $rating->overall_rating }} / 5.0</span>
                    </div>
                </div>

                @if($rating->isNegative())
                    <div class="px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                        <x-icon name="info" class="w-4 h-4 inline-block" /> Negative Review (&le; 2 Stars) &bull; Evidence Verification Mandatory
                    </div>
                @endif
            </div>

            <!-- Category-by-Category Scores -->
            @if($rating->scores->isNotEmpty())
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-3">Individual Category Breakdown</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($rating->scores as $score)
                            <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200/70 flex items-center justify-between">
                                <span class="text-xs font-bold text-stone-800">{{ $score->category?->name ?? 'Criterion' }}</span>
                                <span class="text-xs font-black text-emerald-800 bg-white px-2 py-0.5 rounded-md border border-stone-200 inline-flex items-center">
                                    {{ $score->score }}<x-icon name="star" class="w-3 h-3 inline-block ml-0.5 text-amber-500" />
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Predefined Observation Chips -->
            @if(!empty($rating->predefined_reasons))
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-2">Observation Tags</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($rating->predefined_reasons as $tag)
                            <span class="px-3 py-1 rounded-xl text-xs font-semibold bg-stone-100 text-stone-800 border border-stone-200">
                                {{ $tag }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Written Content -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-2">Review Text</h3>
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 text-xs sm:text-sm text-stone-800 leading-relaxed italic">
                    "{{ $rating->review_text ?: 'No additional written text submitted.' }}"
                </div>
            </div>

            <!-- Evidence Gallery -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-3 flex items-center gap-2">
                    <span><x-icon name="camera" class="w-4 h-4 inline-block" /></span> Supporting Evidence Attachments ({{ $rating->evidence->count() }})
                </h3>

                @if($rating->evidence->isEmpty())
                    <p class="text-xs text-stone-400 italic bg-stone-50 p-4 rounded-2xl border border-stone-200/60">
                        No photographic or document evidence attached to this review record.
                    </p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        @foreach($rating->evidence as $ev)
                            <div class="bg-stone-50 rounded-2xl p-2 border border-stone-200/80 space-y-1.5 shadow-xs">
                                <a href="{{ $ev->url }}" target="_blank" class="block aspect-square rounded-xl overflow-hidden bg-black group relative">
                                    @if($ev->isImage())
                                        <img src="{{ $ev->url }}" alt="Evidence" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-white text-xs"><x-icon name="camera" class="w-4 h-4 inline-block" /> Video Evidence</div>
                                    @endif
                                    <span class="absolute bottom-1 right-1 bg-black/70 text-white text-[9px] px-1.5 py-0.5 rounded font-mono">Open ↗</span>
                                </a>
                                <div class="text-[10px] text-stone-500 truncate" title="{{ $ev->original_filename }}">
                                    {{ $ev->original_filename }}
                                </div>
                                <div class="text-[9px] text-stone-400">
                                    {{ number_format($ev->file_size / 1024, 1) }} KB &bull; {{ $ev->mime_type }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Rated Party Official Right of Reply -->
            @if($rating->response)
                <div class="p-5 rounded-2xl bg-emerald-50/70 border border-emerald-300 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-extrabold text-emerald-950 flex items-center gap-1.5">
                            <span><x-icon name="chat" class="w-4 h-4 inline-block" /></span> Official Right of Reply from {{ $rating->response->responder?->name ?? 'Rated Party' }}
                        </span>
                        <span class="text-stone-400 font-mono text-[10px]">
                            {{ $rating->response->created_at->format('d M Y, h:i A') }}
                        </span>
                    </div>
                    <p class="text-xs text-stone-800 leading-relaxed italic pl-3 border-l-2 border-emerald-600">
                        "{{ $rating->response->response_text }}"
                    </p>
                </div>
            @endif
        </div>

        {{-- 3. Formal Disputes Section --}}
        @if($rating->disputes->isNotEmpty())
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-xs space-y-5">
                <h2 class="text-base font-extrabold text-stone-900 flex items-center gap-2">
                    <span><x-icon name="scale" class="w-4 h-4 inline-block" /></span> Formal Dispute Inquiries ({{ $rating->disputes->count() }})
                </h2>

                @foreach($rating->disputes as $dispute)
                    <div class="p-5 rounded-2xl border {{ $dispute->status === 'open' ? 'bg-rose-50/50 border-rose-300' : 'bg-stone-50 border-stone-200' }} space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-stone-200/60">
                            <div>
                                <span class="text-xs font-bold text-stone-900 block">Dispute #{{ $dispute->id }}: {{ $dispute->reason }}</span>
                                <span class="text-[11px] text-stone-500">Initiated by {{ $dispute->initiator?->name }} on {{ $dispute->created_at->format('d M Y, h:i A') }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $dispute->status === 'open' ? 'bg-rose-600 text-white' : 'bg-stone-200 text-stone-800' }}">
                                {{ ucfirst(str_replace('_', ' ', $dispute->status)) }}
                            </span>
                        </div>

                        <p class="text-xs text-stone-700 leading-relaxed">
                            {{ $dispute->description }}
                        </p>

                        @if($dispute->counter_evidence_path)
                            <div class="pt-2">
                                <span class="text-[10px] uppercase font-bold text-stone-500 block mb-1">Counter Evidence Attached:</span>
                                <a href="{{ $dispute->counter_evidence_url }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-emerald-800 font-bold hover:underline">
                                    <span><x-icon name="file-text" class="w-4 h-4 inline-block" /></span> View Uploaded Counter Evidence &rarr;
                                </a>
                            </div>
                        @endif

                        @if($dispute->status === 'open' || $dispute->status === 'under_investigation')
                            {{-- Admin Dispute Resolution Form --}}
                            <div class="mt-4 pt-4 border-t border-stone-200/80 bg-white p-4 rounded-xl border">
                                <h4 class="text-xs font-bold text-stone-800 mb-2">Record Administrative Dispute Decision</h4>
                                <form action="{{ route('admin.ratings.disputes.resolve', $dispute->id) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-[11px] font-semibold text-stone-600 mb-1">Resolution Decision <span class="text-red-500">*</span></label>
                                        <select name="decision" required class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2 px-3 text-stone-800">
                                            <option value="" disabled selected>— Select Official Outcome —</option>
                                            <option value="resolved_reviewer">Uphold Review (Resolved in Reviewer's Favor — Verified Evidence Stands)</option>
                                            <option value="resolved_seller">Overturn Review (Resolved in Rated Party's Favor — Exclude from Reputation Scores)</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-stone-600 mb-1">Resolution Notes &amp; Findings <span class="text-red-500">*</span></label>
                                        <textarea name="resolution_notes" rows="2" required placeholder="Explain findings based on photos, weighbridge records, and delivery logs..."
                                            class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2 px-3 text-stone-800"></textarea>
                                    </div>

                                    <div class="flex justify-end">
                                        <button type="submit" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl transition">
                                            Enact Dispute Decision &rarr;
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <div class="p-3 rounded-xl bg-stone-100 text-xs space-y-1">
                                <span class="font-bold text-stone-800 block">Decision Recorded by {{ $dispute->resolver?->name ?? 'Admin' }}:</span>
                                <p class="text-stone-600 italic">{{ $dispute->resolution_notes }}</p>
                                <span class="text-[10px] text-stone-400 block">{{ $dispute->resolved_at?->format('d M Y, h:i A') }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 4. Direct Moderation Action Bar --}}
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-xs space-y-4">
            <h2 class="text-base font-extrabold text-stone-900 flex items-center gap-2">
                <span><x-icon name="shield-check" class="w-4 h-4 inline-block" /></span> Administrative Moderation Controls
            </h2>
            <p class="text-xs text-stone-500">
                Update review status. Note: Review ratings and written words cannot be silently altered; changes must preserve an immutable audit trail.
            </p>

            <form action="{{ route('admin.ratings.moderate', $rating->id) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-semibold text-stone-600 mb-1">Action to Take <span class="text-red-500">*</span></label>
                        <select name="action" required class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2.5 px-3 text-stone-800">
                            <option value="approve" {{ $rating->status === 'published' ? 'disabled' : '' }}>Approve &amp; Publish (Include in Public Reputation)</option>
                            <option value="hide" {{ $rating->status === 'under_review' ? 'disabled' : '' }}>Hide for Investigation (Exclude from Public Reputation)</option>
                            <option value="reject" {{ $rating->status === 'rejected' ? 'disabled' : '' }}>Reject / Invalidate Review (Exclude from Public Reputation)</option>
                            <option value="restore" {{ $rating->status === 'published' ? 'disabled' : '' }}>Restore to Published Status</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-stone-600 mb-1">Moderation Audit Reason / Notes</label>
                        <input type="text" name="notes" placeholder="e.g. Verified genuine weighbridge mismatch photograph"
                            class="w-full text-xs rounded-xl bg-stone-50 border border-stone-300 py-2.5 px-3 text-stone-800">
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-5 py-2.5 bg-stone-900 hover:bg-black text-white font-bold text-xs rounded-xl shadow-xs transition">
                        Execute Moderation Action &rarr;
                    </button>
                </div>
            </form>
        </div>

        {{-- 5. Complete Chronological Audit Trail --}}
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-xs space-y-4">
            <h2 class="text-base font-extrabold text-stone-900 flex items-center gap-2">
                <span><x-icon name="file-text" class="w-4 h-4 inline-block" /></span> Moderation History &amp; Audit Logs
            </h2>

            @if($rating->moderationLogs->isEmpty())
                <p class="text-xs text-stone-400 italic">No administrative moderation actions recorded yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($rating->moderationLogs as $log)
                        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200/70 text-xs flex items-start justify-between gap-3">
                            <div>
                                <span class="font-bold text-stone-800 capitalize">{{ str_replace('_', ' ', $log->action) }}</span>
                                <span class="text-stone-400">&bull; {{ $log->previous_status }} &rarr; <strong>{{ $log->new_status }}</strong></span>
                                @if($log->notes)
                                    <p class="text-stone-600 mt-1 italic">{{ $log->notes }}</p>
                                @endif
                            </div>
                            <span class="text-[10px] text-stone-400 shrink-0 text-right">
                                {{ $log->admin?->name ?? 'Admin' }}<br>
                                {{ $log->created_at->format('d M Y, h:i A') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</div>
@endsection

