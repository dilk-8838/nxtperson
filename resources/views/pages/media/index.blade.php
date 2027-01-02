@extends('layouts.app')

@section('title', 'Media & Press Releases - NxTPerson Private Limited')
@section('meta_description', 'Official announcements, company updates, and corporate communications from NxTPerson Private Limited.')

@section('content')
<div class="bg-[#f8fafc] text-slate-900 antialiased">

    <!-- Editorial Full-Bleed Corporate Hero (Amnex Impact-inspired asymmetry) -->
    <section class="relative bg-[#071f37] text-white overflow-hidden border-b border-[#0c365b]">
        <img src="{{ file_exists(public_path('images/generated/corp-media.webp')) ? asset('images/generated/corp-media.webp') : asset('images/generated/hero-collaboration.webp') }}"
             alt=""
             width="1344" height="756"
             loading="eager" decoding="async"
             class="absolute inset-0 w-full h-full object-cover object-right opacity-30 pointer-events-none"
             aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-r from-[#071f37] via-[#071f37]/90 to-[#0c365b]/50 pointer-events-none" aria-hidden="true"></div>

        <div class="agri-container relative py-14 sm:py-20 lg:py-24">
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-8" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">Media</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
                <div class="lg:col-span-8 space-y-5">
                    <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-white tracking-tight leading-[1.08]">
                        News, Milestones &amp; Media Releases
                    </h1>
                    <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-2xl">
                        Official announcements, platform releases, and corporate communications from NxTPerson Private Limited across Agriculture, IT &amp; Technology, and Food Packaging.
                    </p>
                </div>
                <div class="lg:col-span-4 lg:text-right">
                    <a href="mailto:info@nxtperson.com"
                       class="min-h-[48px] inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors">
                        Contact Media Desk
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Editorial Overview Split (Honest Empty Newsroom State) -->
    <section class="py-14 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
                <!-- Left Editorial Column (7 cols) -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="border-b border-slate-200 pb-4 flex items-center justify-between gap-4 flex-wrap">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">Latest Releases</h2>
                        <span class="text-xs font-semibold text-slate-500">Official Archive</span>
                    </div>

                    <div class="rounded-2xl bg-[#f8fafc] border border-slate-200 p-8 sm:p-10 space-y-4">
                        <div class="h-12 w-12 rounded-xl bg-[#eaf1f8] text-[#0c365b] flex items-center justify-center">
                            <x-icon name="volume-2" class="w-6 h-6" />
                        </div>
                        <h3 class="text-xl font-extrabold text-[#0c365b]">Announcements will appear here</h3>
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-xl">
                            No public press releases are currently published. Verified company announcements, product releases, and milestone notices will be added to this newsroom as they are approved for publication.
                        </p>
                        <div class="pt-2 flex flex-wrap gap-3">
                            <a href="{{ route('about') }}" class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                                Read About NxTPerson
                            </a>
                            <a href="{{ route('contact.index') }}" class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-[#0c365b] border border-slate-300 font-bold text-sm transition-colors">
                                General Enquiries
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right Press Desk Column (5 cols) -->
                <aside class="lg:col-span-5 space-y-6">
                    <div class="rounded-2xl bg-[#071f37] text-white p-7 sm:p-8 space-y-5">
                        <h2 class="text-xl font-extrabold text-white">Official Media Desk</h2>
                        <p class="text-sm text-slate-300 leading-relaxed">
                            For press enquiries, executive interviews, speaking invitations, or official brand identity files, contact our corporate communications office directly.
                        </p>
                        <dl class="space-y-3 pt-2 border-t border-white/15 text-sm">
                            <div>
                                <dt class="text-xs text-slate-300">Email</dt>
                                <dd class="font-bold text-white mt-0.5">
                                    <a href="mailto:info@nxtperson.com" class="hover:text-[#86efac] transition-colors">info@nxtperson.com</a>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-300">Company</dt>
                                <dd class="font-semibold text-slate-100 mt-0.5">NxTPerson Private Limited</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl bg-[#f8fafc] border border-slate-200 p-6 space-y-4">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Explore Business Verticals</h3>
                        <ul class="divide-y divide-slate-200 text-sm font-semibold">
                            <li>
                                <a href="{{ route('services.it-technology') }}" class="py-2.5 flex items-center justify-between text-slate-800 hover:text-[#2563eb] transition-colors">
                                    <span>IT &amp; Technology Service</span>
                                    <span class="h-2 w-2 rounded-full bg-[#2563eb]" aria-hidden="true"></span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('services.agriculture') }}" class="py-2.5 flex items-center justify-between text-slate-800 hover:text-[#15803d] transition-colors">
                                    <span>Agriculture &amp; Agritech</span>
                                    <span class="h-2 w-2 rounded-full bg-[#15803d]" aria-hidden="true"></span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('services.food-packaging') }}" class="py-2.5 flex items-center justify-between text-slate-800 hover:text-[#b0511a] transition-colors">
                                    <span>Packaging &amp; Paper Products</span>
                                    <span class="h-2 w-2 rounded-full bg-[#c65d21]" aria-hidden="true"></span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <!-- Editorial Visual Showcase Strip (3 Vertical Stories linking to live pages) -->
    <section class="py-14 sm:py-16 bg-[#f8fafc]">
        <div class="agri-container">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight mb-8">Where NxTPerson Operates</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <a href="{{ route('services.it-technology') }}" class="group block rounded-2xl overflow-hidden bg-white border border-slate-200 hover:border-[#2563eb] hover:shadow-lg transition-all">
                    <div class="aspect-[16/10] overflow-hidden bg-[#071426]">
                        <img src="{{ asset('images/generated/hero-technology.webp') }}" alt="Enterprise IT infrastructure" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-full object-cover object-right group-hover:scale-[1.03] transition-transform duration-500">
                    </div>
                    <div class="p-5 space-y-1.5">
                        <h3 class="text-base font-extrabold text-[#102a56]">IT &amp; Technology Service</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Software consulting, ERP engineering, cloud hosting, and commercial hardware.</p>
                    </div>
                </a>
                <a href="{{ route('services.agriculture') }}" class="group block rounded-2xl overflow-hidden bg-white border border-slate-200 hover:border-[#15803d] hover:shadow-lg transition-all">
                    <div class="aspect-[16/10] overflow-hidden bg-[#14532d]">
                        <img src="{{ asset('images/generated/hero-agriculture.webp') }}" alt="Indian agricultural landscape" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-full object-cover object-right group-hover:scale-[1.03] transition-transform duration-500">
                    </div>
                    <div class="p-5 space-y-1.5">
                        <h3 class="text-base font-extrabold text-[#14532d]">Agriculture &amp; Agritech</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Digital trade, soil testing requests, advisory workflows, and institutional procurement.</p>
                    </div>
                </a>
                <a href="{{ route('services.food-packaging') }}" class="group block rounded-2xl overflow-hidden bg-white border border-slate-200 hover:border-[#c65d21] hover:shadow-lg transition-all">
                    <div class="aspect-[16/10] overflow-hidden bg-[#292524]">
                        <img src="{{ asset('images/generated/hero-packaging.webp') }}" alt="Commercial food packaging products" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-full object-cover object-right group-hover:scale-[1.03] transition-transform duration-500">
                    </div>
                    <div class="p-5 space-y-1.5">
                        <h3 class="text-base font-extrabold text-[#292524]">Packaging &amp; Paper Products</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">Bagasse tableware, paper packaging, aluminium foil containers, and takeaway supplies.</p>
                    </div>
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
