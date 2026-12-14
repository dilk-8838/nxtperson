@extends('layouts.app')

@section('title', 'IT & Technology Services - Nxtperson Private Limited')
@section('meta_description', 'Empowering Businesses Through Technology, Creativity & Digital Innovation. IT Consulting, Custom ERP, E-Commerce, Cloud Hosting, Design, and Hardware Services.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-stone-500">Industry Service</span>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">IT & Technology Services</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-800 border border-blue-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-blue-500 animate-pulse"></span>
                    <span>Enterprise Technology Division</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 lg:py-20 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200/80">
        <div class="agri-container">
            <div class="max-w-4xl space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-100/70 text-blue-900 text-xs font-bold tracking-wide uppercase">
                    <x-icon name="code" class="w-4 h-4 text-blue-800" />
                    <span>IT & Technology Services</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Empowering Businesses Through<br>
                    <span class="text-[#00875a]">Technology, Creativity</span><br>
                    & Digital Innovation.
                </h1>

                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    At Nxtperson, we believe technology is a powerful driver of business transformation. We help startups, small businesses, and established enterprises embrace digital innovation through reliable, scalable, and customised IT solutions.
                </p>

                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    Our services cover the complete technology lifecycle — from strategic IT consulting and software development to digital branding, marketing, infrastructure, and technical support. We focus on delivering practical technology solutions that improve efficiency, enhance customer experiences, simplify business operations, and support long-term business growth.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('contact.index') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-md transition-all">
                        <span>Consult Our Technology Team</span>
                        <span>→</span>
                    </a>
                    <a href="{{ route('products.it') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white hover:bg-slate-50 text-[#0c365b] font-bold text-sm border border-slate-300 shadow-2xs transition-all">
                        <span>Explore IT Enterprise Products</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: THE EIGHT CORE IT SERVICES -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100/70 px-3.5 py-1 rounded-full">
                    Complete Solutions Spectrum
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Our Technology Services
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    End-to-end capabilities spanning strategic architecture, software engineering, branding, and technical maintenance.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                
                <!-- 01. IT Consulting & Digital Transformation -->
                <div id="consulting" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">01</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="lightbulb" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">01. IT Consulting & Digital Transformation</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Get expert guidance to identify the right technology solutions for your business. We help organisations plan their IT strategy, optimise processes, adopt digital tools, and implement technology that aligns with their business objectives.
                    </p>
                </div>

                <!-- 02. Website & E-Commerce Platform Development -->
                <div id="ecommerce" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">02</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="globe" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">02. Website & E-Commerce Platform Development</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Build a powerful digital presence with responsive, user-friendly websites and customised e-commerce platforms. We develop solutions that help businesses showcase products, engage customers, manage online sales, and expand their digital reach.
                    </p>
                </div>

                <!-- 03. Customised ERP & Software Development -->
                <div id="erp" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">03</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="server" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">03. Customised ERP & Software Development</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Simplify complex business operations with customised ERP systems and software applications. From workflow automation and business management to reporting, inventory, and operational control, we develop solutions tailored to your business requirements.
                    </p>
                </div>

                <!-- 04. Cloud Hosting Services -->
                <div id="cloud" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">04</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="cloud" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">04. Cloud Hosting Services</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Keep your business applications and digital assets accessible with reliable cloud hosting solutions. We support hosting infrastructure, server deployment, data accessibility, scalability, and business continuity.
                    </p>
                </div>

                <!-- 05. Logo, Brochure & Corporate Report Design -->
                <div id="design" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">05</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="palette" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">05. Logo, Brochure & Corporate Report Design</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Build a distinctive brand identity with professional creative design services. We create logos, brochures, company profiles, business presentations, marketing materials, and corporate reports that communicate your brand effectively.
                    </p>
                </div>

                <!-- 06. Social Media Marketing -->
                <div id="marketing" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">06</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="share" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">06. Social Media Marketing</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Strengthen your digital presence and connect with your target audience through strategic social media marketing. We support content creation, creative campaigns, brand communication, audience engagement, and digital brand development.
                    </p>
                </div>

                <!-- 07. Hardware Integration -->
                <div id="hardware" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">07</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="cpu" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">07. Hardware Integration</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Connect technology with business operations through customised hardware integration. We support the integration of IT infrastructure, networking equipment, smart devices, sensors, and business-specific hardware with software platforms.
                    </p>
                </div>

                <!-- 08. Computer & Laptop Repair Services -->
                <div id="repair" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-300 hover:shadow-md transition-all space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-blue-800 bg-blue-100 px-2 py-0.5 rounded-full">08</span>
                        <div class="h-9 w-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                            <x-icon name="briefcase" class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">08. Computer & Laptop Repair Services</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Keep your technology running smoothly with professional computer and laptop repair and maintenance services. We provide troubleshooting, hardware diagnostics, component replacement, system installation, upgrades, and technical support.
                    </p>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 3: OUR COMMITMENT -->
    <section class="py-14 bg-slate-50 border-t border-slate-200">
        <div class="agri-container">
            <div class="max-w-4xl mx-auto rounded-3xl bg-[#071f37] text-white p-8 sm:p-10 shadow-lg text-center space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#34d399] bg-[#00875a]/30 px-3.5 py-1 rounded-full border border-[#00875a]/50">
                    Technology Mission
                </span>
                <h3 class="text-2xl sm:text-3xl font-black text-white">
                    Our Commitment
                </h3>
                <p class="text-slate-300 text-sm sm:text-base leading-relaxed max-w-2xl mx-auto">
                    We are committed to making technology accessible, practical, and valuable for businesses of every size.
                </p>
                <div class="pt-2">
                    <span class="text-lg sm:text-xl font-black text-[#34d399] tracking-tight block">
                        Your Business. Our Technology. A Smarter Future.
                    </span>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection
