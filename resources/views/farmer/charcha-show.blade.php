@extends('layouts.farmer-app')

@section('title', ($post->title ?: 'Farming Discussion') . ' — Krishi Charcha')

@section('content')
<div class="max-w-3xl mx-auto py-2 sm:py-4 space-y-4">

    <!-- Back Navigation -->
    <div class="flex items-center justify-between">
        <a href="{{ route('farmer.charcha') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-600 hover:text-emerald-700 bg-white px-3 py-1.5 rounded-xl border border-stone-200 shadow-2xs">
            ← Back to Discussions
        </a>
        <div class="flex items-center gap-2">
            <!-- Report Form -->
            <form action="{{ route('farmer.charcha.report', $post) }}" method="POST" onsubmit="return confirm('Do you want to report this post to agricultural moderators?');">
                @csrf
                <input type="hidden" name="reason" value="User flagged inappropriate or misleading agronomic advice">
                <button type="submit" class="text-xs text-stone-500 hover:text-red-600 transition-colors">
                    <x-icon name="bell" class="w-4 h-4 inline-block" /> Report
                </button>
            </form>
        </div>
    </div>

    <!-- Main Discussion Post Card -->
    <div class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-sm space-y-4">
        
        <!-- Author & Crop Header -->
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-stone-100">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-emerald-700 text-white font-extrabold text-base flex items-center justify-center ring-2 ring-emerald-100">
                    {{ substr($post->user->name ?? 'F', 0, 1) }}
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900">{{ $post->user->name ?? 'Farmer Member' }}</h2>
                    <div class="text-xs text-stone-500 font-medium">
                        <x-icon name="map-pin" class="w-4 h-4 inline-block" /> {{ $post->user->farmerProfile->village ?? $post->user->district ?? 'Gujarat' }} • {{ $post->created_at->format('M d, Y • h:i A') }}
                    </div>
                </div>
            </div>

            @if($post->crop)
                <a href="{{ route('farmer.charcha', ['crop' => $post->crop->slug]) }}" 
                   class="flex items-center gap-1.5 bg-emerald-50 text-emerald-800 text-xs font-bold px-3 py-1.5 rounded-full border border-emerald-200">
                    <x-icon :name="$post->crop->icon ?? 'leaf'" class="w-4 h-4 inline-block text-emerald-700" />
                    <span>{{ $post->crop->localized_name }}</span>
                </a>
            @endif
        </div>

        <!-- Post Title & Content -->
        <div>
            @if($post->title)
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-snug mb-2">
                    {{ $post->title }}
                </h1>
            @endif
            <p class="text-sm sm:text-base text-stone-800 leading-relaxed whitespace-pre-line">
                {{ $post->content }}
            </p>
        </div>

        <!-- Attached Images -->
        @if($post->images->isNotEmpty())
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2">
                @foreach($post->images as $img)
                    <div class="rounded-2xl overflow-hidden aspect-video bg-stone-100 border border-stone-200 shadow-2xs">
                        <img src="{{ $img->image_path }}" alt="Field photograph" class="w-full h-full object-cover">
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Interaction Bar (Like, Share) -->
        <div class="flex items-center justify-between pt-3 border-t border-stone-100">
            <form action="{{ route('farmer.charcha.like', $post) }}" method="POST">
                @csrf
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl border border-stone-200 hover:bg-stone-50 text-xs font-bold transition-all {{ $isLiked ? 'text-red-600 bg-red-50/50 border-red-200' : 'text-stone-700' }}">
                    <span><x-icon name="star" class="w-4 h-4 inline-block {{ $isLiked ? 'text-amber-700' : '' }}" /></span>
                    <span>{{ $post->likes_count }}</span>
                    <span>{{ __('messages.farmer_app.like') }}</span>
                </button>
            </form>

            <span class="text-xs text-stone-500 font-medium">
                <x-icon name="chat" class="w-4 h-4 inline-block" /> {{ $post->comments_count }} Answers & Comments
            </span>
        </div>

    </div>

    <!-- Official Verified Expert Responses Section (if any) -->
    @php
        $expertResponses = $post->comments->where('is_expert_response', true);
    @endphp
    @if($expertResponses->isNotEmpty())
        <div class="space-y-3">
            <h3 class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider px-2 flex items-center gap-1.5">
                <span><x-icon name="building" class="w-4 h-4 inline-block" /></span> Verified Expert Guidance
            </h3>
            @foreach($expertResponses as $expert)
                <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border-2 border-emerald-300 rounded-3xl p-5 shadow-xs">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-emerald-800 text-white font-bold text-xs flex items-center justify-center">
                                <x-icon name="building" class="w-4 h-4 inline-block" />
                            </div>
                            <div>
                                <span class="text-xs font-extrabold text-emerald-950 block">
                                    {{ $expert->expert_title ?? __('messages.farmer_app.expert_badge') }}
                                </span>
                                <span class="text-[10px] text-emerald-700 font-medium">Official NxtPerson Agronomy Team</span>
                            </div>
                        </div>
                        <span class="text-[10px] text-stone-500">{{ $expert->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-800 leading-relaxed whitespace-pre-line pl-10">
                        {{ $expert->content }}
                    </p>
                </div>
            @endforeach
        </div>
    @endif

    <!-- All Community Comments & Replies -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-stone-200/90 shadow-sm space-y-4">
        <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">
            All Farmer Replies ({{ $post->comments->count() }})
        </h3>

        <!-- Comments List -->
        <div class="space-y-3 divide-y divide-stone-100">
            @forelse($post->comments as $comment)
                <div class="pt-3 first:pt-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-full bg-stone-200 text-stone-700 font-bold text-xs flex items-center justify-center">
                                {{ substr($comment->user->name ?? 'F', 0, 1) }}
                            </div>
                            <span class="text-xs font-bold text-slate-900">{{ $comment->user->name ?? 'Farmer' }}</span>
                            @if($comment->is_expert_response)
                                <span class="text-[9px] bg-emerald-100 text-emerald-800 font-bold px-1.5 py-0.2 rounded-full">
                                    Expert
                                </span>
                            @endif
                        </div>
                        <span class="text-[10px] text-stone-500">{{ $comment->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed pl-9 whitespace-pre-line">
                        {{ $comment->content }}
                    </p>
                </div>
            @empty
                <div class="text-center py-6 text-xs text-stone-500">
                    No comments yet. Share your experience or advice for this farmer!
                </div>
            @endforelse
        </div>

        <!-- Add Reply Form -->
        <form action="{{ route('farmer.charcha.comment', $post) }}" method="POST" class="mt-4 pt-4 border-t border-stone-200">
            @csrf
            <label class="block text-xs font-bold text-stone-700 mb-1.5">
                Add Your Reply or Experience
            </label>
            <textarea aria-label="Add Your Reply or Experience" name="content" 
                      rows="3" 
                      required
                      placeholder="Type your agricultural advice or experience here (Gujarati, Hindi, English)..." 
                      class="w-full px-3.5 py-2.5 bg-stone-50 border border-stone-200 rounded-2xl text-xs sm:text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-emerald-500"></textarea>
            <div class="mt-2 text-right">
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                    Post Reply
                </button>
            </div>
        </form>

    </div>

</div>
@endsection

