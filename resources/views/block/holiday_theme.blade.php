@php
    // Auto-active between Dec 20 and Jan 15, or manually overridden via HOLIDAY_THEME=true/false in .env
    $holidayEnv = env('HOLIDAY_THEME', null);
    if ($holidayEnv !== null && $holidayEnv !== '') {
        $isHolidayActive = filter_var($holidayEnv, FILTER_VALIDATE_BOOLEAN);
    } else {
        $md = (int) date('md');
        $isHolidayActive = ($md >= 1220 || $md <= 115);
    }

    $cssFlakes = [
        ['left' => 4,  'size' => 12, 'dur' => 15, 'delay' => -3,  'op' => 0.48, 'm' => true],
        ['left' => 11, 'size' => 15, 'dur' => 19, 'delay' => -11, 'op' => 0.42, 'm' => false],
        ['left' => 18, 'size' => 10, 'dur' => 13, 'delay' => -6,  'op' => 0.52, 'm' => true],
        ['left' => 25, 'size' => 14, 'dur' => 17, 'delay' => -14, 'op' => 0.40, 'm' => false],
        ['left' => 32, 'size' => 11, 'dur' => 16, 'delay' => -2,  'op' => 0.48, 'm' => true],
        ['left' => 39, 'size' => 16, 'dur' => 21, 'delay' => -9,  'op' => 0.36, 'm' => false],
        ['left' => 46, 'size' => 10, 'dur' => 14, 'delay' => -12, 'op' => 0.50, 'm' => true],
        ['left' => 53, 'size' => 13, 'dur' => 18, 'delay' => -5,  'op' => 0.44, 'm' => false],
        ['left' => 60, 'size' => 11, 'dur' => 15, 'delay' => -15, 'op' => 0.48, 'm' => true],
        ['left' => 67, 'size' => 15, 'dur' => 20, 'delay' => -7,  'op' => 0.38, 'm' => false],
        ['left' => 74, 'size' => 12, 'dur' => 14, 'delay' => -1,  'op' => 0.50, 'm' => true],
        ['left' => 81, 'size' => 14, 'dur' => 19, 'delay' => -10, 'op' => 0.42, 'm' => false],
        ['left' => 88, 'size' => 10, 'dur' => 13, 'delay' => -4,  'op' => 0.52, 'm' => true],
        ['left' => 94, 'size' => 13, 'dur' => 17, 'delay' => -13, 'op' => 0.44, 'm' => false],
        ['left' => 8,  'size' => 11, 'dur' => 18, 'delay' => -8,  'op' => 0.40, 'm' => false],
        ['left' => 28, 'size' => 13, 'dur' => 22, 'delay' => -16, 'op' => 0.36, 'm' => false],
        ['left' => 49, 'size' => 12, 'dur' => 16, 'delay' => -3,  'op' => 0.44, 'm' => false],
        ['left' => 71, 'size' => 11, 'dur' => 20, 'delay' => -11, 'op' => 0.40, 'm' => false],
    ];
@endphp

@if($isHolidayActive)
<!-- Subtle winter top accent line -->
<div class="wf-top-accent" aria-hidden="true"></div>

<!-- Pure CSS + Crisp Vector SVG Crystal Snowflakes (no full-screen GPU canvas -> zero flicker) -->
<div class="wf-snow-layer" aria-hidden="true">
    @foreach($cssFlakes as $fl)
        <span class="wf-flake {{ $fl['m'] ? '' : 'wf-flake-desk' }}"
              style="left:{{ $fl['left'] }}%;width:{{ $fl['size'] }}px;height:{{ $fl['size'] }}px;opacity:{{ $fl['op'] }};animation-duration:{{ $fl['dur'] }}s;animation-delay:{{ $fl['delay'] }}s;">
            <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g stroke="#7db2e8" stroke-width="1.6" stroke-linecap="round">
                    <line x1="16" y1="2" x2="16" y2="30"/>
                    <line x1="3.88" y1="9" x2="28.12" y2="23"/>
                    <line x1="28.12" y1="9" x2="3.88" y2="23"/>
                    <polyline points="13,6 16,9 19,6"/>
                    <polyline points="13,26 16,23 19,26"/>
                    <polyline points="6.2,13.2 9.9,12.5 8.8,8.8"/>
                    <polyline points="25.8,18.8 22.1,19.5 23.2,23.2"/>
                    <polyline points="23.2,8.8 22.1,12.5 25.8,13.2"/>
                    <polyline points="8.8,23.2 9.9,19.5 6.2,18.8"/>
                </g>
                <circle cx="16" cy="16" r="1.8" fill="#ffffff"/>
            </svg>
        </span>
    @endforeach
</div>

<style>
.wf-top-accent {
    height: 3px;
    width: 100%;
    background: linear-gradient(90deg, #0f172a 0%, #38bdf8 25%, #f59e0b 55%, #ff6b35 80%, #0f172a 100%);
}

/* Subtle Frost Header Tint & crisp retina logo sizing */
.site-header-modern {
    background: linear-gradient(180deg, #eff6ff 0%, #f8fbff 55%, #ffffff 100%) !important;
    border-bottom: 1px solid #e2ecf8 !important;
    position: relative;
}
.header-main-row .logo img {
    width: 180px;
    max-width: 100%;
    height: auto;
    display: block;
}
@media (max-width: 767px) {
    .header-main-row .logo img {
        width: 135px;
        max-height: none;
        height: auto;
    }
}

/* Lightweight Pure CSS Snow */
.wf-snow-layer {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    overflow: hidden;
    z-index: 9990;
}
.wf-flake {
    position: absolute;
    top: -24px;
    display: block;
    user-select: none;
    animation-name: wfSnowFall;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
}
.wf-flake svg {
    width: 100%;
    height: 100%;
    display: block;
}
@keyframes wfSnowFall {
    0% {
        transform: translate3d(0, -10px, 0) rotate(0deg);
    }
    50% {
        transform: translate3d(18px, 52vh, 0) rotate(180deg);
    }
    100% {
        transform: translate3d(-12px, 106vh, 0) rotate(360deg);
    }
}
@media (max-width: 767px) {
    .wf-flake-desk { display: none; }
}
@media (prefers-reduced-motion: reduce) {
    .wf-snow-layer { display: none; }
}
</style>
@endif
