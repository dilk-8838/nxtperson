@props([
    'id' => 'nxt-tabs',
    'tabs' => [], // [['id' => 'agri', 'label' => 'Agriculture', 'accent' => 'green'], ...]
])

<div id="{{ $id }}" data-nxt-tabs class="space-y-6">
    <!-- Accessible Tab List (progressive enhancement; all panels stay readable if JS is disabled) -->
    <div role="tablist" aria-label="Business vertical problem statements" class="flex flex-wrap gap-2 justify-center">
        @foreach($tabs as $idx => $tab)
            @php
                $accent = $tab['accent'] ?? 'navy';
                $activeClass = match ($accent) {
                    'green' => 'data-[active=true]:bg-[#00875a] data-[active=true]:text-white data-[active=true]:border-[#00875a]',
                    'blue' => 'data-[active=true]:bg-[#1d4ed8] data-[active=true]:text-white data-[active=true]:border-[#1d4ed8]',
                    'orange' => 'data-[active=true]:bg-[#ea580c] data-[active=true]:text-white data-[active=true]:border-[#ea580c]',
                    default => 'data-[active=true]:bg-[#0c365b] data-[active=true]:text-white data-[active=true]:border-[#0c365b]',
                };
            @endphp
            <button type="button"
                    role="tab"
                    id="{{ $id }}-tab-{{ $tab['id'] }}"
                    aria-controls="{{ $id }}-panel-{{ $tab['id'] }}"
                    aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                    tabindex="{{ $idx === 0 ? '0' : '-1' }}"
                    data-tab-target="{{ $id }}-panel-{{ $tab['id'] }}"
                    data-active="{{ $idx === 0 ? 'true' : 'false' }}"
                    class="min-h-[44px] px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold border border-slate-300 bg-white text-slate-700 hover:border-slate-400 transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#0c365b] {{ $activeClass }}">
                {{ $tab['label'] }}
            </button>
        @endforeach
    </div>

    <!-- Panels render visible by default (no-JS fallback); JS hides inactive panels when active -->
    <div class="space-y-8" data-nxt-tab-panels>
        {{ $slot }}
    </div>
</div>

<script>
    (function () {
        const root = document.getElementById(@json($id));
        if (!root || root.dataset.initialized === 'true') return;
        root.dataset.initialized = 'true';

        const tabs = Array.from(root.querySelectorAll('[role="tab"]'));
        const panels = Array.from(root.querySelectorAll('[role="tabpanel"]'));

        function activate(tab, moveFocus) {
            const targetId = tab.getAttribute('data-tab-target');
            tabs.forEach(t => {
                const isActive = t === tab;
                t.setAttribute('aria-selected', isActive ? 'true' : 'false');
                t.setAttribute('tabindex', isActive ? '0' : '-1');
                t.setAttribute('data-active', isActive ? 'true' : 'false');
            });
            panels.forEach(p => {
                p.hidden = p.id !== targetId;
            });
            if (moveFocus) tab.focus();
        }

        if (tabs.length > 0 && panels.length > 0) {
            activate(tabs[0], false);
        }

        tabs.forEach((tab, idx) => {
            tab.addEventListener('click', () => activate(tab, false));
            tab.addEventListener('keydown', (e) => {
                let nextIdx = null;
                if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
                else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
                else if (e.key === 'Home') nextIdx = 0;
                else if (e.key === 'End') nextIdx = tabs.length - 1;
                if (nextIdx !== null) {
                    e.preventDefault();
                    activate(tabs[nextIdx], true);
                }
            });
        });
    })();
</script>
