<footer class="bg-[#071f37] text-slate-300 border-t border-[#0c365b] pt-16 pb-16 lg:pb-12 {{ trim($__env->yieldContent('footer_top_spacing')) === 'none' ? '' : 'mt-20' }}">
    <div class="agri-container">
        <!-- Top Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-slate-700/60">
            <!-- Brand & Mission (2 cols on lg) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <x-logo variant="light" size="lg" />
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-[#00875a]/20 text-[#34d399] border border-[#00875a]/40">
                        {{ __('site.footer.pill') }}
                    </span>
                </div>
                <p class="text-sm text-slate-300 leading-relaxed max-w-md">
                    <strong>{{ config('brand.name') }}</strong> — {{ __('site.footer.tagline') }} {{ __('site.footer.summary_suffix') }}
                </p>
                <div class="p-3.5 rounded-xl bg-[#0c365b]/50 border border-slate-700/60 text-xs text-slate-300 space-y-1.5">
                    <p class="font-semibold text-white flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-[#34d399]"></span>
                        <span>{{ __('site.footer.philosophy_title') }}</span>
                    </p>
                    <p class="text-[11px] text-slate-300">
                        {{ __('site.footer.philosophy_desc') }}
                    </p>
                </div>

                <!-- Social Media Icons Strip -->
                <div class="pt-2">
                    <div class="flex items-center gap-2.5" aria-label="{{ __('site.footer.social_aria', ['brand' => config('brand.short_name')]) }}">
                        <a href="{{ config('brand.social.linkedin') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           title="{{ __('extra.footer_social_title', ['brand' => config('brand.name'), 'network' => 'LinkedIn']) }}"
                           aria-label="{{ __('site.footer.social_new_tab', ['brand' => config('brand.name'), 'network' => 'LinkedIn']) }}"
                           class="nxt-btn-transition h-8 w-8 rounded-lg bg-[#0A66C2]/25 border border-[#60a5fa]/45 text-[#60a5fa] flex items-center justify-center hover:bg-[#0A66C2]/40 hover:border-[#93c5fd] hover:text-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#60a5fa] focus-visible:ring-offset-2 focus-visible:ring-offset-[#071f37]">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                            </svg>
                        </a>
                        <a href="{{ config('brand.social.instagram') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           title="{{ __('extra.footer_social_title', ['brand' => config('brand.name'), 'network' => 'Instagram']) }}"
                           aria-label="{{ __('site.footer.social_new_tab', ['brand' => config('brand.name'), 'network' => 'Instagram']) }}"
                           class="nxt-btn-transition h-8 w-8 rounded-lg bg-[#E4405F]/15 border border-[#E4405F]/30 text-[#E4405F] flex items-center justify-center hover:bg-[#E4405F]/25 hover:border-[#E4405F]/60 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#E4405F] focus-visible:ring-offset-2 focus-visible:ring-offset-[#071f37]">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3z"/>
                            </svg>
                        </a>
                        <a href="{{ config('brand.social.youtube') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           title="{{ __('extra.footer_social_title', ['brand' => config('brand.name'), 'network' => 'YouTube']) }}"
                           aria-label="{{ __('site.footer.social_new_tab', ['brand' => config('brand.name'), 'network' => 'YouTube']) }}"
                           class="nxt-btn-transition h-8 w-8 rounded-lg bg-[#FF0000]/15 border border-[#FF0000]/30 text-[#FF0000] flex items-center justify-center hover:bg-[#FF0000]/25 hover:border-[#FF0000]/60 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FF0000] focus-visible:ring-offset-2 focus-visible:ring-offset-[#071f37]">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M10 15l5.19-3L10 9v6m11.56-7.83c.13.47.22 1.1.28 1.9.07.8.1 1.49.1 2.09L22 12c0 2.19-.16 3.8-.44 4.83-.25.9-.83 1.48-1.73 1.73-.47.13-1.33.22-2.65.28-1.3.07-2.49.1-3.59.1L12 19c-4.19 0-6.8-.16-7.83-.44-.9-.25-1.48-.83-1.73-1.73-.13-.47-.22-1.1-.28-1.9-.07-.8-.1-1.49-.1-2.09L2 12c0-2.19.16-3.8.44-4.83.25-.9.83-1.48 1.73-1.73.47-.13 1.33-.22 2.65-.28 1.3-.07 2.49-.1 3.59-.1L12 5c4.19 0 6.8.16 7.83.44.9.25 1.48.83 1.73 1.73z"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 3 Core Business Verticals -->
            <div>
                <h4 class="text-sm font-semibold uppercase tracking-wider text-stone-100 mb-4 flex items-center gap-2">
                    <x-icon name="briefcase" class="w-4 h-4 text-emerald-400" />
                    <span>{{ __('site.footer.col_verticals') }}</span>
                </h4>
                <ul class="space-y-2 text-sm text-stone-300">
                    <li><a href="{{ route('services.it-technology') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_it') }}</a></li>
                    <li><a href="{{ route('services.agriculture') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_agri') }}</a></li>
                    <li><a href="{{ route('services.food-packaging') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_pack') }}</a></li>
                    <li><a href="{{ route('products.catalogue') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_catalogue') }}</a></li>
                </ul>
            </div>

            <!-- Quick Company Links -->
            <div>
                <h4 class="text-sm font-semibold uppercase tracking-wider text-stone-100 mb-4 flex items-center gap-2">
                    <x-icon name="shield-check" class="w-4 h-4 text-emerald-400" />
                    <span>{{ __('site.footer.col_company') }}</span>
                </h4>
                <ul class="space-y-2 text-sm text-stone-300">
                    <li><a href="{{ route('about') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_about', ['brand' => config('brand.short_name')]) }}</a></li>
                    <li><a href="{{ route('partner-network.partners') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_partners') }}</a></li>
                    <li><a href="{{ route('partner-network.investors') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_investors') }}</a></li>
                    <li><a href="{{ route('partner-network.register') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_register_business') }}</a></li>
                    <li><a href="{{ route('partner-network.centres') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_centres') }}</a></li>
                    <li><a href="{{ route('media.index') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_media') }}</a></li>
                    <li><a href="{{ route('careers.index') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_careers') }}</a></li>
                    <li><a href="{{ route('contact.index') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.link_contact') }}</a></li>
                </ul>
            </div>

            <!-- Registered & Head Office Details -->
            <div>
                <h4 class="text-sm font-semibold uppercase tracking-wider text-stone-100 mb-4 flex items-center gap-2">
                    <x-icon name="map-pin" class="w-4 h-4 text-emerald-400" />
                    <span>{{ __('site.footer.col_locations') }}</span>
                </h4>
                <div class="space-y-3 text-xs text-stone-300 leading-relaxed">
                    <div class="pb-2 border-b border-slate-700/60">
                        <strong class="text-white block mb-0.5">{{ __('site.footer.head_office') }}</strong>
                        38/446, Saragam Apartment, C P Nagar Road, Sola Road, Naranpura, Ahmedabad, Gujarat 380063
                    </div>
                    <div class="pb-2 border-b border-slate-700/60">
                        <strong class="text-white block mb-0.5">{{ __('site.footer.registered_office') }}</strong>
                        CS 5500, Ode Bazar, Ta. Umreth, Dist. Anand 388 220, Gujarat
                    </div>
                    <div>
                        <strong class="text-white block mb-0.5">{{ __('site.footer.official_email') }}</strong>
                        <a href="mailto:info@nxtperson.com" class="text-emerald-400 hover:underline">info@nxtperson.com</a>
                    </div>
                    <div class="pt-2">
                        <a href="{{ route('download-app') }}" id="footer-download-btn" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#ff7a00] to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold text-xs shadow-md transition-all w-full">
                            <x-icon name="smartphone" class="w-4 h-4 text-white" />
                            <span>{{ __('site.footer.download_app') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Policies & Compliance Band (UI-007 — Draft Status Pending Legal Approval) -->
        <div class="py-6 border-b border-slate-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
            <div class="flex items-center gap-2 text-slate-200 font-semibold shrink-0">
                <x-icon name="shield-check" class="w-4 h-4 text-emerald-400" />
                <a href="{{ route('policies.index') }}" class="hover:text-emerald-400 transition-colors">{{ __('site.footer.policies_title') }}</a>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] text-slate-300">
                <a href="{{ route('policies.show', 'terms-and-conditions') }}" class="py-1 hover:text-emerald-400 transition-colors">{{ __('site.footer.policy_terms') }}</a>
                <a href="{{ route('policies.show', 'privacy-policy') }}" class="py-1 hover:text-emerald-400 transition-colors">{{ __('site.footer.policy_privacy') }}</a>
                <a href="{{ route('policies.show', 'cancellation-policy') }}" class="py-1 hover:text-emerald-400 transition-colors">{{ __('site.footer.policy_cancellation') }}</a>
                <a href="{{ route('policies.show', 'shipping-delivery-policy') }}" class="py-1 hover:text-emerald-400 transition-colors">{{ __('site.footer.policy_shipping') }}</a>
                <a href="{{ route('policies.show', 'dispute-resolution-grievance-policy') }}" class="py-1 hover:text-emerald-400 transition-colors">{{ __('site.footer.policy_dispute') }}</a>
                <a href="{{ route('policies.index') }}" class="text-emerald-400 font-semibold hover:underline">{{ __('site.footer.policy_all') }}</a>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-stone-400">
            <p>{{ __('site.footer.copyright', ['brand' => config('brand.name')]) }}</p>
            <div class="flex items-center gap-3 sm:gap-4 flex-wrap justify-center text-stone-400">
                <span>{{ __('site.footer.tagline') }}</span>
                <span>•</span>
                <span>{{ __('site.footer.locations_short') }}</span>
                <span>•</span>
                <a href="{{ route('contact.index') }}" class="hover:text-white transition-colors">{{ __('site.footer.support') }}</a>
                <span>•</span>
                <a href="{{ route('careers.index') }}" class="hover:text-white transition-colors">{{ __('site.footer.work_with_us') }}</a>
            </div>
        </div>
    </div>
</footer>
