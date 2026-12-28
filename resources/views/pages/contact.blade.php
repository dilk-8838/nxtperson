@extends('layouts.app')

@section('title', 'Contact Us - Nxtperson Private Limited')
@section('meta_description', 'Contact Nxtperson Private Limited: Registered Office in Anand, Head Office in Ahmedabad, and direct business enquiry form.')

@section('content')
<div class="bg-white text-slate-900 antialiased">

    <!-- Corporate Navy Hero -->
    <section class="relative bg-[#071f37] text-white overflow-hidden border-b border-[#0c365b]">
        <img src="{{ asset('images/generated/hero-collaboration.webp') }}" alt="" width="1344" height="756" loading="eager" decoding="async" class="absolute inset-0 w-full h-full object-cover object-right opacity-25 pointer-events-none" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-r from-[#071f37] via-[#071f37]/92 to-[#0c365b]/55 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative py-14 sm:py-20">
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-6" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">Contact Us</span>
            </nav>
            <div class="max-w-3xl space-y-4">
                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-white tracking-tight leading-[1.08]">
                    Contact Nxtperson Private Limited
                </h1>
                <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-2xl">
                    Reach our corporate team for partnerships, agricultural procurement, IT solutions, or commercial food packaging enquiries.
                </p>
            </div>
        </div>
    </section>

    @if(session('success'))
        <div class="agri-container pt-8">
            <div class="p-4 rounded-xl bg-[#eaf4e8] border border-[#b6d1b0] text-[#14532d] font-semibold text-sm flex items-center gap-2.5" role="status">
                <x-icon name="check-circle" class="w-5 h-5 text-[#15803d] shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    <!-- Asymmetrical Contact Body: Direct Directory (5 cols) + Enquiry Form (7 cols) -->
    <section class="py-14 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">

                <!-- Left Column: Verified Offices & Direct Communication -->
                <div class="lg:col-span-5 space-y-10">
                    <div class="space-y-2">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">Offices &amp; Direct Contact</h2>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Use the enquiry form for the fastest routing, or write directly to our corporate office.
                        </p>
                    </div>

                    <div class="divide-y divide-slate-200 border-y border-slate-200">
                        <div class="py-6 space-y-1.5">
                            <h3 class="text-base font-extrabold text-[#0c365b]">Registered Office</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                CS 5500, Ode Bazar, Ta. Umreth,<br>
                                Dist. Anand 388 220, Gujarat, India.
                            </p>
                        </div>

                        <div class="py-6 space-y-2">
                            <h3 class="text-base font-extrabold text-[#0c365b]">Head Office</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                38/446, Saragam Apartment, C P Nagar Road,<br>
                                Sola Road, Naranpura, Ahmadabad,<br>
                                Gujarat 380063, India.
                            </p>
                            <a href="https://www.google.com/search?kgmid=%2Fg%2F11g81ctb7h"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 text-sm font-bold text-[#00875a] hover:text-[#0c365b] transition-colors">
                                Open location on Google Maps
                            </a>
                        </div>

                        <div class="py-6 space-y-1.5">
                            <h3 class="text-base font-extrabold text-[#0c365b]">Email</h3>
                            <a href="mailto:info@nxtperson.com" class="text-base font-bold text-[#00875a] hover:text-[#0c365b] transition-colors">
                                info@nxtperson.com
                            </a>
                        </div>
                    </div>

                    <!-- Direct Vertical Shortcuts -->
                    <div class="space-y-3">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Looking for a specific vertical?</h3>
                        <div class="flex flex-wrap gap-2.5 text-xs font-bold">
                            <a href="{{ route('services.it-technology') }}" class="min-h-[38px] inline-flex items-center px-4 py-2 rounded-lg bg-[#eff6ff] text-[#102a56] hover:bg-[#dbeafe] transition-colors">IT &amp; Technology</a>
                            <a href="{{ route('services.agriculture') }}" class="min-h-[38px] inline-flex items-center px-4 py-2 rounded-lg bg-[#eaf4e8] text-[#14532d] hover:bg-[#d4e4d0] transition-colors">Agriculture</a>
                            <a href="{{ route('services.food-packaging') }}" class="min-h-[38px] inline-flex items-center px-4 py-2 rounded-lg bg-[#fff8ee] text-[#292524] border border-[#e5d5bc] hover:bg-[#efe4d2] transition-colors">Packaging &amp; Paper Products</a>
                            <a href="{{ route('download-app') }}" class="min-h-[38px] inline-flex items-center px-4 py-2 rounded-lg bg-slate-100 text-[#0c365b] hover:bg-slate-200 transition-colors">Kisan Mobile App</a>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Accessible Contact Enquiry Form -->
                <div class="lg:col-span-7 bg-[#f8fafc] rounded-2xl border border-slate-200 p-6 sm:p-10">
                    <div class="mb-7 space-y-1">
                        <h2 class="text-2xl font-extrabold text-[#0c365b]">Send an Enquiry</h2>
                        <p class="text-sm text-slate-600">Fields marked required are needed so our team can respond accurately.</p>
                    </div>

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

                    <form action="{{ route('contact.send') }}" method="POST" class="space-y-5">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="contact_name" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Your Name <span class="text-red-600">*</span></label>
                                <input id="contact_name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="contact_email" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Email Address <span class="text-red-600">*</span></label>
                                <input id="contact_email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="contact_phone" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Phone <span class="text-slate-400 font-normal">(optional)</span></label>
                                <input id="contact_phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="contact_subject" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Subject <span class="text-red-600">*</span></label>
                                <input id="contact_subject" type="text" name="subject" value="{{ old('subject') }}" required
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                        </div>

                        <div>
                            <label for="contact_message" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Message <span class="text-red-600">*</span></label>
                            <textarea id="contact_message" name="message" rows="5" required
                                      class="w-full rounded-xl border border-slate-300 bg-white p-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden leading-relaxed">{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" class="w-full sm:w-auto min-h-[48px] px-8 py-3 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors cursor-pointer">
                            Send Enquiry
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </section>

    <!-- Bottom Corporate Partner Strip -->
    <section class="py-12 bg-[#f8fafc]">
        <div class="agri-container flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-lg font-extrabold text-[#0c365b]">Interested in working or partnering with NxtPerson?</h2>
                <p class="text-sm text-slate-600">Explore our partner network or submit a career enquiry directly.</p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ route('partner-network.index') }}" class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors">Partner Network</a>
                <a href="{{ route('careers.index') }}" class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-[#0c365b] border border-slate-300 font-bold text-sm transition-colors">Careers</a>
            </div>
        </div>
    </section>

</div>
@endsection
