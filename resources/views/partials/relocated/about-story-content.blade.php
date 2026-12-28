{{-- Deduplicated Corporate & Agriculture Impact Proof Strip (UI-002 partial, reshaped for J1) --}}
<section id="about-us" class="py-14 sm:py-16 bg-[#fafcf7] border-t border-[#d4e4d0]">
    <div class="agri-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            <div class="lg:col-span-7 space-y-4">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">
                    {{ __('messages.about.eyebrow_story') }}
                </p>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight leading-tight">
                    {{ __('messages.about.hero_title') }}
                </h2>
                <p class="text-sm sm:text-base font-semibold text-[#15803d]">
                    {{ __('messages.about.hero_subtitle') }}
                </p>
                <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                    {{ __('messages.about.hero_lead') }}
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm text-slate-600 leading-relaxed pt-1">
                    <p>{{ __('messages.about.hero_p1') }}</p>
                    <p>{{ __('messages.about.hero_p2') }}</p>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6 bg-white border border-[#d4e4d0] rounded-xl p-6 sm:p-7">
                @if(! request()->routeIs('about'))
                <div class="rounded-lg overflow-hidden border border-[#d4e4d0] bg-stone-100">
                    <picture>
                        <source srcset="{{ asset('images/about/farmer_story.webp') }}" type="image/webp">
                        <img src="{{ asset('images/about/farmer_story.jpg') }}" alt="{{ __('messages.about.hero_img_alt') }}" width="640" height="400" loading="lazy" decoding="async" class="w-full h-48 object-cover object-top">
                    </picture>
                </div>
                @endif
                <dl class="grid grid-cols-3 gap-4 border-b border-[#d4e4d0] pb-5">
                    <div>
                        <dt class="text-[11px] font-semibold text-slate-500 leading-snug">{{ __('messages.about.stat_crops_label') }}</dt>
                        <dd class="text-2xl font-extrabold text-[#14532d] tabular-nums mt-1">{{ __('messages.about.stat_crops_num') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold text-slate-500 leading-snug">{{ __('messages.about.stat_languages_label') }}</dt>
                        <dd class="text-2xl font-extrabold text-[#14532d] tabular-nums mt-1">{{ __('messages.about.stat_languages_num') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold text-slate-500 leading-snug">{{ __('messages.about.stat_distributor_label') }}</dt>
                        <dd class="text-2xl font-extrabold text-[#14532d] tabular-nums mt-1">{{ __('messages.about.stat_distributor_num') }}</dd>
                    </div>
                </dl>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('solutions.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-xs sm:text-sm transition-colors">
                        <span>{{ __('messages.about.hero_cta_advisory') }}</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                    <a href="{{ route('ecosystem.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-[#b6d1b0] bg-[#fafcf7] hover:bg-[#eaf4e8] text-[#14532d] font-bold text-xs sm:text-sm transition-colors">
                        <span>{{ __('messages.nav.ecosystem') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
