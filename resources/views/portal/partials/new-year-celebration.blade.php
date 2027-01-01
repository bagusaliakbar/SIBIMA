@php
    $now = now();
    $isNewYearWindow = (int) $now->format('n') === 1 && (int) $now->format('j') <= 7;
    $isNewYearPreview = request()->boolean('new_year_preview') && in_array($user->role ?? null, ['admin', 'kaprodi'], true);
    $showNewYear = $isNewYearWindow || $isNewYearPreview;
    $newYear = (int) $now->year;
@endphp

@if($showNewYear)
    <style>
        @keyframes nyGoldShimmer {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes nyFloatSlow {
            0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 0.85; }
            50% { transform: translateY(-4px) rotate(8deg); opacity: 1; }
        }
        .ny-year-shimmer {
            background: linear-gradient(120deg, #fde68a 0%, #fbbf24 25%, #fff7ed 48%, #f59e0b 70%, #ea580c 100%);
            background-size: 240% 240%;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: nyGoldShimmer 4.5s ease-in-out infinite;
            filter: drop-shadow(0 6px 22px rgba(251, 191, 36, 0.28));
        }
        .ny-sparkle-float {
            animation: nyFloatSlow 3.6s ease-in-out infinite;
        }
        .ny-sparkle-float-delay {
            animation: nyFloatSlow 4.4s ease-in-out 0.9s infinite;
        }
        @media (prefers-reduced-motion: reduce) {
            .ny-year-shimmer, .ny-sparkle-float, .ny-sparkle-float-delay {
                animation: none;
            }
        }
    </style>

    <div
        x-data="sibimaNewYearCelebration({
            year: {{ $newYear }},
            isPreview: @js($isNewYearPreview)
        })"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-500"
        x-transition:enter-start="opacity-0 -translate-y-3 scale-[0.985]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-250"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.99]"
        class="relative"
    >
        {{-- Full-viewport vivid fireworks & confetti canvas --}}
        <canvas
            x-ref="canvas"
            aria-hidden="true"
            class="fixed inset-0 w-full h-full pointer-events-none z-50"
        ></canvas>

        {{-- Midnight Gold Gala Hero Banner --}}
        <section
            aria-label="Ucapan Selamat Tahun Baru {{ $newYear }}"
            @click="onBannerClick($event)"
            class="relative overflow-hidden rounded-3xl bg-slate-950 border border-amber-400/35 shadow-xl shadow-slate-900/20 dark:shadow-black/40 cursor-pointer select-none"
            style="background-image:
                radial-gradient(ellipse 65% 85% at 12% 15%, rgba(234, 88, 12, 0.28), transparent 60%),
                radial-gradient(ellipse 55% 75% at 88% 85%, rgba(251, 191, 36, 0.20), transparent 58%),
                radial-gradient(ellipse 40% 55% at 55% 0%, rgba(244, 63, 94, 0.14), transparent 60%);"
        >
            {{-- Top luminous gold hairline --}}
            <div aria-hidden="true" class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-amber-300/90 to-transparent"></div>
            {{-- Bottom subtle accent hairline --}}
            <div aria-hidden="true" class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-orange-500/60 to-transparent"></div>

            {{-- Live twinkling starlight & golden ember canvas inside banner --}}
            <canvas
                x-ref="bannerCanvas"
                aria-hidden="true"
                class="absolute inset-0 w-full h-full pointer-events-none"
            ></canvas>

            {{-- Close Button --}}
            <button
                type="button"
                @click.stop="dismiss()"
                aria-label="Tutup ucapan tahun baru"
                title="Tutup"
                class="absolute top-3.5 right-3.5 z-20 h-9 w-9 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white border border-white/15 backdrop-blur-sm inline-flex items-center justify-center cursor-pointer transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="relative z-10 px-6 py-7 sm:px-9 sm:py-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                {{-- Centerpiece Year Typography + Greeting --}}
                <div class="flex flex-col sm:flex-row sm:items-center gap-5 sm:gap-7 min-w-0 pr-8 lg:pr-0">
                    {{-- Luminous Year Emblem --}}
                    <div class="relative shrink-0 inline-flex items-center justify-center sm:pr-7 sm:border-r sm:border-amber-400/20">
                        <svg aria-hidden="true" class="ny-sparkle-float w-5 h-5 text-amber-300 absolute -top-2 -left-1.5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 1.5l1.9 6.6L20.5 10l-6.6 1.9L12 18.5l-1.9-6.6L3.5 10l6.6-1.9L12 1.5z" />
                        </svg>
                        <svg aria-hidden="true" class="ny-sparkle-float-delay w-3.5 h-3.5 text-orange-300 absolute -bottom-1 right-2 sm:right-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 1.5l1.9 6.6L20.5 10l-6.6 1.9L12 18.5l-1.9-6.6L3.5 10l6.6-1.9L12 1.5z" />
                        </svg>
                        <span class="ny-year-shimmer text-5xl sm:text-6xl font-black tracking-tighter leading-none tabular-nums">
                            {{ $newYear }}
                        </span>
                    </div>

                    {{-- Copy --}}
                    <div class="space-y-1.5 min-w-0">
                        @if($isNewYearPreview && ! $isNewYearWindow)
                            <div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sky-400/15 text-sky-200 border border-sky-300/30">
                                    Mode Pratinjau
                                </span>
                            </div>
                        @endif
                        <h2 class="text-lg sm:text-2xl font-extrabold text-white tracking-tight leading-snug">
                            Selamat Memasuki Tahun {{ $newYear }}, {{ $user->name }}!
                        </h2>
                    </div>
                </div>

                {{-- Action CTA --}}
                <div class="flex flex-wrap items-center gap-3 shrink-0 lg:self-center">
                    <button
                        type="button"
                        @click.stop="launch()"
                        class="h-11 px-5 rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-orange-600 hover:from-amber-400 hover:via-orange-500 hover:to-orange-500 text-white text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-2 shadow-lg shadow-orange-600/30 border border-amber-300/40 cursor-pointer transition-all hover:scale-[1.02] active:scale-[0.98] whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                        <span>Luncurkan Kembang Api</span>
                    </button>
                    <span class="hidden sm:inline-block text-[11px] text-amber-200/70 font-medium lg:hidden">
                        Ketuk area kartu untuk kembang api tambahan
                    </span>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            if (Alpine.data && !window.__sibimaNyRegistered) {
                window.__sibimaNyRegistered = true;
                Alpine.data('sibimaNewYearCelebration', ({ year, isPreview }) => ({
                    open: false,
                    storageKey: 'sibima_ny_dismissed_' + year,
                    particles: [],
                    rockets: [],
                    sparks: [],
                    stars: [],
                    embers: [],
                    rafId: null,
                    bannerRafId: null,
                    timers: [],
                    reducedMotion: false,
                    // Rich high-contrast palettes so fireworks pop vividly on both Light & Dark Mode
                    palette: ['#ea580c', '#f59e0b', '#e11d48', '#2563eb', '#10b981', '#9333ea', '#fbbf24'],
                    fwPalette: ['#ea580c', '#f59e0b', '#e11d48', '#2563eb', '#10b981', '#9333ea', '#db2777', '#d97706'],
                    fwPairs: [
                        ['#ea580c', '#facc15'],
                        ['#2563eb', '#10b981'],
                        ['#e11d48', '#fbbf24'],
                        ['#9333ea', '#06b6d4'],
                        ['#d97706', '#f43f5e'],
                    ],
                    init() {
                        if (!isPreview && sessionStorage.getItem(this.storageKey) === '1') {
                            return;
                        }
                        this.open = true;
                        this.reducedMotion = Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
                        this.$nextTick(() => {
                            this.initBannerSky();
                            if (!this.reducedMotion) {
                                this.timers.push(setTimeout(() => this.launch(), 160));
                            }
                        });
                        this._onResize = () => {
                            this.resizeCanvas();
                            this.resizeBannerCanvas();
                        };
                        window.addEventListener('resize', this._onResize, { passive: true });
                    },
                    resizeCanvas() {
                        const canvas = this.$refs.canvas;
                        if (!canvas) return;
                        const dpr = Math.min(window.devicePixelRatio || 1, 2);
                        canvas.width = window.innerWidth * dpr;
                        canvas.height = window.innerHeight * dpr;
                        const ctx = canvas.getContext('2d');
                        if (ctx) ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                    },
                    resizeBannerCanvas() {
                        const bc = this.$refs.bannerCanvas;
                        if (!bc) return;
                        const rect = bc.getBoundingClientRect();
                        const dpr = Math.min(window.devicePixelRatio || 1, 2);
                        bc.width = Math.max(1, rect.width) * dpr;
                        bc.height = Math.max(1, rect.height) * dpr;
                        const ctx = bc.getContext('2d');
                        if (ctx) ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                        this._bw = rect.width;
                        this._bh = rect.height;
                    },
                    initBannerSky() {
                        this.resizeBannerCanvas();
                        const w = this._bw || 900;
                        const h = this._bh || 140;
                        this.stars = [];
                        for (let i = 0; i < 42; i++) {
                            this.stars.push({
                                x: Math.random() * w,
                                y: Math.random() * h,
                                r: 0.7 + Math.random() * 1.5,
                                phase: Math.random() * Math.PI * 2,
                                speed: 0.02 + Math.random() * 0.04,
                                gold: Math.random() < 0.55,
                            });
                        }
                        this.embers = [];
                        for (let i = 0; i < 18; i++) {
                            this.embers.push({
                                x: Math.random() * w,
                                y: Math.random() * h,
                                vy: -(0.22 + Math.random() * 0.45),
                                vx: (Math.random() - 0.5) * 0.25,
                                r: 1.0 + Math.random() * 1.6,
                                alpha: 0.25 + Math.random() * 0.5,
                            });
                        }
                        this.renderBannerSky();
                    },
                    renderBannerSky() {
                        const bc = this.$refs.bannerCanvas;
                        if (!bc || !this.open) {
                            this.bannerRafId = null;
                            return;
                        }
                        const ctx = bc.getContext('2d');
                        if (!ctx) {
                            this.bannerRafId = null;
                            return;
                        }
                        const w = this._bw || bc.getBoundingClientRect().width;
                        const h = this._bh || bc.getBoundingClientRect().height;
                        ctx.clearRect(0, 0, w, h);

                        // Twinkling stars
                        for (let i = 0; i < this.stars.length; i++) {
                            const s = this.stars[i];
                            if (!this.reducedMotion) s.phase += s.speed;
                            const a = 0.2 + 0.75 * Math.abs(Math.sin(s.phase));
                            ctx.save();
                            ctx.globalAlpha = a;
                            ctx.fillStyle = s.gold ? '#fde68a' : '#ffffff';
                            ctx.beginPath();
                            ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                            ctx.fill();
                            ctx.restore();
                        }

                        // Rising warm golden embers
                        if (!this.reducedMotion) {
                            for (let i = 0; i < this.embers.length; i++) {
                                const e = this.embers[i];
                                e.x += e.vx;
                                e.y += e.vy;
                                if (e.y < -8) {
                                    e.y = h + 6;
                                    e.x = Math.random() * w;
                                }
                                if (e.x < -8) e.x = w + 6;
                                if (e.x > w + 8) e.x = -6;
                                ctx.save();
                                ctx.globalAlpha = e.alpha;
                                ctx.fillStyle = '#fbbf24';
                                ctx.beginPath();
                                ctx.arc(e.x, e.y, e.r, 0, Math.PI * 2);
                                ctx.fill();
                                ctx.restore();
                            }
                            this.bannerRafId = requestAnimationFrame(() => this.renderBannerSky());
                        } else {
                            this.bannerRafId = null;
                        }
                    },
                    onBannerClick(event) {
                        if (this.reducedMotion) return;
                        this.resizeCanvas();
                        const styles = ['chrysanthemum', 'double_ring', 'willow', 'starburst'];
                        const style = styles[Math.floor(Math.random() * styles.length)];
                        const color = this.fwPalette[Math.floor(Math.random() * this.fwPalette.length)];
                        this.explodeFirework(event.clientX, event.clientY, style, color);
                        if (!this.rafId) this.animate();
                    },
                    spawnBurst(originX, originY, count, baseAngle, spread, speedMin, speedMax) {
                        const maxParticles = 900;
                        if (this.particles.length >= maxParticles) {
                            this.particles.splice(0, Math.min(this.particles.length, count));
                        }
                        for (let i = 0; i < count; i++) {
                            const angle = baseAngle + (Math.random() - 0.5) * spread;
                            const speed = speedMin + Math.random() * (speedMax - speedMin);
                            this.particles.push({
                                x: originX,
                                y: originY,
                                vx: Math.cos(angle) * speed,
                                vy: Math.sin(angle) * speed,
                                size: 6 + Math.random() * 7,
                                shape: Math.random() < 0.72 ? 'rect' : 'circle',
                                color: this.palette[Math.floor(Math.random() * this.palette.length)],
                                rotation: Math.random() * Math.PI * 2,
                                vr: (Math.random() - 0.5) * 0.3,
                                tilt: Math.random() * Math.PI,
                                vt: 0.08 + Math.random() * 0.15,
                                gravity: 0.15 + Math.random() * 0.08,
                                drag: 0.985,
                                life: 0,
                                maxLife: 200 + Math.floor(Math.random() * 90),
                            });
                        }
                    },
                    spawnRocket(xRatio, targetYRatio, style) {
                        const w = window.innerWidth;
                        const h = window.innerHeight;
                        const x = w * xRatio;
                        const targetY = h * targetYRatio;
                        const distance = Math.max(130, h + 16 - targetY);
                        const speed = Math.sqrt(2 * 0.24 * distance) * (0.94 + Math.random() * 0.06);
                        const styles = ['chrysanthemum', 'double_ring', 'willow', 'starburst'];
                        const chosenStyle = style || styles[Math.floor(Math.random() * styles.length)];
                        const color = chosenStyle === 'willow'
                            ? '#d97706'
                            : this.fwPalette[Math.floor(Math.random() * this.fwPalette.length)];
                        this.rockets.push({
                            x,
                            y: h + 16,
                            targetY,
                            vx: (Math.random() - 0.5) * 1.4,
                            vy: -speed,
                            color,
                            style: chosenStyle,
                            trail: [],
                        });
                        if (!this.rafId) this.animate();
                    },
                    explodeFirework(x, y, style, primaryColor) {
                        const maxSparks = 1600;
                        if (this.sparks.length >= maxSparks) {
                            this.sparks.splice(0, 140);
                        }
                        // Crisp burst flash halo
                        this.sparks.push({
                            kind: 'flash',
                            x,
                            y,
                            radius: 12,
                            maxRadius: 90 + Math.random() * 44,
                            color: primaryColor,
                            life: 0,
                            maxLife: 20,
                        });

                        if (style === 'starburst') {
                            const rays = 14;
                            for (let r = 0; r < rays; r++) {
                                const baseAngle = (Math.PI * 2 * r) / rays;
                                for (let j = 0; j < 7; j++) {
                                    const speed = 2.0 + j * 1.05;
                                    this.sparks.push({
                                        kind: 'spark',
                                        x, y,
                                        vx: Math.cos(baseAngle) * speed + (Math.random() - 0.5) * 0.2,
                                        vy: Math.sin(baseAngle) * speed + (Math.random() - 0.5) * 0.2,
                                        color: j % 2 === 0 ? primaryColor : '#f59e0b',
                                        size: 2.8 + (j === 6 ? 1.2 : 0),
                                        gravity: 0.068,
                                        drag: 0.962,
                                        twinkle: true,
                                        life: 0,
                                        maxLife: 68 + Math.floor(Math.random() * 20),
                                        trail: [],
                                    });
                                }
                            }
                            return;
                        }

                        if (style === 'double_ring') {
                            const pair = this.fwPairs[Math.floor(Math.random() * this.fwPairs.length)];
                            const outerCount = 62;
                            const innerCount = 34;
                            for (let i = 0; i < outerCount; i++) {
                                const angle = (Math.PI * 2 * i) / outerCount + (Math.random() - 0.5) * 0.07;
                                const speed = 5.1 + Math.random() * 1.3;
                                this.sparks.push({
                                    kind: 'spark',
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed,
                                    color: pair[0],
                                    size: 2.9 + Math.random() * 1.2,
                                    gravity: 0.068,
                                    drag: 0.962,
                                    twinkle: Math.random() < 0.35,
                                    life: 0,
                                    maxLife: 70 + Math.floor(Math.random() * 22),
                                    trail: [],
                                });
                            }
                            for (let i = 0; i < innerCount; i++) {
                                const angle = (Math.PI * 2 * i) / innerCount + (Math.random() - 0.5) * 0.1;
                                const speed = 2.6 + Math.random() * 0.9;
                                this.sparks.push({
                                    kind: 'spark',
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed,
                                    color: pair[1],
                                    size: 2.5 + Math.random() * 1.0,
                                    gravity: 0.058,
                                    drag: 0.96,
                                    twinkle: Math.random() < 0.4,
                                    life: 0,
                                    maxLife: 60 + Math.floor(Math.random() * 20),
                                    trail: [],
                                });
                            }
                            return;
                        }

                        if (style === 'willow') {
                            const count = 88;
                            const willowColors = ['#d97706', '#f59e0b', '#fbbf24', '#ea580c'];
                            for (let i = 0; i < count; i++) {
                                const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.22;
                                const speed = 2.0 + Math.random() * 4.6;
                                this.sparks.push({
                                    kind: 'spark',
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed - 0.6,
                                    color: willowColors[Math.floor(Math.random() * willowColors.length)],
                                    size: 2.5 + Math.random() * 1.1,
                                    gravity: 0.09,
                                    drag: 0.968,
                                    twinkle: true,
                                    life: 0,
                                    maxLife: 98 + Math.floor(Math.random() * 34),
                                    trail: [],
                                });
                            }
                            return;
                        }

                        // Default: chrysanthemum
                        const count = 98 + Math.floor(Math.random() * 18);
                        const accent = Math.random() < 0.5 ? '#f59e0b' : '#e11d48';
                        for (let i = 0; i < count; i++) {
                            const angle = Math.random() * Math.PI * 2;
                            const speed = 2.1 + Math.pow(Math.random(), 0.7) * 6.0;
                            this.sparks.push({
                                kind: 'spark',
                                x, y,
                                vx: Math.cos(angle) * speed,
                                vy: Math.sin(angle) * speed,
                                color: Math.random() < 0.78 ? primaryColor : accent,
                                size: 2.6 + Math.random() * 1.3,
                                gravity: 0.072,
                                drag: 0.964,
                                twinkle: Math.random() < 0.4,
                                life: 0,
                                maxLife: 70 + Math.floor(Math.random() * 28),
                                trail: [],
                            });
                        }
                    },
                    launch() {
                        if (this.reducedMotion) return;

                        this.resizeCanvas();
                        const w = window.innerWidth;
                        const h = window.innerHeight;

                        // Opening volley: 3 confetti cannons + 5 rockets across viewport
                        this.spawnBurst(w * 0.05, h * 0.88, 100, -Math.PI * 0.34, 0.62, 11, 22);
                        this.spawnBurst(w * 0.50, h * 0.92, 70,  -Math.PI * 0.50, 0.75, 11, 20);
                        this.spawnBurst(w * 0.95, h * 0.88, 100, -Math.PI * 0.66, 0.62, 11, 22);
                        this.spawnRocket(0.14, 0.28, 'chrysanthemum');
                        this.spawnRocket(0.32, 0.20, 'starburst');
                        this.spawnRocket(0.50, 0.16, 'double_ring');
                        this.spawnRocket(0.68, 0.22, 'willow');
                        this.spawnRocket(0.86, 0.29, 'chrysanthemum');

                        // Rapid multi-wave fireworks show (38 rockets total incl. opening & 2-salvo finale)
                        const schedule = [
                            [360,  [[0.24, 0.26, 'double_ring'], [0.76, 0.24, 'starburst']]],
                            [760,  [[0.40, 0.18, 'willow'], [0.60, 0.24, 'chrysanthemum']]],
                            [1150, [[0.12, 0.32, 'starburst'], [0.50, 0.28, 'double_ring'], [0.88, 0.22, 'willow']]],
                            [1580, [[0.28, 0.22, 'chrysanthemum'], [0.72, 0.19, 'double_ring']]],
                            [2000, [[0.18, 0.28, 'willow'], [0.46, 0.16, 'starburst'], [0.82, 0.30, 'chrysanthemum']]],
                            [2450, [[0.34, 0.24, 'double_ring'], [0.66, 0.26, 'willow']]],
                            [2880, [[0.10, 0.24, 'chrysanthemum'], [0.52, 0.20, 'starburst'], [0.90, 0.28, 'double_ring']]],
                            [3320, [[0.26, 0.18, 'willow'], [0.74, 0.22, 'chrysanthemum']]],
                            [3760, [[0.38, 0.28, 'starburst'], [0.62, 0.18, 'double_ring']]],
                            [4120, [[0.16, 0.26, 'chrysanthemum'], [0.50, 0.16, 'willow'], [0.84, 0.24, 'starburst']]],
                            // Grand Finale Salvo 1 (4 rockets)
                            [4500, [[0.18, 0.22, 'double_ring'], [0.40, 0.16, 'starburst'], [0.60, 0.18, 'willow'], [0.82, 0.24, 'chrysanthemum']]],
                            // Grand Finale Salvo 2 (5 rockets)
                            [5100, [[0.12, 0.28, 'starburst'], [0.31, 0.18, 'double_ring'], [0.50, 0.14, 'willow'], [0.69, 0.18, 'chrysanthemum'], [0.88, 0.26, 'starburst']]],
                        ];

                        schedule.forEach(([delay, volley]) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                volley.forEach(([xr, yr, st]) => this.spawnRocket(xr, yr, st));
                            }, delay));
                        });

                        // Side confetti cannon encores (2.6s & 4.9s)
                        [2600, 4900].forEach((delay) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                const curW = window.innerWidth;
                                const curH = window.innerHeight;
                                this.spawnBurst(curW * 0.05, curH * 0.86, 85, -Math.PI * 0.34, 0.62, 11, 21);
                                this.spawnBurst(curW * 0.95, curH * 0.86, 85, -Math.PI * 0.66, 0.62, 11, 21);
                                if (!this.rafId) this.animate();
                            }, delay));
                        });

                        // Continuous confetti showers (5 waves)
                        [450, 1400, 2450, 3600, 4750].forEach((delay) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                const curW = window.innerWidth;
                                for (let i = 0; i < 75; i++) {
                                    this.spawnBurst(curW * (0.04 + Math.random() * 0.92), -14, 1, Math.PI * 0.5, 0.78, 2.8, 6.8);
                                }
                                if (!this.rafId) this.animate();
                            }, delay));
                        });

                        if (!this.rafId) {
                            this.animate();
                        }
                    },
                    animate() {
                        const canvas = this.$refs.canvas;
                        if (!canvas) {
                            this.rafId = null;
                            return;
                        }
                        const ctx = canvas.getContext('2d');
                        if (!ctx) {
                            this.rafId = null;
                            return;
                        }
                        const w = window.innerWidth;
                        const h = window.innerHeight;
                        ctx.clearRect(0, 0, w, h);

                        // 1. Rockets
                        const aliveRockets = [];
                        for (let i = 0; i < this.rockets.length; i++) {
                            const r = this.rockets[i];
                            r.trail.push({ x: r.x, y: r.y });
                            if (r.trail.length > 9) r.trail.shift();

                            r.vy += 0.24;
                            r.x += r.vx;
                            r.y += r.vy;

                            if (r.trail.length > 1) {
                                for (let t = 1; t < r.trail.length; t++) {
                                    const frac = t / r.trail.length;
                                    ctx.save();
                                    ctx.globalAlpha = frac * 0.85;
                                    ctx.strokeStyle = r.color;
                                    ctx.lineWidth = 1.6 + frac * 2.4;
                                    ctx.lineCap = 'round';
                                    ctx.beginPath();
                                    ctx.moveTo(r.trail[t - 1].x, r.trail[t - 1].y);
                                    ctx.lineTo(r.trail[t].x, r.trail[t].y);
                                    ctx.stroke();
                                    ctx.restore();
                                }
                            }

                            ctx.save();
                            ctx.globalAlpha = 0.45;
                            ctx.fillStyle = r.color;
                            ctx.beginPath();
                            ctx.arc(r.x, r.y, 7.5, 0, Math.PI * 2);
                            ctx.fill();
                            ctx.globalAlpha = 1;
                            ctx.fillStyle = '#ffffff';
                            ctx.beginPath();
                            ctx.arc(r.x, r.y, 2.6, 0, Math.PI * 2);
                            ctx.fill();
                            ctx.restore();

                            if (r.y <= r.targetY || r.vy >= -1.2) {
                                this.explodeFirework(r.x, r.y, r.style, r.color);
                            } else {
                                aliveRockets.push(r);
                            }
                        }
                        this.rockets = aliveRockets;

                        // 2. Sparks & burst flash halos
                        const aliveSparks = [];
                        for (let i = 0; i < this.sparks.length; i++) {
                            const s = this.sparks[i];
                            s.life++;
                            if (s.life >= s.maxLife) continue;

                            if (s.kind === 'flash') {
                                const prog = s.life / s.maxLife;
                                const r = s.radius + (s.maxRadius - s.radius) * prog;
                                ctx.save();
                                ctx.globalAlpha = (1 - prog) * 0.30;
                                ctx.fillStyle = s.color;
                                ctx.beginPath();
                                ctx.arc(s.x, s.y, r, 0, Math.PI * 2);
                                ctx.fill();
                                ctx.restore();
                                aliveSparks.push(s);
                                continue;
                            }

                            s.trail.push({ x: s.x, y: s.y });
                            if (s.trail.length > 7) s.trail.shift();

                            s.vx *= s.drag;
                            s.vy = s.vy * s.drag + s.gravity;
                            s.x += s.vx;
                            s.y += s.vy;

                            const baseAlpha = Math.max(0, 1 - s.life / s.maxLife);
                            const flicker = s.twinkle && s.life > s.maxLife * 0.55
                                ? (0.45 + 0.55 * Math.abs(Math.sin(s.life * 0.9)))
                                : 1;
                            const alpha = baseAlpha * flicker;
                            if (alpha <= 0.02 || s.y > h + 28) continue;

                            if (s.trail.length > 1) {
                                ctx.save();
                                ctx.globalAlpha = alpha * 0.72;
                                ctx.strokeStyle = s.color;
                                ctx.lineWidth = Math.max(1.4, s.size * 0.85);
                                ctx.lineCap = 'round';
                                ctx.beginPath();
                                ctx.moveTo(s.trail[0].x, s.trail[0].y);
                                ctx.lineTo(s.x, s.y);
                                ctx.stroke();
                                ctx.restore();
                            }

                            ctx.save();
                            ctx.globalAlpha = alpha * 0.28;
                            ctx.fillStyle = s.color;
                            ctx.beginPath();
                            ctx.arc(s.x, s.y, s.size * 2.2, 0, Math.PI * 2);
                            ctx.fill();
                            ctx.globalAlpha = alpha;
                            ctx.fillStyle = s.color;
                            ctx.beginPath();
                            ctx.arc(s.x, s.y, s.size, 0, Math.PI * 2);
                            ctx.fill();
                            ctx.restore();

                            aliveSparks.push(s);
                        }
                        this.sparks = aliveSparks;

                        // 3. Confetti
                        const alive = [];
                        for (let i = 0; i < this.particles.length; i++) {
                            const p = this.particles[i];
                            p.life++;
                            p.vx *= p.drag;
                            p.vy = p.vy * p.drag + p.gravity;
                            p.x += p.vx;
                            p.y += p.vy;
                            p.rotation += p.vr;
                            p.tilt += p.vt;

                            const alpha = Math.max(0, 1 - Math.max(0, p.life - (p.maxLife - 55)) / 55);
                            if (alpha <= 0 || p.y > h + 30 || p.life >= p.maxLife) {
                                continue;
                            }

                            ctx.save();
                            ctx.globalAlpha = alpha;
                            ctx.translate(p.x, p.y);
                            ctx.rotate(p.rotation);
                            ctx.fillStyle = p.color;
                            if (p.shape === 'rect') {
                                const scaleY = Math.cos(p.tilt);
                                ctx.fillRect(-p.size / 2, (-p.size * 0.55 * scaleY) / 2, p.size, Math.max(1.5, Math.abs(p.size * 0.55 * scaleY)));
                            } else {
                                ctx.beginPath();
                                ctx.arc(0, 0, p.size * 0.36, 0, Math.PI * 2);
                                ctx.fill();
                            }
                            ctx.restore();
                            alive.push(p);
                        }

                        this.particles = alive;
                        if ((this.particles.length > 0 || this.rockets.length > 0 || this.sparks.length > 0) && this.open) {
                            this.rafId = requestAnimationFrame(() => this.animate());
                        } else {
                            ctx.clearRect(0, 0, w, h);
                            this.rafId = null;
                        }
                    },
                    dismiss() {
                        this.open = false;
                        this.timers.forEach(t => clearTimeout(t));
                        this.timers = [];
                        if (this.rafId) {
                            cancelAnimationFrame(this.rafId);
                            this.rafId = null;
                        }
                        if (this.bannerRafId) {
                            cancelAnimationFrame(this.bannerRafId);
                            this.bannerRafId = null;
                        }
                        if (this._onResize) {
                            window.removeEventListener('resize', this._onResize);
                        }
                        this.particles = [];
                        this.rockets = [];
                        this.sparks = [];
                        const canvas = this.$refs.canvas;
                        if (canvas) {
                            const ctx = canvas.getContext('2d');
                            if (ctx) ctx.clearRect(0, 0, window.innerWidth, window.innerHeight);
                        }
                        if (!isPreview) {
                            sessionStorage.setItem(this.storageKey, '1');
                        }
                    },
                }));
            }
        });
    </script>
@endif
