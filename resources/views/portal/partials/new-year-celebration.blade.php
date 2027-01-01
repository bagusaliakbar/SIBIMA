@php
    $now = now();
    $isNewYearWindow = (int) $now->format('n') === 1 && (int) $now->format('j') <= 7;
    $isNewYearPreview = request()->boolean('new_year_preview') && in_array($user->role ?? null, ['admin', 'kaprodi'], true);
    $showNewYear = $isNewYearWindow || $isNewYearPreview;
    $newYear = (int) $now->year;
@endphp

@if($showNewYear)
    <div
        x-data="sibimaNewYearCelebration({
            year: {{ $newYear }},
            isPreview: @js($isNewYearPreview)
        })"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-500"
        x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.99]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-250"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.99]"
        class="relative"
    >
        {{-- Full-viewport confetti canvas overlay --}}
        <canvas
            x-ref="canvas"
            aria-hidden="true"
            class="fixed inset-0 w-full h-full pointer-events-none z-50"
        ></canvas>

        {{-- Greeting Banner (Clean Enterprise SaaS, Light & Dark WCAG AA) --}}
        <section
            aria-label="Ucapan Selamat Tahun Baru {{ $newYear }}"
            class="relative overflow-hidden rounded-2xl bg-white dark:bg-slate-900 border border-orange-200/80 dark:border-orange-800/50 shadow-sm"
        >
            {{-- Subtle top accent bar --}}
            <div aria-hidden="true" class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-400 to-orange-600"></div>

            {{-- Decorative low-opacity geometric sparkles (SVG only) --}}
            <svg aria-hidden="true" class="absolute -right-6 -bottom-6 w-36 h-36 text-orange-500/5 dark:text-orange-400/10 pointer-events-none" viewBox="0 0 120 120" fill="currentColor">
                <path d="M60 4l6.5 29.5L96 40l-29.5 6.5L60 76l-6.5-29.5L24 40l29.5-6.5L60 4z" />
                <path d="M98 70l3 13 13 3-13 3-3 13-3-13-13-3 13-3 3-13z" />
                <path d="M22 76l2.2 9.8L34 88l-9.8 2.2L22 100l-2.2-9.8L10 88l9.8-2.2L22 76z" />
            </svg>

            <div class="relative p-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-11 h-11 rounded-2xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                    </span>

                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Selamat Tahun Baru {{ $newYear }}
                            </span>
                            @if($isNewYearPreview && ! $isNewYearWindow)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                    Mode Pratinjau
                                </span>
                            @endif
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 leading-snug">
                            Selamat Memasuki Tahun {{ $newYear }}, {{ $user->name }}!
                        </h2>
                        <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed max-w-2xl">
                            Semoga tahun baru membawa kesehatan, keberkahan, dan pencapaian akademik terbaik bagi seluruh civitas akademika Fakultas Ilmu Komputer Universitas Subang.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 sm:self-center">
                    <button
                        type="button"
                        @click="launch()"
                        class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm cursor-pointer transition-colors whitespace-nowrap"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                        <span>Rayakan Lagi</span>
                    </button>
                    <button
                        type="button"
                        @click="dismiss()"
                        aria-label="Tutup ucapan tahun baru"
                        title="Tutup"
                        class="h-9 w-9 rounded-xl bg-white hover:bg-slate-50 text-slate-500 hover:text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-400 dark:hover:text-slate-200 border border-slate-200 dark:border-slate-700 inline-flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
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
                    rafId: null,
                    timers: [],
                    palette: ['#ea580c', '#f59e0b', '#fbbf24', '#10b981', '#3b82f6', '#f43f5e'],
                    fwPalette: ['#ff6b35', '#f97316', '#fbbf24', '#fde047', '#34d399', '#38bdf8', '#fb7185', '#a78bfa', '#ffffff'],
                    fwPairs: [
                        ['#fbbf24', '#f97316'],
                        ['#38bdf8', '#34d399'],
                        ['#fb7185', '#fde047'],
                        ['#a78bfa', '#38bdf8'],
                        ['#ff6b35', '#fde047'],
                    ],
                    init() {
                        if (!isPreview && sessionStorage.getItem(this.storageKey) === '1') {
                            return;
                        }
                        this.open = true;
                        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        if (!reduced) {
                            this.$nextTick(() => {
                                this.timers.push(setTimeout(() => this.launch(), 150));
                            });
                        }
                        window.addEventListener('resize', () => this.resizeCanvas(), { passive: true });
                    },
                    resizeCanvas() {
                        const canvas = this.$refs.canvas;
                        if (!canvas) return;
                        const dpr = Math.min(window.devicePixelRatio || 1, 2);
                        canvas.width = window.innerWidth * dpr;
                        canvas.height = window.innerHeight * dpr;
                        const ctx = canvas.getContext('2d');
                        if (ctx) {
                            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                        }
                    },
                    spawnBurst(originX, originY, count, baseAngle, spread, speedMin, speedMax) {
                        for (let i = 0; i < count; i++) {
                            const angle = baseAngle + (Math.random() - 0.5) * spread;
                            const speed = speedMin + Math.random() * (speedMax - speedMin);
                            this.particles.push({
                                x: originX,
                                y: originY,
                                vx: Math.cos(angle) * speed,
                                vy: Math.sin(angle) * speed,
                                size: 5 + Math.random() * 6,
                                shape: Math.random() < 0.72 ? 'rect' : 'circle',
                                color: this.palette[Math.floor(Math.random() * this.palette.length)],
                                rotation: Math.random() * Math.PI * 2,
                                vr: (Math.random() - 0.5) * 0.25,
                                tilt: Math.random() * Math.PI,
                                vt: 0.08 + Math.random() * 0.14,
                                gravity: 0.16 + Math.random() * 0.08,
                                drag: 0.985,
                                life: 0,
                                maxLife: 180 + Math.floor(Math.random() * 80),
                            });
                        }
                    },
                    spawnRocket(xRatio, targetYRatio, style) {
                        const w = window.innerWidth;
                        const h = window.innerHeight;
                        const x = w * xRatio;
                        const targetY = h * targetYRatio;
                        const distance = Math.max(120, h + 16 - targetY);
                        const speed = Math.sqrt(2 * 0.24 * distance) * (0.94 + Math.random() * 0.06);
                        const styles = ['chrysanthemum', 'double_ring', 'willow'];
                        const chosenStyle = style || styles[Math.floor(Math.random() * styles.length)];
                        const color = chosenStyle === 'willow'
                            ? '#fbbf24'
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
                        // Flash halo ring on burst
                        this.sparks.push({
                            kind: 'flash',
                            x,
                            y,
                            radius: 10,
                            maxRadius: 68 + Math.random() * 34,
                            color: primaryColor,
                            life: 0,
                            maxLife: 18,
                        });

                        if (style === 'double_ring') {
                            const pair = this.fwPairs[Math.floor(Math.random() * this.fwPairs.length)];
                            const outerCount = 46;
                            const innerCount = 26;
                            for (let i = 0; i < outerCount; i++) {
                                const angle = (Math.PI * 2 * i) / outerCount + (Math.random() - 0.5) * 0.08;
                                const speed = 4.6 + Math.random() * 1.1;
                                this.sparks.push({
                                    kind: 'spark',
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed,
                                    color: pair[0],
                                    size: 2.3 + Math.random() * 1.1,
                                    gravity: 0.065,
                                    drag: 0.962,
                                    twinkle: Math.random() < 0.35,
                                    life: 0,
                                    maxLife: 62 + Math.floor(Math.random() * 22),
                                    trail: [],
                                });
                            }
                            for (let i = 0; i < innerCount; i++) {
                                const angle = (Math.PI * 2 * i) / innerCount + (Math.random() - 0.5) * 0.1;
                                const speed = 2.4 + Math.random() * 0.8;
                                this.sparks.push({
                                    kind: 'spark',
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed,
                                    color: pair[1],
                                    size: 2.0 + Math.random() * 0.9,
                                    gravity: 0.055,
                                    drag: 0.96,
                                    twinkle: Math.random() < 0.4,
                                    life: 0,
                                    maxLife: 54 + Math.floor(Math.random() * 18),
                                    trail: [],
                                });
                            }
                            return;
                        }

                        if (style === 'willow') {
                            const count = 64;
                            const willowColors = ['#fde047', '#fbbf24', '#f59e0b', '#ffffff'];
                            for (let i = 0; i < count; i++) {
                                const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.22;
                                const speed = 1.8 + Math.random() * 4.0;
                                this.sparks.push({
                                    kind: 'spark',
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed - 0.5,
                                    color: willowColors[Math.floor(Math.random() * willowColors.length)],
                                    size: 1.9 + Math.random() * 1.0,
                                    gravity: 0.085,
                                    drag: 0.968,
                                    twinkle: true,
                                    life: 0,
                                    maxLife: 92 + Math.floor(Math.random() * 34),
                                    trail: [],
                                });
                            }
                            return;
                        }

                        // Default: chrysanthemum
                        const count = 72 + Math.floor(Math.random() * 14);
                        const accent = Math.random() < 0.5 ? '#fde047' : '#ffffff';
                        for (let i = 0; i < count; i++) {
                            const angle = Math.random() * Math.PI * 2;
                            const speed = 1.8 + Math.pow(Math.random(), 0.7) * 5.2;
                            this.sparks.push({
                                kind: 'spark',
                                x, y,
                                vx: Math.cos(angle) * speed,
                                vy: Math.sin(angle) * speed,
                                color: Math.random() < 0.78 ? primaryColor : accent,
                                size: 2.0 + Math.random() * 1.2,
                                gravity: 0.072,
                                drag: 0.964,
                                twinkle: Math.random() < 0.4,
                                life: 0,
                                maxLife: 62 + Math.floor(Math.random() * 28),
                                trail: [],
                            });
                        }
                    },
                    launch() {
                        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        if (reduced) return;

                        this.resizeCanvas();
                        const w = window.innerWidth;
                        const h = window.innerHeight;

                        // Wave 1: side confetti cannons + opening fireworks volley (3 rockets)
                        this.spawnBurst(w * 0.06, h * 0.86, 52, -Math.PI * 0.34, 0.58, 11, 19);
                        this.spawnBurst(w * 0.94, h * 0.86, 52, -Math.PI * 0.66, 0.58, 11, 19);
                        this.spawnRocket(0.22, 0.28, 'chrysanthemum');
                        this.spawnRocket(0.50, 0.20, 'double_ring');
                        this.spawnRocket(0.78, 0.27, 'willow');

                        // Multi-wave fireworks show (16 rockets total including opening & finale)
                        const schedule = [
                            [420,  [[0.36, 0.24, 'double_ring'], [0.64, 0.30, 'chrysanthemum']]],
                            [920,  [[0.15, 0.32, 'willow'], [0.85, 0.22, 'chrysanthemum']]],
                            [1450, [[0.52, 0.26, 'willow'], [0.30, 0.18, 'chrysanthemum']]],
                            [2050, [[0.72, 0.20, 'double_ring'], [0.20, 0.34, 'chrysanthemum']]],
                            [2650, [[0.44, 0.30, 'chrysanthemum']]],
                            [3600, [[0.18, 0.22, 'double_ring'], [0.39, 0.16, 'willow'], [0.61, 0.18, 'chrysanthemum'], [0.82, 0.24, 'double_ring']]],
                        ];

                        schedule.forEach(([delay, volley]) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                volley.forEach(([xr, yr, st]) => this.spawnRocket(xr, yr, st));
                            }, delay));
                        });

                        // Confetti showers (2 waves)
                        [500, 1900].forEach((delay) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                const curW = window.innerWidth;
                                for (let i = 0; i < 40; i++) {
                                    this.spawnBurst(curW * (0.06 + Math.random() * 0.88), -12, 1, Math.PI * 0.5, 0.72, 2.5, 6.2);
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

                        // 1. Update & render rockets
                        const aliveRockets = [];
                        for (let i = 0; i < this.rockets.length; i++) {
                            const r = this.rockets[i];
                            r.trail.push({ x: r.x, y: r.y });
                            if (r.trail.length > 8) r.trail.shift();

                            r.vy += 0.24;
                            r.x += r.vx;
                            r.y += r.vy;

                            // Draw fading light tail
                            if (r.trail.length > 1) {
                                for (let t = 1; t < r.trail.length; t++) {
                                    const frac = t / r.trail.length;
                                    ctx.save();
                                    ctx.globalAlpha = frac * 0.75;
                                    ctx.strokeStyle = r.color;
                                    ctx.lineWidth = 1.2 + frac * 2.0;
                                    ctx.lineCap = 'round';
                                    ctx.beginPath();
                                    ctx.moveTo(r.trail[t - 1].x, r.trail[t - 1].y);
                                    ctx.lineTo(r.trail[t].x, r.trail[t].y);
                                    ctx.stroke();
                                    ctx.restore();
                                }
                            }

                            // Glowing rocket head
                            ctx.save();
                            ctx.globalAlpha = 0.35;
                            ctx.fillStyle = r.color;
                            ctx.beginPath();
                            ctx.arc(r.x, r.y, 6, 0, Math.PI * 2);
                            ctx.fill();
                            ctx.globalAlpha = 1;
                            ctx.fillStyle = '#ffffff';
                            ctx.beginPath();
                            ctx.arc(r.x, r.y, 2.2, 0, Math.PI * 2);
                            ctx.fill();
                            ctx.restore();

                            if (r.y <= r.targetY || r.vy >= -1.2) {
                                this.explodeFirework(r.x, r.y, r.style, r.color);
                            } else {
                                aliveRockets.push(r);
                            }
                        }
                        this.rockets = aliveRockets;

                        // 2. Update & render firework sparks & flash halos
                        const aliveSparks = [];
                        for (let i = 0; i < this.sparks.length; i++) {
                            const s = this.sparks[i];
                            s.life++;
                            if (s.life >= s.maxLife) continue;

                            if (s.kind === 'flash') {
                                const prog = s.life / s.maxLife;
                                const r = s.radius + (s.maxRadius - s.radius) * prog;
                                ctx.save();
                                ctx.globalAlpha = (1 - prog) * 0.32;
                                ctx.fillStyle = s.color;
                                ctx.beginPath();
                                ctx.arc(s.x, s.y, r, 0, Math.PI * 2);
                                ctx.fill();
                                ctx.restore();
                                aliveSparks.push(s);
                                continue;
                            }

                            s.trail.push({ x: s.x, y: s.y });
                            if (s.trail.length > 6) s.trail.shift();

                            s.vx *= s.drag;
                            s.vy = s.vy * s.drag + s.gravity;
                            s.x += s.vx;
                            s.y += s.vy;

                            const baseAlpha = Math.max(0, 1 - s.life / s.maxLife);
                            const flicker = s.twinkle && s.life > s.maxLife * 0.55
                                ? (0.45 + 0.55 * Math.abs(Math.sin(s.life * 0.9)))
                                : 1;
                            const alpha = baseAlpha * flicker;
                            if (alpha <= 0.02 || s.y > h + 24) continue;

                            // Tail line
                            if (s.trail.length > 1) {
                                ctx.save();
                                ctx.globalAlpha = alpha * 0.55;
                                ctx.strokeStyle = s.color;
                                ctx.lineWidth = Math.max(1, s.size * 0.72);
                                ctx.lineCap = 'round';
                                ctx.beginPath();
                                ctx.moveTo(s.trail[0].x, s.trail[0].y);
                                ctx.lineTo(s.x, s.y);
                                ctx.stroke();
                                ctx.restore();
                            }

                            // Soft halo + spark core (lightweight alternative to shadowBlur)
                            ctx.save();
                            ctx.globalAlpha = alpha * 0.28;
                            ctx.fillStyle = s.color;
                            ctx.beginPath();
                            ctx.arc(s.x, s.y, s.size * 2.1, 0, Math.PI * 2);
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

                        // 3. Update & render confetti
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
