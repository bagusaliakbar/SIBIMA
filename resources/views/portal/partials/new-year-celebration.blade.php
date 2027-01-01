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
                    rafId: null,
                    timers: [],
                    palette: ['#ea580c', '#f59e0b', '#fbbf24', '#10b981', '#3b82f6', '#f43f5e'],
                    init() {
                        if (!isPreview && sessionStorage.getItem(this.storageKey) === '1') {
                            return;
                        }
                        this.open = true;
                        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        if (!reduced) {
                            this.$nextTick(() => {
                                this.timers.push(setTimeout(() => this.launch(), 180));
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
                    launch() {
                        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        if (reduced) return;

                        this.resizeCanvas();
                        const w = window.innerWidth;
                        const h = window.innerHeight;

                        // Wave 1: side cannons from bottom-left & bottom-right
                        this.spawnBurst(w * 0.06, h * 0.86, 48, -Math.PI * 0.34, 0.55, 11, 19);
                        this.spawnBurst(w * 0.94, h * 0.86, 48, -Math.PI * 0.66, 0.55, 11, 19);

                        // Wave 2: soft top shower after short delay
                        this.timers.push(setTimeout(() => {
                            if (!this.open) return;
                            const curW = window.innerWidth;
                            for (let i = 0; i < 42; i++) {
                                this.spawnBurst(curW * (0.1 + Math.random() * 0.8), -12, 1, Math.PI * 0.5, 0.7, 2.5, 6);
                            }
                            if (!this.rafId) this.animate();
                        }, 480));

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
                        if (this.particles.length > 0 && this.open) {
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
