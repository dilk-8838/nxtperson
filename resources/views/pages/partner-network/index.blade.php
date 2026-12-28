@extends('layouts.app')

@section('title', 'Partner / Network - Nxtperson Private Limited')
@section('meta_description', 'Nxtperson Partner & Commercial Network: Ecosystem Partners, Investor Relations, Business Registration, and Regional Distribution Centres.')

@section('content')
<div class="bg-white text-slate-900 antialiased">

    <!-- Editorial Corporate Navy Hero -->
    <section class="relative py-16 sm:py-22 bg-[#071f37] text-white border-b border-[#0c365b] overflow-hidden">
        <img src="{{ asset('images/generated/hero-collaboration.webp') }}"
             alt="Business representatives collaborating across industries"
             width="1344" height="756"
             loading="eager" decoding="async"
             class="absolute inset-0 w-full h-full object-cover object-right opacity-32 pointer-events-none">
        <div class="absolute inset-0 bg-gradient-to-r from-[#071f37] via-[#071f37]/88 to-[#0c365b]/48 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative">
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-7" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">Partner / Network</span>
            </nav>
            <div class="max-w-3xl space-y-5">
                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-white tracking-tight leading-[1.08]">
                    Partner &amp; Commercial Network
                </h1>
                <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-2xl">
                    Building a reliable ecosystem connecting agricultural cooperatives, institutional buyers, technology institutions, strategic investors, and commercial supply chain operators.
                </p>
                <nav class="flex items-center gap-2.5 text-xs sm:text-sm font-bold flex-wrap pt-2" aria-label="Page sections">
                    <a href="#partners" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-lg bg-white/15 text-white border border-white/25 hover:bg-white/25 transition-colors">Our Partners</a>
                    <a href="#investors" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-lg bg-white/15 text-white border border-white/25 hover:bg-white/25 transition-colors">Investors</a>
                    <a href="#register" class="min-h-[40px] inline-flex items-center px-5 py-2 rounded-lg bg-[#00875a] text-white hover:bg-[#065f46] transition-colors">Register Business</a>
                    <a href="#centres" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-lg bg-white/15 text-white border border-white/25 hover:bg-white/25 transition-colors">Distribution Centres</a>
                </nav>
            </div>
        </div>
    </section>

    <!-- SECTION 2: APPROVED ECOSYSTEM PARTNERS (Clean Typographic Strip) -->
    <section id="partners" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-5 space-y-3">
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">Partner Ecosystem</h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        Collaborating with incubation bodies, agricultural input federations, and enterprise supply chain organizations across India.
                    </p>
                </div>
                <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                    @foreach(['iHub', 'AIC', 'Adani', 'IFFCO', 'GSFC'] as $partnerName)
                        <div class="py-6 px-4 rounded-xl bg-[#f8fafc] border border-slate-200 text-center space-y-1">
                            <div class="text-lg font-extrabold text-[#0c365b] tracking-tight">{{ $partnerName }}</div>
                            <div class="text-[11px] font-medium text-slate-500">Partner</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: INVESTOR RELATIONS (Asymmetrical Navy Editorial Split) -->
    <section id="investors" class="py-16 sm:py-22 bg-[#f8fafc] border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                <div class="lg:col-span-6 space-y-5">
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight leading-tight">
                        Investor Relations
                    </h2>
                    <p class="text-base text-slate-700 leading-relaxed">
                        Nxtperson operates across three complementary sectors: AI &amp; Enterprise IT Solutions, Digital AgriTech Value Chains, and Commercial Food Packaging.
                    </p>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        Guided by our <strong>People, Profit, and Planet</strong> philosophy, our strategy prioritizes disciplined unit economics, transparent governance, and practical operational execution.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('contact.index') }}" class="min-h-[46px] inline-flex items-center px-6 py-3 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                            Connect with Investor Relations
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-6 border-t-4 border-[#0c365b] bg-white rounded-b-2xl border-x border-b border-slate-200 p-7 sm:p-9 space-y-5">
                    <h3 class="text-xl font-extrabold text-[#0c365b]">Focus Areas</h3>
                    <dl class="divide-y divide-slate-200 text-sm">
                        <div class="py-3.5">
                            <dt class="font-bold text-[#0c365b]">Diversified Revenue Model</dt>
                            <dd class="text-slate-600 mt-1">Spans digital platforms, enterprise hardware integrations, and commercial wholesale packaging.</dd>
                        </div>
                        <div class="py-3.5">
                            <dt class="font-bold text-[#0c365b]">Gujarat Trade Corridors</dt>
                            <dd class="text-slate-600 mt-1">Focused on agricultural procurement and enterprise digitization across regional markets.</dd>
                        </div>
                        <div class="py-3.5">
                            <dt class="font-bold text-[#0c365b]">Governance &amp; Transparency</dt>
                            <dd class="text-slate-600 mt-1">Built around auditable records, role-based access controls, and disciplined compliance.</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4: BUSINESS PARTNERSHIP ENQUIRY -->
    <section id="register" class="py-16 sm:py-22 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                <div class="lg:col-span-4 space-y-4">
                    <h2 class="text-3xl font-extrabold text-[#0c365b] tracking-tight leading-tight">
                        Business Partnership &amp; Registration Enquiry
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Submit your commercial requirements to collaborate as an institutional buyer, agricultural supplier, FPO collective, logistics partner, or enterprise IT client.
                    </p>
                    <ul class="pt-3 border-t border-slate-200 space-y-2 text-sm text-slate-700 font-medium">
                        <li><span class="inline-block w-2 h-2 rounded-full bg-[#15803d] mr-2"></span>Institutional Buyers, FPOs &amp; Suppliers</li>
                        <li><span class="inline-block w-2 h-2 rounded-full bg-[#2563eb] mr-2"></span>Enterprise IT &amp; ERP Clients</li>
                        <li><span class="inline-block w-2 h-2 rounded-full bg-[#c65d21] mr-2"></span>Food Packaging Distributors</li>
                    </ul>
                </div>

                <div class="lg:col-span-8 bg-[#f8fafc] p-6 sm:p-10 rounded-2xl border border-slate-200">
                    @if(session('success'))
                        <div class="mb-6 p-4 rounded-xl bg-[#eaf4e8] border border-[#b6d1b0] text-[#14532d] font-semibold text-sm" role="status">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm" role="alert">
                            <p class="font-bold mb-1">Please check the details below:</p>
                            <ul class="list-disc list-inside space-y-0.5 text-xs">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('partner-network.register.submit') }}" method="POST" class="space-y-5">
                        @csrf
                        <div>
                            <label for="org_name" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Organization / Business Name <span class="text-red-600">*</span></label>
                            <input id="org_name" type="text" name="organization_name" value="{{ old('organization_name') }}" required
                                   class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="partner_name" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Contact Person <span class="text-red-600">*</span></label>
                                <input id="partner_name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="partner_email" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Business Email <span class="text-red-600">*</span></label>
                                <input id="partner_email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="partner_phone" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Phone Number <span class="text-red-600">*</span></label>
                                <input id="partner_phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="partner_vertical" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Partnership Vertical</label>
                                <select id="partner_vertical" name="vertical"
                                        class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                                    <option value="agriculture" @selected(old('vertical') === 'agriculture')>Institutional Buyer / FPO / Supplier</option>
                                    <option value="logistics" @selected(old('vertical') === 'logistics')>3PL Logistics &amp; Warehousing</option>
                                    <option value="food_packaging" @selected(old('vertical') === 'food_packaging')>Food Packaging Distribution</option>
                                    <option value="it_technology" @selected(old('vertical') === 'it_technology')>Enterprise IT &amp; ERP</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="partner_message" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Commercial Requirements</label>
                            <textarea id="partner_message" name="message" rows="4"
                                      class="w-full rounded-xl border border-slate-300 bg-white p-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden leading-relaxed">{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" class="w-full sm:w-auto min-h-[48px] px-8 py-3 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors cursor-pointer">
                            Submit Partnership Enquiry
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 5: DISTRIBUTION CENTRES (Honest Verification State) -->
    <section id="centres" class="py-14 sm:py-18 bg-[#f8fafc]">
        <div class="agri-container">
            <div class="rounded-2xl bg-white border border-slate-200 p-7 sm:p-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-2xl space-y-2">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">Distribution Centres &amp; Logistics Hubs</h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        Regional hub and aggregation facility locations are currently being verified and will be published here once confirmed. For warehousing or delivery enquiries, reach our operations desk directly.
                    </p>
                </div>
                <a href="{{ route('contact.index') }}" class="min-h-[46px] inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors shrink-0">
                    Contact Operations Desk
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
