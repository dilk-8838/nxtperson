@props([
    'name' => 'leaf',
    'class' => 'w-4 h-4 inline-block shrink-0',
])
@if(config('icons.style') === 'illustrated')
<x-icon-illustrated :name="$name" :class="$class.' shrink-0'" />
@else
<x-icon-classic :name="$name" :class="$class.' shrink-0'" />
@endif
