@props([
    'label',
    'status' => 'default',
    'dot' => true,
])

@php
    $classes = match(strtolower((string) $status)) {
        'active', 'approved', 'verified', 'completed', 'paid', 'success', 'delivered', 'finalized' => 'bg-emerald-50 text-emerald-800 ring-emerald-200/80',
        'pending', 'draft', 'issued', 'under_review', 'warning', 'quarantine', 'quarantined', 'arrived_at_gate' => 'bg-amber-50 text-amber-800 ring-amber-200/80',
        'inactive', 'suspended', 'rejected', 'failed', 'disputed', 'cancelled', 'danger', 'deactivated', 'superseded' => 'bg-rose-50 text-rose-800 ring-rose-200/80',
        'info', 'processing', 'dispatched', 'confirmed', 'in_transit', 'dispatch_authorized' => 'bg-sky-50 text-sky-800 ring-sky-200/80',
        default => 'bg-slate-100 text-slate-700 ring-slate-200/80',
    };
    $dotColor = match(strtolower((string) $status)) {
        'active', 'approved', 'verified', 'completed', 'paid', 'success', 'delivered', 'finalized' => 'bg-emerald-500',
        'pending', 'draft', 'issued', 'under_review', 'warning', 'quarantine', 'quarantined', 'arrived_at_gate' => 'bg-amber-500',
        'inactive', 'suspended', 'rejected', 'failed', 'disputed', 'cancelled', 'danger', 'deactivated', 'superseded' => 'bg-rose-500',
        'info', 'processing', 'dispatched', 'confirmed', 'in_transit', 'dispatch_authorized' => 'bg-sky-500',
        default => 'bg-slate-400',
    };
@endphp

<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-semibold ring-1 ring-inset whitespace-nowrap {{ $classes }}">
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }} shrink-0"></span>
    @endif
    {{ $label }}
</span>
