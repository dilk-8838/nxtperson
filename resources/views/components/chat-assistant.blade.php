{{-- Website chat assistant. Answers come from App\Services\ChatAssistant; nothing is stored on the server. --}}
<div id="nxt-chat" data-url="{{ route('assistant.reply') }}" data-locale="{{ app()->getLocale() }}" class="print:hidden">
    <section id="nxt-chat-panel" role="dialog" aria-labelledby="nxt-chat-title" hidden
             class="fixed z-50 right-4 bottom-36 lg:bottom-24 w-[calc(100vw-2rem)] max-w-sm h-[min(32rem,calc(100dvh-11rem))] flex-col bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden">
        <header class="flex items-center gap-3 px-4 py-3 bg-[#0c365b] text-white">
            <span class="h-9 w-9 rounded-full bg-white/15 flex items-center justify-center shrink-0"><x-icon name="sprout" class="nxi-plain w-5 h-5" /></span>
            <div class="min-w-0 flex-1">
                <h2 id="nxt-chat-title" class="text-sm font-extrabold truncate">{{ __('assistant.title') }}</h2>
                <p class="text-[11px] text-slate-200 truncate">{{ __('assistant.subtitle') }}</p>
            </div>
            <button type="button" data-chat-toggle aria-label="{{ __('assistant.close') }}" class="h-9 w-9 rounded-lg hover:bg-white/10 text-xl font-bold cursor-pointer">×</button>
        </header>

        <div id="nxt-chat-log" role="log" aria-live="polite" tabindex="0" class="flex-1 min-h-0 overflow-y-auto p-4 space-y-3 bg-[#f8fafc] text-sm">
            <p class="w-fit max-w-[85%] px-3.5 py-2.5 rounded-2xl rounded-bl-sm bg-white border border-slate-200 text-slate-800">{{ __('assistant.welcome') }}</p>
            <div id="nxt-chat-suggestions" class="flex flex-wrap gap-2">
                @foreach(config('assistant.suggestions') as $topic)
                    <button type="button" data-chat-ask class="px-3 py-1.5 rounded-full border border-[#15803d]/40 bg-white text-[#14532d] text-xs font-bold hover:bg-[#eaf4e8] cursor-pointer">{{ __("assistant.topics.{$topic}.q") }}</button>
                @endforeach
            </div>
        </div>

        <form id="nxt-chat-form" class="flex items-center gap-2 p-3 border-t border-slate-200">
            <input id="nxt-chat-input" type="text" maxlength="500" required autocomplete="off" aria-label="{{ __('assistant.placeholder') }}" placeholder="{{ __('assistant.placeholder') }}"
                   class="flex-1 min-w-0 h-11 px-3.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-900">
            <button type="submit" class="h-11 px-4 rounded-xl bg-[#14532d] hover:bg-[#0f3f22] text-white text-sm font-bold disabled:opacity-60 cursor-pointer">{{ __('assistant.send') }}</button>
        </form>
        <p class="px-4 pb-3 text-[11px] leading-snug text-slate-600">{{ __('assistant.notice') }}@if(\App\Services\ChatAssistant::usesAi()) {{ __('assistant.notice_ai') }}@endif</p>
    </section>

    <button type="button" id="nxt-chat-open" data-chat-toggle aria-expanded="false" aria-controls="nxt-chat-panel" aria-label="{{ __('assistant.open') }}"
            class="fixed z-40 right-4 bottom-20 lg:bottom-6 h-14 w-14 rounded-full bg-[#14532d] hover:bg-[#0f3f22] text-white shadow-xl ring-4 ring-white/70 flex items-center justify-center cursor-pointer">
        <x-icon name="message" class="nxi-plain w-6 h-6" />
    </button>
</div>

<script>
    (() => {
        const root = document.getElementById('nxt-chat'), panel = document.getElementById('nxt-chat-panel'), opener = document.getElementById('nxt-chat-open'),
            log = document.getElementById('nxt-chat-log'), form = document.getElementById('nxt-chat-form'), input = document.getElementById('nxt-chat-input'),
            send = form.querySelector('button'), key = 'nxt-chat-' + root.dataset.locale;
        let turns = [];
        try { turns = JSON.parse(sessionStorage.getItem(key)) || []; } catch {}

        const bubble = (role, text, link) => {
            const p = document.createElement('p');
            p.className = 'w-fit max-w-[85%] px-3.5 py-2.5 rounded-2xl whitespace-pre-line break-words ' + (role === 'user' ? 'ml-auto rounded-br-sm bg-[#14532d] text-white' : 'rounded-bl-sm bg-white border border-slate-200 text-slate-800');
            p.textContent = text;
            if (link) {
                const a = document.createElement('a');
                a.href = link.url;
                a.textContent = link.label + ' →';
                a.className = 'block mt-2 font-bold text-[#007a51] hover:underline';
                p.append(a);
            }
            log.append(p);
            log.scrollTop = log.scrollHeight;
            return p;
        };
        turns.forEach(t => bubble(t.role, t.content, t.link));

        const toggle = () => {
            const open = panel.hidden;
            panel.hidden = !open;
            panel.classList.toggle('flex', open);
            opener.setAttribute('aria-expanded', open);
            (open ? input : opener).focus();
            if (turns.length) log.scrollTop = log.scrollHeight;
        };
        root.querySelectorAll('[data-chat-toggle]').forEach(b => b.addEventListener('click', toggle));
        panel.addEventListener('keydown', e => e.key === 'Escape' && toggle());

        const ask = async text => {
            if (send.disabled) return;
            send.disabled = true;
            bubble('user', text);
            const wait = bubble('assistant', @json(__('assistant.typing')));
            const messages = [...turns, { role: 'user', content: text }].slice(-7).map(({ role, content }) => ({ role, content }));
            try {
                const response = await fetch(root.dataset.url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ messages }),
                });
                if (!response.ok) throw new Error(response.status);
                const answer = await response.json();
                wait.remove();
                bubble('assistant', answer.text, answer.link);
                turns = [...turns, { role: 'user', content: text }, { role: 'assistant', content: answer.text.slice(0, 1500), link: answer.link }].slice(-20);
                try { sessionStorage.setItem(key, JSON.stringify(turns)); } catch {}
            } catch {
                wait.remove();
                bubble('assistant', @json(__('assistant.error')));
            }
            send.disabled = false;
        };
        form.addEventListener('submit', e => { e.preventDefault(); const text = input.value.trim(); if (text) { input.value = ''; ask(text); } });
        root.querySelectorAll('[data-chat-ask]').forEach(b => b.addEventListener('click', () => ask(b.textContent)));
    })();
</script>
