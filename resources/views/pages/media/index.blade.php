@extends('layouts.app')

@section('title', 'Media & Press Releases - Nxtperson Private Limited')
@section('meta_description', 'Latest news, press releases, company updates, and milestones from Nxtperson Private Limited.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">Media</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 text-slate-800 border border-slate-200 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>News & Press Room</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-4xl space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Company Updates
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    News, Milestones & Media Releases
                </h1>
                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Follow the latest announcements, platform rollouts, ecosystem partnerships, and corporate achievements from Nxtperson Private Limited.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 2: OFFICIAL MEDIA DESK & ANNOUNCEMENTS -->
    <section class="py-16 sm:py-20 bg-slate-50">
        <div class="agri-container">
            <div class="max-w-2xl mx-auto bg-white rounded-3xl p-8 sm:p-12 border border-slate-200 text-center space-y-4 shadow-sm">
                <div class="h-14 w-14 rounded-2xl bg-emerald-50 text-[#00875a] flex items-center justify-center mx-auto">
                    <x-icon name="volume-2" class="w-7 h-7" />
                </div>
                <h2 class="text-2xl font-black text-[#0c365b]">Media Releases & Announcements</h2>
                <p class="text-sm text-slate-600 leading-relaxed max-w-lg mx-auto">
                    Official company announcements, platform releases, and corporate milestones will be published here as they are announced. For media inquiries, executive interview requests, or official branding assets, please contact our corporate communications office.
                </p>
                <div class="pt-2">
                    <a href="mailto:info@nxtperson.com" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#00875a] hover:bg-emerald-700 text-white font-bold text-xs shadow-md transition-all">
                        <span>Contact Corporate Communications</span>
                        <span>→</span>
                    </a>
                </div>
            </div>

            <!-- Media Contact Info Box -->
            <div class="mt-12 max-w-xl mx-auto p-6 rounded-2xl bg-stone-50 border border-stone-200/90 text-center space-y-1.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Official Media Desk</h3>
                <p class="text-xs text-slate-500">
                    Direct correspondence: <a href="mailto:info@nxtperson.com" class="font-bold text-[#00875a] hover:underline">info@nxtperson.com</a>
                </p>
            </div>
        </div>
    </section>

</div>
@endsection
