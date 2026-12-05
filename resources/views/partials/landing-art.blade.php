{{-- Landing illustrations drawn in SVG with brand tokens only (no new hex values, no stock icons): hero (folder with
     scholarship letters fanning out and a paper plane), find (cards under a magnifier, "5" counter), prepare (one
     document whose essay blocks are reused by three mini documents) and practice (interview bubbles, microphone and
     rising steps with a flag). Decorative only: aria-hidden. Usage: @include('partials.landing-art', ['art' => 'hero']).
     Gradient ids carry the art name so several drawings can live on one page. --}}
@php
    $art = $art ?? 'hero';
    $id = 'sk-art-'.$art;
@endphp

<svg
    @class(['h-auto w-full overflow-visible', $class ?? ''])
    viewBox="{{ $art === 'hero' ? '0 0 480 420' : '0 0 420 340' }}"
    fill="none"
    aria-hidden="true"
    focusable="false"
>
    <defs>
        <linearGradient id="{{ $id }}-sun" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color: var(--color-brand-amber)" />
            <stop offset="0.5" style="stop-color: var(--color-brand-gold)" />
            <stop offset="1" style="stop-color: var(--color-brand-orange)" />
        </linearGradient>
        <linearGradient id="{{ $id }}-ocean" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color: var(--color-brand-teal-light)" />
            <stop offset="0.45" style="stop-color: var(--color-brand-teal)" />
            <stop offset="1" style="stop-color: var(--color-brand-teal-deep)" />
        </linearGradient>
        <linearGradient id="{{ $id }}-leaf" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" style="stop-color: var(--color-brand-teal-light)" />
            <stop offset="1" style="stop-color: var(--color-leaf)" />
        </linearGradient>
        <linearGradient id="{{ $id }}-coral" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color: var(--color-brand-orange)" />
            <stop offset="1" style="stop-color: var(--color-coral)" />
        </linearGradient>
        <linearGradient id="{{ $id }}-wash" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color: var(--color-brand-amber-soft)" />
            <stop offset="1" style="stop-color: var(--color-brand-peach-soft)" />
        </linearGradient>
        <linearGradient id="{{ $id }}-mist" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color: var(--color-brand-teal-soft)" />
            <stop offset="1" style="stop-color: var(--color-brand-mint-soft)" />
        </linearGradient>
    </defs>

    @switch($art)
        @case('hero')
            {{-- Soft blob behind everything (deep background parallax). --}}
            <g x-data x-parallax="-10">
                <path d="M86 128C112 58 196 28 270 40c86 14 160 66 170 150 10 86-38 168-128 196-92 28-196 8-240-64C36 262 60 196 86 128Z" fill="url(#{{ $id }}-wash)" />
            </g>

            {{-- Folder back and tab. --}}
            <g x-data x-parallax="4">
                <rect x="104" y="206" width="272" height="176" rx="30" style="fill: var(--color-brand-teal-deep)" />
                <rect x="114" y="188" width="116" height="44" rx="16" style="fill: var(--color-brand-teal-deep)" />
            </g>

            {{-- Three scholarship letters fanning out independently with midground parallax. --}}
            <g x-data x-parallax="10">
                @foreach ([[-16, 'coral', 'sk-fan-l'], [16, 'leaf', 'sk-fan-r'], [0, 'ocean', 'sk-fan-c']] as [$angle, $tone, $fanClass])
                    <g class="{{ $fanClass }}">
                        <g transform="rotate({{ $angle }} 240 300) {{ $angle === 0 ? 'translate(0 -16)' : '' }}">
                            <rect x="165" y="70" width="150" height="196" rx="22" fill="white" style="stroke: var(--color-brand-line)" stroke-width="2" />
                            <path d="M165 92a22 22 0 0 1 22-22h106a22 22 0 0 1 22 22v20H165Z" fill="url(#{{ $id }}-{{ $tone === 'leaf' ? 'leaf' : ($tone === 'coral' ? 'coral' : 'ocean') }})" />
                            <rect x="185" y="132" width="110" height="10" rx="5" style="fill: var(--color-brand-cream-deep)" />
                            <rect x="185" y="152" width="84" height="10" rx="5" style="fill: var(--color-brand-cream-deep)" />
                            <rect x="185" y="172" width="98" height="10" rx="5" style="fill: var(--color-brand-cream-deep)" />
                            <circle cx="291" cy="236" r="16" style="fill: var(--color-leaf)" />
                            <path d="m283 236 6 6 11-12" stroke="white" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" />
                        </g>
                    </g>
                @endforeach
            </g>

            {{-- Folder front with a gold star sticker. --}}
            <g x-data x-parallax="12">
                <rect x="92" y="246" width="296" height="150" rx="30" fill="url(#{{ $id }}-ocean)" />
                <rect x="112" y="262" width="120" height="10" rx="5" fill="white" opacity="0.28" />
                <circle cx="240" cy="320" r="34" fill="url(#{{ $id }}-sun)" />
                <polygon points="240.0,300.0 245.3,312.7 259.0,313.8 248.6,322.8 251.8,336.2 240.0,329.0 228.2,336.2 231.4,322.8 221.0,313.8 234.7,312.7" fill="white" />
            </g>

            {{-- Graduation cap floating at the folder corner (foreground parallax). --}}
            <g x-data x-parallax="20">
                <g class="sk-cap-bob" transform="translate(-6 0)">
                    <path d="M96 252v22c0 10 64 10 64 0v-22" style="fill: var(--color-navy-dark)" />
                    <polygon points="68,240 128,212 188,240 128,268" style="fill: var(--color-brand-charcoal)" />
                    <path d="M128 240 176 252v30" style="stroke: var(--color-brand-gold)" stroke-width="4" stroke-linecap="round" fill="none" />
                    <circle cx="176" cy="287" r="7" style="fill: var(--color-brand-gold)" />
                </g>
            </g>

            {{-- Paper plane gliding with its dashed trail (foreground parallax). --}}
            <g x-data x-parallax="24">
                <g class="sk-plane-glide">
                    <path d="M300 128C270 118 262 80 226 66" style="stroke: var(--color-brand-teal-light)" stroke-width="3.5" stroke-dasharray="2 10" stroke-linecap="round" />
                    <path d="M330 92 452 40 404 122Z" fill="url(#{{ $id }}-sun)" />
                    <path d="M388 100 452 40 372 122Z" style="fill: var(--color-brand-gold-edge)" opacity="0.75" />
                </g>
            </g>

            {{-- Twinkling sparkles. --}}
            <g x-data x-parallax="16">
                <path class="sk-sparkle-twinkle" style="--tw-delay: 0s; fill: var(--color-brand-gold)" d="M80 96 Q80 110 94 110 Q80 110 80 124 Q80 110 66 110 Q80 110 80 96Z" />
                <path class="sk-sparkle-twinkle" style="--tw-delay: 0.9s; fill: var(--color-coral)" d="M420 180 Q420 190 430 190 Q420 190 420 200 Q420 190 410 190 Q420 190 420 180Z" />
                <path class="sk-sparkle-twinkle" style="--tw-delay: 1.6s; fill: var(--color-brand-teal-light)" d="M62 321 Q62 330 71 330 Q62 330 62 339 Q62 330 53 330 Q62 330 62 321Z" />
                <path class="sk-sparkle-twinkle" style="--tw-delay: 2.3s; fill: var(--color-brand-orange)" d="M432 318 Q432 330 444 330 Q432 330 432 342 Q432 330 420 330 Q432 330 432 318Z" />
            </g>
            @break

        @case('find')
            <g x-data x-parallax="-8">
                <path d="M60 110C80 46 160 18 236 26c84 9 150 60 156 136 6 78-50 140-130 156-86 18-180-8-206-78-14-38-8-86 4-130Z" fill="url(#{{ $id }}-mist)" />
            </g>

            {{-- A stack of scholarship cards, each with a "cocok" pill. --}}
            <g x-data x-parallax="8">
                @foreach ([[96, 196, 'coral'], [82, 142, 'sun'], [68, 88, 'ocean']] as $index => [$x, $y, $tone])
                    <g transform="translate({{ $index * 6 }} 0)">
                        <rect x="{{ $x }}" y="{{ $y }}" width="210" height="76" rx="20" fill="white" style="stroke: var(--color-brand-line)" stroke-width="2" />
                        <rect x="{{ $x + 14 }}" y="{{ $y + 14 }}" width="48" height="48" rx="14" fill="url(#{{ $id }}-{{ $tone }})" />
                        <rect x="{{ $x + 76 }}" y="{{ $y + 20 }}" width="96" height="10" rx="5" style="fill: var(--color-brand-charcoal)" opacity="0.85" />
                        <rect x="{{ $x + 76 }}" y="{{ $y + 40 }}" width="60" height="16" rx="8" style="fill: var(--color-leaf-soft)" />
                        <circle cx="{{ $x + 86 }}" cy="{{ $y + 48 }}" r="4" style="fill: var(--color-leaf)" />
                    </g>
                @endforeach
            </g>

            {{-- Magnifier (foreground parallax). --}}
            <g x-data x-parallax="18">
                <g class="sk-bob">
                    <rect x="316" y="214" width="22" height="78" rx="11" transform="rotate(-40 327 253)" style="fill: var(--color-brand-charcoal)" />
                    <circle cx="290" cy="170" r="58" fill="white" fill-opacity="0.45" style="stroke: var(--color-brand-teal-deep)" stroke-width="14" />
                    <path d="M258 146a40 40 0 0 1 30-18" stroke="white" stroke-width="7" stroke-linecap="round" />
                </g>
            </g>

            {{-- "Up to 5" counter badge. --}}
            <g x-data x-parallax="22">
                <g class="sk-bob sk-bob--slow">
                    <circle cx="350" cy="64" r="34" fill="url(#{{ $id }}-sun)" />
                    <text x="350" y="77" text-anchor="middle" font-family="Nunito, ui-rounded, sans-serif" font-weight="900" font-size="36" style="fill: var(--color-brand-charcoal)">5</text>
                </g>
            </g>
            <path class="sk-sparkle-twinkle" style="--tw-delay: 0.4s; fill: var(--color-brand-gold)" d="M60 58 Q60 70 72 70 Q60 70 60 82 Q60 70 48 70 Q60 70 60 58Z" />
            <path class="sk-sparkle-twinkle" style="--tw-delay: 1.5s; fill: var(--color-coral)" d="M370 270 Q370 280 380 280 Q370 280 370 290 Q370 280 360 280 Q370 280 370 270Z" />
            @break

        @case('prepare')
            <g x-data x-parallax="-8">
                <path d="M54 120C70 54 150 20 230 26c86 6 156 54 164 132 8 80-46 146-128 162-88 18-186-12-210-86-12-36-14-74-2-114Z" fill="url(#{{ $id }}-wash)" />
            </g>

            {{-- One main document built from the six essay blocks. --}}
            <g x-data x-parallax="8">
                <g transform="rotate(-4 160 180)">
                    <rect x="70" y="50" width="180" height="240" rx="24" fill="white" style="stroke: var(--color-brand-line)" stroke-width="2" />
                    @foreach ([[8, 'tangerine'], [16, 'coral'], [26, 'honey'], [26, 'leaf'], [30, 'sky'], [12, 'navy']] as $index => [$width, $color])
                        <rect x="90" y="{{ 80 + $index * 30 }}" width="{{ 40 + $width * 3.4 }}" height="16" rx="8" style="fill: var(--color-{{ $color }})" />
                    @endforeach
                </g>
            </g>

            {{-- The same blocks reused by three smaller documents. --}}
            <g x-data x-parallax="14">
                @foreach ([[290, 46, 'ocean'], [300, 136, 'coral'], [290, 226, 'leaf']] as [$x, $y, $tone])
                    <path d="M254 {{ 120 + ($y - 46) * 0.7 }}C270 {{ 120 + ($y - 46) * 0.7 }} 272 {{ $y + 34 }} {{ $x - 6 }} {{ $y + 34 }}" style="stroke: var(--color-brand-teal-light)" stroke-width="3" stroke-dasharray="2 8" stroke-linecap="round" />
                    <g class="sk-bob {{ $tone === 'coral' ? 'sk-bob--slow' : '' }}">
                        <rect x="{{ $x }}" y="{{ $y }}" width="84" height="68" rx="16" fill="white" style="stroke: var(--color-brand-line)" stroke-width="2" />
                        <rect x="{{ $x }}" y="{{ $y }}" width="84" height="18" rx="9" fill="url(#{{ $id }}-{{ $tone }})" />
                        <rect x="{{ $x + 12 }}" y="{{ $y + 30 }}" width="44" height="8" rx="4" style="fill: var(--color-brand-cream-deep)" />
                        <rect x="{{ $x + 12 }}" y="{{ $y + 46 }}" width="58" height="8" rx="4" style="fill: var(--color-brand-cream-deep)" />
                    </g>
                @endforeach
            </g>

            {{-- Pencil (foreground parallax). --}}
            <g x-data x-parallax="20">
                <g class="sk-cap-bob" transform="rotate(38 220 270)">
                    <rect x="160" y="258" width="120" height="26" rx="8" fill="url(#{{ $id }}-sun)" />
                    <rect x="160" y="258" width="22" height="26" rx="6" style="fill: var(--color-coral)" />
                    <path d="M280 258l26 13-26 13Z" style="fill: var(--color-brand-peach)" />
                    <path d="M298 267l8 4-8 4Z" style="fill: var(--color-brand-charcoal)" />
                </g>
            </g>
            @break

        @case('practice')
            <g x-data x-parallax="-8">
                <path d="M50 130C62 60 140 22 222 26c90 4 160 56 168 136 8 82-52 144-134 158-90 16-182-14-204-90-10-34-8-64-2-100Z" fill="url(#{{ $id }}-mist)" />
            </g>

            {{-- Interview bubbles: the question (white) and your answer (teal). --}}
            <g x-data x-parallax="12">
                <g class="sk-bob sk-bob--slow">
                    <path d="M60 58h150a22 22 0 0 1 22 22v50a22 22 0 0 1-22 22H104l-24 20v-20H60a22 22 0 0 1-22-22V80a22 22 0 0 1 22-22Z" fill="white" style="stroke: var(--color-brand-line)" stroke-width="2" />
                    <rect x="60" y="88" width="120" height="10" rx="5" style="fill: var(--color-brand-cream-deep)" />
                    <rect x="60" y="110" width="84" height="10" rx="5" style="fill: var(--color-brand-cream-deep)" />
                </g>
                <g class="sk-bob">
                    <path d="M196 156h128a22 22 0 0 1 22 22v44a22 22 0 0 1-22 22h-12v20l-24-20h-92a22 22 0 0 1-22-22v-44a22 22 0 0 1 22-22Z" fill="url(#{{ $id }}-ocean)" />
                    <circle cx="230" cy="200" r="7" fill="white" />
                    <circle cx="256" cy="200" r="7" fill="white" opacity="0.8" />
                    <circle cx="282" cy="200" r="7" fill="white" opacity="0.6" />
                </g>
            </g>

            {{-- Microphone (foreground parallax). --}}
            <g x-data x-parallax="18">
                <rect x="96" y="180" width="56" height="84" rx="28" fill="url(#{{ $id }}-sun)" />
                <path d="M110 206h28M110 222h28M110 238h28" style="stroke: var(--color-brand-gold-edge)" stroke-width="4" stroke-linecap="round" />
                <path d="M84 236c0 26 18 42 40 42s40-16 40-42" style="stroke: var(--color-brand-charcoal)" stroke-width="7" stroke-linecap="round" fill="none" />
                <path d="M124 278v26M100 306h48" style="stroke: var(--color-brand-charcoal)" stroke-width="7" stroke-linecap="round" />
            </g>

            {{-- Rising steps with a waving flag on top. --}}
            <g x-data x-parallax="10">
                @foreach ([[0, 34], [1, 58], [2, 86]] as [$index, $height])
                    <rect x="{{ 290 + $index * 30 }}" y="{{ 312 - $height }}" width="24" height="{{ $height }}" rx="7" fill="url(#{{ $id }}-leaf)" />
                @endforeach
                <path d="M362 226v-52" style="stroke: var(--color-brand-charcoal)" stroke-width="5" stroke-linecap="round" />
                <path class="sk-flag-wave" d="M364 176h34l-10 12 10 12h-34Z" fill="url(#{{ $id }}-coral)" />
                <path class="sk-sparkle-twinkle" style="--tw-delay: 0.7s; fill: var(--color-brand-gold)" d="M60 58 Q60 70 72 70 Q60 70 60 82 Q60 70 48 70 Q60 70 60 58Z" transform="translate(300 -10)" />
            </g>
            @break
    @endswitch
</svg>
