@props(['name' => 'leaf', 'class' => 'w-4 h-4 inline-block shrink-0'])
@php
    [$tone, $shape] = config('icons.illustrated')[$name] ?? config('icons.illustrated.info');
    // Small icons sit inside buttons and labels, and icons given a light colour sit on dark tiles: both keep the text colour.
    $size = preg_match('/(?:^|\s)w-([\d.]+)/', $class, $match) ? (float) $match[1] : 4.0;
    $stops = $size < 5 || str_contains($class, 'nxi-plain') || preg_match('/(?:^|\s)text-(?:white|\w+-(?:50|[1-4]00))(?:\s|\/|$)/', $class) ? null : [
        'green' => ['#7fd15b', '#1f9d45', '#07602f'],
        'blue' => ['#6cb8fb', '#2479d8', '#114a94'],
        'amber' => ['#ffd75e', '#f9a31a', '#df7408'],
        'red' => ['#ff9a8b', '#e5484d', '#a81c33'],
    ][$tone] ?? null;
    $gradient = $stops ? 'nxi-'.Illuminate\Support\Str::random(8) : null;
@endphp
<svg class="{{ $class }}{{ $stops ? " nxi-colour nxi-{$tone}" : '' }}" viewBox="0 0 256 256" fill="{{ $stops ? "url(#{$gradient})" : 'currentColor' }}" aria-hidden="true">
@if($stops)
<defs><linearGradient id="{{ $gradient }}" x1="0.15" y1="0" x2="0.85" y2="1"><stop offset="0" stop-color="{{ $stops[0] }}"/><stop offset="0.5" stop-color="{{ $stops[1] }}"/><stop offset="1" stop-color="{{ $stops[2] }}"/></linearGradient></defs>
@endif
<path d="{{ $shape }}"/>
</svg>
