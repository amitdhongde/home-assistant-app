@props([
    'eyebrow' => 'A smarter way to manage your space',
    'title' => 'Your space,',
    'highlight' => 'intelligently connected.',
    'description' => 'Monitor, manage and automate the devices and systems that make your home or facility work for you.',
    'variant' => 'default',
])

<section class="auth-showcase {{ ($variant ?? 'default') === 'login' ? 'auth-showcase--login' : '' }}">
    <div class="auth-showcase__top">
        <x-auth.brand />
        @if ($eyebrow !== '')
            <span class="auth-showcase__eyebrow">{{ $eyebrow }}</span>
        @endif
    </div>

    <div class="auth-showcase__copy">
        @if ($title !== '' || $highlight !== '')
            <h1>{{ $title }} <span>{{ $highlight }}</span></h1>
        @endif
        <p>{{ $description }}</p>
    </div>

    <div class="auth-illustration" aria-hidden="true">
        <svg viewBox="0 0 800 430" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="auth-house-fill" x1="400" y1="145" x2="400" y2="380" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#0B548C" stop-opacity=".48"/>
                    <stop offset="1" stop-color="#061A32" stop-opacity=".88"/>
                </linearGradient>
                <linearGradient id="auth-window-glow" x1="0" y1="0" x2="0" y2="1">
                    <stop stop-color="#FFE9A4"/>
                    <stop offset="1" stop-color="#F6A83D"/>
                </linearGradient>
                <filter id="auth-cyan-glow" x="-60%" y="-60%" width="220%" height="220%">
                    <feGaussianBlur stdDeviation="5" result="blur"/>
                    <feMerge>
                        <feMergeNode in="blur"/>
                        <feMergeNode in="SourceGraphic"/>
                    </feMerge>
                </filter>
                <filter id="auth-soft-glow" x="-80%" y="-80%" width="260%" height="260%">
                    <feGaussianBlur stdDeviation="10"/>
                </filter>
            </defs>

            <!-- Connected capability orbit -->
            <path d="M105 190C137 91 255 35 400 35C545 35 663 91 695 190" stroke="#24BDF1" stroke-opacity=".45" stroke-width="2.5"/>
            <path d="M72 286C95 235 113 215 143 196M728 286C705 235 687 215 657 196" stroke="#24BDF1" stroke-opacity=".34" stroke-width="2.5"/>

            <!-- Home glow and ground -->
            <ellipse cx="400" cy="385" rx="286" ry="15" fill="#009BEA" fill-opacity=".24" filter="url(#auth-soft-glow)"/>
            <path d="M76 385H724" stroke="#159CE9" stroke-width="3" stroke-linecap="round" opacity=".75"/>

            <!-- House -->
            <g filter="url(#auth-cyan-glow)">
                <path d="M207 199 400 76 593 199" stroke="#38C9FF" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M242 178V376H558V178" fill="url(#auth-house-fill)" stroke="#25BDF4" stroke-width="4" stroke-linejoin="round"/>
                <path d="M272 216H345V280H272zM455 216H528V280H455z" fill="#0A2B4A" stroke="#38C9FF" stroke-width="3"/>
                <path d="M281 225H336V272H281zM464 225H519V272H464z" fill="url(#auth-window-glow)" fill-opacity=".95"/>
                <path d="M308 225V272M491 225V272" stroke="#8BDFFF" stroke-width="3"/>
                <path d="M364 376V275C364 265 372 257 382 257H418C428 257 436 265 436 275V376" fill="#082744" stroke="#38C9FF" stroke-width="4"/>
                <path d="M374 281H426V366H374z" fill="#F6B957" fill-opacity=".17"/>
                <path d="M402 317H408" stroke="#F9D68A" stroke-width="4" stroke-linecap="round"/>
                <path d="M489 178V139H525V178" stroke="#38C9FF" stroke-width="4" stroke-linejoin="round"/>
                <path d="M230 376H570" stroke="#4BD2FF" stroke-width="4"/>
            </g>

            <!-- Landscaping -->
            <g stroke="#13B8D9" stroke-width="3" stroke-linecap="round" opacity=".8">
                <path d="M177 376C159 362 160 342 178 334C176 315 197 304 211 319C226 304 250 314 250 334C269 337 276 360 256 376"/>
                <path d="M548 376C532 363 537 342 554 337C551 318 573 307 587 321C606 307 625 323 621 341C640 350 638 367 621 376"/>
                <path d="M199 365V337M218 366V335M573 366V339M594 367V340"/>
            </g>

            <!-- Water -->
            <g filter="url(#auth-cyan-glow)">
                <circle cx="400" cy="390" r="23" fill="#082746" stroke="#34C9FB" stroke-width="3"/>
                <path d="M400 373C390 387 388 391 388 397C388 404 393 409 400 409C407 409 412 404 412 397C412 391 410 387 400 373Z" fill="#10BFF4"/>
            </g>

            <!-- Capability nodes -->
            <g filter="url(#auth-cyan-glow)">
                <!-- Water -->
                <circle cx="187" cy="137" r="39" fill="#082746" stroke="#40CFFF" stroke-width="3"/>
                <path d="M187 111C177 126 171 134 171 145C171 154 178 161 187 161C196 161 203 154 203 145C203 134 197 126 187 111Z" fill="#12BFF4"/>
                <path d="M180 145C180 150 183 153 188 154" stroke="#A5EDFF" stroke-width="2.5" stroke-linecap="round"/>

                <!-- Connectivity -->
                <circle cx="400" cy="54" r="42" fill="#082746" stroke="#40CFFF" stroke-width="3"/>
                <path d="M374 49C389 35 411 35 426 49M382 59C392 50 408 50 418 59M391 69C396 64 404 64 409 69" stroke="#66DDFF" stroke-width="6" stroke-linecap="round"/>
                <circle cx="400" cy="78" r="4" fill="#66DDFF"/>

                <!-- Climate -->
                <circle cx="613" cy="137" r="39" fill="#082746" stroke="#40CFFF" stroke-width="3"/>
                <circle cx="613" cy="137" r="5" fill="#63D8FF"/>
                <path d="M613 132C601 105 594 119 605 135M618 137C645 125 638 111 616 132M613 142C625 169 639 157 619 140M608 137C581 149 589 163 610 142" fill="#45C8F5" stroke="#45C8F5" stroke-width="2"/>

                <!-- Lighting -->
                <circle cx="91" cy="218" r="38" fill="#082746" stroke="#40CFFF" stroke-width="3"/>
                <path d="M91 193C78 193 72 203 76 215C79 223 85 228 85 235H97C97 228 103 223 106 215C110 203 104 193 91 193Z" fill="#FFD45B" stroke="#FFD45B" stroke-width="2"/>
                <path d="M84 240H98M86 246H96" stroke="#FFD45B" stroke-width="3" stroke-linecap="round"/>

                <!-- Access -->
                <circle cx="709" cy="218" r="38" fill="#082746" stroke="#40CFFF" stroke-width="3"/>
                <rect x="693" y="216" width="32" height="26" rx="5" fill="#22C56F" stroke="#48E895" stroke-width="2"/>
                <path d="M699 216V207C699 191 719 191 719 207V216" stroke="#48E895" stroke-width="5"/>
                <circle cx="709" cy="228" r="3" fill="#073B2A"/>
            </g>

            <!-- Security camera and temperature nodes -->
            <g filter="url(#auth-cyan-glow)" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="93" cy="310" r="38" fill="#082746" stroke="#40CFFF" stroke-width="3"/>
                <path d="M93 286V318" stroke="#FF7777" stroke-width="6"/>
                <path d="M87 293V318" stroke="#FF7777" stroke-width="6" stroke-linecap="round"/>
                <circle cx="93" cy="324" r="10" fill="#FF7777"/>
                <path d="M93 292V278" stroke="#FFC4C4" stroke-width="3"/>

                <circle cx="707" cy="310" r="38" fill="#082746" stroke="#40CFFF" stroke-width="3"/>
                <path d="M686 302 720 291C724 290 729 293 729 298V309L695 320C691 321 686 318 686 314V302Z" fill="#9B8CF4" stroke="#C0B8FF" stroke-width="2"/>
                <path d="M696 320 692 332M718 313 721 325" stroke="#C0B8FF" stroke-width="3"/>
            </g>
        </svg>
    </div>

    <div class="auth-feature-rail" aria-label="Platform capabilities">
        <div class="auth-feature">
            <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C12 10 6 16 6 21a10 10 0 0 0 20 0C26 16 20 10 16 3Z" fill="none" stroke="currentColor" stroke-width="2.7"/><path d="M11 22c.5 3 2.5 4.5 5 4.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
            <small>Water<br>Tanks</small>
        </div>
        <div class="auth-feature">
            <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C8 3 5 9 8 15c1 2 3 4 3 7h10c0-3 2-5 3-7 3-6 0-12-8-12Z" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M12 25h8M13 29h6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            <small>Lighting</small>
        </div>
        <div class="auth-feature">
            <svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="3" fill="currentColor"/><path d="M16 13C9 1 4 7 12 15M19 16C31 9 25 4 17 12M16 19C23 31 28 25 20 17M13 16C1 23 7 28 15 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            <small>Climate<br>Control</small>
        </div>
        <div class="auth-feature">
            <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3 27 8v8c0 7-5 11-11 14C10 27 5 23 5 16V8l11-5Z" fill="none" stroke="currentColor" stroke-width="2.5"/><rect x="11" y="14" width="10" height="8" rx="2" stroke="currentColor" stroke-width="2"/><path d="M13 14v-2a3 3 0 0 1 6 0v2" stroke="currentColor" stroke-width="2"/></svg>
            <small>Access<br>Control</small>
        </div>
        <div class="auth-feature">
            <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M4 11 25 5c2-.5 3 1 3 3v8L8 22c-2 .5-4-1-4-3v-8Z" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="m10 21-2 7m15-10 2 6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            <small>Security<br>&amp; Safety</small>
        </div>
        <div class="auth-feature">
            <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M4 27V16h6v11M13 27V9h6v18M22 27V3h6v24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linejoin="round"/></svg>
            <small>Monitoring<br>&amp; Alerts</small>
        </div>
        <div class="auth-feature">
            <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M13 3h6l1 4 3 1 3-2 4 5-3 3v4l3 3-4 5-4-2-3 1-1 4h-6l-1-4-3-1-3 2-4-5 3-3v-4l-3-3 4-5 4 2 3-1 1-4Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="16" cy="16" r="4" stroke="currentColor" stroke-width="2.5"/></svg>
            <small>Automations<br>&amp; Integrations</small>
        </div>
    </div>
</section>
