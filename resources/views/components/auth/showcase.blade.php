@props([
    'eyebrow' => 'A smarter way to manage your space',
    'title' => 'Your space,',
    'highlight' => 'intelligently connected.',
    'description' => 'Monitor, manage and automate the devices and systems that make your home or facility work for you.',
])

<section class="auth-showcase">
    <div class="auth-showcase__top">
        <x-auth.brand />
        <span class="auth-showcase__eyebrow">{{ $eyebrow }}</span>
    </div>

    <div class="auth-showcase__copy">
        <h1>{{ $title }} <span>{{ $highlight }}</span></h1>
        <p>{{ $description }}</p>
    </div>

    <div class="auth-illustration" aria-hidden="true">
        <svg viewBox="0 0 720 390" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="house-glow" x1="360" y1="95" x2="360" y2="330" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#1D9FE8" stop-opacity=".2"/>
                    <stop offset="1" stop-color="#061C36" stop-opacity=".08"/>
                </linearGradient>
                <filter id="cyan-glow" x="-80%" y="-80%" width="260%" height="260%">
                    <feGaussianBlur stdDeviation="5" result="blur"/>
                    <feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>
                </filter>
            </defs>

            <path d="M116 180C143 81 243 28 360 28C477 28 577 81 604 180" stroke="#1EADEB" stroke-opacity=".35" stroke-width="2" stroke-dasharray="5 8"/>
            <path d="M87 322H633" stroke="#168ED6" stroke-width="3" stroke-linecap="round" opacity=".8"/>

            <g filter="url(#cyan-glow)">
                <path d="M204 188 360 82 516 188" stroke="#3BCBFF" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M230 177V310H490V177" fill="url(#house-glow)" stroke="#31BFF5" stroke-width="4" stroke-linejoin="round"/>
                <path d="M330 310V235H390V310" stroke="#45CCFF" stroke-width="4"/>
                <path d="M260 208H308V252H260zM412 208H460V252H412z" fill="#0B2B4C" stroke="#3BCBFF" stroke-width="3"/>
                <path d="M267 215H301M267 245H301M419 215H453M419 245H453" stroke="#35BDF4" stroke-opacity=".45" stroke-width="2"/>
                <path d="M352 255H368" stroke="#3BCBFF" stroke-width="2"/>
                <path d="M430 177V140H458V177" stroke="#3BCBFF" stroke-width="4"/>
                <path d="M246 310H474" stroke="#3BCBFF" stroke-width="4"/>
            </g>

            <g stroke="#50CFFF" stroke-width="3" filter="url(#cyan-glow)">
                <circle cx="118" cy="181" r="36" fill="#082746"/>
                <path d="M118 158C109 171 106 176 106 184C106 192 111 198 118 198C125 198 130 192 130 184C130 176 127 171 118 158Z" fill="#10BDF4" fill-opacity=".45"/>
                <circle cx="256" cy="61" r="36" fill="#082746"/>
                <path d="M256 43V79M238 61H274M244 49 268 73M268 49 244 73" stroke-linecap="round"/>
                <circle cx="464" cy="61" r="36" fill="#082746"/>
                <path d="M464 43V79M447 53H481M451 68H477" stroke-linecap="round"/>
                <circle cx="602" cy="181" r="36" fill="#082746"/>
                <rect x="590" y="171" width="24" height="20" rx="4"/>
                <path d="M595 171V164C595 154 609 154 609 164V171"/>
            </g>

            <g stroke="#8BDFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M105 293V270M94 281H116M98 270 105 260 112 270"/>
                <path d="M605 293V267M593 279H617M596 267 605 257 614 267"/>
                <path d="M177 291C177 281 185 273 195 273C205 273 213 281 213 291V304H177z"/>
                <path d="M184 273V264H206V273"/>
                <path d="M525 286H563M531 276H557V296H531zM544 276V266"/>
            </g>
            <path d="M105 344C196 332 266 356 360 344C454 332 524 356 615 344" stroke="#0CA7F0" stroke-width="3" opacity=".7"/>
            <path d="M105 359C196 347 266 371 360 359C454 347 524 371 615 359" stroke="#0CA7F0" stroke-width="2" opacity=".28"/>
        </svg>
    </div>

    <div class="auth-feature-rail" aria-label="Platform capabilities">
        <div class="auth-feature"><span aria-hidden="true">◉</span><small>Water<br>Tanks</small></div>
        <div class="auth-feature"><span aria-hidden="true">✦</span><small>Lighting</small></div>
        <div class="auth-feature"><span aria-hidden="true">✣</span><small>Climate<br>Control</small></div>
        <div class="auth-feature"><span aria-hidden="true">♙</span><small>Access<br>Control</small></div>
        <div class="auth-feature"><span aria-hidden="true">▣</span><small>Security<br>&amp; Safety</small></div>
        <div class="auth-feature"><span aria-hidden="true">▥</span><small>Monitoring<br>&amp; Alerts</small></div>
        <div class="auth-feature"><span aria-hidden="true">⚙</span><small>Automations<br>&amp; Integrations</small></div>
    </div>
</section>
