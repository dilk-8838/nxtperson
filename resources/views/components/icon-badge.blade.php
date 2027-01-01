{{-- Illustrated style only: one large icon in a round badge, as in the client's sample of 1 January 2027. --}}
@props(['name'])
<span {{ $attributes->merge(['class' => 'nxi-badge']) }}><x-icon-illustrated :name="$name" class="w-9 h-9" /></span>
