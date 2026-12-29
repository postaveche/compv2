@php
    // Auto-active between Dec 20 and Jan 15, or manually overridden via HOLIDAY_THEME=true/false in .env
    $holidayEnv = env('HOLIDAY_THEME', null);
    if ($holidayEnv !== null && $holidayEnv !== '') {
        $isHolidayActive = filter_var($holidayEnv, FILTER_VALIDATE_BOOLEAN);
    } else {
        $md = (int) date('md');
        $isHolidayActive = ($md >= 1220 || $md <= 115);
    }
@endphp

@if($isHolidayActive)
<!-- Subtle winter top accent line -->
<div class="wf-top-accent" aria-hidden="true"></div>

<!-- Gentle Crystalline Snowflakes Canvas -->
<canvas id="holidaySnowCanvas" aria-hidden="true"></canvas>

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

/* Snow Canvas */
#holidaySnowCanvas {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 9990;
}
</style>

<script>
(function () {
    // Gentle crystalline snowflakes (respects prefers-reduced-motion)
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    var canvas = document.getElementById('holidaySnowCanvas');
    if (!canvas || !canvas.getContext) return;
    var ctx = canvas.getContext('2d');
    var w = 0, h = 0;
    var isMobile = window.innerWidth < 768;
    var count = isMobile ? 16 : 30;
    var flakes = [];

    function resize() {
        w = canvas.width = window.innerWidth;
        h = canvas.height = window.innerHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    for (var i = 0; i < count; i++) {
        var size = isMobile ? (Math.random() * 3.2 + 3.2) : (Math.random() * 4.2 + 3.8);
        flakes.push({
            x: Math.random() * w,
            y: Math.random() * h,
            r: size,
            vy: Math.random() * 0.26 + 0.22,
            vx: (Math.random() - 0.5) * 0.16,
            angle: Math.random() * Math.PI * 2,
            spin: (Math.random() - 0.5) * 0.006,
            sway: Math.random() * Math.PI * 2,
            alpha: Math.random() * 0.28 + 0.34
        });
    }

    function drawCrystal(x, y, radius, angle, alpha) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(angle);
        ctx.strokeStyle = 'rgba(125, 178, 232, ' + alpha + ')';
        ctx.lineWidth = Math.max(1.0, radius * 0.14);
        ctx.lineCap = 'round';

        for (var a = 0; a < 6; a++) {
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.lineTo(0, -radius);
            var b = radius * 0.58;
            var branchLen = radius * 0.28;
            ctx.moveTo(0, -b);
            ctx.lineTo(-branchLen * 0.7, -b - branchLen * 0.7);
            ctx.moveTo(0, -b);
            ctx.lineTo(branchLen * 0.7, -b - branchLen * 0.7);
            ctx.stroke();
            ctx.rotate(Math.PI / 3);
        }

        ctx.beginPath();
        ctx.arc(0, 0, Math.max(1.0, radius * 0.18), 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(255, 255, 255, ' + Math.min(1, alpha + 0.2) + ')';
        ctx.fill();
        ctx.restore();
    }

    function frame() {
        if (!document.hidden) {
            ctx.clearRect(0, 0, w, h);
            for (var i = 0; i < flakes.length; i++) {
                var f = flakes[i];
                f.y += f.vy;
                f.sway += 0.008;
                f.x += f.vx + Math.sin(f.sway) * 0.22;
                f.angle += f.spin;

                if (f.y > h + 20) { f.y = -20; f.x = Math.random() * w; }
                if (f.x > w + 20) { f.x = -20; }
                if (f.x < -20) { f.x = w + 20; }

                drawCrystal(f.x, f.y, f.r, f.angle, f.alpha);
            }
        }
        window.requestAnimationFrame(frame);
    }
    window.requestAnimationFrame(frame);
})();
</script>
@endif
