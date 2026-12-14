@extends('layouts.app')

@section('title', 'Partner / Network - Nxtperson Private Limited')
@section('meta_description', 'Nxtperson Partner & Commercial Network: Ecosystem Partners, Investor Relations, Business Registration, and Regional Distribution Centres.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">Partner / Network</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Commercial Network & Expansion</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Success Flash Message -->
    @if(session('success'))
        <div class="agri-container pt-6">
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 font-bold text-sm flex items-center gap-2">
                <x-icon name="check-circle" class="w-5 h-5 text-emerald-700 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-4xl space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Collaborative Growth
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Partner & Commercial Network
                </h1>
                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Building a high-trust, resilient ecosystem connecting technology institutions, agricultural cooperatives, strategic investors, and commercial supply chain operators.
                </p>
                <div class="flex items-center gap-2 text-xs font-bold flex-wrap pt-2">
                    <a href="#partners" class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200">Our Partners</a>
                    <a href="#investors" class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200">Investors</a>
                    <a href="#register" class="px-3.5 py-1.5 rounded-full bg-emerald-100 text-emerald-900 hover:bg-emerald-200">Register Business</a>
                    <a href="#centres" class="px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200">Distribution Centres</a>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: OUR PARTNERS (iHub, AIC, Adani, IFFCO, GSFC) -->
    <section id="partners" class="py-16 sm:py-20 bg-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Ecosystem Alliances
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Our Approved Partners
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Collaborating with leading incubation bodies, agricultural input federations, and enterprise supply chain leaders.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-6 text-center">
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200 hover:border-emerald-300 transition-all space-y-2">
                    <div class="h-12 w-12 mx-auto rounded-2xl bg-emerald-100 text-[#00875a] flex items-center justify-center font-black text-sm">iHub</div>
                    <h3 class="text-base font-bold text-[#0c365b]">iHub</h3>
                    <p class="text-[11px] text-slate-500">Partner Organization</p>
                </div>

                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200 hover:border-emerald-300 transition-all space-y-2">
                    <div class="h-12 w-12 mx-auto rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black text-sm">AIC</div>
                    <h3 class="text-base font-bold text-[#0c365b]">AIC</h3>
                    <p class="text-[11px] text-slate-500">Partner Organization</p>
                </div>

                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200 hover:border-emerald-300 transition-all space-y-2">
                    <div class="h-12 w-12 mx-auto rounded-2xl bg-slate-200 text-slate-800 flex items-center justify-center font-black text-sm">ADANI</div>
                    <h3 class="text-base font-bold text-[#0c365b]">Adani</h3>
                    <p class="text-[11px] text-slate-500">Partner Organization</p>
                </div>

                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200 hover:border-emerald-300 transition-all space-y-2">
                    <div class="h-12 w-12 mx-auto rounded-2xl bg-teal-100 text-teal-800 flex items-center justify-center font-black text-sm">IFFCO</div>
                    <h3 class="text-base font-bold text-[#0c365b]">IFFCO</h3>
                    <p class="text-[11px] text-slate-500">Partner Organization</p>
                </div>

                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200 hover:border-emerald-300 transition-all space-y-2">
                    <div class="h-12 w-12 mx-auto rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center font-black text-sm">GSFC</div>
                    <h3 class="text-base font-bold text-[#0c365b]">GSFC</h3>
                    <p class="text-[11px] text-slate-500">Partner Organization</p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: INVESTORS -->
    <section id="investors" class="py-16 sm:py-20 bg-slate-50 border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 space-y-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100/70 px-3.5 py-1 rounded-full">
                        Investor Relations
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight">
                        Sustainable Growth & Long-Term Value Creation
                    </h2>
                    <p class="text-slate-700 text-base leading-relaxed">
                        Nxtperson operates at the intersection of three high-growth sectors: AI & Enterprise IT Solutions, Modern Agritech Value Chains, and Eco-Friendly Food Packaging.
                    </p>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Guided by our <strong>People, Profit, and Planet</strong> philosophy, our capital allocation strategy prioritizes disciplined unit economics, tangible ground-level impact, strong corporate governance, and sustainable margin growth.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('contact.index') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#0c365b] text-white font-bold text-xs hover:bg-[#071f37] transition-all">
                            <span>Connect with Investor Relations</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-6 bg-white p-8 rounded-3xl border border-slate-200 shadow-md space-y-4">
                    <h3 class="text-lg font-bold text-[#0c365b]">Investment Highlights</h3>
                    <div class="space-y-3 text-xs sm:text-sm text-slate-700">
                        <div class="flex items-start gap-3">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Diversified revenue streams spanning digital platforms, hardware integrations, and commercial wholesale packaging.</span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Operating in high-demand domestic agricultural trade and enterprise digitization corridors in Gujarat.</span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Strong compliance, transparent accounting, and audited operational performance scorecards.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4: BUSINESS PARTNERSHIP ENQUIRY -->
    <section id="register" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Partnership Interest
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Business Partnership & Registration Interest Enquiry
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Submit your commercial requirements to explore partnerships as an institutional buyer, agricultural supplier, FPO collective, or enterprise IT client.
                </p>
            </div>

            <div class="max-w-2xl mx-auto bg-stone-50 p-8 sm:p-10 rounded-3xl border border-stone-200 shadow-md">
                @if(session('success'))
                    <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 font-bold text-xs sm:text-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('partner-network.register.submit') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="org_name" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Organization / Business Name</label>
                        <input id="org_name" type="text" name="organization_name" value="{{ old('organization_name') }}" required class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="partner_name" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Contact Person</label>
                            <input id="partner_name" type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="partner_email" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Business Email</label>
                            <input id="partner_email" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="partner_phone" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Phone Number</label>
                            <input id="partner_phone" type="text" name="phone" value="{{ old('phone') }}" required class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="partner_vertical" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Partnership Vertical</label>
                            <select id="partner_vertical" name="vertical" class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                                <option value="agriculture">Institutional Buyer / FPO / Supplier</option>
                                <option value="logistics">3PL Logistics &amp; Warehousing</option>
                                <option value="food_packaging">Food Packaging Distribution</option>
                                <option value="it_technology">Enterprise IT &amp; ERP</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="partner_message" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Commercial Requirements</label>
                        <textarea id="partner_message" name="message" rows="3" class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-md transition-all">
                        Submit Partnership Enquiry &rarr;
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- SECTION 5: DISTRIBUTION CENTRES -->
    <section id="centres" class="py-16 sm:py-20 bg-slate-50">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100/70 px-3.5 py-1 rounded-full">
                    Physical Presence
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Distribution Centres & Logistics Hubs
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Regional aggregation facilities, partner collection points, and distribution network.
                </p>
            </div>

            <div class="max-w-2xl mx-auto bg-white p-8 sm:p-10 rounded-3xl border border-slate-200 text-center space-y-4 shadow-sm">
                <div class="h-14 w-14 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center mx-auto">
                    <x-icon name="map-pin" class="w-7 h-7" />
                </div>
                <h3 class="text-xl font-bold text-[#0c365b]">Network Verification in Progress</h3>
                <p class="text-sm text-slate-600 leading-relaxed max-w-lg mx-auto">
                    Distribution centres and regional hub network locations are currently being verified and will be listed here upon network confirmation. For regional warehousing, procurement aggregation, and delivery inquiries, please connect directly with our operations desk.
                </p>
                <div class="pt-2">
                    <a href="{{ route('contact.index') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-md transition-all">
                        <span>Contact Operations Desk</span>
                        <span>→</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection
