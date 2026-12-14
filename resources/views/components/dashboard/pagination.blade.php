@props(['paginator'])

@if(method_exists($paginator, 'hasPages') && $paginator->hasPages())
    <div class="text-xs">
        {{ $paginator->withQueryString()->links() }}
    </div>
@endif
