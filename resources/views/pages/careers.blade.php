@extends('layouts.app')

@section('title', 'Careers - Build Your Future With Nxtperson')
@section('meta_description', 'Build Your Future. Create an Impact. Explore career and internship opportunities across IT & Technology Solutions, Agriculture, and Food Packaging.')

@section('content')
<div class="bg-white text-slate-900 antialiased">

    <!-- Editorial Recruitment Hero -->
    <section class="relative py-16 sm:py-22 lg:py-26 bg-[#071f37] text-white border-b border-[#0c365b] overflow-hidden">
        <img src="{{ file_exists(public_path('images/generated/corp-careers.webp')) ? asset('images/generated/corp-careers.webp') : asset('images/generated/hero-collaboration.webp') }}"
             alt="Professionals collaborating in a bright contemporary office"
             width="1344" height="756"
             loading="eager" decoding="async"
             class="absolute inset-0 w-full h-full object-cover object-right opacity-38 pointer-events-none">
        <div class="absolute inset-0 bg-gradient-to-r from-[#071f37] via-[#071f37]/86 to-[#0c365b]/40 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative">
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-8" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">Careers</span>
            </nav>
            <div class="max-w-3xl space-y-5">
                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-white tracking-tight leading-[1.08]">
                    Build Your Future.<br>
                    <span class="text-[#86efac]">Create an Impact.</span>
                </h1>
                <p class="text-base sm:text-lg text-slate-100 leading-relaxed max-w-2xl">
                    Join a cross-functional team building practical technology, agricultural trade infrastructure, and commercial packaging operations across India.
                </p>
                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="#apply" class="min-h-[48px] inline-flex items-center px-7 py-3 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors">
                        Submit Application
                    </a>
                    <a href="#tracks" class="min-h-[48px] inline-flex items-center px-6 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/35 font-bold text-sm transition-colors">
                        Explore Areas of Work
                    </a>
                </div>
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

    <!-- Working Culture Split (Alternating Editorial Composition) -->
    <section class="py-16 sm:py-22 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight leading-tight">
                        People. Purpose. Progress.
                    </h2>
                    <p class="text-base text-slate-600 leading-relaxed">
                        At Nxtperson, we value practical problem-solving, ownership, and steady learning. Whether you bring deep domain experience or are starting out as a graduate or intern, we want people who care about building useful work that lasts.
                    </p>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5 pt-4 border-t border-slate-200">
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">Real-World Problems</dt>
                            <dd class="text-sm text-slate-600 mt-1">Work on practical systems across farming, enterprise IT, and packaging supply.</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">Ownership &amp; Clarity</dt>
                            <dd class="text-sm text-slate-600 mt-1">Direct responsibility, transparent communication, and measurable outcomes.</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">Continuous Learning</dt>
                            <dd class="text-sm text-slate-600 mt-1">Hands-on exposure across product engineering, operations, and field execution.</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">Integrity First</dt>
                            <dd class="text-sm text-slate-600 mt-1">Honest business standards grounded in People, Profit, and Planet.</dd>
                        </div>
                    </dl>
                </div>
                <div class="lg:col-span-6">
                    <div class="aspect-[16/10] rounded-2xl overflow-hidden border border-slate-200 shadow-lg bg-[#071f37]">
                        <img src="{{ asset('images/generated/hero-collaboration.webp') }}"
                             alt="Cross-functional business discussion"
                             width="1344" height="756" loading="lazy" decoding="async"
                             class="w-full h-full object-cover object-center">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Opportunity Tracks (Typographic Columns — NO repetitive grey box-soup) -->
    <section id="tracks" class="py-16 sm:py-22 bg-[#f8fafc] border-b border-slate-200">
        <div class="agri-container">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                <div class="max-w-2xl space-y-2">
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">Areas of Work</h2>
                    <p class="text-base text-slate-600">Submit your profile for future consideration across any of our three verticals. Specific active vacancies are not currently listed online.</p>
                </div>
                <a href="#apply" class="text-sm font-bold text-[#00875a] hover:text-[#0c365b] transition-colors shrink-0">Go to Application Form</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-10 lg:gap-12">
                <div class="border-t-4 border-[#15803d] pt-6 space-y-4">
                    <h3 class="text-xl font-extrabold text-[#14532d]">Agriculture &amp; AgriTech</h3>
                    <ul class="divide-y divide-slate-200 text-sm text-slate-700 font-medium">
                        <li class="py-2.5">Agriculture Business Executives</li>
                        <li class="py-2.5">Agronomists &amp; Agri Advisors</li>
                        <li class="py-2.5">AI &amp; Computer Vision Engineers</li>
                        <li class="py-2.5">Field Operations Executives</li>
                        <li class="py-2.5">Supply Chain &amp; Procurement</li>
                        <li class="py-2.5">Institutional Sales</li>
                    </ul>
                </div>

                <div class="border-t-4 border-[#2563eb] pt-6 space-y-4">
                    <h3 class="text-xl font-extrabold text-[#102a56]">IT &amp; Technology Solutions</h3>
                    <ul class="divide-y divide-slate-200 text-sm text-slate-700 font-medium">
                        <li class="py-2.5">Software &amp; Web Developers</li>
                        <li class="py-2.5">UI/UX &amp; Graphic Designers</li>
                        <li class="py-2.5">Digital Marketing Executives</li>
                        <li class="py-2.5">IT Support &amp; Hardware Technicians</li>
                        <li class="py-2.5">Business Development Executives</li>
                    </ul>
                </div>

                <div class="border-t-4 border-[#c65d21] pt-6 space-y-4">
                    <h3 class="text-xl font-extrabold text-[#292524]">Food Packaging Solutions</h3>
                    <ul class="divide-y divide-slate-200 text-sm text-slate-700 font-medium">
                        <li class="py-2.5">Sales &amp; Business Development</li>
                        <li class="py-2.5">Packaging Product Specialists</li>
                        <li class="py-2.5">Procurement &amp; Sourcing</li>
                        <li class="py-2.5">Distribution &amp; Operations</li>
                        <li class="py-2.5">Key Account Managers</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Early Careers & Application Process -->
    <section class="py-14 sm:py-18 bg-[#071f37] text-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-5 space-y-3">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white">Graduates &amp; Internships</h2>
                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        Students and fresh graduates can express interest in internship and entry-level roles to gain practical project exposure across technology, agriculture, and commercial operations.
                    </p>
                </div>
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-6 border-t lg:border-t-0 lg:border-l border-white/15 pt-6 lg:pt-0 lg:pl-10 text-sm">
                    <div class="space-y-1">
                        <div class="text-[#86efac] font-extrabold">Step 1</div>
                        <div class="font-bold text-white">Submit Profile</div>
                        <p class="text-slate-300 text-xs leading-relaxed">Share your vertical preference, background, and optional resume below.</p>
                    </div>
                    <div class="space-y-1">
                        <div class="text-[#86efac] font-extrabold">Step 2</div>
                        <div class="font-bold text-white">Review</div>
                        <p class="text-slate-300 text-xs leading-relaxed">Our team reviews profiles as relevant project requirements open up.</p>
                    </div>
                    <div class="space-y-1">
                        <div class="text-[#86efac] font-extrabold">Step 3</div>
                        <div class="font-bold text-white">Conversation</div>
                        <p class="text-slate-300 text-xs leading-relaxed">Shortlisted candidates are contacted directly via email or phone.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Application Form -->
    <section id="apply" class="py-16 sm:py-22 bg-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
                <div class="lg:col-span-4 space-y-3">
                    <h2 class="text-3xl font-extrabold text-[#0c365b] tracking-tight">Join Our Team</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Share your interest below or write directly to <a href="mailto:info@nxtperson.com" class="font-bold text-[#00875a] hover:underline">info@nxtperson.com</a>.
                    </p>
                </div>

                <div class="lg:col-span-8 bg-[#f8fafc] p-6 sm:p-10 rounded-2xl border border-slate-200">
                    @if($errors->any())
                        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm" role="alert">
                            <p class="font-bold mb-1">Please correct the details below:</p>
                            <ul class="list-disc list-inside space-y-0.5 text-xs">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('careers.enquiry') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="career_name" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Full Name <span class="text-red-600">*</span></label>
                                <input id="career_name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="career_email" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Email Address <span class="text-red-600">*</span></label>
                                <input id="career_email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="career_phone" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Phone Number <span class="text-slate-400 font-normal">(optional)</span></label>
                                <input id="career_phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="career_vertical" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Preferred Vertical</label>
                                <select id="career_vertical" name="vertical"
                                        class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                                    <option value="agriculture" @selected(old('vertical') === 'agriculture')>Agriculture &amp; Supply Chain</option>
                                    <option value="it_technology" @selected(old('vertical') === 'it_technology')>IT &amp; Technology Solutions</option>
                                    <option value="food_packaging" @selected(old('vertical') === 'food_packaging')>Food Packaging &amp; Disposable</option>
                                    <option value="operations" @selected(old('vertical') === 'operations')>Operations &amp; Management</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="career_message" class="block text-sm font-semibold text-[#0c365b] mb-1.5">Cover Note / Role of Interest</label>
                            <textarea id="career_message" name="message" rows="4"
                                      class="w-full rounded-xl border border-slate-300 bg-white p-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden leading-relaxed">{{ old('message') }}</textarea>
                        </div>

                        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-4">
                            <label for="career_resume" class="block text-sm font-semibold text-[#0c365b] mb-1">Resume <span class="text-slate-400 font-normal">(PDF or DOC/DOCX, optional)</span></label>
                            <input id="career_resume" type="file" name="resume" accept=".pdf,.doc,.docx" class="w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#eaf1f8] file:text-[#0c365b] hover:file:bg-[#dbe6f2] cursor-pointer">
                        </div>

                        <button type="submit" class="w-full sm:w-auto min-h-[48px] px-8 py-3 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors cursor-pointer">
                            Submit Application
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection
