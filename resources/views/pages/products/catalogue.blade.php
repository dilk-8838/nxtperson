@extends('layouts.app')

@section('title', 'Master Products Catalogue - NxTPerson Private Limited')
@section('meta_description', 'Search and filter NxTPerson products across IT & Technology Service, Agriculture & Agritech, and Packaging & Paper Products.')

@section('content')
<div class="bg-[#f8fafc] text-slate-800 antialiased">
    <!-- Corporate Navy Branded Introduction + PDF Download -->
    <section class="relative bg-[#071f37] text-white overflow-hidden border-b border-[#0c365b]">
        <img src="{{ asset('images/generated/hero-collaboration.webp') }}" alt="" width="1344" height="756" loading="eager" decoding="async" class="absolute inset-0 w-full h-full object-cover object-right opacity-20 pointer-events-none" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-r from-[#071f37] via-[#071f37]/92 to-[#0c365b]/60 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative py-12 sm:py-16">
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-6" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">Products Catalogue</span>
            </nav>
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-3xl space-y-3">
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.1]">
                        Commercial Products &amp; Solutions
                    </h1>
                    <p class="text-sm sm:text-base text-slate-200 leading-relaxed max-w-2xl">
                        Browse NxTPerson offerings across IT &amp; Technology Service, Agriculture &amp; Agritech, and Packaging &amp; Paper Products.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <a href="{{ route('products.catalogue.download') }}"
                       id="catalogue-pdf-download-btn"
                       class="min-h-[46px] inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-[#071f37] focus-visible:ring-[#22c55e]">
                        <x-icon name="file-text" class="w-4 h-4" />
                        <span>Download Catalogue (PDF)</span>
                    </a>
                    <a href="{{ route('contact.index') }}"
                       class="min-h-[46px] inline-flex items-center justify-center px-5 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/35 font-bold text-sm transition-colors">
                        <span>Product Enquiry</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Search & Vertical/Category Filters -->
    <section class="py-6 bg-slate-50 border-b border-slate-200">
        <div class="agri-container">
            <form action="{{ route('products.catalogue') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-5">
                    <label for="catalogue-search" class="block text-xs font-bold text-slate-700 mb-1">Search Products</label>
                    <input id="catalogue-search" type="text" name="q" value="{{ $search }}" placeholder="Search by product name, category, or description..." class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 text-sm focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b] focus:outline-hidden">
                </div>
                <div class="lg:col-span-3">
                    <label for="catalogue-vertical" class="block text-xs font-bold text-slate-700 mb-1">Business Vertical</label>
                    <select id="catalogue-vertical" name="vertical" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b] focus:outline-hidden">
                        <option value="">All Verticals</option>
                        <option value="it" {{ $vertical === 'it' ? 'selected' : '' }}>IT &amp; Technology Service</option>
                        <option value="agriculture" {{ $vertical === 'agriculture' ? 'selected' : '' }}>Agriculture &amp; Agritech</option>
                        <option value="packaging" {{ $vertical === 'packaging' ? 'selected' : '' }}>Packaging &amp; Paper Products</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="catalogue-category" class="block text-xs font-bold text-slate-700 mb-1">Category</label>
                    <select id="catalogue-category" name="category" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b] focus:outline-hidden">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 min-h-[44px] rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors cursor-pointer">
                        Filter
                    </button>
                    @if($search || $vertical || $category)
                        <a href="{{ route('products.catalogue') }}" class="min-h-[44px] px-3 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <!-- 3 Vertical Product Sections (Distinct Industry Visual Bands) -->
    @foreach($verticals as $v)
        @php
            $vTheme = match ($v['accent']) {
                'blue' => [
                    'section' => 'bg-[#eff6ff]/65 border-b border-[#d8e4f5]',
                    'title' => 'text-[#102a56]',
                    'sub' => 'text-[#3c4f6b]',
                    'headerBorder' => 'border-[#b6cceb]',
                    'card' => 'bg-white border-[#d8e4f5] hover:border-[#2563eb]',
                    'topBar' => 'bg-[#2563eb]',
                    'badge' => 'bg-[#eff6ff] text-[#102a56] border-[#b6cceb]',
                    'link' => 'text-[#2563eb]',
                ],
                'orange' => [
                    'section' => 'bg-[#fff8ee] border-b border-[#e5d5bc]',
                    'title' => 'text-[#292524]',
                    'sub' => 'text-[#5c534a]',
                    'headerBorder' => 'border-[#d4bc99]',
                    'card' => 'bg-white border-[#e5d5bc] hover:border-[#c65d21]',
                    'topBar' => 'bg-[#c65d21]',
                    'badge' => 'bg-[#efe4d2] text-[#292524] border-[#d4bc99]',
                    'link' => 'text-[#b0511a]',
                ],
                default => [
                    'section' => 'bg-[#fafcf7] border-b border-[#d4e4d0]',
                    'title' => 'text-[#14532d]',
                    'sub' => 'text-[#3f5a47]',
                    'headerBorder' => 'border-[#b6d1b0]',
                    'card' => 'bg-white border-[#d4e4d0] hover:border-[#15803d]',
                    'topBar' => 'bg-[#15803d]',
                    'badge' => 'bg-[#eaf4e8] text-[#14532d] border-[#b6d1b0]',
                    'link' => 'text-[#15803d]',
                ],
            };
        @endphp
        <section class="py-12 sm:py-16 {{ $vTheme['section'] }}">
            <div class="agri-container space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b {{ $vTheme['headerBorder'] }}">
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight {{ $vTheme['title'] }}">{{ $v['title'] }}</h2>
                        <p class="text-sm mt-1 {{ $vTheme['sub'] }}">{{ $v['subtitle'] }}</p>
                    </div>
                    <a href="{{ $v['overview_url'] }}" class="text-sm font-bold hover:underline shrink-0 {{ $vTheme['link'] }}">
                        {{ $v['overview_label'] }}
                    </a>
                </div>

                @if(count($v['items']) === 0)
                    <div class="p-6 rounded-2xl bg-white border {{ $vTheme['headerBorder'] }} text-sm {{ $vTheme['sub'] }}">
                        No matching products found in this section for your current filters.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach($v['items'] as $item)
                            <article class="rounded-2xl border shadow-2xs hover:shadow-md transition-all flex flex-col justify-between overflow-hidden {{ $vTheme['card'] }}">
                                <div class="h-1 {{ $vTheme['topBar'] }}" aria-hidden="true"></div>
                                <div class="p-5 space-y-2.5 flex-1">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $vTheme['badge'] }}">
                                        {{ $item['category'] }}
                                    </span>
                                    <h3 class="text-base font-extrabold leading-snug {{ $vTheme['title'] }}">{{ $item['name'] }}</h3>
                                    <p class="text-xs leading-relaxed {{ $vTheme['sub'] }}">{{ $item['description'] }}</p>
                                    @if(!empty($item['spec']) || !empty($item['brand']))
                                        <p class="text-[11px] font-medium pt-1 {{ $vTheme['sub'] }}">
                                            @if(!empty($item['brand']))<span>Brand: {{ $item['brand'] }}</span>@endif
                                            @if(!empty($item['brand']) && !empty($item['spec'])) <span>•</span> @endif
                                            @if(!empty($item['spec']))<span>Pack: {{ $item['spec'] }}</span>@endif
                                        </p>
                                    @endif
                                </div>
                                <div class="px-5 py-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold bg-slate-50/50">
                                    <a href="{{ $item['url'] }}" class="hover:underline {{ $vTheme['link'] }}">View Details</a>
                                    <a href="{{ route('contact.index') }}" class="text-slate-700 hover:text-[#0c365b]">Enquire</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endforeach
</div>
@endsection
