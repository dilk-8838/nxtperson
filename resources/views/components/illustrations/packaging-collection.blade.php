@props([
    'variant' => 'hero',
    'class' => 'w-full h-auto',
])

@if($variant === 'card')
<svg viewBox="0 0 480 260" fill="none" xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" role="img" aria-label="Food packaging collection with bagasse clamshell, kraft paper bag, takeaway cup and aluminium tray">
    <rect width="480" height="260" fill="#FFF8EE"/>
    <ellipse cx="240" cy="212" rx="190" ry="26" fill="#EFE4D2"/>
    <circle cx="404" cy="64" r="56" fill="#F5E6CF"/>
    <circle cx="68" cy="78" r="44" fill="#EDE7D4"/>
    <!-- Kraft paper carry bag -->
    <path d="M98 118C98 96 116 88 124 88C132 88 150 96 150 118" stroke="#8B5E3C" stroke-width="5" stroke-linecap="round"/>
    <rect x="78" y="114" width="92" height="102" rx="6" fill="#D5AE82" stroke="#9B6E43" stroke-width="1.5"/>
    <path d="M78 114L94 128H154L170 114" fill="#C49A6C"/>
    <rect x="98" y="150" width="52" height="28" rx="4" fill="#FFF8EE" fill-opacity="0.88"/>
    <line x1="108" y1="160" x2="140" y2="160" stroke="#C65D21" stroke-width="3" stroke-linecap="round"/>
    <line x1="112" y1="169" x2="136" y2="169" stroke="#637A46" stroke-width="2.5" stroke-linecap="round"/>
    <!-- Bagasse clamshell takeaway box -->
    <path d="M188 148L244 128L304 148L248 172L188 148Z" fill="#FAF4E8" stroke="#D1C2AA" stroke-width="1.5"/>
    <path d="M188 148V182L248 206V172L188 148Z" fill="#EDE2CE" stroke="#C7B69B" stroke-width="1.5"/>
    <path d="M304 148V182L248 206V172L304 148Z" fill="#DFD1BA" stroke="#C7B69B" stroke-width="1.5"/>
    <path d="M214 146L244 136L278 148" stroke="#C65D21" stroke-opacity="0.65" stroke-width="2" stroke-linecap="round"/>
    <!-- Paper takeaway cup -->
    <path d="M322 104H378L370 202H330L322 104Z" fill="#FFFFFF" stroke="#D4C3A8" stroke-width="1.5"/>
    <path d="M325 138H375L372 170H328L325 138Z" fill="#C65D21" fill-opacity="0.9"/>
    <rect x="316" y="92" width="68" height="14" rx="5" fill="#292524"/>
    <rect x="326" y="84" width="48" height="8" rx="3" fill="#44403C"/>
    <!-- Aluminium foil container -->
    <path d="M372 184H428L422 212H378L372 184Z" fill="#D6D3D1" stroke="#A8A29E" stroke-width="1.5"/>
    <rect x="368" y="178" width="64" height="7" rx="3.5" fill="#E7E5E4" stroke="#A8A29E" stroke-width="1.2"/>
    <line x1="384" y1="186" x2="387" y2="210" stroke="#A8A29E" stroke-opacity="0.7" stroke-width="1.2"/>
    <line x1="400" y1="186" x2="400" y2="210" stroke="#A8A29E" stroke-opacity="0.7" stroke-width="1.2"/>
    <line x1="416" y1="186" x2="413" y2="210" stroke="#A8A29E" stroke-opacity="0.7" stroke-width="1.2"/>
    <!-- Subtle organic accent leaf -->
    <path d="M236 74C254 58 278 60 288 76C272 90 248 88 236 74Z" fill="#637A46" fill-opacity="0.82"/>
    <path d="M236 74C254 74 268 74 282 76" stroke="#FFF8EE" stroke-width="1.5" stroke-linecap="round"/>
</svg>
@else
<svg viewBox="0 0 600 420" fill="none" xmlns="http://www.w3.org/2000/svg" class="{{ $class }}" role="img" aria-label="Commercial food packaging studio composition with kraft bag, sugarcane fibre box, paper cup and aluminium tray">
    <rect width="600" height="420" rx="20" fill="#FFF8EE" stroke="#E5D5BC"/>
    <circle cx="486" cy="96" r="96" fill="#F5E4CA"/>
    <circle cx="102" cy="112" r="78" fill="#EAE6D1"/>
    <!-- Warm studio plinth -->
    <rect x="40" y="318" width="520" height="62" rx="16" fill="#EFE4D2"/>
    <ellipse cx="300" cy="322" rx="236" ry="20" fill="#E3D2B7"/>
    <!-- Tall Kraft Carry Bag -->
    <path d="M126 164C126 124 152 108 168 108C184 108 210 124 210 164" stroke="#8B5E3C" stroke-width="7" stroke-linecap="round"/>
    <rect x="92" y="156" width="152" height="172" rx="8" fill="#D5AE82" stroke="#9B6E43" stroke-width="2"/>
    <path d="M92 156L116 178H220L244 156" fill="#C29666"/>
    <rect x="128" y="216" width="80" height="48" rx="6" fill="#FFF8EE" stroke="#E5D5BC" stroke-width="1.5"/>
    <line x1="142" y1="234" x2="194" y2="234" stroke="#C65D21" stroke-width="4" stroke-linecap="round"/>
    <line x1="148" y1="248" x2="188" y2="248" stroke="#637A46" stroke-width="3" stroke-linecap="round"/>
    <!-- Stack of Bagasse Clamshell Boxes -->
    <g>
        <path d="M236 254L312 224L394 254L318 286L236 254Z" fill="#FAF4E8" stroke="#CEBFA5" stroke-width="1.5"/>
        <path d="M236 254V296L318 328V286L236 254Z" fill="#EAE0CC" stroke="#C4B396" stroke-width="1.5"/>
        <path d="M394 254V296L318 328V286L394 254Z" fill="#DDD0B8" stroke="#C4B396" stroke-width="1.5"/>
        <!-- Upper box lid -->
        <path d="M244 218L312 192L386 218L318 246L244 218Z" fill="#FFFDF8" stroke="#CEBFA5" stroke-width="1.5"/>
        <path d="M244 218V246L318 274V246L244 218Z" fill="#F0E6D3" stroke="#C4B396" stroke-width="1.5"/>
        <path d="M386 218V246L318 274V246L386 218Z" fill="#E3D7C0" stroke="#C4B396" stroke-width="1.5"/>
        <path d="M280 218L312 206L348 218" stroke="#C65D21" stroke-width="2.5" stroke-linecap="round"/>
    </g>
    <!-- Commercial Paper Beverage Cup -->
    <g>
        <path d="M412 132H492L480 296H424L412 132Z" fill="#FFFFFF" stroke="#D4C3A8" stroke-width="2"/>
        <path d="M416 188H488L483 242H421L416 188Z" fill="#C65D21"/>
        <path d="M418 202H486" stroke="#EA8A2F" stroke-width="3"/>
        <rect x="404" y="114" width="96" height="20" rx="6" fill="#292524"/>
        <rect x="418" y="100" width="68" height="14" rx="5" fill="#44403C"/>
        <rect x="438" y="210" width="28" height="12" rx="6" fill="#FFF8EE" fill-opacity="0.9"/>
    </g>
    <!-- Foreground Aluminium Foil Tray -->
    <g>
        <path d="M446 286H532L522 330H456L446 286Z" fill="#D6D3D1" stroke="#A8A29E" stroke-width="2"/>
        <rect x="440" y="276" width="98" height="11" rx="5" fill="#E7E5E4" stroke="#A8A29E" stroke-width="1.5"/>
        <line x1="464" y1="288" x2="468" y2="328" stroke="#A8A29E" stroke-width="1.5"/>
        <line x1="489" y1="288" x2="489" y2="328" stroke="#A8A29E" stroke-width="1.5"/>
        <line x1="514" y1="288" x2="510" y2="328" stroke="#A8A29E" stroke-width="1.5"/>
    </g>
    <!-- Material swatches / olive accent -->
    <path d="M294 94C320 68 358 72 374 96C348 118 310 116 294 94Z" fill="#637A46"/>
    <path d="M296 94C322 94 344 94 366 96" stroke="#FFF8EE" stroke-width="2" stroke-linecap="round"/>
    <rect x="74" y="64" width="128" height="24" rx="12" fill="#FFFFFF" stroke="#E5D5BC"/>
    <circle cx="92" cy="76" r="5" fill="#C65D21"/>
    <rect x="106" y="73" width="76" height="6" rx="3" fill="#292524" fill-opacity="0.72"/>
</svg>
@endif
