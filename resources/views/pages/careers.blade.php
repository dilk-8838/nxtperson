@extends('layouts.app')

@section('title', 'Careers - Build Your Future With Nxtperson')
@section('meta_description', 'Build Your Future. Create an Impact. Explore career opportunities across IT & Technology Solutions, Agriculture, and Food Packaging.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">Careers</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>People • Purpose • Progress</span>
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
    <section class="py-12 sm:py-16 lg:py-20 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200/80">
        <div class="agri-container">
            <div class="max-w-4xl space-y-5">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-100/70 text-emerald-900 text-xs font-bold tracking-wide uppercase">
                    <x-icon name="briefcase" class="w-4 h-4 text-emerald-800" />
                    <span>Careers at Nxtperson</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Build Your Future.<br>
                    <span class="text-[#00875a]">Create an Impact.</span>
                </h1>

                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    At Nxtperson, we believe great ideas come from passionate people who dare to think differently.
                </p>

                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    We are building a technology and innovation-driven organisation focused on creating sustainable solutions that empower businesses, transform industries, and improve lives. Whether you are an experienced professional, a fresh graduate, or an aspiring innovator, Nxtperson offers an opportunity to learn, contribute, experiment, and grow. Join us in shaping a smarter, more innovative, and sustainable future.
                </p>

                <div class="pt-2">
                    <a href="#apply" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#00875a] hover:bg-emerald-700 text-white font-bold text-sm shadow-md transition-all">
                        <span>Apply for Opportunities</span>
                        <span>↓</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: WHY WORK WITH NXTPERSON? -->
    <section class="py-16 sm:py-20 bg-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Our Culture
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Why Work With Nxtperson?
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Four reasons to build your professional journey with our cross-functional team.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- 1 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 space-y-3">
                    <div class="h-10 w-10 rounded-2xl bg-emerald-100 text-[#00875a] flex items-center justify-center font-black">
                        <x-icon name="lightbulb" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Innovation-Driven Culture</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Work on new ideas, emerging technologies, and practical solutions to real-world challenges.
                    </p>
                </div>

                <!-- 2 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 space-y-3">
                    <div class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-black">
                        <x-icon name="trending-up" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Learning & Growth</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Develop your skills, explore new opportunities, and grow with a dynamic organisation.
                    </p>
                </div>

                <!-- 3 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 space-y-3">
                    <div class="h-10 w-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-black">
                        <x-icon name="users" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Collaborative Environment</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Work with people who value teamwork, creativity, transparency, and shared success.
                    </p>
                </div>

                <!-- 4 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 space-y-3">
                    <div class="h-10 w-10 rounded-2xl bg-teal-100 text-teal-700 flex items-center justify-center font-black">
                        <x-icon name="shield-check" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Purpose-Driven Work</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Contribute to solutions that create positive economic, social, and environmental impact.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: EXPLORE CAREER OPPORTUNITIES ACROSS 3 VERTICALS -->
    <section class="py-16 sm:py-20 bg-slate-50 border-b border-slate-200">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100/70 px-3.5 py-1 rounded-full">
                    Open Roles
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Explore Career Opportunities
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Exciting roles across our three primary business verticals.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Vertical 1: IT & Technology Solutions -->
                <div class="bg-white p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">
                        <x-icon name="code" class="w-5 h-5" />
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">IT & Technology Solutions</h3>
                    <ul class="text-xs sm:text-sm text-slate-700 space-y-2">
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Software & Web Developers</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• UI/UX & Graphic Designers</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Digital Marketing Executives</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• IT Support & Hardware Technicians</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Business Development Executives</li>
                    </ul>
                </div>

                <!-- Vertical 2: Agriculture & AgriTech -->
                <div class="bg-white p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-emerald-100 text-[#00875a] flex items-center justify-center font-black">
                        <x-icon name="leaf" class="w-5 h-5" />
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Agriculture & AgriTech</h3>
                    <ul class="text-xs sm:text-sm text-slate-700 space-y-2">
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Agriculture Business Executives</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Agronomists & Agri Advisors</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• AI & Computer Vision Engineers</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Field Operations Executives</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Supply Chain & Procurement Executives</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Institutional Sales Executives</li>
                    </ul>
                </div>

                <!-- Vertical 3: Food Packaging Solutions -->
                <div class="bg-white p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center font-black">
                        <x-icon name="package" class="w-5 h-5" />
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Food Packaging Solutions</h3>
                    <ul class="text-xs sm:text-sm text-slate-700 space-y-2">
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Sales & Business Development Executives</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Packaging Product Specialists</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Procurement & Sourcing Executives</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Distribution & Operations Executives</li>
                        <li class="p-2 rounded-xl bg-slate-50 border border-slate-100 font-semibold">• Key Account Managers</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4: WHO WE ARE LOOKING FOR & WORK PHILOSOPHY -->
    <section class="py-16 sm:py-20 bg-white border-b border-stone-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                        Ideal Candidates
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight">
                        Who We Are Looking For
                    </h2>
                    <p class="text-slate-600 text-base">We welcome individuals who demonstrate:</p>
                    <div class="space-y-2 text-xs sm:text-sm text-slate-700">
                        <div class="flex items-center gap-2.5">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Passion for technology and innovation.</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Willingness to learn and adapt.</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Strong problem-solving and communication skills.</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Entrepreneurial thinking and ownership.</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>Commitment to integrity, transparency, and sustainability.</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="h-5 w-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                            <span>A desire to make a positive difference in society.</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-gradient-to-br from-[#0c365b] to-[#071f37] text-white p-8 sm:p-10 rounded-3xl shadow-xl space-y-4 text-center">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#34d399]">Our Work Philosophy</span>
                    <h3 class="text-2xl sm:text-3xl font-black">
                        People. Purpose. Progress.
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Every day at Nxtperson, we measure our success by the empowerment of our people, the clarity of our purpose, and the sustainable progress we achieve for our communities.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 5: FRESHER & INTERNSHIP OPPORTUNITY -->
    <section class="py-14 sm:py-16 bg-slate-50 border-b border-slate-200">
        <div class="agri-container">
            <div class="max-w-4xl mx-auto text-center space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Early Careers
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#0c365b] tracking-tight">
                    Start Your Career Journey With Nxtperson
                </h2>
                <p class="text-slate-700 text-base sm:text-lg leading-relaxed max-w-2xl mx-auto">
                    We believe in nurturing emerging talent and providing opportunities for young professionals to turn their knowledge into practical experience.
                </p>
                <p class="text-slate-600 text-xs sm:text-sm leading-relaxed max-w-2xl mx-auto">
                    Our internship and entry-level opportunities aim to help students and fresh graduates gain industry exposure, develop professional skills, work on real-world projects, and explore career opportunities across our business verticals.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 6: JOIN OUR TEAM - APPLICATION SECTION (Career Enquiry Form) -->
    <section id="apply" class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Apply Now
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Join Our Team — Application Section
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Submit your application and resume to begin your career journey with Nxtperson.
                </p>
            </div>

            <div class="max-w-2xl mx-auto bg-stone-50 p-8 sm:p-10 rounded-3xl border border-stone-200 shadow-md">
                @if($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('careers.enquiry') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="career_name" class="block text-xs font-bold text-[#0c365b] uppercase mb-1.5">Full Name</label>
                            <input id="career_name" type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="career_email" class="block text-xs font-bold text-[#0c365b] uppercase mb-1.5">Email Address</label>
                            <input id="career_email" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="career_phone" class="block text-xs font-bold text-[#0c365b] uppercase mb-1.5">Phone Number</label>
                            <input id="career_phone" type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="career_vertical" class="block text-xs font-bold text-[#0c365b] uppercase mb-1.5">Preferred Vertical</label>
                            <select id="career_vertical" name="vertical" class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">
                                <option value="agriculture">Agriculture &amp; Supply Chain</option>
                                <option value="it_technology">IT &amp; Technology Solutions</option>
                                <option value="food_packaging">Food Packaging &amp; Disposable</option>
                                <option value="operations">Operations &amp; Management</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="career_message" class="block text-xs font-bold text-[#0c365b] uppercase mb-1.5">Cover Note / Role of Interest</label>
                        <textarea id="career_message" name="message" rows="3" class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
                    </div>
                    <div>
                        <label for="career_resume" class="block text-xs font-bold text-[#0c365b] uppercase mb-1.5">Resume (PDF/DOC, optional)</label>
                        <input id="career_resume" type="file" name="resume" accept=".pdf,.doc,.docx" class="w-full text-xs text-slate-600">
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-full bg-[#00875a] hover:bg-emerald-700 text-white font-bold text-sm shadow-md transition-all">
                        Submit Career Application &rarr;
                    </button>
                </form>
            </div>
        </div>
    </section>

</div>
@endsection
