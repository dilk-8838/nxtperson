@php
    $heroImage = static function (string $webpRel, string $fallbackRel): string {
        if (file_exists(public_path($webpRel))) {
            return asset($webpRel);
        }

        return asset($fallbackRel);
    };

    $slides = [
        [
            'id' => 'technology',
            'tab' => 'Technology',
            'eyebrow' => 'IT & Technology Service',
            'headline' => 'Technology That Moves Business Forward.',
            'text' => 'Helping businesses grow through enterprise software, digital transformation and dependable technology infrastructure.',
            'primary_label' => 'Explore IT Solutions',
            'primary_url' => route('services.it-technology'),
            'secondary_label' => null,
            'secondary_url' => null,
            'image' => $heroImage('images/generated/hero-technology.webp', 'images/services/satellite_land_mapping.jpg'),
            'alt' => 'Modern enterprise software engineering and technology infrastructure environment',
            'accent' => '#06b6d4',
            'btn_class' => 'bg-[#2563eb] hover:bg-[#102a56] focus-visible:ring-[#06b6d4]',
            'overlay' => 'from-[#071426]/94 via-[#102a56]/72 to-[#071426]/24',
            'eyebrow_class' => 'bg-[#102a56]/90 border-[#06b6d4]/50 text-[#cffafe]',
        ],
        [
            'id' => 'agriculture',
            'tab' => 'Agriculture',
            'eyebrow' => 'Agriculture & Agritech',
            'headline' => 'From Farm to Market.',
            'text' => 'Empowering farmers, FPOs, agripreneurs and businesses through agricultural technology, digital trade and better market access.',
            'primary_label' => 'Explore Agriculture',
            'primary_url' => route('services.agriculture'),
            'secondary_label' => null,
            'secondary_url' => null,
            'image' => $heroImage('images/generated/hero-agriculture.webp', 'images/hero/hero_field_panoramic.jpg'),
            'alt' => 'Lush green Indian agricultural farmland in morning golden sunlight',
            'accent' => '#22c55e',
            'btn_class' => 'bg-[#15803d] hover:bg-[#14532d] focus-visible:ring-[#22c55e]',
            'overlay' => 'from-[#082414]/92 via-[#0d3b20]/68 to-[#0d3b20]/20',
            'eyebrow_class' => 'bg-[#14532d]/85 border-[#22c55e]/50 text-[#dcfce7]',
        ],
        [
            'id' => 'packaging',
            'tab' => 'Packaging',
            'eyebrow' => 'Packaging & Paper Products',
            'headline' => 'Packaging for Everyday Business.',
            'text' => 'Discover practical packaging and disposable products for restaurants, retailers, institutions and commercial businesses.',
            'primary_label' => 'Explore Packaging',
            'primary_url' => route('services.food-packaging'),
            'secondary_label' => null,
            'secondary_url' => null,
            'image' => $heroImage('images/generated/hero-packaging.webp', 'images/about/farm_vision.jpg'),
            'alt' => 'Commercial food packaging arrangement with bagasse tableware, kraft bags, paper cups and aluminium containers',
            'accent' => '#ea8a2f',
            'btn_class' => 'bg-[#c65d21] hover:bg-[#292524] focus-visible:ring-[#ea8a2f]',
            'overlay' => 'from-[#1f1916]/92 via-[#292524]/70 to-[#292524]/20',
            'eyebrow_class' => 'bg-[#292524]/88 border-[#ea8a2f]/55 text-[#ffedd5]',
        ],
        [
            'id' => 'collaborate',
            'tab' => 'Collaborate',
            'eyebrow' => 'Open to Collaboration',
            'headline' => "Let's Build Something Together.",
            'text' => "We're open to collaborating with businesses, startups, farmers, FPOs, manufacturers, distributors, technology providers and institutions to create meaningful opportunities across industries.",
            'primary_label' => 'Partner With Us',
            'primary_url' => route('partner-network.index'),
            'secondary_label' => 'Contact Us',
            'secondary_url' => route('contact.index'),
            'image' => $heroImage('images/generated/hero-collaboration.webp', 'images/about/farmer_story.jpg'),
            'alt' => 'Business representatives collaborating on cross-industry growth opportunities',
            'accent' => '#d9a441',
            'btn_class' => 'bg-[#00875a] hover:bg-[#0c365b] focus-visible:ring-[#d9a441]',
            'overlay' => 'from-[#071f37]/94 via-[#0c365b]/72 to-[#071f37]/25',
            'eyebrow_class' => 'bg-[#0c365b]/90 border-[#d9a441]/55 text-[#fef3c7]',
        ],
    ];
@endphp

<section id="nxt-hero-carousel"
         class="relative w-full min-h-[540px] h-[84svh] sm:h-[88svh] max-h-[820px] bg-[#071f37] overflow-hidden select-none"
         role="region"
         aria-roledescription="carousel"
         aria-label="NxtPerson business verticals and collaboration showcase"
         data-interval="3500">

    <!-- Slides Stack -->
    <div class="relative w-full h-full">
        @foreach($slides as $index => $slide)
            @php $isFirst = $index === 0; @endphp
            <article class="hero-slide absolute inset-0 w-full h-full transition-opacity duration-500 ease-out {{ $isFirst ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none' }}"
                     role="tabpanel"
                     id="hero-slide-{{ $slide['id'] }}"
                     aria-labelledby="hero-tab-{{ $slide['id'] }}"
                     aria-hidden="{{ $isFirst ? 'false' : 'true' }}"
                     data-slide-index="{{ $index }}"
                     data-accent="{{ $slide['accent'] }}">

                <!-- Background Photography with subtle cinematic zoom -->
                <img src="{{ $slide['image'] }}"
                     alt="{{ $slide['alt'] }}"
                     width="1344"
                     height="756"
                     loading="{{ $isFirst ? 'eager' : 'lazy' }}"
                     fetchpriority="{{ $isFirst ? 'high' : 'low' }}"
                     decoding="async"
                     class="hero-slide-img absolute inset-0 w-full h-full object-cover object-center sm:object-right transition-transform duration-[3800ms] ease-out {{ $isFirst ? 'scale-[1.03]' : 'scale-100' }}">

                <!-- Readable left-aligned gradient scrim -->
                <div class="absolute inset-0 bg-gradient-to-r {{ $slide['overlay'] }}" aria-hidden="true"></div>
                <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-black/60 via-black/25 to-transparent" aria-hidden="true"></div>

                <!-- Content -->
                <div class="relative h-full agri-container flex flex-col justify-center pb-24 pt-12 sm:pt-16">
                    <div class="max-w-2xl space-y-5">
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-xs font-bold uppercase tracking-wider backdrop-blur-xs {{ $slide['eyebrow_class'] }}">
                            <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $slide['accent'] }};"></span>
                            <span>{{ $slide['eyebrow'] }}</span>
                        </span>

                        @if($isFirst)
                            <h1 class="text-4xl sm:text-5xl lg:text-[3.75rem] font-extrabold text-white tracking-tight leading-[1.08] drop-shadow-xs">
                                {{ $slide['headline'] }}
                            </h1>
                        @else
                            <h2 class="text-4xl sm:text-5xl lg:text-[3.75rem] font-extrabold text-white tracking-tight leading-[1.08] drop-shadow-xs">
                                {{ $slide['headline'] }}
                            </h2>
                        @endif

                        <p class="text-base sm:text-lg lg:text-xl text-slate-100/95 leading-relaxed max-w-xl">
                            {{ $slide['text'] }}
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            <a href="{{ $slide['primary_url'] }}"
                               tabindex="{{ $isFirst ? '0' : '-1' }}"
                               class="hero-cta min-h-[48px] inline-flex items-center justify-center px-6 sm:px-7 py-3 rounded-xl text-white font-bold text-sm sm:text-base shadow-lg transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 {{ $slide['btn_class'] }}">
                                {{ $slide['primary_label'] }}
                            </a>

                            @if($slide['secondary_label'] && $slide['secondary_url'])
                                <a href="{{ $slide['secondary_url'] }}"
                                   tabindex="{{ $isFirst ? '0' : '-1' }}"
                                   class="hero-cta min-h-[48px] inline-flex items-center justify-center px-6 sm:px-7 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/40 backdrop-blur-xs font-bold text-sm sm:text-base transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 focus-visible:ring-white">
                                    {{ $slide['secondary_label'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <!-- Bottom Tab Navigation & Pause/Play Control -->
    <div id="hero-controls-bar" class="absolute inset-x-0 bottom-0 z-20 border-t border-white/15 bg-black/35 backdrop-blur-md">
        <div class="agri-container flex items-stretch justify-between gap-2">
            <div class="grid grid-cols-4 flex-1 max-w-3xl" role="tablist" aria-label="Choose featured slide">
                @foreach($slides as $index => $slide)
                    @php $isFirst = $index === 0; @endphp
                    <button type="button"
                            role="tab"
                            id="hero-tab-{{ $slide['id'] }}"
                            aria-selected="{{ $isFirst ? 'true' : 'false' }}"
                            aria-controls="hero-slide-{{ $slide['id'] }}"
                            tabindex="{{ $isFirst ? '0' : '-1' }}"
                            data-tab-index="{{ $index }}"
                            data-accent="{{ $slide['accent'] }}"
                            class="hero-tab relative min-h-[52px] px-2 sm:px-4 py-3 text-left sm:text-center text-xs sm:text-sm font-bold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white {{ $isFirst ? 'text-white' : 'text-white/70 hover:text-white' }}">
                        <span class="block truncate">{{ $slide['tab'] }}</span>
                        <span class="hero-tab-track absolute inset-x-0 bottom-0 h-[3px] bg-white/15 overflow-hidden" aria-hidden="true">
                            <span class="hero-tab-progress block h-full w-full origin-left scale-x-0 transition-transform"
                                  style="background-color: {{ $slide['accent'] }};"></span>
                        </span>
                    </button>
                @endforeach
            </div>

            <div class="flex items-center shrink-0 pl-1">
                <button type="button"
                        id="hero-carousel-toggle"
                        aria-pressed="false"
                        aria-label="Pause slideshow"
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-lg text-white/85 hover:text-white hover:bg-white/15 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <svg id="hero-icon-pause" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="6" y="5" width="4" height="14" rx="1"/>
                        <rect x="14" y="5" width="4" height="14" rx="1"/>
                    </svg>
                    <svg id="hero-icon-play" class="w-4 h-4 hidden" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    const root = document.getElementById('nxt-hero-carousel');
    if (!root) return;

    const slides = Array.from(root.querySelectorAll('.hero-slide'));
    const tabs = Array.from(root.querySelectorAll('.hero-tab'));
    const toggleBtn = document.getElementById('hero-carousel-toggle');
    const iconPause = document.getElementById('hero-icon-pause');
    const iconPlay = document.getElementById('hero-icon-play');
    const intervalMs = parseInt(root.dataset.interval || '3500', 10);
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let current = 0;
    let userPaused = reducedMotion;
    let interactionPaused = false;
    let timerId = null;

    function preloadSlideImage(idx) {
        const slide = slides[((idx % slides.length) + slides.length) % slides.length];
        if (!slide) return;
        const img = slide.querySelector('.hero-slide-img');
        if (img && img.getAttribute('loading') === 'lazy') {
            img.setAttribute('loading', 'eager');
        }
    }

    function updateToggleUi() {
        if (!toggleBtn) return;
        toggleBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
        toggleBtn.setAttribute('aria-label', userPaused ? 'Play slideshow' : 'Pause slideshow');
        if (iconPause && iconPlay) {
            iconPause.classList.toggle('hidden', userPaused);
            iconPlay.classList.toggle('hidden', !userPaused);
        }
    }

    function resetProgressBars() {
        tabs.forEach((tab) => {
            const bar = tab.querySelector('.hero-tab-progress');
            if (!bar) return;
            bar.style.transitionDuration = '0ms';
            bar.style.transform = 'scaleX(0)';
        });
    }

    function startProgressBar(index) {
        if (userPaused || interactionPaused || reducedMotion) return;
        const bar = tabs[index] && tabs[index].querySelector('.hero-tab-progress');
        if (!bar) return;
        void bar.offsetWidth;
        bar.style.transitionDuration = intervalMs + 'ms';
        bar.style.transitionTimingFunction = 'linear';
        bar.style.transform = 'scaleX(1)';
    }

    function showSlide(nextIndex, moveFocus) {
        const count = slides.length;
        const target = ((nextIndex % count) + count) % count;
        current = target;

        slides.forEach((slide, idx) => {
            const active = idx === target;
            slide.classList.toggle('opacity-100', active);
            slide.classList.toggle('z-10', active);
            slide.classList.toggle('opacity-0', !active);
            slide.classList.toggle('z-0', !active);
            slide.classList.toggle('pointer-events-none', !active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');

            const img = slide.querySelector('.hero-slide-img');
            if (img && !reducedMotion) {
                img.classList.toggle('scale-[1.03]', active);
                img.classList.toggle('scale-100', !active);
            }

            slide.querySelectorAll('.hero-cta').forEach((cta) => {
                cta.setAttribute('tabindex', active ? '0' : '-1');
            });
        });

        tabs.forEach((tab, idx) => {
            const active = idx === target;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.setAttribute('tabindex', active ? '0' : '-1');
            tab.classList.toggle('text-white', active);
            tab.classList.toggle('text-white/70', !active);
        });

        resetProgressBars();
        preloadSlideImage(target + 1);
        if (moveFocus && tabs[target]) {
            tabs[target].focus();
        }
        if (userPaused || reducedMotion) {
            const bar = tabs[target] && tabs[target].querySelector('.hero-tab-progress');
            if (bar) bar.style.transform = 'scaleX(1)';
        } else {
            startProgressBar(target);
        }
    }

    function stopTimer() {
        if (timerId) {
            clearInterval(timerId);
            timerId = null;
        }
    }

    function startTimer() {
        stopTimer();
        if (userPaused || interactionPaused || reducedMotion || document.hidden) return;
        startProgressBar(current);
        timerId = setInterval(() => showSlide(current + 1, false), intervalMs);
    }

    tabs.forEach((tab, idx) => {
        tab.addEventListener('click', () => {
            showSlide(idx, false);
            startTimer();
        });
        tab.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                showSlide(current + 1, true);
                startTimer();
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                showSlide(current - 1, true);
                startTimer();
            } else if (e.key === 'Home') {
                e.preventDefault();
                showSlide(0, true);
                startTimer();
            } else if (e.key === 'End') {
                e.preventDefault();
                showSlide(slides.length - 1, true);
                startTimer();
            }
        });
    });

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            userPaused = !userPaused;
            updateToggleUi();
            if (userPaused) {
                stopTimer();
                const bar = tabs[current] && tabs[current].querySelector('.hero-tab-progress');
                if (bar) {
                    bar.style.transitionDuration = '0ms';
                    bar.style.transform = 'scaleX(1)';
                }
            } else {
                startTimer();
            }
        });
    }

    // Pause only on deliberate interaction with controls/CTAs — NOT passive cursor resting over the hero background
    const controlsBar = document.getElementById('hero-controls-bar');
    if (controlsBar) {
        controlsBar.addEventListener('mouseenter', () => {
            interactionPaused = true;
            stopTimer();
        });
        controlsBar.addEventListener('mouseleave', () => {
            interactionPaused = false;
            startTimer();
        });
    }
    root.querySelectorAll('.hero-cta').forEach((cta) => {
        cta.addEventListener('mouseenter', () => {
            interactionPaused = true;
            stopTimer();
        });
        cta.addEventListener('mouseleave', () => {
            interactionPaused = false;
            startTimer();
        });
    });
    root.addEventListener('focusin', () => {
        interactionPaused = true;
        stopTimer();
    });
    root.addEventListener('focusout', (e) => {
        if (!e.relatedTarget || !root.contains(e.relatedTarget)) {
            interactionPaused = false;
            startTimer();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopTimer();
        } else {
            startTimer();
        }
    });

    // Touch swipe support
    let touchStartX = 0;
    root.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });
    root.addEventListener('touchend', (e) => {
        const diff = e.changedTouches[0].screenX - touchStartX;
        if (Math.abs(diff) > 48) {
            showSlide(diff < 0 ? current + 1 : current - 1, false);
            startTimer();
        }
    }, { passive: true });

    updateToggleUi();
    showSlide(0, false);
    startTimer();
})();
</script>
