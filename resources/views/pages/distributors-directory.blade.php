@extends('layouts.app')

@section('title', __('pages.distributors.title'))
@section('meta_description', __('pages.distributors.meta_description'))

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container space-y-6">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47]" aria-label="{{ __('site.nav_ui.breadcrumb_aria') }}">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">{{ __('messages.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">{{ __('pages.distributors.breadcrumb_parent') }}</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">{{ __('pages.distributors.breadcrumb_current') }}</span>
        </nav>

        {{-- Two-Tier Trust Policy Notice --}}
        <section aria-label="Verification policy" class="p-4 sm:p-5 rounded-xl bg-[#eaf4e8] border border-[#b6d1b0] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1 text-xs sm:text-sm text-[#14281b] leading-relaxed">
                <p>
                    <strong class="text-[#14532d]">{{ __('pages.distributors.policy_title') }}</strong>
                    {{ __('pages.distributors.policy_desc') }}
                </p>
                <p class="text-xs text-[#3f5a47]">
                    {{ __('pages.distributors.policy_sub') }}
                </p>
            </div>
        </section>

        {{-- Header & Search Toolbar --}}
        <section aria-label="Search distributors" class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden">
            <div class="px-5 sm:px-6 py-5 border-b border-[#d4e4d0] flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight">
                        {{ __('pages.distributors.heading') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#3f5a47] mt-1 tabular-nums">
                        {{ __('pages.distributors.showing', ['count' => $distributors->total()]) }}
                    </p>
                </div>
                @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                    <a href="{{ route('distributors.index') }}" class="text-xs font-bold text-[#14532d] hover:underline">
                        {{ __('pages.distributors.clear_filters') }}
                    </a>
                @endif
            </div>

            <details open>
                <summary class="px-5 sm:px-6 py-3 bg-[#fafcf7] border-b border-[#d4e4d0] text-xs font-bold uppercase tracking-wider text-[#14532d] cursor-pointer">
                    {{ __('pages.distributors.filter_summary') }}
                </summary>
                <form action="{{ route('distributors.index') }}" method="GET" class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-3">
                        <label for="dist-search" class="block text-xs font-bold text-slate-700 mb-1">{{ __('pages.distributors.label_search') }}</label>
                        <input id="dist-search" type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('pages.distributors.search_placeholder') }}" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="dist-pincode" class="block text-xs font-bold text-slate-700 mb-1">{{ __('pages.distributors.label_pincode') }}</label>
                        <input id="dist-pincode" type="text" name="pincode" maxlength="6" value="{{ request('pincode') }}" placeholder="e.g. 360001" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm font-mono tabular-nums focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="dist-state" class="block text-xs font-bold text-slate-700 mb-1">{{ __('pages.distributors.label_state') }}</label>
                        <select id="dist-state" name="state" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                            <option value="">{{ __('pages.distributors.all_states') }}</option>
                            @foreach($states as $st)
                                <option value="{{ $st }}" {{ request('state') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label for="dist-district" class="block text-xs font-bold text-slate-700 mb-1">{{ __('pages.distributors.label_district') }}</label>
                        <select id="dist-district" name="district" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                            <option value="">{{ __('pages.distributors.all_districts') }}</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist }}" {{ request('district') === $dist ? 'selected' : '' }}>{{ $dist }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <label for="dist-category" class="block text-xs font-bold text-slate-700 mb-1">{{ __('pages.distributors.label_category') }}</label>
                        <select id="dist-category" name="category" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-[#fafcf7] px-3 text-sm focus:border-[#15803d] focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                            <option value="">{{ __('pages.distributors.all_categories') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-6 flex items-center gap-2 pt-1">
                        <input id="dist-verified-only" type="checkbox" name="verified_only" value="1" {{ $verifiedOnly ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 text-[#15803d] focus:ring-[#15803d]">
                        <label for="dist-verified-only" class="text-xs sm:text-sm font-semibold text-slate-700 cursor-pointer">
                            {{ __('pages.distributors.verified_only') }}
                        </label>
                    </div>
                    <div class="lg:col-span-6 flex items-center justify-end gap-2">
                        <button type="submit" class="min-h-[44px] px-5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-sm transition-colors cursor-pointer">
                            {{ __('pages.distributors.apply_filters') }}
                        </button>
                        @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                            <a href="{{ route('distributors.index') }}" class="min-h-[44px] px-4 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700">
                                {{ __('pages.distributors.reset') }}
                            </a>
                        @endif
                    </div>
                </form>
            </details>
        </section>

        @if($distributors->count() === 0)
            <div class="bg-white rounded-xl border border-[#d4e4d0] p-10 text-center space-y-3">
                <h2 class="text-lg font-bold text-[#0c365b]">{{ __('pages.distributors.empty_heading') }}</h2>
                <p class="text-sm text-slate-600 max-w-lg mx-auto">
                    @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                        {{ __('pages.distributors.empty_filtered') }}
                    @else
                        {{ __('pages.distributors.empty_default') }}
                    @endif
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                    @if(request()->hasAny(['search', 'pincode', 'state', 'district', 'city', 'category', 'verified_only']))
                        <a href="{{ route('distributors.index') }}" class="inline-flex min-h-[44px] items-center justify-center px-5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-xs font-bold transition-colors">
                            {{ __('pages.distributors.clear_and_view') }}
                        </a>
                    @endif
                    <a href="{{ route('contact.index') }}" class="inline-flex min-h-[44px] items-center justify-center px-5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[#0c365b] text-xs font-bold transition-colors">
                        {{ __('pages.distributors.contact_team') }}
                    </a>
                </div>
            </div>
        @else
            @php
                $verifiedItems = $distributors->getCollection()->filter(fn ($d) => $hasVerificationSchema ? $d->isNxtPersonVerified() : false);
                $publicItems = $distributors->getCollection()->reject(fn ($d) => $hasVerificationSchema ? $d->isNxtPersonVerified() : false);
            @endphp

            {{-- SECTION 1: NXT PERSON VERIFIED CONTRACTED DISTRIBUTORS --}}
            @if($verifiedItems->isNotEmpty())
                <section aria-labelledby="verified-dist-heading" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="verified-dist-heading" class="text-lg sm:text-xl font-extrabold text-[#14532d] flex items-center gap-2">
                            <x-verification-badge variant="verified" />
                            <span>{{ __('pages.distributors.verified_heading', ['count' => $verifiedItems->count()]) }}</span>
                        </h2>
                        <span class="text-xs text-[#3f5a47]">{{ __('pages.distributors.verified_sub') }}</span>
                    </div>

                    <div class="space-y-3">
                        @foreach($verifiedItems as $dist)
                            @php
                                $showContact = $hasVerificationSchema ? (bool) ($dist->contact_public ?? true) : true;
                            @endphp
                            <article class="bg-white border-2 border-[#15803d]/40 rounded-xl p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                                <div class="md:col-span-5 space-y-1">
                                    <div class="flex items-center gap-2">
                                        <x-verification-badge variant="verified" />
                                        <span class="text-[12px] font-bold text-[#15803d]">{{ __('pages.distributors.active_contract') }}</span>
                                    </div>
                                    <h3 class="text-lg font-extrabold text-[#0c365b]">{{ $dist->business_name }}</h3>
                                    <p class="text-xs text-slate-600">{{ $dist->name }}</p>
                                </div>
                                <div class="md:col-span-5 text-xs text-slate-600 space-y-1">
                                    <p>{{ $dist->address }}, {{ $dist->city ?: $dist->taluka }}, {{ $dist->district }}{{ $dist->state ? ', '.$dist->state : '' }} - <span class="font-mono tabular-nums font-bold text-slate-800">{{ $dist->pincode }}</span></p>
                                    @if($showContact && $dist->phone)
                                        <p class="font-semibold text-slate-800 tabular-nums">{{ __('pages.distributors.contact_label') }} {{ $dist->phone }}</p>
                                    @endif
                                </div>
                                <div class="md:col-span-2 flex md:justify-end">
                                    <a href="{{ $dist->directions_url }}" target="_blank" rel="noopener noreferrer" class="min-h-[40px] inline-flex items-center justify-center px-4 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-xs font-bold whitespace-nowrap">
                                        {{ __('pages.distributors.directions') }}<span class="sr-only"> {{ __('pages.distributors.opens_new_tab') }}</span>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- SECTION 2: PUBLIC DIRECTORY LISTINGS (NOT NXT PERSON VERIFIED) --}}
            @if($publicItems->isNotEmpty())
                <section aria-labelledby="public-dist-heading" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="public-dist-heading" class="text-lg sm:text-xl font-extrabold text-[#0c365b] flex items-center gap-2">
                            <x-verification-badge variant="public" />
                            <span>{{ __('pages.distributors.public_heading', ['count' => $publicItems->count()]) }}</span>
                        </h2>
                        <span class="text-xs text-slate-500">{{ __('pages.distributors.public_sub') }}</span>
                    </div>

                    <div class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden">
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left text-xs text-slate-600">
                                <caption class="sr-only">{{ __('pages.distributors.public_sub') }}</caption>
                                <thead class="bg-[#fafcf7] text-slate-700 font-bold uppercase text-[12px] tracking-wider border-b border-[#d4e4d0]">
                                    <tr>
                                        <th scope="col" class="py-3 px-5">{{ __('pages.distributors.col_business') }}</th>
                                        <th scope="col" class="py-3 px-4">{{ __('pages.distributors.col_address') }}</th>
                                        <th scope="col" class="py-3 px-4">{{ __('pages.distributors.col_status') }}</th>
                                        <th scope="col" class="py-3 px-4">{{ __('pages.distributors.col_phone') }}</th>
                                        <th scope="col" class="py-3 px-5 text-right">{{ __('pages.distributors.col_map') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($publicItems as $dist)
                                        @php
                                            $showContact = $hasVerificationSchema ? (bool) ($dist->contact_public ?? true) : true;
                                        @endphp
                                        <tr class="hover:bg-[#fafcf7] transition-colors">
                                            <td class="py-3.5 px-5">
                                                <div class="text-sm font-bold text-[#0c365b]">{{ $dist->business_name }}</div>
                                                <div class="text-[12px] text-slate-500">{{ $dist->name }}</div>
                                            </td>
                                            <td class="py-3.5 px-4 max-w-xs">
                                                {{ $dist->address }}, {{ $dist->city ?: $dist->taluka }}, {{ $dist->district }}{{ $dist->state ? ', '.$dist->state : '' }}
                                                <span class="block font-mono tabular-nums text-[12px] text-slate-500">{{ __('l3.dist_pin') }} {{ $dist->pincode }}</span>
                                            </td>
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                <x-verification-badge variant="public" />
                                            </td>
                                            <td class="py-3.5 px-4 font-mono tabular-nums whitespace-nowrap text-slate-700">
                                                {{ ($showContact && $dist->phone) ? $dist->phone : '—' }}
                                            </td>
                                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                                <a href="{{ $dist->directions_url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#1d4ed8] hover:underline">
                                                    {{ __('pages.distributors.directions') }}<span class="sr-only"> {{ __('pages.distributors.opens_new_tab') }}</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="md:hidden divide-y divide-[#d4e4d0]">
                            @foreach($publicItems as $dist)
                                @php
                                    $showContact = $hasVerificationSchema ? (bool) ($dist->contact_public ?? true) : true;
                                @endphp
                                <article class="p-4 space-y-2.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <x-verification-badge variant="public" />
                                        <span class="text-[12px] font-mono tabular-nums text-slate-500">{{ $dist->pincode }}</span>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-[#0c365b]">{{ $dist->business_name }}</h3>
                                        <p class="text-xs text-slate-500">{{ $dist->name }}</p>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        {{ $dist->address }}, {{ $dist->city ?: $dist->taluka }}, {{ $dist->district }}{{ $dist->state ? ', '.$dist->state : '' }}
                                    </p>
                                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                                        <span class="font-mono tabular-nums text-slate-700">{{ ($showContact && $dist->phone) ? $dist->phone : '—' }}</span>
                                        <a href="{{ $dist->directions_url }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#1d4ed8] hover:underline">
                                            {{ __('pages.distributors.directions') }}<span class="sr-only"> {{ __('pages.distributors.opens_new_tab') }}</span>
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <div class="pt-2">
                {{ $distributors->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
