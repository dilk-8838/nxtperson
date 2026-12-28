@props([
    'variant' => 'hero',
    'class' => 'w-full h-auto',
])

@if($variant === 'card')
<svg viewBox="0 0 480 260" fill="none" xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" role="img" aria-label="Enterprise IT systems, cloud infrastructure and security illustration">
    <rect width="480" height="260" fill="#071426"/>
    <defs>
        <pattern id="itCardGrid" width="28" height="28" patternUnits="userSpaceOnUse">
            <path d="M28 0H0V28" stroke="#1E3A6E" stroke-opacity="0.45" stroke-width="1"/>
        </pattern>
        <radialGradient id="itCardGlow" cx="72%" cy="28%" r="55%">
            <stop offset="0%" stop-color="#06B6D4" stop-opacity="0.28"/>
            <stop offset="55%" stop-color="#2563EB" stop-opacity="0.14"/>
            <stop offset="100%" stop-color="#071426" stop-opacity="0"/>
        </radialGradient>
    </defs>
    <rect width="480" height="260" fill="url(#itCardGrid)"/>
    <rect width="480" height="260" fill="url(#itCardGlow)"/>
    <!-- Back architectural pane -->
    <rect x="74" y="42" width="290" height="176" rx="12" fill="#0D2246" stroke="#1D4ED8" stroke-opacity="0.55"/>
    <rect x="74" y="42" width="290" height="28" rx="12" fill="#102A56"/>
    <circle cx="92" cy="56" r="3.5" fill="#06B6D4" fill-opacity="0.85"/>
    <circle cx="104" cy="56" r="3.5" fill="#60A5FA" fill-opacity="0.6"/>
    <circle cx="116" cy="56" r="3.5" fill="#94A3B8" fill-opacity="0.4"/>
    <rect x="136" y="51" width="128" height="10" rx="5" fill="#1E3A6E"/>
    <!-- Sidebar modules -->
    <rect x="90" y="84" width="60" height="10" rx="3" fill="#2563EB" fill-opacity="0.7"/>
    <rect x="90" y="102" width="48" height="8" rx="3" fill="#1E3A6E"/>
    <rect x="90" y="118" width="54" height="8" rx="3" fill="#1E3A6E"/>
    <rect x="90" y="134" width="44" height="8" rx="3" fill="#1E3A6E"/>
    <rect x="90" y="150" width="52" height="8" rx="3" fill="#1E3A6E"/>
    <!-- Analytics bars -->
    <rect x="166" y="84" width="180" height="68" rx="8" fill="#071426" stroke="#1E3A6E"/>
    <rect x="184" y="124" width="14" height="16" rx="2" fill="#1D4ED8"/>
    <rect x="208" y="114" width="14" height="26" rx="2" fill="#2563EB"/>
    <rect x="232" y="104" width="14" height="36" rx="2" fill="#3B82F6"/>
    <rect x="256" y="110" width="14" height="30" rx="2" fill="#06B6D4"/>
    <rect x="280" y="96" width="14" height="44" rx="2" fill="#22D3EE"/>
    <rect x="304" y="100" width="14" height="40" rx="2" fill="#2563EB"/>
    <!-- Status row -->
    <rect x="166" y="164" width="84" height="38" rx="7" fill="#0B1E3D" stroke="#1E3A6E"/>
    <rect x="178" y="176" width="38" height="6" rx="3" fill="#06B6D4"/>
    <rect x="178" y="187" width="56" height="5" rx="2.5" fill="#334E7D"/>
    <rect x="262" y="164" width="84" height="38" rx="7" fill="#0B1E3D" stroke="#1E3A6E"/>
    <rect x="274" y="176" width="44" height="6" rx="3" fill="#60A5FA"/>
    <rect x="274" y="187" width="52" height="5" rx="2.5" fill="#334E7D"/>
    <!-- Floating network nodes -->
    <path d="M364 110H402V78" stroke="#06B6D4" stroke-opacity="0.7" stroke-width="1.5" stroke-dasharray="4 4"/>
    <path d="M364 166H412V194" stroke="#3B82F6" stroke-opacity="0.7" stroke-width="1.5"/>
    <rect x="380" y="54" width="56" height="36" rx="8" fill="#102A56" stroke="#06B6D4" stroke-opacity="0.8"/>
    <path d="M398 72L405 79L419 65" stroke="#22D3EE" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
    <rect x="384" y="178" width="60" height="36" rx="8" fill="#102A56" stroke="#2563EB" stroke-opacity="0.85"/>
    <circle cx="404" cy="196" r="6" stroke="#60A5FA" stroke-width="2"/>
    <circle cx="424" cy="196" r="6" fill="#06B6D4" fill-opacity="0.85"/>
    <!-- Left hardware edge node -->
    <rect x="28" y="106" width="32" height="56" rx="6" fill="#102A56" stroke="#3B82F6" stroke-opacity="0.65"/>
    <rect x="36" y="118" width="16" height="3" rx="1.5" fill="#06B6D4"/>
    <rect x="36" y="128" width="16" height="3" rx="1.5" fill="#60A5FA"/>
    <rect x="36" y="138" width="10" height="3" rx="1.5" fill="#94A3B8"/>
    <line x1="60" y1="134" x2="74" y2="134" stroke="#06B6D4" stroke-width="1.5"/>
</svg>
@else
<svg viewBox="0 0 600 420" fill="none" xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" role="img" aria-label="Integrated enterprise IT architecture including ERP, web platforms, cloud hosting and security hardware">
    <defs>
        <pattern id="itHeroGrid" width="32" height="32" patternUnits="userSpaceOnUse">
            <path d="M32 0H0V32" stroke="#1E3A6E" stroke-opacity="0.4" stroke-width="1"/>
        </pattern>
        <linearGradient id="itScreenGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#102A56"/>
            <stop offset="100%" stop-color="#0A1B38"/>
        </linearGradient>
    </defs>
    <rect width="600" height="420" rx="20" fill="#071426" stroke="#1E3A6E"/>
    <rect width="600" height="420" rx="20" fill="url(#itHeroGrid)"/>
    <!-- Ambient restrained glow -->
    <circle cx="485" cy="84" r="110" fill="#06B6D4" fill-opacity="0.14"/>
    <circle cx="118" cy="340" r="120" fill="#2563EB" fill-opacity="0.16"/>
    <!-- Central Enterprise Console -->
    <rect x="110" y="72" width="340" height="236" rx="14" fill="url(#itScreenGrad)" stroke="#2563EB" stroke-opacity="0.55" stroke-width="1.5"/>
    <rect x="110" y="72" width="340" height="34" rx="14" fill="#0F254C"/>
    <circle cx="132" cy="89" r="4" fill="#06B6D4"/>
    <circle cx="146" cy="89" r="4" fill="#3B82F6"/>
    <circle cx="160" cy="89" r="4" fill="#64748B"/>
    <rect x="184" y="83" width="150" height="12" rx="6" fill="#1E3A6E"/>
    <rect x="394" y="83" width="38" height="12" rx="6" fill="#06B6D4" fill-opacity="0.28" stroke="#06B6D4" stroke-opacity="0.6"/>
    <!-- Console left nav -->
    <rect x="128" y="124" width="66" height="12" rx="4" fill="#2563EB"/>
    <rect x="128" y="146" width="58" height="9" rx="3" fill="#1E3A6E"/>
    <rect x="128" y="164" width="62" height="9" rx="3" fill="#1E3A6E"/>
    <rect x="128" y="182" width="52" height="9" rx="3" fill="#1E3A6E"/>
    <rect x="128" y="200" width="60" height="9" rx="3" fill="#1E3A6E"/>
    <rect x="128" y="218" width="48" height="9" rx="3" fill="#1E3A6E"/>
    <!-- Console chart card -->
    <rect x="210" y="124" width="222" height="98" rx="10" fill="#071426" stroke="#1E3A6E"/>
    <rect x="226" y="138" width="76" height="8" rx="4" fill="#93C5FD" fill-opacity="0.8"/>
    <path d="M226 198L264 176L302 184L340 158L378 166L414 146" stroke="#06B6D4" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="M226 204L264 188L302 194L340 176L378 182L414 168" stroke="#2563EB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="4 4"/>
    <circle cx="340" cy="158" r="4" fill="#22D3EE"/>
    <circle cx="414" cy="146" r="4" fill="#22D3EE"/>
    <!-- Console lower modules -->
    <rect x="210" y="236" width="104" height="54" rx="9" fill="#0B1F40" stroke="#1E3A6E"/>
    <rect x="224" y="250" width="42" height="7" rx="3.5" fill="#60A5FA"/>
    <rect x="224" y="264" width="72" height="6" rx="3" fill="#2A467A"/>
    <rect x="224" y="275" width="52" height="6" rx="3" fill="#1E3A6E"/>
    <rect x="328" y="236" width="104" height="54" rx="9" fill="#0B1F40" stroke="#1E3A6E"/>
    <rect x="342" y="250" width="48" height="7" rx="3.5" fill="#06B6D4"/>
    <rect x="342" y="264" width="68" height="6" rx="3" fill="#2A467A"/>
    <rect x="342" y="275" width="56" height="6" rx="3" fill="#1E3A6E"/>
    <!-- Connection lines -->
    <path d="M450 144H504V112" stroke="#06B6D4" stroke-opacity="0.75" stroke-width="1.6"/>
    <path d="M450 236H508V270" stroke="#3B82F6" stroke-opacity="0.75" stroke-width="1.6"/>
    <path d="M110 184H68V232" stroke="#3B82F6" stroke-opacity="0.75" stroke-width="1.6"/>
    <path d="M280 308V346" stroke="#06B6D4" stroke-opacity="0.7" stroke-width="1.6" stroke-dasharray="4 4"/>
    <!-- Floating Cloud Node (top right) -->
    <rect x="462" y="54" width="96" height="58" rx="12" fill="#102A56" stroke="#06B6D4" stroke-opacity="0.8"/>
    <path d="M494 86H526C531 86 535 82 535 77C535 72.5 531.6 68.8 527.2 68.2C525.6 62.9 520.7 59 515 59C508.5 59 503.1 63.9 502.3 70.2C497.6 70.8 494 74.8 494 79.6C494 83.2 496.8 86 494 86Z" stroke="#22D3EE" stroke-width="2" fill="none"/>
    <rect x="486" y="96" width="48" height="5" rx="2.5" fill="#60A5FA" fill-opacity="0.7"/>
    <!-- Floating Security / Firewall Node (bottom right) -->
    <rect x="466" y="270" width="98" height="66" rx="12" fill="#102A56" stroke="#2563EB" stroke-opacity="0.85"/>
    <path d="M515 284L532 291V305C532 315 524.5 322 515 325C505.5 322 498 315 498 305V291L515 284Z" stroke="#22D3EE" stroke-width="2" fill="#071426"/>
    <path d="M509 304L513.5 308.5L522 299.5" stroke="#22D3EE" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    <!-- Left Hardware / POS / CCTV Node -->
    <rect x="36" y="232" width="76" height="86" rx="12" fill="#102A56" stroke="#3B82F6" stroke-opacity="0.8"/>
    <rect x="52" y="248" width="44" height="28" rx="4" fill="#071426" stroke="#06B6D4" stroke-opacity="0.7"/>
    <circle cx="74" cy="262" r="6" stroke="#22D3EE" stroke-width="1.8"/>
    <rect x="52" y="286" width="44" height="6" rx="3" fill="#2563EB"/>
    <rect x="52" y="298" width="32" height="5" rx="2.5" fill="#60A5FA" fill-opacity="0.6"/>
    <!-- Bottom Server Stack -->
    <rect x="190" y="346" width="180" height="44" rx="10" fill="#102A56" stroke="#1D4ED8" stroke-opacity="0.8"/>
    <circle cx="212" cy="368" r="4" fill="#22D3EE"/>
    <circle cx="226" cy="368" r="4" fill="#60A5FA"/>
    <rect x="242" y="363" width="106" height="10" rx="5" fill="#071426" stroke="#1E3A6E"/>
    <rect x="246" y="366" width="62" height="4" rx="2" fill="#06B6D4"/>
</svg>
@endif
