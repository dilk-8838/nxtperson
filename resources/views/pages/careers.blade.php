@extends('layouts.app')

@section('title', __('pages.careers.title'))
@section('meta_description', __('pages.careers.meta_description'))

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
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-8" aria-label="{{ __('site.nav_ui.breadcrumb_aria') }}">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">{{ __('messages.nav.home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">{{ __('pages.careers.breadcrumb_current') }}</span>
            </nav>
            <div class="max-w-3xl space-y-5">
                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-white tracking-tight leading-[1.08]">
                    {{ __('messages.pages_public.careers_h1_1') }}<br>
                    <span class="text-[#86efac]">{{ __('messages.pages_public.careers_h1_2') }}</span>
                </h1>
                <p class="text-base sm:text-lg text-slate-100 leading-relaxed max-w-2xl">
                    {{ __('messages.pages_public.careers_lead') }}
                </p>
                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="#apply" class="min-h-[48px] inline-flex items-center px-7 py-3 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors">
                        {{ __('pages.careers.cta_apply') }}
                    </a>
                    <a href="#tracks" class="min-h-[48px] inline-flex items-center px-6 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/35 font-bold text-sm transition-colors">
                        {{ __('pages.careers.cta_tracks') }}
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

    <x-section-bar :items="[
        'why-us' => __('sections.why_us'),
        'tracks' => __('sections.tracks'),
        'internships' => __('sections.internships'),
        'apply' => __('sections.apply'),
    ]" />

    <!-- Working Culture Split (Alternating Editorial Composition) -->
    <section id="why-us" class="py-16 sm:py-22 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight leading-tight">
                        {{ __('pages.careers.culture_heading') }}
                    </h2>
                    <p class="text-base text-slate-600 leading-relaxed">
                        {{ __('pages.careers.culture_desc') }}
                    </p>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5 pt-4 border-t border-slate-200">
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">{{ __('pages.careers.v1_t') }}</dt>
                            <dd class="text-sm text-slate-600 mt-1">{{ __('pages.careers.v1_d') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">{{ __('pages.careers.v2_t') }}</dt>
                            <dd class="text-sm text-slate-600 mt-1">{{ __('pages.careers.v2_d') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">{{ __('pages.careers.v3_t') }}</dt>
                            <dd class="text-sm text-slate-600 mt-1">{{ __('pages.careers.v3_d') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-extrabold text-[#0c365b]">{{ __('pages.careers.v4_t') }}</dt>
                            <dd class="text-sm text-slate-600 mt-1">{{ __('pages.careers.v4_d') }}</dd>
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
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">{{ __('pages.careers.tracks_heading') }}</h2>
                    <p class="text-base text-slate-600">{{ __('pages.careers.tracks_desc') }}</p>
                </div>
                <a href="#apply" class="text-sm font-bold text-[#007a51] hover:text-[#0c365b] transition-colors shrink-0">{{ __('pages.careers.tracks_jump') }}</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-10 lg:gap-12">
                <div class="border-t-4 border-[#2563eb] pt-6 space-y-4">
                    <h3 class="text-xl font-extrabold text-[#102a56]">{{ __('pages.careers.track_it') }}</h3>
                    <ul class="divide-y divide-slate-200 text-sm text-slate-700 font-medium">
                        <li class="py-2.5">{{ __('extra.careers_roles.it_1') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.it_2') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.it_3') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.it_4') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.it_5') }}</li>
                    </ul>
                </div>

                <div class="border-t-4 border-[#15803d] pt-6 space-y-4">
                    <h3 class="text-xl font-extrabold text-[#14532d]">{{ __('pages.careers.track_agri') }}</h3>
                    <ul class="divide-y divide-slate-200 text-sm text-slate-700 font-medium">
                        <li class="py-2.5">{{ __('extra.careers_roles.agri_1') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.agri_2') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.agri_3') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.agri_4') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.agri_5') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.agri_6') }}</li>
                    </ul>
                </div>

                <div class="border-t-4 border-[#c65d21] pt-6 space-y-4">
                    <h3 class="text-xl font-extrabold text-[#292524]">{{ __('pages.careers.track_pack') }}</h3>
                    <ul class="divide-y divide-slate-200 text-sm text-slate-700 font-medium">
                        <li class="py-2.5">{{ __('extra.careers_roles.pack_1') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.pack_2') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.pack_3') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.pack_4') }}</li>
                        <li class="py-2.5">{{ __('extra.careers_roles.pack_5') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Early Careers & Application Process -->
    <section id="internships" class="py-14 sm:py-18 bg-[#071f37] text-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-5 space-y-3">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white">{{ __('pages.careers.intern_heading') }}</h2>
                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        {{ __('pages.careers.intern_desc') }}
                    </p>
                </div>
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-6 border-t lg:border-t-0 lg:border-l border-white/15 pt-6 lg:pt-0 lg:pl-10 text-sm">
                    <div class="space-y-1">
                        <span class="h-11 w-11 mb-2 rounded-xl bg-white/10 text-[#86efac] flex items-center justify-center"><x-icon name="file-text" class="nxi-plain w-5 h-5" /></span>
                        <div class="font-bold text-white">{{ __('pages.careers.step_1_t') }}</div>
                        <p class="text-slate-300 text-xs leading-relaxed">{{ __('pages.careers.step_1_d') }}</p>
                    </div>
                    <div class="space-y-1">
                        <span class="h-11 w-11 mb-2 rounded-xl bg-white/10 text-[#86efac] flex items-center justify-center"><x-icon name="search" class="nxi-plain w-5 h-5" /></span>
                        <div class="font-bold text-white">{{ __('pages.careers.step_2_t') }}</div>
                        <p class="text-slate-300 text-xs leading-relaxed">{{ __('pages.careers.step_2_d') }}</p>
                    </div>
                    <div class="space-y-1">
                        <span class="h-11 w-11 mb-2 rounded-xl bg-white/10 text-[#86efac] flex items-center justify-center"><x-icon name="message" class="nxi-plain w-5 h-5" /></span>
                        <div class="font-bold text-white">{{ __('pages.careers.step_3_t') }}</div>
                        <p class="text-slate-300 text-xs leading-relaxed">{{ __('pages.careers.step_3_d') }}</p>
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
                    <h2 class="text-3xl font-extrabold text-[#0c365b] tracking-tight">{{ __('pages.careers.join_heading') }}</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.careers.join_desc') }} <a href="mailto:info@nxtperson.com" class="font-bold text-[#007a51] hover:underline">info@nxtperson.com</a>.
                    </p>
                </div>

                <div class="lg:col-span-8 bg-[#f8fafc] p-6 sm:p-10 rounded-2xl border border-slate-200">
                    @if($errors->any())
                        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm" role="alert">
                            <p class="font-bold mb-1">{{ __('pages.careers.error_heading') }}</p>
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
                                <label for="career_name" class="block text-sm font-semibold text-[#0c365b] mb-1.5">{{ __('pages.careers.label_name') }} <span class="text-red-600">*</span></label>
                                <input id="career_name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="career_email" class="block text-sm font-semibold text-[#0c365b] mb-1.5">{{ __('pages.careers.label_email') }} <span class="text-red-600">*</span></label>
                                <input id="career_email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="career_phone" class="block text-sm font-semibold text-[#0c365b] mb-1.5">{{ __('pages.careers.label_phone') }} <span class="text-slate-500 font-normal">{{ __('pages.contact.optional') }}</span></label>
                                <input id="career_phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel"
                                       class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                            </div>
                            <div>
                                <label for="career_vertical" class="block text-sm font-semibold text-[#0c365b] mb-1.5">{{ __('pages.careers.label_vertical') }}</label>
                                <select id="career_vertical" name="vertical"
                                        class="w-full min-h-[46px] rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden">
                                    <option value="agriculture" @selected(old('vertical') === 'agriculture')>{{ __('pages.careers.opt_agri') }}</option>
                                    <option value="it_technology" @selected(old('vertical') === 'it_technology')>{{ __('pages.careers.opt_it') }}</option>
                                    <option value="food_packaging" @selected(old('vertical') === 'food_packaging')>{{ __('pages.careers.opt_pack') }}</option>
                                    <option value="operations" @selected(old('vertical') === 'operations')>{{ __('pages.careers.opt_ops') }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="career_message" class="block text-sm font-semibold text-[#0c365b] mb-1.5">{{ __('pages.careers.label_message') }}</label>
                            <textarea id="career_message" name="message" rows="4"
                                      class="w-full rounded-xl border border-slate-300 bg-white p-4 text-sm text-slate-900 focus:border-[#0c365b] focus:ring-2 focus:ring-[#0c365b]/25 focus:outline-hidden leading-relaxed">{{ old('message') }}</textarea>
                        </div>

                        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-4">
                            <label for="career_resume" class="block text-sm font-semibold text-[#0c365b] mb-1">{{ __('pages.careers.label_resume') }} <span class="text-slate-500 font-normal">{{ __('pages.careers.resume_hint') }}</span></label>
                            <input id="career_resume" type="file" name="resume" accept=".pdf,.doc,.docx" class="w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#eaf1f8] file:text-[#0c365b] hover:file:bg-[#dbe6f2] cursor-pointer">
                        </div>

                        <button type="submit" data-loading-action="submitting" class="w-full sm:w-auto min-h-[48px] px-8 py-3 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-bold text-sm transition-colors cursor-pointer">
                            {{ __('pages.careers.submit') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection
