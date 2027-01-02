@extends('layouts.app')

@section('title', $policy['title'].' - Policies & Compliance - Nxtperson Private Limited')
@section('meta_description', $policy['summary'])

@section('content')
<div class="bg-white text-slate-800 antialiased">
    <div class="bg-slate-50 border-b border-slate-200 py-3 print:hidden">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-slate-600" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#0c365b] transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('policies.index') }}" class="hover:text-[#0c365b] transition-colors">Policies &amp; Compliance</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#0c365b] font-semibold">{{ $policy['title'] }}</span>
            </nav>
        </div>
    </div>

    <div class="agri-container py-10 sm:py-14">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-6">
                <header class="space-y-3 pb-6 border-b border-slate-200">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold uppercase tracking-wider bg-slate-100 text-[#0c365b]">
                            {{ $policy['category_label'] }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold uppercase tracking-wider {{ $isPublished ? 'bg-[#e6f6ee] text-[#065f46]' : 'bg-amber-50 text-amber-900 border border-amber-200' }}">
                            {{ $isPublished ? 'Approved' : 'Draft — Not Yet Effective' }}
                        </span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                        {{ $policy['title'] }}
                    </h1>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">{{ $policy['summary'] }}</p>
                </header>

                @if(! $canViewDraft)
                    <div class="p-6 sm:p-8 rounded-2xl bg-amber-50 border border-amber-200 space-y-3">
                        <h2 class="text-lg font-bold text-amber-950">Under Legal Review — Publication Pending</h2>
                        <p class="text-sm text-amber-900 leading-relaxed">
                            This policy is currently in internal draft review and has not yet been approved for publication as a legally effective policy. No effective date, statutory clause, or contractual commitment is published here yet.
                        </p>
                        <div class="pt-2 flex flex-wrap gap-3">
                            <a href="{{ route('contact.index') }}" class="min-h-[44px] inline-flex items-center px-5 rounded-xl bg-[#0c365b] text-white text-xs font-bold">
                                Contact &amp; Grievance Desk
                            </a>
                            <a href="{{ route('policies.index') }}" class="min-h-[44px] inline-flex items-center px-5 rounded-xl border border-slate-300 bg-white text-slate-800 text-xs font-bold">
                                Back to Policies &amp; Compliance
                            </a>
                        </div>
                    </div>
                @else
                    @if(! $isPublished)
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 font-semibold">
                            INTERNAL ADMIN DRAFT PREVIEW — NOT LEGALLY EFFECTIVE OR PUBLICLY PUBLISHED.
                        </div>
                    @endif

                    @if(count($policy['sections']) > 1)
                        <nav class="p-4 rounded-xl bg-slate-50 border border-slate-200 print:hidden" aria-label="Table of Contents">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Table of Contents</div>
                            <ul class="space-y-1 text-xs font-semibold text-[#0c365b]">
                                @foreach($policy['sections'] as $sec)
                                    <li><a href="#{{ $sec['id'] }}" class="hover:underline">{{ $sec['title'] }}</a></li>
                                @endforeach
                            </ul>
                        </nav>
                    @endif

                    <div class="space-y-6">
                        @foreach($policy['sections'] as $sec)
                            <section id="{{ $sec['id'] }}" class="space-y-2">
                                <h2 class="text-xl font-bold text-[#0c365b]">{{ $sec['title'] }}</h2>
                                <p class="text-sm text-slate-700 leading-relaxed">{{ $sec['body'] }}</p>
                            </section>
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="lg:col-span-4 space-y-5 print:hidden">
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <h2 class="text-sm font-bold text-[#0c365b] uppercase tracking-wider">Related Policies</h2>
                    <ul class="space-y-2 text-xs font-semibold">
                        @foreach($related as $rel)
                            <li>
                                <a href="{{ route('policies.show', $rel['slug']) }}" class="text-slate-700 hover:text-[#0c365b] hover:underline">
                                    {{ $rel['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="p-5 rounded-2xl bg-white border border-slate-200 space-y-3">
                    <h2 class="text-sm font-bold text-[#0c365b] uppercase tracking-wider">Contact &amp; Grievance</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Questions regarding policy status or governance inquiries may be directed to our team.
                    </p>
                    <a href="{{ route('contact.index') }}" class="min-h-[44px] w-full inline-flex items-center justify-center rounded-xl bg-[#0c365b] text-white text-xs font-bold">
                        Contact Us
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection
