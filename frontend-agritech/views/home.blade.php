@extends('layouts.app')

@section('title', __('site.meta.home_title'))
@section('meta_description', __('site.meta.home_description'))
@section('theme', 'agriculture')

@php
    $board = \App\Models\Crop::where('is_active', true)->whereNotNull('mandi_price')->orderByDesc('price_updated_at')->orderBy('id')->limit(6)->get();
    $boardDate = $board->contains('price_updated_at', null) ? null : $board->max('price_updated_at');

    // The farming season in order, each part with the tools that help in it.
    $season = [
        'sow' => ['images/categories/fertilizers.jpg', ['soil' => 'soil.index', 'inputs' => 'products.index', 'crops' => 'crops.index']],
        'grow' => ['images/crops/cotton.jpg', ['weather' => 'weather.index', 'advice' => 'advisory.index', 'stores' => 'distributors.index']],
        'harvest' => ['images/about/farmer_story.webp', ['grading' => 'solutions.quality-grading', 'centres' => 'partner-network.centres']],
        'sell' => ['images/hero/hero_farmer_reference.jpg', ['mandi' => 'mandi.index', 'sell' => 'farmer.sell.create', 'market' => 'marketplace.index']],
    ];
    $people = ['farmer' => 'services.agriculture.farmer', 'fpo' => 'services.agriculture.agripreneur', 'buyer' => 'services.agriculture.institutional-buyers'];
    $team = ['snehal-talati' => 'Snehal Talati', 'rajesh-talati' => 'Rajesh Talati', 'karan-bhatt' => 'Karan Bhatt'];
    $link = 'font-bold text-[#166534] underline decoration-[#b6d1b0] decoration-2 underline-offset-4 transition-colors hover:text-[#14532d] hover:decoration-[#14532d]';
    $heading = 'text-3xl font-extrabold leading-[1.15] tracking-tight text-[#14532d] sm:text-4xl';
@endphp

@section('content')
<section class="relative isolate overflow-hidden bg-[#0d3b20]">
    <img src="{{ asset('images/generated/hero-agriculture.webp') }}" alt="" width="1344" height="756" fetchpriority="high" class="absolute inset-0 -z-10 h-full w-full object-cover">
    <div class="absolute inset-0 -z-10 bg-[#0d3b20]/75 lg:bg-transparent lg:bg-gradient-to-r lg:from-[#0d3b20]/90 lg:via-[#0d3b20]/60 lg:to-[#0d3b20]/10"></div>
    <div class="agri-container grid items-center gap-10 py-14 sm:py-20 lg:min-h-[640px] lg:grid-cols-[1fr_27rem] lg:gap-16">
        <div class="max-w-2xl">
            <h1 class="text-4xl font-extrabold leading-[1.1] tracking-tight text-white sm:text-5xl lg:text-6xl">{{ __('agri.hero.title') }}</h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-[#eaf4e8]">{{ __('agri.hero.text') }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register.role', 'farmer') }}" class="inline-flex min-h-12 items-center rounded-lg bg-[#f5b82e] px-6 font-bold text-[#14281b] transition-colors hover:bg-[#ffcb52]">{{ __('agri.hero.register') }}</a>
                <a href="{{ route('services.agriculture') }}" class="inline-flex min-h-12 items-center rounded-lg border border-white/60 px-6 font-bold text-white transition-colors hover:bg-white hover:text-[#14532d]">{{ __('agri.hero.services') }}</a>
            </div>
            @guest
                <p class="mt-5 text-[#eaf4e8]">{{ __('agri.hero.registered') }} <a href="{{ route('login') }}" class="font-bold text-white underline underline-offset-4 hover:text-[#ffcb52]">{{ __('agri.hero.login') }}</a></p>
            @endguest
        </div>

        @if($board->isNotEmpty())
            <div class="min-w-0 rounded-lg bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                    <h2 class="text-xl font-extrabold text-[#14532d]">{{ __('agri.board.title') }}</h2>
                    <p class="text-sm text-[#3f5a47]">{{ $boardDate ? __('agri.board.updated', ['date' => $boardDate->format('d/m/Y')]) : __('agri.board.sample') }}</p>
                </div>
                <ul class="mt-3 divide-y divide-[#d4e4d0]">
                    @foreach($board as $crop)
                        <li>
                            <a href="{{ route('crops.show', $crop->slug) }}" class="group flex items-center gap-3 py-2.5">
                                <img src="{{ ! $crop->image_path && is_file(public_path($small = "images/crops/small/{$crop->slug}.webp")) ? asset($small) : $crop->imageUrl() }}" alt="" width="44" height="44" class="h-11 w-11 shrink-0 rounded-md object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold leading-snug text-[#14281b] group-hover:text-[#15803d]">{{ $crop->localized_name }}</span>
                                    <span class="block text-sm text-[#3f5a47]">{{ $crop->mandi_yard }}</span>
                                </span>
                                <span class="shrink-0 text-right tabular-nums">
                                    <span class="block font-extrabold text-[#14281b]">{{ $crop->mandi_price }}</span>
                                    @if($crop->mandi_trend)
                                        <span class="block text-sm font-semibold {{ str_starts_with($crop->mandi_trend, '-') ? 'text-[#b42318]' : 'text-[#15803d]' }}">{{ $crop->mandi_trend }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-sm"><a href="{{ route('mandi.index') }}" class="{{ $link }}">{{ __('agri.board.all') }}</a></p>
            </div>
        @endif
    </div>
</section>

<section class="bg-white py-16 sm:py-20">
    <div class="agri-container">
        <h2 class="{{ $heading }} max-w-2xl">{{ __('agri.season.title') }}</h2>
        <p class="mt-3 max-w-2xl text-lg leading-relaxed text-[#3f5a47]">{{ __('agri.season.text') }}</p>
        <ol class="mt-10 grid gap-x-1 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($season as $part => [$photo, $links])
                <li class="min-w-0">
                    <img src="{{ asset($photo) }}" alt="" width="600" height="450" loading="lazy" class="aspect-[4/3] w-full object-cover lg:aspect-[3/4]">
                    <div class="border-t-4 border-[#15803d] pr-5 pt-4">
                        <h3 class="text-xl font-extrabold text-[#14532d]">{{ __("agri.season.$part") }}</h3>
                        <ul class="mt-2">
                            @foreach($links as $key => $route)
                                <li><a href="{{ route($route) }}" class="block py-1.5 text-[#14281b] underline decoration-[#b6d1b0] underline-offset-4 transition-colors hover:text-[#15803d] hover:decoration-[#15803d]">{{ __("agri.season.links.$key") }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="bg-[#eaf4e8]">
    <div class="grid lg:grid-cols-2">
        <img src="{{ asset('images/about/about-agri-slide.jpg') }}" alt="{{ __('agri.people.alt') }}" width="1152" height="864" loading="lazy" class="h-72 w-full object-cover sm:h-96 lg:h-full">
        <div class="px-[clamp(1rem,3.5vw,4rem)] py-14 sm:py-20">
            <h2 class="{{ $heading }}">{{ __('agri.people.title') }}</h2>
            <dl class="mt-6 max-w-xl divide-y divide-[#b6d1b0]">
                @foreach($people as $who => $route)
                    <div class="py-5">
                        <dt class="text-lg"><a href="{{ route($route) }}" class="{{ $link }}">{{ __("agri.people.$who") }}</a></dt>
                        <dd class="mt-1.5 leading-relaxed text-[#3f5a47]">{{ __("agri.people.{$who}_d") }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>
</section>

<section class="bg-white py-16 sm:py-20">
    <div class="agri-container grid gap-12 lg:grid-cols-[2fr_3fr] lg:gap-20">
        <div>
            <h2 class="{{ $heading }}">{{ __('agri.trust.title') }}</h2>
            <p class="mt-4 max-w-lg text-lg leading-relaxed text-[#3f5a47]">{{ __('agri.trust.text') }}</p>
            <p class="mt-6 flex flex-wrap gap-x-6 gap-y-3">
                <a href="{{ route('about') }}" class="{{ $link }}">{{ __('agri.trust.about') }}</a>
                <a href="{{ route('contact.index') }}" class="{{ $link }}">{{ __('agri.trust.contact') }}</a>
            </p>
        </div>
        <ul class="grid grid-cols-3 gap-4 sm:gap-8">
            @foreach($team as $file => $name)
                <li class="min-w-0">
                    <img src="{{ asset("images/team/$file.jpg") }}" alt="" width="260" height="260" loading="lazy" class="aspect-square w-full rounded-full object-cover">
                    <p class="mt-3 font-extrabold leading-snug text-[#14281b]">{{ $name }}</p>
                    <p class="text-sm leading-snug text-[#3f5a47]">{{ __("agri.trust.$file") }}</p>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="agri-container mt-12 grid gap-8 border-t border-[#d4e4d0] pt-12 lg:grid-cols-[2fr_3fr] lg:gap-20">
        <h2 class="{{ $heading }}">{{ __('agri.trust.core') }}</h2>
        <ul class="grid grid-cols-3 gap-4 sm:gap-8">
            <li class="col-span-3 flex items-center gap-5 sm:col-span-1 sm:block">
                <img src="{{ asset('images/team/dilkhush-labana.jpg') }}" alt="" width="260" height="260" loading="lazy" class="aspect-square w-32 shrink-0 rounded-full object-cover sm:w-full">
                <div class="sm:mt-3">
                    <p class="font-extrabold leading-snug text-[#14281b]">Dilkhush Labana</p>
                    <p class="mt-1 text-sm"><a href="https://www.linkedin.com/in/dilkhushlabana13/" target="_blank" rel="noopener noreferrer" class="{{ $link }}">{{ __('agri.trust.linkedin') }}</a></p>
                </div>
            </li>
        </ul>
    </div>
    <div class="agri-container mt-16">
        <h2 class="text-xl font-extrabold text-[#14532d]">{{ __('agri.partners') }}</h2>
        {{-- The first five in config/brand.php are the agriculture partners; the others are on the partner page. --}}
        <ul class="mt-5 flex flex-wrap items-center gap-x-12 gap-y-6 border-y border-[#d4e4d0] py-6 lg:justify-between">
            @foreach(array_slice(config('brand.partners'), 0, 5) as $partner)
                <li><img src="{{ asset('images/partners/'.$partner['logo']) }}" alt="{{ $partner['name'] }}" {!! getimagesize(public_path('images/partners/'.$partner['logo']))[3] !!} loading="lazy" class="h-16 w-auto max-w-36 shrink-0 object-contain"></li>
            @endforeach
        </ul>
    </div>
</section>

<section class="border-t border-[#d4e4d0] bg-[#fafcf7] py-16">
    <div class="agri-container">
        <h2 class="text-2xl font-extrabold tracking-tight text-[#14532d]">{{ __('agri.other.title') }}</h2>
        <div class="mt-8 grid gap-10 md:grid-cols-2">
            @foreach(['packaging' => ['images/generated/pack-bagasse.webp', 'services.food-packaging'], 'technology' => ['images/about/about-it-slide.jpg', 'services.it-technology']] as $key => [$photo, $route])
                <div class="flex items-start gap-5">
                    <img src="{{ asset($photo) }}" alt="" width="128" height="128" loading="lazy" class="h-24 w-24 shrink-0 rounded-lg object-cover sm:h-32 sm:w-32">
                    <div class="min-w-0">
                        <h3 class="text-lg font-bold text-[#14281b]">{{ __("agri.other.$key") }}</h3>
                        <p class="mt-1 leading-relaxed text-[#3f5a47]">{{ __("agri.other.{$key}_d") }}</p>
                        <p class="mt-2"><a href="{{ route($route) }}" class="{{ $link }}">{{ __("agri.other.{$key}_link") }}</a></p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
@section('footer_top_spacing', 'none')
