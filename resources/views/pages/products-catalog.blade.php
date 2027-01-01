@extends('layouts.app')

@section('title', __('pages.products.title'))

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container space-y-6">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-slate-600" aria-label="{{ __('site.nav_ui.breadcrumb_aria') }}">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">{{ __('messages.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <span class="text-slate-500">{{ __('pages.products.breadcrumb_parent') }}</span>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">{{ __('pages.products.breadcrumb_current') }}</span>
        </nav>

        {{-- No Direct Checkout Policy Banner --}}
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
            <x-icon name="handshake" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" />
            <div class="text-xs sm:text-sm text-amber-900">
                <strong class="font-bold">{{ __('pages.products.policy_title') }}</strong>
                {{ __('pages.products.policy_desc') }}
            </div>
        </div>

        {{-- UNIFIED SEARCH & FILTER TOOLBAR --}}
        <section aria-label="Search and filter products" class="bg-white rounded-xl border border-[#d4e4d0] p-5 sm:p-6 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">{{ __('pages.products.eyebrow') }}</p>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight mt-1">
                        {{ __('pages.products.heading') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1 tabular-nums">
                        {{ __('pages.products.showing', ['count' => $products->total()]) }}
                    </p>
                </div>

                <form action="{{ route('products.index') }}" method="GET" class="flex items-center gap-2 max-w-md w-full">
                    @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                    @if(request('crop'))<input type="hidden" name="crop" value="{{ request('crop') }}">@endif
                    <div class="relative flex-1">
                        <label for="product-search" class="sr-only">{{ __('pages.products.search_label') }}</label>
                        <input id="product-search" type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('pages.products.search_placeholder') }}" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] py-2 pl-3.5 pr-9 text-xs sm:text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                        @if(request('search'))
                            <a href="{{ route('products.index', array_diff_key(request()->query(), ['search' => ''])) }}" aria-label="Clear search" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-900 font-bold text-lg leading-none px-1 rounded focus-visible:ring-2 focus-visible:ring-[#15803d]">&times;</a>
                        @endif
                    </div>
                    <button type="submit" class="min-h-[44px] px-5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-xs sm:text-sm transition-colors shrink-0 cursor-pointer">
                        {{ __('pages.products.search_btn') }}
                    </button>
                </form>
            </div>

            <nav aria-label="Filter by product category" class="flex items-center gap-1.5 overflow-x-auto snap-x pb-1 border-t border-slate-100 pt-3">
                <a href="{{ route('products.index', array_diff_key(request()->query(), ['category' => ''])) }}"
                   @if(!request('category')) aria-current="true" @endif
                   class="snap-start px-3.5 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ !request('category') ? 'bg-[#14532d] text-white' : 'bg-[#fafcf7] border border-[#d4e4d0] text-slate-700 hover:bg-[#eaf4e8]' }}">
                    {{ __('pages.products.all_categories') }}
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('products.index', array_merge(request()->query(), ['category' => $cat->slug])) }}"
                       @if(request('category') === $cat->slug) aria-current="true" @endif
                       class="snap-start px-3.5 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition-colors inline-flex items-center gap-1.5 focus-visible:ring-2 focus-visible:ring-[#15803d] {{ request('category') === $cat->slug ? 'bg-[#14532d] text-white' : 'bg-[#fafcf7] border border-[#d4e4d0] text-slate-700 hover:bg-[#eaf4e8]' }}">
                        <x-icon :name="$cat->icon ?? 'box'" class="w-3.5 h-3.5" />
                        <span>{{ $cat->name }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav aria-label="Filter by target crop" class="flex flex-wrap items-center gap-1.5">
                    <span class="font-bold text-slate-600 mr-1">{{ __('pages.products.target_crop') }}</span>
                    <a href="{{ route('products.index', array_diff_key(request()->query(), ['crop' => ''])) }}"
                       @if(!request('crop')) aria-current="true" @endif
                       class="px-2.5 py-1 rounded border text-[11px] font-semibold {{ !request('crop') ? 'border-[#15803d] bg-[#eaf4e8] text-[#14532d] font-bold' : 'border-[#d4e4d0] text-slate-600' }}">
                        {{ __('pages.products.any_crop') }}
                    </a>
                    @foreach($crops as $cr)
                        <a href="{{ route('products.index', array_merge(request()->query(), ['crop' => $cr->slug])) }}"
                           @if(request('crop') === $cr->slug) aria-current="true" @endif
                           class="px-2.5 py-1 rounded border text-[11px] font-semibold transition-colors {{ request('crop') === $cr->slug ? 'border-[#15803d] bg-[#eaf4e8] text-[#14532d] font-bold' : 'border-[#d4e4d0] text-slate-600 hover:border-[#15803d]' }}">
                            {{ $cr->en_name }}
                        </a>
                    @endforeach
                </nav>

                @if(request()->anyFilled(['category', 'crop', 'search', 'manufacturer']))
                    <a href="{{ route('products.index') }}" class="text-xs font-bold text-rose-700 hover:underline">
                        {{ __('pages.products.reset_filters') }}
                    </a>
                @endif
            </div>
        </section>

        {{-- CATEGORY SECTORS PHOTOGRAPHIC STRIP (SINGLE INSTANCE — NO DUPLICATE STOCK PHOTOS ON CARDS) --}}
        <section aria-labelledby="sectors-heading">
            <h2 id="sectors-heading" class="text-xs font-bold uppercase tracking-[0.14em] text-slate-600 mb-3">
                {{ __('pages.products.sectors_heading') }}
            </h2>
            <div class="flex md:grid md:grid-cols-5 gap-3 overflow-x-auto snap-x pb-1">
                @foreach($categories as $cat)
                    <a href="{{ route('products.index', ['category' => $cat->slug]) }}"
                       class="snap-start shrink-0 w-44 md:w-auto relative rounded-xl overflow-hidden border border-[#d4e4d0] hover:border-[#15803d] transition-colors aspect-4/3 flex flex-col justify-end p-3 bg-stone-900 {{ request('category') === $cat->slug ? 'ring-2 ring-[#15803d]' : '' }}">
                        <img src="{{ asset('images/categories/' . $cat->slug . '.jpg') }}"
                             alt="{{ $cat->name }}"
                             width="320"
                             height="240"
                             loading="lazy"
                             decoding="async"
                             class="absolute inset-0 w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-stone-950/85 via-stone-900/35 to-transparent"></div>
                        <div class="relative z-10 text-white">
                            <div class="font-bold text-xs leading-tight">{{ $cat->name }}</div>
                            <span class="text-[10px] text-[#86efac] font-semibold">Browse inputs</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- SCANNABLE 2-COLUMN SPECIFICATION DIRECTORY --}}
        <section aria-label="Product listings">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @forelse($products as $prod)
                    <article class="bg-white rounded-xl border border-[#d4e4d0] hover:border-[#15803d] p-5 flex flex-col justify-between gap-4 transition-colors">
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0]">
                                        {{ $prod->category ? $prod->category->name : 'Agri Input' }}
                                    </span>
                                    @if($prod->is_featured)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-200 inline-flex items-center gap-1">
                                            <x-icon name="star" class="w-3 h-3" /> Featured
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                    {{ $prod->manufacturer ? $prod->manufacturer->name : 'Manufacturer' }}
                                </span>
                            </div>

                            <div>
                                <h2 class="text-lg font-extrabold text-[#0c365b] leading-snug">
                                    <a href="{{ route('products.show', $prod->slug) }}" class="hover:text-[#15803d] transition-colors">
                                        {{ $prod->name }}
                                    </a>
                                </h2>
                                @if($prod->active_ingredient)
                                    <p class="text-xs text-slate-500 font-mono mt-0.5">{{ $prod->active_ingredient }}</p>
                                @endif
                            </div>

                            <p class="text-xs sm:text-sm text-slate-600 line-clamp-2 leading-relaxed">
                                {{ $prod->description }}
                            </p>

                            @if(!empty($prod->target_crops))
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                    <span class="font-bold text-slate-500">Crops:</span>
                                    @foreach($prod->target_crops as $tc)
                                        <span class="px-2 py-0.5 rounded bg-[#fafcf7] border border-[#d4e4d0] text-slate-700 capitalize font-medium">{{ $tc }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="pt-3.5 border-t border-[#d4e4d0] flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="space-y-0.5">
                                <span class="text-[10px] text-slate-500 uppercase font-bold block">{{ __('pages.products.price_guide') }}</span>
                                <span class="text-sm font-extrabold text-[#14532d] tabular-nums">{{ $prod->price_guide ?? __('pages.products.inquire_dealer') }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-[11px] text-slate-600 inline-flex items-center gap-1 tabular-nums">
                                    <x-icon name="map-pin" class="w-3.5 h-3.5 text-[#15803d]" />
                                    {{ __('pages.products.stockists', ['count' => $prod->distributors->count()]) }}
                                </span>
                                <a href="{{ route('products.show', $prod->slug) }}" class="min-h-[38px] inline-flex items-center gap-1 px-3.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold transition-colors">
                                    <span>{{ __('pages.products.view_stockists') }}</span>
                                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full p-12 text-center bg-white rounded-xl border border-[#d4e4d0]">
                        <x-icon name="search" class="w-8 h-8 text-slate-500 mx-auto mb-2" />
                        <h2 class="text-base font-bold text-slate-900 mb-1">{{ __('pages.products.empty_heading') }}</h2>
                        <p class="text-xs text-slate-500 mb-4">{{ __('pages.products.empty_desc') }}</p>
                        <a href="{{ route('products.index') }}" class="inline-flex min-h-[42px] items-center px-5 rounded-lg bg-[#14532d] text-white font-bold text-xs">
                            {{ __('pages.products.view_all') }}
                        </a>
                    </div>
                @endforelse
            </div>

            <div class="mt-6">
                {{ $products->links() }}
            </div>
        </section>
    </div>
</div>
@endsection
