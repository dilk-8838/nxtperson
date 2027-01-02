<ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
    @foreach(config('brand.partners') as $partner)
        <li class="flex h-24 items-center justify-center rounded-2xl border border-slate-200/80 bg-white px-5 shadow-2xs transition-shadow hover:shadow-md">
            @if($partner['logo'])
                <img src="{{ asset('images/partners/'.$partner['logo']) }}" alt="{{ $partner['name'] }}" {!! getimagesize(public_path('images/partners/'.$partner['logo']))[3] !!} loading="lazy" decoding="async" class="max-h-16 w-auto max-w-32 object-contain">
            @else
                <span class="text-2xl font-extrabold tracking-tight text-[#0c365b]">{{ $partner['name'] }}</span>
            @endif
        </li>
    @endforeach
</ul>
