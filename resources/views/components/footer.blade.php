<footer class="bg-[#071f37] text-slate-300 border-t border-[#0c365b] pt-16 pb-16 lg:pb-12 {{ trim($__env->yieldContent('footer_top_spacing')) === 'none' ? '' : 'mt-20' }}">
    <div class="agri-container">
        <!-- Top Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-slate-700/60">
            <!-- Brand & Mission (2 cols on lg) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <x-logo variant="light" size="lg" />
                    <span class="ml-1 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-[#00875a]/20 text-[#34d399] border border-[#00875a]/40">
                        AI • Technology • Sustainability
                    </span>
                </div>
                <p class="text-sm text-slate-300 leading-relaxed max-w-md">
                    <strong>Nxtperson Private Limited</strong> — Technology for Progress. Innovation for Impact. Sustainability for the Future. Establishing an integrated ecosystem across IT &amp; Technology Service, Agriculture &amp; Agritech, and Packaging &amp; Paper Products.
                </p>
                <div class="p-3.5 rounded-xl bg-[#0c365b]/50 border border-slate-700/60 text-xs text-slate-300 space-y-1.5">
                    <p class="font-semibold text-white flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-[#34d399]"></span>
                        <span>Our Philosophy — People, Profit & Planet</span>
                    </p>
                    <p class="text-[11px] text-slate-300">
                        We believe sustainable business success goes beyond financial growth to create meaningful social impact and environmental stewardship.
                    </p>
                </div>

                <!-- Social Media Icons Strip -->
                <div class="pt-2 space-y-1.5">
                    <div class="flex items-center gap-3">
                        <span class="h-8 w-8 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center cursor-default" title="LinkedIn (Official profile pending handle confirmation)" aria-label="LinkedIn">
                            <x-icon name="briefcase" class="w-4 h-4" />
                        </span>
                        <span class="h-8 w-8 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center cursor-default" title="Instagram (Official profile pending handle confirmation)" aria-label="Instagram">
                            <x-icon name="camera" class="w-4 h-4" />
                        </span>
                        <span class="h-8 w-8 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center cursor-default" title="Facebook (Official profile pending handle confirmation)" aria-label="Facebook">
                            <x-icon name="globe" class="w-4 h-4" />
                        </span>
                        <span class="h-8 w-8 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center cursor-default" title="Twitter / X (Official profile pending handle confirmation)" aria-label="Twitter / X">
                            <x-icon name="share" class="w-4 h-4" />
                        </span>
                        <span class="h-8 w-8 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center cursor-default" title="YouTube (Official profile pending handle confirmation)" aria-label="YouTube">
                            <x-icon name="film" class="w-4 h-4" />
                        </span>
                    </div>
                    <span class="text-[10px] text-slate-400 block">Official social handles pending confirmation</span>
                </div>
            </div>

            <!-- 3 Core Business Verticals -->
            <div>
                <h4 class="text-sm font-semibold uppercase tracking-wider text-stone-100 mb-4 flex items-center gap-2">
                    <x-icon name="briefcase" class="w-4 h-4 text-emerald-400" />
                    <span>Industry Verticals</span>
                </h4>
                <ul class="space-y-2 text-sm text-stone-300">
                    <li><a href="{{ route('services.it-technology') }}" class="hover:text-emerald-400 transition-colors">IT &amp; Technology Service</a></li>
                    <li><a href="{{ route('services.agriculture') }}" class="hover:text-emerald-400 transition-colors">Agriculture &amp; Agritech</a></li>
                    <li><a href="{{ route('services.food-packaging') }}" class="hover:text-emerald-400 transition-colors">Packaging &amp; Paper Products</a></li>
                    <li><a href="{{ route('products.catalogue') }}" class="hover:text-emerald-400 transition-colors">Master Products Catalogue</a></li>
                </ul>
            </div>

            <!-- Quick Company Links -->
            <div>
                <h4 class="text-sm font-semibold uppercase tracking-wider text-stone-100 mb-4 flex items-center gap-2">
                    <x-icon name="shield-check" class="w-4 h-4 text-emerald-400" />
                    <span>Corporate & Network</span>
                </h4>
                <ul class="space-y-2 text-sm text-stone-300">
                    <li><a href="{{ route('about') }}" class="hover:text-emerald-400 transition-colors">About Nxtperson</a></li>
                    <li><a href="{{ route('partner-network.partners') }}" class="hover:text-emerald-400 transition-colors">Partner Ecosystem</a></li>
                    <li><a href="{{ route('partner-network.investors') }}" class="hover:text-emerald-400 transition-colors">Investor Relations</a></li>
                    <li><a href="{{ route('partner-network.register') }}" class="hover:text-emerald-400 transition-colors">Register Business</a></li>
                    <li><a href="{{ route('partner-network.centres') }}" class="hover:text-emerald-400 transition-colors">Distribution Centres</a></li>
                    <li><a href="{{ route('media.index') }}" class="hover:text-emerald-400 transition-colors">Media & Updates</a></li>
                    <li><a href="{{ route('careers.index') }}" class="hover:text-emerald-400 transition-colors">Careers & Internships</a></li>
                    <li><a href="{{ route('contact.index') }}" class="hover:text-emerald-400 transition-colors">Contact Us</a></li>
                </ul>
            </div>

            <!-- Registered & Head Office Details -->
            <div>
                <h4 class="text-sm font-semibold uppercase tracking-wider text-stone-100 mb-4 flex items-center gap-2">
                    <x-icon name="map-pin" class="w-4 h-4 text-emerald-400" />
                    <span>Locations & Contact</span>
                </h4>
                <div class="space-y-3 text-xs text-stone-300 leading-relaxed">
                    <div class="pb-2 border-b border-slate-700/60">
                        <strong class="text-white block mb-0.5">Head Office (Ahmedabad):</strong>
                        38/446, Saragam Apartment, C P Nagar Road, Sola Road, Naranpura, Ahmedabad, Gujarat 380063
                    </div>
                    <div class="pb-2 border-b border-slate-700/60">
                        <strong class="text-white block mb-0.5">Registered Office:</strong>
                        CS 5500, Ode Bazar, Ta. Umreth, Dist. Anand 388 220, Gujarat
                    </div>
                    <div>
                        <strong class="text-white block mb-0.5">Official Email:</strong>
                        <a href="mailto:info@nxtperson.com" class="text-emerald-400 hover:underline">info@nxtperson.com</a>
                    </div>
                    <div class="pt-2">
                        <a href="{{ route('download-app') }}" id="footer-download-btn" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#ff7a00] to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold text-xs shadow-md transition-all w-full">
                            <x-icon name="smartphone" class="w-4 h-4 text-white" />
                            <span>Download Farmer App</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Policies & Compliance Band (UI-007 — Draft Status Pending Legal Approval) -->
        <div class="py-6 border-b border-slate-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
            <div class="flex items-center gap-2 text-slate-200 font-semibold shrink-0">
                <x-icon name="shield-check" class="w-4 h-4 text-emerald-400" />
                <a href="{{ route('policies.index') }}" class="hover:text-emerald-400 transition-colors">Policies &amp; Compliance</a>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] text-slate-300">
                <a href="{{ route('policies.show', 'terms-and-conditions') }}" class="hover:text-emerald-400 transition-colors">Terms &amp; Conditions</a>
                <a href="{{ route('policies.show', 'privacy-policy') }}" class="hover:text-emerald-400 transition-colors">Privacy Policy</a>
                <a href="{{ route('policies.show', 'cancellation-policy') }}" class="hover:text-emerald-400 transition-colors">Cancellation &amp; Refunds</a>
                <a href="{{ route('policies.show', 'shipping-delivery-policy') }}" class="hover:text-emerald-400 transition-colors">Shipping &amp; Delivery</a>
                <a href="{{ route('policies.show', 'dispute-resolution-grievance-policy') }}" class="hover:text-emerald-400 transition-colors">Dispute &amp; Grievance</a>
                <a href="{{ route('policies.index') }}" class="text-emerald-400 font-semibold hover:underline">All 15 Policies</a>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-stone-400">
            <p>© 2026 Nxtperson Private Limited. All rights reserved.</p>
            <div class="flex items-center gap-3 sm:gap-4 flex-wrap justify-center text-stone-400">
                <span>Digitising Agriculture, Empowering Farmer</span>
                <span>•</span>
                <span>Ahmedabad & Anand, Gujarat</span>
                <span>•</span>
                <a href="{{ route('contact.index') }}" class="hover:text-white transition-colors">Support</a>
                <span>•</span>
                <a href="{{ route('careers.index') }}" class="hover:text-white transition-colors">Work with Us</a>
            </div>
        </div>
    </div>
</footer>
