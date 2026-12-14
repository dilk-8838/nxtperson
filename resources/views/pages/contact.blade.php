@extends('layouts.app')

@section('title', 'Contact Us - Nxtperson Private Limited')
@section('meta_description', 'Contact Nxtperson Private Limited: Registered Office in Anand, Head Office in Ahmedabad. Download Farmer App QR code.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">Contact Us</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 text-slate-800 border border-slate-200 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Corporate Offices & Support</span>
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
                    Get in Touch
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Contact Nxtperson Private Limited
                </h1>
                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Connect with our corporate office, explore business partnerships, or reach our agricultural and technology customer support teams.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 2: OFFICE LOCATIONS & OFFICIAL DETAILS -->
    <section class="py-16 sm:py-20 bg-white border-b border-stone-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                
                <!-- 1. Registered Office -->
                <div class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 shadow-xs space-y-3">
                    <div class="h-10 w-10 rounded-2xl bg-emerald-100 text-[#00875a] flex items-center justify-center font-black">
                        <x-icon name="map-pin" class="w-5 h-5" />
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Corporate Incorporation</span>
                    <h3 class="text-xl font-bold text-[#0c365b]">Registered Office</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        CS 5500, Ode Bazar, Ta. Umreth,<br>
                        Dist. Anand 388 220, Gujarat, India.
                    </p>
                </div>

                <!-- 2. Head Office -->
                <div class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 shadow-xs space-y-3">
                    <div class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-black">
                        <x-icon name="building" class="w-5 h-5" />
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-800">Executive Headquarters</span>
                    <h3 class="text-xl font-bold text-[#0c365b]">Head Office</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        38/446, Saragam Apartment, C P Nagar Road,<br>
                        Sola Road, Naranpura, Ahmadabad,<br>
                        Gujarat 380063, India.
                    </p>
                    <div class="pt-1">
                        <a href="https://www.google.com/search?kgmid=%2Fg%2F11g81ctb7h" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-blue-700 hover:underline inline-flex items-center gap-1">
                            <span>View on Google Maps</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- 3. Official Email & Social Channels -->
                <div class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 shadow-xs space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-black">
                        <x-icon name="share" class="w-5 h-5" />
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-800">Direct Communication</span>
                    <h3 class="text-xl font-bold text-[#0c365b]">Official Contact</h3>
                    <div>
                        <span class="text-xs text-slate-500 block">Email Address:</span>
                        <a href="mailto:info@nxtperson.com" class="text-sm font-bold text-[#0c365b] hover:text-[#00875a]">info@nxtperson.com</a>
                    </div>

                    <!-- Social Icons -->
                    <div class="pt-2 space-y-1.5">
                        <span class="text-xs text-slate-500 block font-bold">Official Social Media Channels:</span>
                        <div class="flex items-center gap-2">
                            <span class="h-9 w-9 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center cursor-default" title="LinkedIn (Official profile pending handle confirmation)">
                                <x-icon name="briefcase" class="w-4 h-4" />
                            </span>
                            <span class="h-9 w-9 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center cursor-default" title="Instagram (Official profile pending handle confirmation)">
                                <x-icon name="camera" class="w-4 h-4" />
                            </span>
                            <span class="h-9 w-9 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center cursor-default" title="Facebook (Official profile pending handle confirmation)">
                                <x-icon name="globe" class="w-4 h-4" />
                            </span>
                            <span class="h-9 w-9 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center cursor-default" title="Twitter / X (Official profile pending handle confirmation)">
                                <x-icon name="share" class="w-4 h-4" />
                            </span>
                            <span class="h-9 w-9 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center cursor-default" title="YouTube (Official profile pending handle confirmation)">
                                <x-icon name="film" class="w-4 h-4" />
                            </span>
                        </div>
                        <span class="text-[10px] text-slate-400 block">Official social handles pending confirmation</span>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 3: SCAN QR CODE TO DOWNLOAD FARMER APP & INTERACTIVE CONTACT FORM -->
    <section class="py-16 sm:py-20 bg-slate-50">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                
                <!-- Left: Scan QR Code Widget -->
                <div class="lg:col-span-5 bg-white p-8 rounded-3xl border border-slate-200 shadow-md space-y-6 text-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                        Mobile App Access
                    </span>
                    <h3 class="text-2xl font-black text-[#0c365b]">
                        Scan QR Code
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-600">
                        Scan with your mobile camera to open the Nxtperson Mobile Web App on your smartphone.
                    </p>

                    <!-- QR Code Frame Representation -->
                    <div class="p-6 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-300 max-w-[220px] mx-auto flex flex-col items-center justify-center">
                        <svg class="w-36 h-36 text-slate-800" viewBox="0 0 100 100" fill="currentColor">
                            <!-- QR Pattern Representation -->
                            <rect x="10" y="10" width="24" height="24" rx="3" fill="#0c365b"/>
                            <rect x="15" y="15" width="14" height="14" rx="2" fill="#fff"/>
                            <rect x="18" y="18" width="8" height="8" fill="#00875a"/>
                            <rect x="66" y="10" width="24" height="24" rx="3" fill="#0c365b"/>
                            <rect x="71" y="15" width="14" height="14" rx="2" fill="#fff"/>
                            <rect x="74" y="18" width="8" height="8" fill="#00875a"/>
                            <rect x="10" y="66" width="24" height="24" rx="3" fill="#0c365b"/>
                            <rect x="15" y="71" width="14" height="14" rx="2" fill="#fff"/>
                            <rect x="18" y="74" width="8" height="8" fill="#00875a"/>
                            <rect x="42" y="12" width="6" height="6" fill="#0c365b"/>
                            <rect x="52" y="12" width="6" height="14" fill="#0c365b"/>
                            <rect x="42" y="24" width="6" height="6" fill="#00875a"/>
                            <rect x="12" y="42" width="14" height="6" fill="#0c365b"/>
                            <rect x="30" y="42" width="18" height="6" fill="#00875a"/>
                            <rect x="52" y="42" width="14" height="6" fill="#0c365b"/>
                            <rect x="70" y="42" width="18" height="6" fill="#00875a"/>
                            <rect x="42" y="52" width="6" height="18" fill="#0c365b"/>
                            <rect x="52" y="52" width="14" height="14" rx="2" fill="#00875a"/>
                            <rect x="70" y="52" width="6" height="6" fill="#0c365b"/>
                            <rect x="80" y="52" width="8" height="8" fill="#0c365b"/>
                            <rect x="42" y="74" width="14" height="6" fill="#0c365b"/>
                            <rect x="60" y="74" width="6" height="14" fill="#00875a"/>
                            <rect x="70" y="74" width="18" height="14" fill="#0c365b"/>
                        </svg>
                        <span class="text-[10px] font-black uppercase text-slate-500 mt-2">Nxtperson Kisan App</span>
                    </div>

                    <div>
                        <a href="{{ route('download-app') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#ff7a00] hover:bg-orange-600 text-white font-bold text-xs shadow-md transition-all">
                            <x-icon name="smartphone" class="w-4 h-4 text-white" />
                            <span>View Web App Page</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- Right: Contact Enquiry Form -->
                <div class="lg:col-span-7 bg-white p-8 sm:p-10 rounded-3xl border border-slate-200 shadow-md">
                    <h3 class="text-2xl font-black text-[#0c365b] mb-1">Send a Message</h3>
                    <p class="text-xs text-slate-500 mb-6">Connect with the Nxtperson corporate and regional teams.</p>

                    @if($errors->any())
                        <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('contact.send') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="contact_name" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Your Name</label>
                                <input id="contact_name" type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            </div>
                            <div>
                                <label for="contact_email" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Email Address</label>
                                <input id="contact_email" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="contact_phone" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Phone (Optional)</label>
                                <input id="contact_phone" type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            </div>
                            <div>
                                <label for="contact_subject" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Subject</label>
                                <input id="contact_subject" type="text" name="subject" value="{{ old('subject') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            </div>
                        </div>
                        <div>
                            <label for="contact_message" class="block text-xs font-bold text-[#0c365b] uppercase mb-1">Message</label>
                            <textarea id="contact_message" name="message" rows="4" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
                        </div>
                        <button type="submit" class="w-full py-3.5 rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-md transition-all">
                            Send Enquiry &rarr;
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </section>

</div>
@endsection
