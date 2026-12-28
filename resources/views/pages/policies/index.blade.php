@extends('layouts.app')

@section('title', 'Policies & Compliance - Nxtperson Private Limited')
@section('meta_description', 'Policies & Compliance centre for Nxtperson Private Limited covering general, commercial, and industry-specific governance documents.')

@section('content')
<div class="bg-white text-slate-800 antialiased">
    <div class="bg-slate-50 border-b border-slate-200 py-3 print:hidden">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-slate-600" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#0c365b] transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#0c365b] font-semibold">Policies &amp; Compliance</span>
            </nav>
        </div>
    </div>

    <section class="py-10 sm:py-14 bg-white border-b border-slate-200">
        <div class="agri-container max-w-4xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-[#0c365b] text-xs font-bold uppercase tracking-wider mb-3">
                <x-icon name="shield-check" class="w-4 h-4" />
                <span>Governance &amp; Legal Review</span>
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                Policies &amp; Compliance Centre
            </h1>
            <p class="text-sm sm:text-base text-slate-600 mt-3 leading-relaxed">
                Organized access to Nxtperson's general, commercial, and industry-specific policy framework.
            </p>
            <div class="mt-5 p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs sm:text-sm text-amber-950">
                <strong>Publication Status:</strong> All policy documents listed below are currently <strong>Draft — Pending Legal Approval</strong>. Unapproved drafts are not legally effective public policies.
                @if($isAdminReviewer)
                    <span class="block mt-1 font-semibold">Administrator preview enabled: you may inspect draft sections for review.</span>
                @endif
            </div>
        </div>
    </section>

    <section class="py-12 sm:py-14 bg-slate-50">
        <div class="agri-container space-y-10">
            @foreach($grouped as $categoryLabel => $policies)
                <div class="space-y-4">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-[#0c365b] pb-2 border-b border-slate-200">
                        {{ $categoryLabel }} Policies
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach($policies as $policy)
                            <a href="{{ route('policies.show', $policy['slug']) }}" class="p-5 rounded-2xl bg-white border border-slate-200 hover:border-[#0c365b] transition-colors flex flex-col justify-between space-y-3">
                                <div class="space-y-2">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-900 border border-amber-200">
                                        Draft — Pending Review
                                    </span>
                                    <h3 class="text-base font-bold text-[#0c365b] leading-snug">{{ $policy['title'] }}</h3>
                                    <p class="text-xs text-slate-600 leading-relaxed">{{ $policy['summary'] }}</p>
                                </div>
                                <span class="text-xs font-bold text-[#0c365b]">View Status{{ $isAdminReviewer ? ' / Review Draft' : '' }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
