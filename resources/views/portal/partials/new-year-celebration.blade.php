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

            <div class="relative z-10 px-5 py-5 sm:px-8 sm:py-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
                {{-- Centerpiece Year Typography + Greeting --}}
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6 min-w-0">
                    {{-- Luminous Year Emblem --}}
                    <div class="relative shrink-0 inline-flex items-center self-start sm:self-center sm:pr-6 sm:border-r sm:border-amber-400/25">
                        <svg aria-hidden="true" class="ny-sparkle-float w-4 h-4 text-amber-300 absolute -top-1.5 -left-2" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 1.5l1.9 6.6L20.5 10l-6.6 1.9L12 18.5l-1.9-6.6L3.5 10l6.6-1.9L12 1.5z" />
                        </svg>
                        <svg aria-hidden="true" class="ny-sparkle-float-delay w-3 h-3 text-orange-300 absolute -bottom-1 right-1 sm:right-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 1.5l1.9 6.6L20.5 10l-6.6 1.9L12 18.5l-1.9-6.6L3.5 10l6.6-1.9L12 1.5z" />
                        </svg>
                        <span class="ny-year-shimmer text-4xl sm:text-5xl font-black tracking-tighter leading-none tabular-nums">
                            {{ $newYear }}
                        </span>
                    </div>

                    {{-- Copy --}}
                    <div class="space-y-1 min-w-0">
                        @if($isNewYearPreview && ! $isNewYearWindow)
                            <div class="mb-0.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sky-400/15 text-sky-200 border border-sky-300/30">
                                    Mode Pratinjau
                                </span>
                            </div>
                        @endif
                        <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-tight">
                            Selamat Tahun Baru {{ $newYear }}
                        </h2>
                        <p class="text-xs sm:text-sm font-medium text-amber-200/90 truncate">
                            {{ $user->name }}
                        </p>
                    </div>
                </div>

                {{-- Aligned Action Controls (No Overlap) --}}
                <div class="flex items-center gap-2.5 shrink-0 md:self-center">
                    <button
                        type="button"
                        @click.stop="launch()"
                        class="flex-1 md:flex-none h-10 px-4 sm:px-5 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-orange-600 hover:from-amber-400 hover:via-orange-500 hover:to-orange-500 text-white text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-2 shadow-lg shadow-orange-600/25 border border-amber-300/40 cursor-pointer transition-all hover:scale-[1.02] active:scale-[0.98] whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                        <span>Luncurkan Kembang Api</span>
                    </button>
                    <button
                        type="button"
                        @click.stop="toggleSound()"
                        :aria-label="soundEnabled ? 'Matikan suara kembang api' : 'Aktifkan suara kembang api'"
                        :title="soundEnabled ? 'Matikan suara kembang api' : 'Aktifkan suara kembang api'"
                        class="h-10 w-10 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white border border-white/15 backdrop-blur-sm inline-flex items-center justify-center shrink-0 cursor-pointer transition-colors"
                    >
                        <svg x-show="soundEnabled" class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                        </svg>
                        <svg x-show="!soundEnabled" x-cloak class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        @click.stop="dismiss()"
                        aria-label="Tutup ucapan tahun baru"
                        title="Tutup"
                        class="h-10 w-10 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 hover:text-white border border-white/15 backdrop-blur-sm inline-flex items-center justify-center shrink-0 cursor-pointer transition-colors"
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
                    stars: [],
                    embers: [],
                    rafId: null,
                    bannerRafId: null,
                    lastBannerTs: 0,
                    timers: [],
                    reducedMotion: false,
                    soundEnabled: true,
                    _audioCtx: null,
                    _masterGain: null,
                    _noiseBuffer: null,
                    _shaperCurve: null,
                    _lastLaunchSfx: 0,
                    _lastBoomSfx: 0,
                    _unlockHandler: null,
                    _ctx: null,
                    _bCtx: null,
                    _cw: 0,
                    _ch: 0,
                    _bw: 0,
                    _bh: 0,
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
                        try {
                            this.soundEnabled = localStorage.getItem('sibima_ny_sound') !== '0';
                        } catch (e) {
                            this.soundEnabled = true;
                        }
                        this._unlockHandler = () => {
                            if (this.soundEnabled) this.ensureAudio();
                        };
                        window.addEventListener('pointerdown', this._unlockHandler, { once: true, passive: true });
                        window.addEventListener('keydown', this._unlockHandler, { once: true, passive: true });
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
                    ensureAudio() {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (!AudioCtx) return null;
                        try {
                            if (!this._audioCtx) {
                                const ctx = new AudioCtx();
                                const compressor = ctx.createDynamicsCompressor();
                                compressor.threshold.setValueAtTime(-14, ctx.currentTime);
                                compressor.knee.setValueAtTime(18, ctx.currentTime);
                                compressor.ratio.setValueAtTime(8, ctx.currentTime);
                                compressor.attack.setValueAtTime(0.003, ctx.currentTime);
                                compressor.release.setValueAtTime(0.22, ctx.currentTime);

                                const masterGain = ctx.createGain();
                                masterGain.gain.setValueAtTime(0.65, ctx.currentTime);

                                compressor.connect(masterGain);
                                masterGain.connect(ctx.destination);

                                // Reusable 2.0s white noise buffer for random-offset sampling
                                const bufferSize = Math.floor(ctx.sampleRate * 2.0);
                                const buffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
                                const data = buffer.getChannelData(0);
                                for (let i = 0; i < bufferSize; i++) {
                                    data[i] = Math.random() * 2 - 1;
                                }

                                // Soft-clipping curve for authentic pyrotechnic transient punch
                                const curveLen = 256;
                                const curve = new Float32Array(curveLen);
                                for (let i = 0; i < curveLen; i++) {
                                    const x = (i * 2) / curveLen - 1;
                                    curve[i] = Math.tanh(x * 2.4);
                                }

                                this._audioCtx = ctx;
                                this._masterGain = compressor;
                                this._noiseBuffer = buffer;
                                this._shaperCurve = curve;
                            }
                            if (this._audioCtx.state === 'suspended') {
                                this._audioCtx.resume().catch(() => {});
                            }
                            return this._audioCtx;
                        } catch (e) {
                            return null;
                        }
                    },
                    toggleSound() {
                        this.soundEnabled = !this.soundEnabled;
                        try {
                            localStorage.setItem('sibima_ny_sound', this.soundEnabled ? '1' : '0');
                        } catch (e) {}
                        if (this.soundEnabled) {
                            this.ensureAudio();
                        }
                    },
                    playLaunchSound(xRatio) {
                        if (!this.soundEnabled || this.reducedMotion) return;
                        const nowMs = performance.now();
                        if (nowMs - this._lastLaunchSfx < 80) return;
                        this._lastLaunchSfx = nowMs;

                        const ctx = this._audioCtx;
                        if (!ctx || ctx.state !== 'running' || !this._noiseBuffer || !this._masterGain) return;

                        try {
                            const t = ctx.currentTime;
                            let bus = this._masterGain;
                            if (ctx.createStereoPanner) {
                                const panner = ctx.createStereoPanner();
                                panner.pan.setValueAtTime(Math.max(-1, Math.min(1, xRatio * 2 - 1)), t);
                                panner.connect(this._masterGain);
                                bus = panner;
                            }

                            // 1. Short mortar tube "thwump" puff (pure filtered noise, no sine pitch)
                            const thump = ctx.createBufferSource();
                            thump.buffer = this._noiseBuffer;
                            const thumpLp = ctx.createBiquadFilter();
                            thumpLp.type = 'lowpass';
                            thumpLp.frequency.setValueAtTime(240 + Math.random() * 50, t);
                            thumpLp.frequency.exponentialRampToValueAtTime(90, t + 0.065);
                            const thumpGain = ctx.createGain();
                            thumpGain.gain.setValueAtTime(0.001, t);
                            thumpGain.gain.linearRampToValueAtTime(0.16, t + 0.008);
                            thumpGain.gain.exponentialRampToValueAtTime(0.001, t + 0.075);
                            thump.connect(thumpLp);
                            thumpLp.connect(thumpGain);
                            thumpGain.connect(bus);
                            thump.start(t, Math.random() * 1.4, 0.085);

                            // 2. Soft ascending fuse fizz as the shell climbs
                            const fizz = ctx.createBufferSource();
                            fizz.buffer = this._noiseBuffer;
                            const fizzBp = ctx.createBiquadFilter();
                            fizzBp.type = 'bandpass';
                            fizzBp.Q.setValueAtTime(1.1, t);
                            fizzBp.frequency.setValueAtTime(2200 + Math.random() * 600, t);
                            fizzBp.frequency.exponentialRampToValueAtTime(3600 + Math.random() * 400, t + 0.34);
                            const fizzGain = ctx.createGain();
                            fizzGain.gain.setValueAtTime(0.001, t);
                            fizzGain.gain.linearRampToValueAtTime(0.032, t + 0.03);
                            fizzGain.gain.exponentialRampToValueAtTime(0.001, t + 0.36);
                            fizz.connect(fizzBp);
                            fizzBp.connect(fizzGain);
                            fizzGain.connect(bus);
                            fizz.start(t, Math.random() * 1.2, 0.38);
                        } catch (e) {}
                    },
                    playBoomSound(x, style) {
                        if (!this.soundEnabled || this.reducedMotion) return;
                        const nowMs = performance.now();
                        if (nowMs - this._lastBoomSfx < 60) return;
                        this._lastBoomSfx = nowMs;

                        const ctx = this._audioCtx;
                        if (!ctx || ctx.state !== 'running' || !this._noiseBuffer || !this._masterGain) return;

                        try {
                            const t = ctx.currentTime;
                            const cw = this._cw || window.innerWidth || 1;
                            const panVal = Math.max(-1, Math.min(1, (x / cw) * 2 - 1));
                            let bus = this._masterGain;
                            if (ctx.createStereoPanner) {
                                const panner = ctx.createStereoPanner();
                                panner.pan.setValueAtTime(panVal, t);
                                panner.connect(this._masterGain);
                                bus = panner;
                            }

                            // Layer 1: Supersonic initial snap/crack (pure shaped noise — no sine drum tone)
                            const snap = ctx.createBufferSource();
                            snap.buffer = this._noiseBuffer;
                            const shaper = ctx.createWaveShaper();
                            if (this._shaperCurve) shaper.curve = this._shaperCurve;
                            const snapBp = ctx.createBiquadFilter();
                            snapBp.type = 'bandpass';
                            snapBp.Q.setValueAtTime(0.9, t);
                            snapBp.frequency.setValueAtTime(1500 + Math.random() * 900, t);
                            const snapGain = ctx.createGain();
                            snapGain.gain.setValueAtTime(0.001, t);
                            snapGain.gain.linearRampToValueAtTime(0.38, t + 0.002);
                            snapGain.gain.exponentialRampToValueAtTime(0.001, t + 0.055);
                            snap.connect(shaper);
                            shaper.connect(snapBp);
                            snapBp.connect(snapGain);
                            snapGain.connect(bus);
                            snap.start(t, Math.random() * 1.5, 0.065);

                            // Layer 2: Broadband concussion & rolling outdoor sky rumble (cascaded dual lowpass)
                            const rumble = ctx.createBufferSource();
                            rumble.buffer = this._noiseBuffer;
                            const lp1 = ctx.createBiquadFilter();
                            lp1.type = 'lowpass';
                            lp1.frequency.setValueAtTime(680 + Math.random() * 180, t);
                            lp1.frequency.exponentialRampToValueAtTime(95, t + 1.1);
                            const lp2 = ctx.createBiquadFilter();
                            lp2.type = 'lowpass';
                            lp2.frequency.setValueAtTime(700 + Math.random() * 160, t);
                            lp2.frequency.exponentialRampToValueAtTime(100, t + 1.15);
                            const rumbleGain = ctx.createGain();
                            rumbleGain.gain.setValueAtTime(0.001, t);
                            rumbleGain.gain.linearRampToValueAtTime(0.58, t + 0.014);
                            rumbleGain.gain.exponentialRampToValueAtTime(0.001, t + 1.18);
                            rumble.connect(lp1);
                            lp1.connect(lp2);
                            lp2.connect(rumbleGain);
                            rumbleGain.connect(bus);
                            rumble.start(t, Math.random() * 0.6, 1.25);

                            // Layer 3: Distant open-air echo tail
                            const echoDelay = 0.16 + Math.random() * 0.08;
                            const echo = ctx.createBufferSource();
                            echo.buffer = this._noiseBuffer;
                            const echoLp = ctx.createBiquadFilter();
                            echoLp.type = 'lowpass';
                            echoLp.frequency.setValueAtTime(300, t + echoDelay);
                            echoLp.frequency.exponentialRampToValueAtTime(85, t + echoDelay + 0.72);
                            const echoGain = ctx.createGain();
                            echoGain.gain.setValueAtTime(0.001, t + echoDelay);
                            echoGain.gain.linearRampToValueAtTime(0.16, t + echoDelay + 0.06);
                            echoGain.gain.exponentialRampToValueAtTime(0.001, t + echoDelay + 0.75);
                            echo.connect(echoLp);
                            echoLp.connect(echoGain);
                            echoGain.connect(bus);
                            echo.start(t + echoDelay, Math.random() * 0.8, 0.78);

                            // Layer 4: Dense randomized sparkle / crackle shower with slight stereo spread
                            const popCount = style === 'willow' ? 14 : (style === 'starburst' ? 12 : (style === 'double_ring' ? 10 : 7));
                            for (let i = 0; i < popCount; i++) {
                                const dt = 0.11 + Math.pow(Math.random(), 0.85) * 0.78;
                                const dur = 0.01 + Math.random() * 0.015;
                                const pop = ctx.createBufferSource();
                                pop.buffer = this._noiseBuffer;

                                const hp = ctx.createBiquadFilter();
                                hp.type = i % 2 === 0 ? 'highpass' : 'bandpass';
                                hp.frequency.setValueAtTime(2800 + Math.random() * 3700, t + dt);

                                const pGain = ctx.createGain();
                                const peak = 0.04 + Math.random() * 0.09;
                                pGain.gain.setValueAtTime(0.001, t + dt);
                                pGain.gain.linearRampToValueAtTime(peak, t + dt + 0.002);
                                pGain.gain.exponentialRampToValueAtTime(0.001, t + dt + dur);

                                pop.connect(hp);
                                hp.connect(pGain);
                                if (ctx.createStereoPanner) {
                                    const sp = ctx.createStereoPanner();
                                    sp.pan.setValueAtTime(Math.max(-1, Math.min(1, panVal + (Math.random() - 0.5) * 0.7)), t + dt);
                                    pGain.connect(sp);
                                    sp.connect(this._masterGain);
                                } else {
                                    pGain.connect(this._masterGain);
                                }
                                pop.start(t + dt, Math.random() * 1.6, dur + 0.01);
                            }
                        } catch (e) {}
                    },
                    resizeCanvas() {
                        const canvas = this.$refs.canvas;
                        if (!canvas) return;
                        // DPR = 1 cuts full-viewport GPU fillrate by up to 4x on HiDPI displays
                        const w = window.innerWidth;
                        const h = window.innerHeight;
                        if (this._cw !== w || this._ch !== h) {
                            canvas.width = w;
                            canvas.height = h;
                            this._cw = w;
                            this._ch = h;
                        }
                        if (!this._ctx) {
                            this._ctx = canvas.getContext('2d', { alpha: true });
                        }
                    },
                    resizeBannerCanvas() {
                        const bc = this.$refs.bannerCanvas;
                        if (!bc) return;
                        const rect = bc.getBoundingClientRect();
                        const w = Math.max(1, Math.round(rect.width));
                        const h = Math.max(1, Math.round(rect.height));
                        if (this._bw !== w || this._bh !== h) {
                            bc.width = w;
                            bc.height = h;
                            this._bw = w;
                            this._bh = h;
                        }
                        if (!this._bCtx) {
                            this._bCtx = bc.getContext('2d', { alpha: true });
                        }
                    },
                    initBannerSky() {
                        this.resizeBannerCanvas();
                        const w = this._bw || 900;
                        const h = this._bh || 140;
                        this.stars.length = 0;
                        for (let i = 0; i < 36; i++) {
                            this.stars.push({
                                x: Math.random() * w,
                                y: Math.random() * h,
                                r: 0.7 + Math.random() * 1.4,
                                phase: Math.random() * Math.PI * 2,
                                speed: 0.06 + Math.random() * 0.09,
                                gold: Math.random() < 0.55,
                            });
                        }
                        this.embers.length = 0;
                        for (let i = 0; i < 14; i++) {
                            this.embers.push({
                                x: Math.random() * w,
                                y: Math.random() * h,
                                vy: -(0.6 + Math.random() * 1.0),
                                vx: (Math.random() - 0.5) * 0.5,
                                r: 1.0 + Math.random() * 1.5,
                                alpha: 0.25 + Math.random() * 0.45,
                            });
                        }
                        this.lastBannerTs = 0;
                        this.renderBannerSky(0);
                    },
                    renderBannerSky(ts) {
                        const bc = this.$refs.bannerCanvas;
                        if (!bc || !this.open) {
                            this.bannerRafId = null;
                            return;
                        }
                        // Pause banner sky repaint while full-screen fireworks loop is busy
                        if (this.rafId !== null && !this.reducedMotion) {
                            this.bannerRafId = requestAnimationFrame((t) => this.renderBannerSky(t));
                            return;
                        }
                        // Throttle calm starlight canvas to ~20fps (50ms)
                        if (ts && ts - this.lastBannerTs < 50 && !this.reducedMotion) {
                            this.bannerRafId = requestAnimationFrame((t) => this.renderBannerSky(t));
                            return;
                        }
                        this.lastBannerTs = ts;

                        const ctx = this._bCtx || bc.getContext('2d');
                        if (!ctx) {
                            this.bannerRafId = null;
                            return;
                        }
                        const w = this._bw;
                        const h = this._bh;
                        ctx.clearRect(0, 0, w, h);

                        const stars = this.stars;
                        for (let i = 0; i < stars.length; i++) {
                            const s = stars[i];
                            if (!this.reducedMotion) s.phase += s.speed;
                            ctx.globalAlpha = 0.2 + 0.75 * Math.abs(Math.sin(s.phase));
                            ctx.fillStyle = s.gold ? '#fde68a' : '#ffffff';
                            ctx.beginPath();
                            ctx.arc(s.x, s.y, s.r, 0, 6.2832);
                            ctx.fill();
                        }

                        if (!this.reducedMotion) {
                            ctx.fillStyle = '#fbbf24';
                            const embers = this.embers;
                            for (let i = 0; i < embers.length; i++) {
                                const e = embers[i];
                                e.x += e.vx;
                                e.y += e.vy;
                                if (e.y < -8) {
                                    e.y = h + 6;
                                    e.x = Math.random() * w;
                                } else if (e.x < -8) {
                                    e.x = w + 6;
                                } else if (e.x > w + 8) {
                                    e.x = -6;
                                }
                                ctx.globalAlpha = e.alpha;
                                ctx.beginPath();
                                ctx.arc(e.x, e.y, e.r, 0, 6.2832);
                                ctx.fill();
                            }
                            ctx.globalAlpha = 1;
                            this.bannerRafId = requestAnimationFrame((t) => this.renderBannerSky(t));
                        } else {
                            ctx.globalAlpha = 1;
                            this.bannerRafId = null;
                        }
                    },
                    onBannerClick(event) {
                        if (this.reducedMotion) return;
                        this.ensureAudio();
                        this.resizeCanvas();
                        const styles = ['chrysanthemum', 'double_ring', 'willow', 'starburst'];
                        const style = styles[Math.floor(Math.random() * styles.length)];
                        const color = this.fwPalette[Math.floor(Math.random() * this.fwPalette.length)];
                        this.explodeFirework(event.clientX, event.clientY, style, color);
                        if (!this.rafId) this.animate();
                    },
                    spawnBurst(originX, originY, count, baseAngle, spread, speedMin, speedMax) {
                        const maxParticles = 480;
                        const room = maxParticles - this.particles.length;
                        if (room <= 0) {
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
                                size: 6 + Math.random() * 6,
                                isRect: Math.random() < 0.75,
                                color: this.palette[Math.floor(Math.random() * this.palette.length)],
                                rot: Math.random() * 6.2832,
                                vr: (Math.random() - 0.5) * 0.28,
                                tilt: Math.random() * 3.1416,
                                vt: 0.09 + Math.random() * 0.14,
                                grav: 0.16 + Math.random() * 0.07,
                                life: 0,
                                maxLife: 175 + Math.floor(Math.random() * 75),
                            });
                        }
                    },
                    spawnRocket(xRatio, targetYRatio, style) {
                        this.resizeCanvas();
                        const w = this._cw;
                        const h = this._ch;
                        const targetY = h * targetYRatio;
                        const distance = Math.max(130, h + 16 - targetY);
                        const speed = Math.sqrt(0.48 * distance) * (0.94 + Math.random() * 0.06);
                        const styles = ['chrysanthemum', 'double_ring', 'willow', 'starburst'];
                        const chosenStyle = style || styles[Math.floor(Math.random() * styles.length)];
                        const color = chosenStyle === 'willow'
                            ? '#d97706'
                            : this.fwPalette[Math.floor(Math.random() * this.fwPalette.length)];
                        this.rockets.push({
                            x: w * xRatio,
                            y: h + 14,
                            targetY,
                            vx: (Math.random() - 0.5) * 1.4,
                            vy: -speed,
                            color,
                            style: chosenStyle,
                        });
                        this.playLaunchSound(xRatio);
                        if (!this.rafId) this.animate();
                    },
                    explodeFirework(x, y, style, primaryColor) {
                        this.playBoomSound(x, style);
                        const maxSparks = 1350;
                        if (this.sparks.length >= maxSparks) {
                            this.sparks.splice(0, 110);
                        }
                        // Big burst flash + fast-expanding shockwave ring
                        this.sparks.push({
                            isFlash: true,
                            x,
                            y,
                            radius: 16,
                            maxRadius: 130 + Math.random() * 55,
                            color: primaryColor,
                            life: 0,
                            maxLife: 22,
                        });

                        if (style === 'starburst') {
                            const rays = 14;
                            for (let r = 0; r < rays; r++) {
                                const baseAngle = (6.2832 * r) / rays;
                                const ca = Math.cos(baseAngle);
                                const sa = Math.sin(baseAngle);
                                for (let j = 0; j < 5; j++) {
                                    const speed = 4.2 + j * 1.65;
                                    this.sparks.push({
                                        isFlash: false,
                                        x, y,
                                        vx: ca * speed + (Math.random() - 0.5) * 0.22,
                                        vy: sa * speed + (Math.random() - 0.5) * 0.22,
                                        color: (j & 1) === 0 ? primaryColor : '#f59e0b',
                                        size: j === 4 ? 4.2 : 3.2,
                                        grav: 0.08,
                                        drag: 0.972,
                                        twinkle: true,
                                        life: 0,
                                        maxLife: 70 + Math.floor(Math.random() * 20),
                                    });
                                }
                            }
                            return;
                        }

                        if (style === 'double_ring') {
                            const pair = this.fwPairs[Math.floor(Math.random() * this.fwPairs.length)];
                            for (let i = 0; i < 48; i++) {
                                const angle = (6.2832 * i) / 48 + (Math.random() - 0.5) * 0.06;
                                const speed = 8.4 + Math.random() * 2.0;
                                this.sparks.push({
                                    isFlash: false,
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed,
                                    color: pair[0],
                                    size: 3.6,
                                    grav: 0.08,
                                    drag: 0.972,
                                    twinkle: Math.random() < 0.35,
                                    life: 0,
                                    maxLife: 72 + Math.floor(Math.random() * 22),
                                });
                            }
                            for (let i = 0; i < 28; i++) {
                                const angle = (6.2832 * i) / 28 + (Math.random() - 0.5) * 0.09;
                                const speed = 4.6 + Math.random() * 1.4;
                                this.sparks.push({
                                    isFlash: false,
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed,
                                    color: pair[1],
                                    size: 3.0,
                                    grav: 0.07,
                                    drag: 0.97,
                                    twinkle: Math.random() < 0.4,
                                    life: 0,
                                    maxLife: 62 + Math.floor(Math.random() * 20),
                                });
                            }
                            return;
                        }

                        if (style === 'willow') {
                            const willowColors = ['#d97706', '#f59e0b', '#fbbf24', '#ea580c'];
                            for (let i = 0; i < 66; i++) {
                                const angle = (6.2832 * i) / 66 + (Math.random() - 0.5) * 0.22;
                                const speed = 3.8 + Math.random() * 6.4;
                                this.sparks.push({
                                    isFlash: false,
                                    x, y,
                                    vx: Math.cos(angle) * speed,
                                    vy: Math.sin(angle) * speed - 0.8,
                                    color: willowColors[i & 3],
                                    size: 3.2,
                                    grav: 0.11,
                                    drag: 0.974,
                                    twinkle: true,
                                    life: 0,
                                    maxLife: 92 + Math.floor(Math.random() * 30),
                                });
                            }
                            return;
                        }

                        // Default: chrysanthemum (wide, dense bloom)
                        const accent = Math.random() < 0.5 ? '#f59e0b' : '#e11d48';
                        for (let i = 0; i < 72; i++) {
                            const angle = Math.random() * 6.2832;
                            const speed = 3.2 + Math.pow(Math.random(), 0.65) * 7.6;
                            this.sparks.push({
                                isFlash: false,
                                x, y,
                                vx: Math.cos(angle) * speed,
                                vy: Math.sin(angle) * speed,
                                color: Math.random() < 0.78 ? primaryColor : accent,
                                size: 3.4,
                                grav: 0.085,
                                drag: 0.972,
                                twinkle: Math.random() < 0.38,
                                life: 0,
                                maxLife: 70 + Math.floor(Math.random() * 24),
                            });
                        }
                    },
                    launch() {
                        if (this.reducedMotion) return;
                        this.ensureAudio();

                        this.resizeCanvas();
                        const w = this._cw;
                        const h = this._ch;

                        // Opening volley: 3 confetti cannons + 5 rockets
                        this.spawnBurst(w * 0.05, h * 0.88, 70, -1.06, 0.60, 11, 21);
                        this.spawnBurst(w * 0.50, h * 0.92, 50, -1.57, 0.72, 11, 19);
                        this.spawnBurst(w * 0.95, h * 0.88, 70, -2.08, 0.60, 11, 21);
                        this.spawnRocket(0.14, 0.28, 'chrysanthemum');
                        this.spawnRocket(0.32, 0.20, 'starburst');
                        this.spawnRocket(0.50, 0.16, 'double_ring');
                        this.spawnRocket(0.68, 0.22, 'willow');
                        this.spawnRocket(0.86, 0.29, 'chrysanthemum');

                        // 36 rockets total incl. opening & 2-salvo grand finale
                        const schedule = [
                            [380,  [[0.24, 0.26, 'double_ring'], [0.76, 0.24, 'starburst']]],
                            [780,  [[0.40, 0.18, 'willow'], [0.60, 0.24, 'chrysanthemum']]],
                            [1180, [[0.14, 0.32, 'starburst'], [0.50, 0.28, 'double_ring'], [0.86, 0.22, 'willow']]],
                            [1620, [[0.28, 0.22, 'chrysanthemum'], [0.72, 0.19, 'double_ring']]],
                            [2060, [[0.18, 0.28, 'willow'], [0.46, 0.16, 'starburst'], [0.82, 0.30, 'chrysanthemum']]],
                            [2500, [[0.34, 0.24, 'double_ring'], [0.66, 0.26, 'willow']]],
                            [2940, [[0.12, 0.24, 'chrysanthemum'], [0.52, 0.20, 'starburst'], [0.88, 0.28, 'double_ring']]],
                            [3400, [[0.26, 0.18, 'willow'], [0.74, 0.22, 'chrysanthemum']]],
                            [3840, [[0.38, 0.28, 'starburst'], [0.62, 0.18, 'double_ring']]],
                            [4240, [[0.18, 0.26, 'chrysanthemum'], [0.82, 0.24, 'starburst']]],
                            // Grand Finale Salvo 1 (4 rockets)
                            [4620, [[0.18, 0.22, 'double_ring'], [0.40, 0.16, 'starburst'], [0.60, 0.18, 'willow'], [0.82, 0.24, 'chrysanthemum']]],
                            // Grand Finale Salvo 2 (4 rockets)
                            [5200, [[0.16, 0.26, 'starburst'], [0.38, 0.17, 'double_ring'], [0.62, 0.17, 'willow'], [0.84, 0.25, 'starburst']]],
                        ];

                        schedule.forEach(([delay, volley]) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                for (let i = 0; i < volley.length; i++) {
                                    this.spawnRocket(volley[i][0], volley[i][1], volley[i][2]);
                                }
                            }, delay));
                        });

                        // Side confetti cannon encores (2.5s & 4.9s)
                        [2500, 4900].forEach((delay) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                this.spawnBurst(this._cw * 0.05, this._ch * 0.86, 55, -1.06, 0.60, 11, 20);
                                this.spawnBurst(this._cw * 0.95, this._ch * 0.86, 55, -2.08, 0.60, 11, 20);
                                if (!this.rafId) this.animate();
                            }, delay));
                        });

                        // Continuous confetti showers (5 waves)
                        [480, 1450, 2500, 3650, 4800].forEach((delay) => {
                            this.timers.push(setTimeout(() => {
                                if (!this.open) return;
                                const curW = this._cw;
                                for (let i = 0; i < 48; i++) {
                                    this.spawnBurst(curW * (0.04 + Math.random() * 0.92), -12, 1, 1.57, 0.76, 2.8, 6.4);
                                }
                                if (!this.rafId) this.animate();
                            }, delay));
                        });

                        if (!this.rafId) {
                            this.animate();
                        }
                    },
                    animate() {
                        const ctx = this._ctx;
                        if (!ctx || !this.open) {
                            this.rafId = null;
                            return;
                        }
                        const w = this._cw;
                        const h = this._ch;
                        ctx.setTransform(1, 0, 0, 1, 0, 0);
                        ctx.clearRect(0, 0, w, h);

                        // 1. Rockets (in-place compaction, velocity tail, no save/restore)
                        ctx.lineCap = 'round';
                        let rw = 0;
                        const rockets = this.rockets;
                        for (let i = 0; i < rockets.length; i++) {
                            const r = rockets[i];
                            r.vy += 0.24;
                            r.x += r.vx;
                            r.y += r.vy;

                            ctx.globalAlpha = 0.8;
                            ctx.strokeStyle = r.color;
                            ctx.lineWidth = 3.2;
                            ctx.beginPath();
                            ctx.moveTo(r.x - r.vx * 3.5, r.y - r.vy * 3.5);
                            ctx.lineTo(r.x, r.y);
                            ctx.stroke();

                            ctx.globalAlpha = 1;
                            ctx.fillStyle = '#ffffff';
                            ctx.beginPath();
                            ctx.arc(r.x, r.y, 2.6, 0, 6.2832);
                            ctx.fill();

                            if (r.y <= r.targetY || r.vy >= -1.2) {
                                this.explodeFirework(r.x, r.y, r.style, r.color);
                            } else {
                                rockets[rw++] = r;
                            }
                        }
                        rockets.length = rw;

                        // 2. Sparks & flashes (in-place compaction, velocity streak, zero allocations)
                        let sw = 0;
                        const sparks = this.sparks;
                        for (let i = 0; i < sparks.length; i++) {
                            const s = sparks[i];
                            s.life++;
                            if (s.life >= s.maxLife) continue;

                            if (s.isFlash) {
                                const prog = s.life / s.maxLife;
                                const curR = s.radius + (s.maxRadius - s.radius) * prog;
                                const fade = 1 - prog;
                                ctx.globalAlpha = fade * 0.32;
                                ctx.fillStyle = s.color;
                                ctx.beginPath();
                                ctx.arc(s.x, s.y, curR, 0, 6.2832);
                                ctx.fill();
                                // Crisp shockwave ring expanding outward
                                ctx.globalAlpha = fade * 0.6;
                                ctx.strokeStyle = s.color;
                                ctx.lineWidth = Math.max(1.2, 3.2 * fade);
                                ctx.beginPath();
                                ctx.arc(s.x, s.y, curR * 1.18, 0, 6.2832);
                                ctx.stroke();
                                sparks[sw++] = s;
                                continue;
                            }

                            const px = s.x;
                            const py = s.y;
                            s.vx *= s.drag;
                            s.vy = s.vy * s.drag + s.grav;
                            s.x += s.vx;
                            s.y += s.vy;

                            const baseAlpha = 1 - s.life / s.maxLife;
                            const alpha = s.twinkle && s.life > s.maxLife * 0.55
                                ? baseAlpha * (0.4 + 0.6 * Math.abs(Math.sin(s.life * 0.9)))
                                : baseAlpha;
                            if (alpha <= 0.03 || s.y > h + 28) continue;

                            ctx.globalAlpha = alpha;
                            ctx.strokeStyle = s.color;
                            ctx.lineWidth = s.size;
                            ctx.beginPath();
                            ctx.moveTo(px - s.vx * 3.4, py - s.vy * 3.4);
                            ctx.lineTo(s.x, s.y);
                            ctx.stroke();

                            // Bright spark head using ultra-fast fillRect (no arc overhead)
                            ctx.fillStyle = s.color;
                            const hs = s.size * 1.15;
                            ctx.fillRect(s.x - hs * 0.5, s.y - hs * 0.5, hs, hs);

                            sparks[sw++] = s;
                        }
                        sparks.length = sw;

                        // 3. Confetti (in-place compaction, direct setTransform instead of save/restore)
                        let pw = 0;
                        const particles = this.particles;
                        for (let i = 0; i < particles.length; i++) {
                            const p = particles[i];
                            p.life++;
                            p.vx *= 0.985;
                            p.vy = p.vy * 0.985 + p.grav;
                            p.x += p.vx;
                            p.y += p.vy;
                            p.rot += p.vr;
                            p.tilt += p.vt;

                            const fadeStart = p.maxLife - 50;
                            const alpha = p.life > fadeStart ? Math.max(0, 1 - (p.life - fadeStart) / 50) : 1;
                            if (alpha <= 0 || p.y > h + 28 || p.life >= p.maxLife) continue;

                            ctx.globalAlpha = alpha;
                            ctx.fillStyle = p.color;
                            if (p.isRect) {
                                const cosR = Math.cos(p.rot);
                                const sinR = Math.sin(p.rot);
                                const sy = Math.cos(p.tilt);
                                ctx.setTransform(cosR, sinR, -sinR * sy, cosR * sy, p.x, p.y);
                                ctx.fillRect(-p.size * 0.5, -p.size * 0.28, p.size, p.size * 0.56);
                            } else {
                                ctx.setTransform(1, 0, 0, 1, p.x, p.y);
                                ctx.beginPath();
                                ctx.arc(0, 0, p.size * 0.36, 0, 6.2832);
                                ctx.fill();
                            }
                            particles[pw++] = p;
                        }
                        particles.length = pw;

                        ctx.setTransform(1, 0, 0, 1, 0, 0);
                        ctx.globalAlpha = 1;

                        if ((particles.length > 0 || rockets.length > 0 || sparks.length > 0) && this.open) {
                            this.rafId = requestAnimationFrame(() => this.animate());
                        } else {
                            ctx.clearRect(0, 0, w, h);
                            this.rafId = null;
                        }
                    },
                    dismiss() {
                        this.open = false;
                        for (let i = 0; i < this.timers.length; i++) {
                            clearTimeout(this.timers[i]);
                        }
                        this.timers.length = 0;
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
                        if (this._unlockHandler) {
                            window.removeEventListener('pointerdown', this._unlockHandler);
                            window.removeEventListener('keydown', this._unlockHandler);
                            this._unlockHandler = null;
                        }
                        if (this._audioCtx) {
                            try {
                                this._audioCtx.close().catch(() => {});
                            } catch (e) {}
                            this._audioCtx = null;
                        }
                        this.particles.length = 0;
                        this.rockets.length = 0;
                        this.sparks.length = 0;
                        if (this._ctx) {
                            this._ctx.setTransform(1, 0, 0, 1, 0, 0);
                            this._ctx.clearRect(0, 0, this._cw, this._ch);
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
