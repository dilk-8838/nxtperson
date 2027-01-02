{{-- Jumps to the sections of a long page and stays at the top while scrolling. Items: section id => label. --}}
@props(['items'])
<nav aria-label="{{ __('sections.aria') }}" class="sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-slate-200 print:hidden">
    <div class="agri-container">
        <ul data-nxt-elastic-x class="nxt-elastic-x flex items-center justify-center-safe gap-6 overflow-x-auto py-3.5 text-xs sm:text-sm font-semibold text-slate-600 whitespace-nowrap">
            @foreach($items as $id => $label)
                <li><a href="#{{ $id }}" class="hover:text-[#0c365b] transition-colors">{{ $label }}</a></li>
            @endforeach
        </ul>
    </div>
</nav>
