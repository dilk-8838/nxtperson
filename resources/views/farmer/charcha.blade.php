@extends('layouts.farmer-app')

@section('title', __('messages.farmer_app.tab_charcha') . ' — NxtPerson')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">

    <!-- Community Header Banner -->
    <div class="bg-gradient-to-r from-emerald-800 to-teal-900 rounded-3xl p-5 sm:p-6 text-white shadow-md flex items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 bg-emerald-700/60 text-emerald-200 text-xs font-bold px-2.5 py-0.5 rounded-full mb-1.5">
                <span><x-icon name="chat" class="w-4 h-4 inline-block" /></span> Krishi Charcha Community
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                {{ __('messages.farmer_app.tab_charcha') }}
            </h1>
            <p class="text-emerald-100/90 text-xs sm:text-sm mt-0.5">
                Share crop challenges, upload photos, and get verified advice from fellow farmers & agronomists.
            </p>
        </div>
        <a href="{{ route('farmer.charcha.create') }}" 
           class="flex-shrink-0 px-4 py-2.5 bg-white text-emerald-900 hover:bg-emerald-50 active:scale-95 font-extrabold text-xs sm:text-sm rounded-xl shadow-md transition-all flex items-center gap-1.5">
            <span class="text-base font-bold">+</span>
            <span>Ask Question</span>
        </a>
    </div>

    <!-- Search & Filter Controls -->
    <div class="bg-white rounded-2xl p-3 sm:p-4 border border-stone-200/80 shadow-xs space-y-3">
        
        <!-- Search bar -->
        <form action="{{ route('farmer.charcha') }}" method="GET" class="relative">
            <input type="hidden" name="crop" value="{{ request('crop', 'all') }}">
            <input type="hidden" name="category" value="{{ request('category', 'all') }}">
            
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </span>
            <input type="text" 
                   name="q" 
                   value="{{ request('q') }}" 
                   placeholder="Search questions or keywords (e.g. yellow leaves, bollworm, ડુંગળી)..." 
                   class="w-full pl-9 pr-20 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-xs sm:text-sm focus:outline-hidden focus:ring-2 focus:ring-emerald-500 font-medium">
            <button type="submit" class="absolute right-1.5 top-1.5 bottom-1.5 px-3 bg-emerald-700 text-white font-bold rounded-lg text-xs hover:bg-emerald-800 transition-colors">
                Search
            </button>
        </form>

        <!-- Horizontal Crop Filter Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none text-xs font-bold">
            <a href="{{ route('farmer.charcha', array_merge(request()->query(), ['crop' => 'all'])) }}" 
               class="flex-shrink-0 px-3 py-1.5 rounded-full transition-all {{ $selectedFilter === 'all' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                <x-icon name="users" class="w-4 h-4 inline-block" /> All Discussions
            </a>
            <a href="{{ route('farmer.charcha', array_merge(request()->query(), ['crop' => 'my_crops'])) }}" 
               class="flex-shrink-0 px-3 py-1.5 rounded-full transition-all flex items-center gap-1 {{ $selectedFilter === 'my_crops' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                <span><x-icon name="crop" class="w-4 h-4 inline-block" /></span> My Crops
            </a>
            @foreach($activeCrops as $c)
                <a href="{{ route('farmer.charcha', array_merge(request()->query(), ['crop' => $c->slug])) }}" 
                   class="flex-shrink-0 px-3 py-1.5 rounded-full transition-all flex items-center gap-1 {{ $selectedFilter === $c->slug ? 'bg-emerald-700 text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                    <x-icon :name="$c->icon ?? 'leaf'" class="w-3.5 h-3.5 inline-block" /> {{ $c->localized_name }}
                </a>
            @endforeach
        </div>

    </div>

    <!-- Discussions Feed List -->
    <div class="space-y-3.5">
        @forelse($posts as $post)
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-stone-200/80 shadow-xs hover:border-emerald-300 transition-all duration-150">
                
                <!-- Post Author Header -->
                <div class="flex items-center justify-between gap-3 mb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-full bg-emerald-700 text-white font-extrabold text-sm flex items-center justify-center ring-2 ring-emerald-100">
                            {{ substr($post->user->name ?? 'F', 0, 1) }}
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ $post->user->name ?? 'Farmer Member' }}</h3>
                                @if($post->is_pinned)
                                    <span class="text-[10px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.2 rounded"><x-icon name="map-pin" class="w-4 h-4 inline-block" /> Pinned</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-stone-500 font-medium">
                                <x-icon name="map-pin" class="w-4 h-4 inline-block" /> {{ $post->user->farmerProfile->village ?? $post->user->district ?? 'Gujarat' }} • {{ $post->created_at->diffForHumans() }}
                            </div>
                        </div>
                    </div>

                    <!-- Crop Category Tag -->
                    @if($post->crop)
                        <a href="{{ route('farmer.charcha', ['crop' => $post->crop->slug]) }}" 
                           class="flex items-center gap-1 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 text-xs font-bold px-2.5 py-1 rounded-full border border-emerald-200/60 transition-colors">
                            <x-icon :name="$post->crop->icon ?? 'leaf'" class="w-3.5 h-3.5 inline-block text-emerald-700" />
                            <span>{{ $post->crop->localized_name }}</span>
                        </a>
                    @endif
                </div>

                <!-- Post Title & Content -->
                <a href="{{ route('farmer.charcha.show', $post) }}" class="block group">
                    @if($post->title)
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 group-hover:text-emerald-700 leading-snug mb-1.5 transition-colors">
                            {{ $post->title }}
                        </h2>
                    @endif
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed line-clamp-3">
                        {{ $post->content }}
                    </p>
                </a>

                <!-- Attached Photos Preview (if any) -->
                @if($post->images->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mt-3">
                        @foreach($post->images as $img)
                            <a href="{{ route('farmer.charcha.show', $post) }}" class="block rounded-xl overflow-hidden aspect-video bg-stone-100 border border-stone-200 group">
                                <img src="{{ $img->image_path }}" alt="Crop diagnostic photo" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                            </a>
                        @endforeach
                    </div>
                @endif

                <!-- Verified Expert Comment Preview (if available) -->
                @php
                    $expertComment = $post->comments->firstWhere('is_expert_response', true);
                @endphp
                @if($expertComment)
                    <div class="mt-3.5 p-3 bg-emerald-50/90 rounded-2xl border border-emerald-200 text-xs text-emerald-950">
                        <div class="flex items-center gap-1.5 font-bold text-emerald-800 mb-1">
                            <span><x-icon name="building" class="w-4 h-4 inline-block" /></span>
                            <span>{{ $expertComment->expert_title ?? __('messages.farmer_app.expert_badge') }}</span>
                            <span class="text-[10px] text-emerald-700/80 font-normal ml-auto">{{ $expertComment->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="leading-relaxed text-stone-800 line-clamp-2">
                            {{ $expertComment->content }}
                        </p>
                    </div>
                @endif

                <!-- Post Actions Bar -->
                <div class="flex items-center justify-between pt-3 mt-3 border-t border-stone-100 text-xs font-semibold text-stone-600">
                    <div class="flex items-center gap-4">
                        
                        <!-- Like Form / Button -->
                        <form action="{{ route('farmer.charcha.like', $post) }}" method="POST">
                            @csrf
                            <button type="submit" 
                                    class="inline-flex items-center gap-1.5 hover:text-emerald-700 transition-colors {{ $post->isLikedByUser($user) ? 'text-red-600 font-bold' : '' }}">
                                <span>{{ $post->isLikedByUser($user) ? '<x-icon name="star" class="w-4 h-4 inline-block" />️' : '<x-icon name="star" class="w-4 h-4 inline-block" />' }}</span>
                                <span>{{ $post->likes_count }}</span>
                                <span class="hidden sm:inline">{{ __('messages.farmer_app.like') }}</span>
                            </button>
                        </form>

                        <!-- Comments Link -->
                        <a href="{{ route('farmer.charcha.show', $post) }}" class="inline-flex items-center gap-1.5 hover:text-emerald-700 transition-colors">
                            <span><x-icon name="chat" class="w-4 h-4 inline-block" /></span>
                            <span>{{ $post->comments_count }}</span>
                            <span class="hidden sm:inline">{{ __('messages.farmer_app.comment') }}</span>
                        </a>

                    </div>

                    <!-- Share / Report Dropdown -->
                    <div class="flex items-center gap-3 text-stone-400">
                        <a href="{{ route('farmer.charcha.show', $post) }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
                            Reply & Discuss →
                        </a>
                    </div>
                </div>

            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 border border-stone-200 text-center">
                <div class="text-4xl mb-2"><x-icon name="chat" class="w-4 h-4 inline-block" /></div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">
                    {{ __('messages.farmer_app.empty_charcha') }}
                </h3>
                <p class="text-xs text-stone-500 mt-1 max-w-sm mx-auto">
                    Be the first in your district to ask an agronomic question or share field insights.
                </p>
                <a href="{{ route('farmer.charcha.create') }}" 
                   class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-emerald-700 text-white font-bold text-xs rounded-xl hover:bg-emerald-800 transition-colors">
                    <span>+</span> Ask Question
                </a>
            </div>
        @endforelse

        <!-- Pagination -->
        <div class="pt-2">
            {{ $posts->links() }}
        </div>
    </div>

</div>
@endsection

