@props([
    'label' => 'Workspace',
    'options' => [], // [['label' => '...', 'url' => '...', 'active' => bool]]
])

@if(count($options) > 1)
    <div class="inline-flex items-center gap-2 text-xs">
        <span class="font-bold text-slate-500">{{ $label }}:</span>
        <select onchange="if (this.value) window.location.href = this.value;" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-[#0c365b]">
            @foreach($options as $option)
                <option value="{{ $option['url'] }}" @selected(!empty($option['active']))>{{ $option['label'] }}</option>
            @endforeach
        </select>
    </div>
@endif
