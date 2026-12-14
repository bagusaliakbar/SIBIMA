<section
    data-orb-pane
    tabindex="0"
    aria-label="Peta konstelasi 3D enam layanan bimbingan SIBIMA"
    class="hidden lg:flex lg:sticky lg:top-0 lg:h-screen flex-col justify-between relative overflow-hidden bg-slate-100 dark:bg-[#070b14] px-8 xl:px-10 py-7 select-none focus:outline-none"
>
    {{-- Subtle Tech Dot-Grid restricted to visual showcase pane --}}
    <svg class="absolute inset-0 w-full h-full pointer-events-none z-0 text-slate-400/35 dark:text-slate-600/30" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <pattern id="sibima-orb-dots" width="24" height="24" patternUnits="userSpaceOnUse">
                <circle cx="2" cy="2" r="1.15" fill="currentColor" />
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#sibima-orb-dots)" />
    </svg>

    {{-- Top Minimal Eyebrow & Live Stage Readout Pill --}}
    <div class="relative z-10 flex items-center justify-between gap-3 flex-wrap">
        <span class="inline-flex items-center gap-2 text-[11.5px] font-bold uppercase tracking-[0.06em] text-slate-500 dark:text-slate-400">
            <span class="w-2 h-2 rounded-full bg-orange-600 dark:bg-orange-500"></span>
            <span>Layanan Bimbingan SIBIMA &bull; 6 Modul</span>
        </span>
        <span
            data-orb-readout
            class="font-mono text-[11.5px] font-semibold tabular-nums text-slate-900 dark:text-slate-100 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-800 rounded-full px-3 py-1 shadow-2xs"
        >
            01 &middot; Bimbingan PA &middot; Aktif
        </span>
    </div>

    {{-- Seamless Center 3D Canvas (no border box) --}}
    <div data-orb-stage class="relative z-10 flex-1 min-h-[340px] w-full cursor-grab active:cursor-grabbing touch-none">
        <canvas data-orb-canvas class="block w-full h-full"></canvas>
    </div>

    {{-- Bottom Anchored Frosted Stepper Dock --}}
    <div class="relative z-10 w-full max-w-[740px] mx-auto rounded-2xl bg-white/85 dark:bg-slate-900/80 backdrop-blur-md border border-slate-200/90 dark:border-slate-800 p-4 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span data-orb-step-tag class="inline-flex items-center px-2 py-0.5 rounded-md bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 font-mono text-[10.5px] font-bold tracking-wide text-orange-700 dark:text-orange-300 shrink-0">
                    LAYANAN 01
                </span>
                <span data-orb-req class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">
                    Bimbingan Akademik &amp; Non Akademik — perwalian, IPS/IPK &amp; Kartu Kendali
                </span>
            </div>
            <span data-orb-pct-header class="font-mono text-xs font-bold shrink-0 text-emerald-600 dark:text-emerald-400">
                Aktif
            </span>
        </div>

        {{-- Continuous Milestone Progress Bar --}}
        <div class="mt-2.5 h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden" aria-hidden="true">
            <div data-orb-progress-bar class="h-full rounded-full bg-orange-600 dark:bg-orange-500 transition-all duration-300 ease-out" style="width: 17%"></div>
        </div>

        <div class="mt-3.5 grid grid-cols-3 gap-2" role="group" aria-label="Pilih layanan bimbingan SIBIMA">
            @php
                $orbStages = [
                    ['code' => '01', 'label' => 'Bimbingan PA', 'status' => 'Aktif', 'isAvailable' => true],
                    ['code' => '02', 'label' => 'MBKM / PDPS', 'status' => 'Aktif', 'isAvailable' => true],
                    ['code' => '03', 'label' => 'Tugas Akhir', 'status' => 'Aktif', 'isAvailable' => true],
                    ['code' => '04', 'label' => 'Pengelolaan Alumni', 'status' => 'Segera', 'isAvailable' => false],
                    ['code' => '05', 'label' => 'Tracer Study', 'status' => 'Segera', 'isAvailable' => false],
                    ['code' => '06', 'label' => 'Dashboard Eksekutif', 'status' => 'Segera', 'isAvailable' => false],
                ];
            @endphp

            @foreach($orbStages as $idx => $st)
                <button
                    type="button"
                    data-orb-stage-btn="{{ $idx }}"
                    data-active="{{ $idx === 0 ? 'true' : 'false' }}"
                    aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}"
                    class="orb-stage-btn group flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer {{ $idx === 0 ? 'bg-orange-50/90 dark:bg-orange-950/40 border-orange-500 ring-1 ring-orange-500/20 text-slate-900 dark:text-white shadow-2xs' : 'bg-transparent border-slate-200/80 dark:border-slate-800/90 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 hover:border-slate-300 dark:hover:border-slate-700' }}"
                >
                    <span class="flex items-center gap-2 min-w-0">
                        <span data-orb-badge class="w-5 h-5 rounded-md flex items-center justify-center font-mono text-[10.5px] font-bold shrink-0 transition-colors {{ $idx === 0 ? 'bg-orange-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }}">
                            {{ $st['code'] }}
                        </span>
                        <span class="text-xs font-semibold truncate">{{ $st['label'] }}</span>
                    </span>
                    <span data-orb-pct class="font-mono text-[10.5px] font-bold shrink-0 {{ $idx === 0 ? 'text-orange-600 dark:text-orange-400' : ($st['isAvailable'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500') }}">{{ $st['status'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <script>
        (function () {
            const pane = document.querySelector('[data-orb-pane]');
            if (!pane) return;

            const stageViewport = pane.querySelector('[data-orb-stage]');
            const canvas = pane.querySelector('[data-orb-canvas]');
            if (!stageViewport || !canvas) return;

            const ctx = canvas.getContext('2d');
            const readoutBadge = pane.querySelector('[data-orb-readout]');
            const stepTag = pane.querySelector('[data-orb-step-tag]');
            const reqText = pane.querySelector('[data-orb-req]');
            const pctHeader = pane.querySelector('[data-orb-pct-header]');
            const progressBar = pane.querySelector('[data-orb-progress-bar]');
            const stageBtns = Array.from(pane.querySelectorAll('[data-orb-stage-btn]'));
            const STAGES = [
                { id: 1, code: '01', short: '01', label: 'Bimbingan PA', status: 'Aktif', isAvailable: true, pct: 17, req: 'Bimbingan Akademik & Non Akademik — perwalian, IPS/IPK & Kartu Kendali' },
                { id: 2, code: '02', short: '02', label: 'MBKM / PDPS', status: 'Aktif', isAvailable: true, pct: 33, req: 'Pengajuan MBKM & PDPS, bimbingan dosen/mitra, logbook & konversi SKS' },
                { id: 3, code: '03', short: '03', label: 'Tugas Akhir', status: 'Aktif', isAvailable: true, pct: 50, req: 'Bimbingan Tugas Akhir — judul, bimbingan terstruktur, seminar, sidang & SKL' },
                { id: 4, code: '04', short: '04', label: 'Pengelolaan Alumni', status: 'Segera', isAvailable: false, pct: 67, req: 'Basis data lulusan terintegrasi PDDIKTI, karier & jejaring alumni' },
                { id: 5, code: '05', short: '05', label: 'Tracer Study', status: 'Segera', isAvailable: false, pct: 83, req: 'Pelacakan lulusan standar Dikti & survei kepuasan pengguna lulusan' },
                { id: 6, code: '06', short: '06', label: 'Dashboard Eksekutif', status: 'Segera', isAvailable: false, pct: 100, req: 'Ringkasan strategis pimpinan lintas modul untuk AMI & akreditasi' },
            ];

            const desktopMq = window.matchMedia('(min-width: 1024px)');
            const reducedMq = window.matchMedia('(prefers-reduced-motion: reduce)');
            let isDark = document.documentElement.classList.contains('dark');
            let activeStageIdx = 0;

            let viewW = 680, viewH = 440;
            function resizeCanvas() {
                if (!desktopMq.matches) return;
                const r = stageViewport.getBoundingClientRect();
                viewW = Math.max(300, Math.round(r.width || 680));
                viewH = Math.max(300, Math.round(r.height || 440));
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                canvas.width = Math.round(viewW * dpr);
                canvas.height = Math.round(viewH * dpr);
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            }

            // 3D math primitives
            const norm3 = ([x, y, z]) => {
                const l = Math.hypot(x, y, z) || 1;
                return [x / l, y / l, z / l];
            };
            const dot3 = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
            const sub3 = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
            const cross3 = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
            const rotX = ([x, y, z], a) => { const c = Math.cos(a), s = Math.sin(a); return [x, y * c - z * s, y * s + z * c]; };
            const rotY = ([x, y, z], a) => { const c = Math.cos(a), s = Math.sin(a); return [x * c + z * s, y, -x * s + z * c]; };
            const rotZ = ([x, y, z], a) => { const c = Math.cos(a), s = Math.sin(a); return [x * c - y * s, x * s + y * c, z]; };
            const slerp3 = (a, b, t) => {
                const d = Math.max(-0.999, Math.min(0.999, dot3(a, b)));
                const omega = Math.acos(d);
                if (omega < 1e-4) return norm3([a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, a[2] + (b[2] - a[2]) * t]);
                const s = Math.sin(omega);
                const w0 = Math.sin((1 - t) * omega) / s;
                const w1 = Math.sin(t * omega) / s;
                return [a[0] * w0 + b[0] * w1, a[1] * w0 + b[1] * w1, a[2] * w0 + b[2] * w1];
            };
            const project = ([x, y, z], fov = 720, cx = viewW / 2, cy = viewH / 2 - 4) => {
                const scale = fov / Math.max(150, fov - z);
                return [cx + x * scale, cy + y * scale, scale, z];
            };

            // Outer Fibonacci Constellation Lattice (92 vertices)
            const ORB_N = 92;
            const orbVerts = [];
            const golden = Math.PI * (3 - Math.sqrt(5));
            for (let i = 0; i < ORB_N; i++) {
                const y = 1 - (i / (ORB_N - 1)) * 2;
                const r = Math.sqrt(1 - y * y);
                const theta = golden * i;
                orbVerts.push([Math.cos(theta) * r, y, Math.sin(theta) * r]);
            }
            const orbEdges = [];
            for (let i = 0; i < ORB_N; i++) {
                for (let j = i + 1; j < ORB_N; j++) {
                    const d = Math.hypot(orbVerts[i][0] - orbVerts[j][0], orbVerts[i][1] - orbVerts[j][1], orbVerts[i][2] - orbVerts[j][2]);
                    if (d < 0.45) orbEdges.push([i, j]);
                }
            }

            // Inner Counter-Rotating Icosahedral Core
            const PHI = (1 + Math.sqrt(5)) / 2;
            const icoVerts = [
                [-1, PHI, 0], [1, PHI, 0], [-1, -PHI, 0], [1, -PHI, 0],
                [0, -1, PHI], [0, 1, PHI], [0, -1, -PHI], [0, 1, -PHI],
                [PHI, 0, -1], [PHI, 0, 1], [-PHI, 0, -1], [-PHI, 0, 1],
            ].map(norm3);
            const icoFaces = [
                [0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11],
                [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
                [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9],
                [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1],
            ];

            // 6 Milestone Anchors along 360 deg undulating belt
            const LATS = [-0.24, 0.20, -0.26, 0.18, -0.22, 0.14];
            const LONS = STAGES.map((_, i) => (i * Math.PI) / 3);
            const milestoneAnchors = STAGES.map((_, i) => {
                const lon = LONS[i], lat = LATS[i];
                return norm3([Math.sin(lon) * Math.cos(lat), Math.sin(lat), Math.cos(lon) * Math.cos(lat)]);
            });
            const STAGE_YAWS = LONS.map((lon) => -lon);
            const STAGE_PITCHES = LATS.map((lat) => lat + 0.14);

            const particles = Array.from({ length: 28 }, (_, i) => ({
                a: (i / 28) * Math.PI * 2,
                r: 1.32 + (i % 6) * 0.14,
                y: ((i % 7) - 3) * 0.28,
                speed: 0.06 + (i % 4) * 0.035,
                size: 1.0 + (i % 3) * 0.55,
            }));

            let yaw = STAGE_YAWS[0], pitch = STAGE_PITCHES[0];
            let dragYaw = 0, dragPitch = 0, velYaw = 0, velPitch = 0;
            let isDragging = false, pointerDownPos = null, lastPointerPos = null;
            let hover = { x: 0, y: 0, tx: 0, ty: 0 };
            let progressSmooth = STAGES[0].pct / 100;
            let touring = !reducedMq.matches;
            let tourClock = 0, idleTimer = 0, lastNow = 0, rafId = 0;
            let renderedHubs = [];

            function palette() {
                return isDark
                    ? {
                        aura: 'rgba(249, 115, 22, 0.17)',
                        slateAura: 'rgba(56, 189, 248, 0.08)',
                        globeFill0: 'rgba(30, 41, 59, 0.36)',
                        globeFill1: 'rgba(15, 23, 42, 0.68)',
                        globeRim: 'rgba(148, 163, 184, 0.25)',
                        globeSpec: 'rgba(255, 255, 255, 0.12)',
                        wire: 'rgba(148, 163, 184, 0.22)',
                        wireLit: 'rgba(249, 115, 22, 0.45)',
                        dot: 'rgba(226, 232, 240, 0.72)',
                        accent: '#f97316',
                        accentBright: '#fb923c',
                        accentSoft: 'rgba(249, 115, 22, 0.22)',
                        ringTrack: 'rgba(148, 163, 184, 0.24)',
                        nodeBg: '#1e293b',
                        nodeStroke: '#64748b',
                        calloutBg: 'rgba(15, 23, 42, 0.90)',
                        calloutBorder: 'rgba(249, 115, 22, 0.65)',
                        textMain: '#f8fafc',
                        shadow: 'rgba(2, 6, 23, 0.55)',
                        coreBase: [30, 20, 18],
                        coreLit: [154, 52, 18],
                    }
                    : {
                        aura: 'rgba(234, 88, 12, 0.11)',
                        slateAura: 'rgba(100, 116, 139, 0.10)',
                        globeFill0: 'rgba(255, 255, 255, 0.64)',
                        globeFill1: 'rgba(203, 213, 225, 0.44)',
                        globeRim: 'rgba(100, 116, 139, 0.30)',
                        globeSpec: 'rgba(255, 255, 255, 0.88)',
                        wire: 'rgba(100, 116, 139, 0.22)',
                        wireLit: 'rgba(234, 88, 12, 0.38)',
                        dot: 'rgba(51, 65, 85, 0.65)',
                        accent: '#ea580c',
                        accentBright: '#f97316',
                        accentSoft: 'rgba(234, 88, 12, 0.15)',
                        ringTrack: 'rgba(100, 116, 139, 0.28)',
                        nodeBg: '#ffffff',
                        nodeStroke: '#64748b',
                        calloutBg: 'rgba(255, 255, 255, 0.94)',
                        calloutBorder: 'rgba(234, 88, 12, 0.55)',
                        textMain: '#0f172a',
                        shadow: 'rgba(15, 23, 42, 0.11)',
                        coreBase: [226, 232, 240],
                        coreLit: [253, 186, 116],
                    };
            }

            function drawRoundedRect(x, y, w, h, r) {
                ctx.beginPath();
                ctx.moveTo(x + r, y);
                ctx.arcTo(x + w, y, x + w, y + h, r);
                ctx.arcTo(x + w, y + h, x, y + h, r);
                ctx.arcTo(x, y + h, x, y, r);
                ctx.arcTo(x, y, x + w, y, r);
                ctx.closePath();
            }

            function drawEqLead(pt, pal) {
                ctx.globalAlpha = 0.45;
                ctx.fillStyle = pal.accentBright;
                ctx.beginPath(); ctx.arc(pt[0], pt[1], 6.5 * pt[2], 0, Math.PI * 2); ctx.fill();
                ctx.globalAlpha = 1;
                ctx.fillStyle = '#ffffff';
                ctx.strokeStyle = pal.accent;
                ctx.lineWidth = 1.6;
                ctx.beginPath(); ctx.arc(pt[0], pt[1], 3.2 * pt[2], 0, Math.PI * 2); ctx.fill(); ctx.stroke();
            }

            function drawOrb(now) {
                if (!desktopMq.matches) return;
                const timeSec = now / 1000;
                const pal = palette();
                ctx.clearRect(0, 0, viewW, viewH);

                const cx = viewW / 2;
                const cy = viewH / 2 - 6;
                const R = Math.min(viewW * 0.34, viewH * 0.37, 200);

                // Seamless radial glow + floor shadow
                const aura = ctx.createRadialGradient(cx, cy, R * 0.1, cx, cy, R * 1.75);
                aura.addColorStop(0, pal.aura);
                aura.addColorStop(0.55, pal.slateAura);
                aura.addColorStop(1, 'rgba(0,0,0,0)');
                ctx.fillStyle = aura;
                ctx.fillRect(0, 0, viewW, viewH);

                const fl = ctx.createRadialGradient(cx, cy + R * 1.28, 6, cx, cy + R * 1.28, R * 1.15);
                fl.addColorStop(0, pal.shadow);
                fl.addColorStop(1, 'rgba(0,0,0,0)');
                ctx.fillStyle = fl;
                ctx.beginPath();
                ctx.ellipse(cx, cy + R * 1.28, R * 1.15, 19, 0, 0, Math.PI * 2);
                ctx.fill();

                const totalYaw = yaw + dragYaw + hover.x * 0.32;
                const totalPitch = pitch + dragPitch - hover.y * 0.24;
                const xform = (v, rScale = R) => {
                    let p = rotY(v, totalYaw);
                    p = rotX(p, totalPitch);
                    return [p[0] * rScale, p[1] * rScale, p[2] * rScale];
                };

                for (const pt of particles) {
                    const a = pt.a + (reducedMq.matches ? 0 : timeSec * pt.speed);
                    const p3 = xform([Math.cos(a) * pt.r, pt.y, Math.sin(a) * pt.r], R);
                    const pr = project(p3, 720, cx, cy);
                    ctx.globalAlpha = Math.max(0.14, Math.min(0.52, (pr[3] + R * 1.5) / (3 * R)));
                    ctx.fillStyle = pt.size > 1.6 ? pal.accentBright : pal.dot;
                    ctx.beginPath(); ctx.arc(pr[0], pr[1], pt.size * pr[2], 0, Math.PI * 2); ctx.fill();
                }
                ctx.globalAlpha = 1;

                // Equatorial progress ring
                const eqSteps = 72;
                const eqRadius = R * 1.25;
                const eqBack = [], eqFront = [];
                const eqXform = (ang) => {
                    let p = [Math.cos(ang) * eqRadius, 0, Math.sin(ang) * eqRadius];
                    p = rotZ(p, -0.22 + hover.x * 0.14);
                    p = rotX(p, 0.36 - hover.y * 0.14);
                    return p;
                };
                let prevEq = null;
                for (let i = 0; i <= eqSteps; i++) {
                    const share = i / eqSteps;
                    const ang = -Math.PI / 2 + share * Math.PI * 2;
                    const p3 = eqXform(ang);
                    const pr = project(p3, 720, cx, cy);
                    if (prevEq) {
                        const seg = { a: prevEq, b: pr, z: (prevEq[3] + pr[3]) / 2, lit: share <= progressSmooth + 0.005 };
                        (seg.z < 0 ? eqBack : eqFront).push(seg);
                    }
                    prevEq = pr;
                }
                const leadAng = -Math.PI / 2 + progressSmooth * Math.PI * 2;
                const leadP3 = eqXform(leadAng);
                const leadPt = project(leadP3, 720, cx, cy);

                const drawEqSeg = (seg) => {
                    ctx.strokeStyle = seg.lit ? pal.accent : pal.ringTrack;
                    ctx.lineWidth = seg.lit ? 2.4 : 1.1;
                    ctx.globalAlpha = seg.lit ? 0.92 : 0.65;
                    ctx.beginPath(); ctx.moveTo(seg.a[0], seg.a[1]); ctx.lineTo(seg.b[0], seg.b[1]); ctx.stroke();
                };
                eqBack.forEach(drawEqSeg);
                if (leadP3[2] < 0) drawEqLead(leadPt, pal);

                // Geodesic lattice
                const activeAnchorWorld = milestoneAnchors[activeStageIdx];
                const pVerts = orbVerts.map((v) => ({
                    pt: project(xform(v), 720, cx, cy),
                    nearActive: dot3(v, activeAnchorWorld) > 0.72,
                }));
                const backEdges = [], frontEdges = [];
                orbEdges.forEach(([a, b]) => {
                    const va = pVerts[a], vb = pVerts[b];
                    const z = (va.pt[3] + vb.pt[3]) / 2;
                    (z < 0 ? backEdges : frontEdges).push({ a: va.pt, b: vb.pt, z, lit: va.nearActive || vb.nearActive });
                });
                backEdges.sort((u, v) => u.z - v.z).forEach((e) => {
                    ctx.strokeStyle = e.lit ? pal.wireLit : pal.wire;
                    ctx.globalAlpha = Math.max(0.08, Math.min(0.42, (e.z + R) / (2 * R)));
                    ctx.lineWidth = e.lit ? 1.15 : 0.85;
                    ctx.beginPath(); ctx.moveTo(e.a[0], e.a[1]); ctx.lineTo(e.b[0], e.b[1]); ctx.stroke();
                });
                ctx.globalAlpha = 1;

                // Translucent Globe + Counter-Rotating Core
                const globeGrad = ctx.createRadialGradient(cx - R * 0.34, cy - R * 0.36, R * 0.08, cx, cy, R);
                globeGrad.addColorStop(0, pal.globeSpec);
                globeGrad.addColorStop(0.45, pal.globeFill0);
                globeGrad.addColorStop(1, pal.globeFill1);
                ctx.fillStyle = globeGrad;
                ctx.strokeStyle = pal.globeRim;
                ctx.lineWidth = 1.2;
                ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI * 2); ctx.fill(); ctx.stroke();

                const coreSpinY = -totalYaw * 1.15 + (reducedMq.matches ? 0 : timeSec * 0.32);
                const coreSpinX = totalPitch * 0.75 + 0.35;
                const breath = reducedMq.matches ? 1 : 1 + Math.sin(timeSec * 1.8) * 0.035;
                const coreR = R * 0.35 * breath;
                const coreV = icoVerts.map((v) => {
                    let p = rotY(v, coreSpinY);
                    p = rotX(p, coreSpinX);
                    return [p[0] * coreR, p[1] * coreR, p[2] * coreR];
                });
                const lightDir = norm3([-0.5, -0.65, 0.55]);
                const coreFaces = [];
                for (const [i0, i1, i2] of icoFaces) {
                    const v0 = coreV[i0], v1 = coreV[i1], v2 = coreV[i2];
                    const n = norm3(cross3(sub3(v1, v0), sub3(v2, v0)));
                    if (n[2] <= -0.05) continue;
                    coreFaces.push({ p0: project(v0, 720, cx, cy), p1: project(v1, 720, cx, cy), p2: project(v2, 720, cx, cy), centZ: (v0[2] + v1[2] + v2[2]) / 3, diff: Math.max(0, dot3(n, lightDir)) });
                }
                coreFaces.sort((a, b) => a.centZ - b.centZ);
                for (const f of coreFaces) {
                    const rr = Math.round(pal.coreBase[0] + (pal.coreLit[0] - pal.coreBase[0]) * f.diff);
                    const gg = Math.round(pal.coreBase[1] + (pal.coreLit[1] - pal.coreBase[1]) * f.diff);
                    const bb = Math.round(pal.coreBase[2] + (pal.coreLit[2] - pal.coreBase[2]) * f.diff);
                    ctx.globalAlpha = isDark ? 0.80 : 0.68;
                    ctx.fillStyle = 'rgb(' + rr + ',' + gg + ',' + bb + ')';
                    ctx.strokeStyle = pal.accent;
                    ctx.lineWidth = 0.7;
                    ctx.beginPath(); ctx.moveTo(f.p0[0], f.p0[1]); ctx.lineTo(f.p1[0], f.p1[1]); ctx.lineTo(f.p2[0], f.p2[1]); ctx.closePath(); ctx.fill(); ctx.stroke();
                }
                ctx.globalAlpha = 1;

                // Front lattice
                frontEdges.sort((u, v) => u.z - v.z).forEach((e) => {
                    ctx.strokeStyle = e.lit ? pal.wireLit : pal.wire;
                    ctx.globalAlpha = Math.max(0.35, Math.min(0.95, 0.35 + (e.z / R) * 0.6));
                    ctx.lineWidth = e.lit ? 1.25 : 0.95;
                    ctx.beginPath(); ctx.moveTo(e.a[0], e.a[1]); ctx.lineTo(e.b[0], e.b[1]); ctx.stroke();
                });
                pVerts.forEach((v) => {
                    if (v.pt[3] < -R * 0.15) return;
                    ctx.globalAlpha = Math.max(0.25, Math.min(0.95, (v.pt[3] + R * 0.25) / (1.25 * R)));
                    ctx.fillStyle = v.nearActive ? pal.accentBright : pal.dot;
                    ctx.beginPath(); ctx.arc(v.pt[0], v.pt[1], (v.nearActive ? 2.2 : 1.55) * v.pt[2], 0, Math.PI * 2); ctx.fill();
                });
                ctx.globalAlpha = 1;

                // 5 Sequential Great-Circle Arcs + Comet Packets
                for (let arcIdx = 0; arcIdx < STAGES.length - 1; arcIdx++) {
                    const a0 = milestoneAnchors[arcIdx];
                    const a1 = milestoneAnchors[arcIdx + 1];
                    const arcActive = arcIdx < activeStageIdx;
                    const segs = 24;
                    let prevArc = null;
                    for (let s = 0; s <= segs; s++) {
                        const t = s / segs;
                        const elev = 1.04 + Math.sin(t * Math.PI) * 0.09;
                        const pr = project(xform(slerp3(a0, a1, t), R * elev), 720, cx, cy);
                        if (prevArc) {
                            const front = (prevArc[3] + pr[3]) / 2 >= -R * 0.1;
                            ctx.strokeStyle = arcActive ? pal.accent : pal.ringTrack;
                            ctx.lineWidth = arcActive ? (front ? 2.4 : 1.3) : (front ? 1.05 : 0.65);
                            ctx.globalAlpha = arcActive ? (front ? 0.94 : 0.32) : (front ? 0.42 : 0.14);
                            ctx.beginPath(); ctx.moveTo(prevArc[0], prevArc[1]); ctx.lineTo(pr[0], pr[1]); ctx.stroke();
                        }
                        prevArc = pr;
                    }
                    if (!reducedMq.matches && arcActive) {
                        const headT = (timeSec * 0.55 + arcIdx * 0.21) % 1;
                        for (let tail = 4; tail >= 0; tail--) {
                            const t = Math.max(0, headT - tail * 0.028);
                            const elev = 1.04 + Math.sin(t * Math.PI) * 0.09;
                            const pr = project(xform(slerp3(a0, a1, t), R * elev), 720, cx, cy);
                            if (pr[3] < -R * 0.25) continue;
                            ctx.globalAlpha = (1 - tail / 5) * 0.95;
                            ctx.fillStyle = tail === 0 ? '#ffffff' : pal.accentBright;
                            ctx.beginPath(); ctx.arc(pr[0], pr[1], (3.4 - tail * 0.5) * pr[2], 0, Math.PI * 2); ctx.fill();
                        }
                    }
                }
                ctx.globalAlpha = 1;

                eqFront.forEach(drawEqSeg);
                if (leadP3[2] >= 0) drawEqLead(leadPt, pal);

                // 6 Milestone Hubs
                const hubs = milestoneAnchors
                    .map((anc, i) => {
                        const p3 = xform(anc, R * 1.03);
                        return { i, pt: project(p3, 720, cx, cy), z: p3[2] };
                    })
                    .sort((a, b) => a.z - b.z);

                renderedHubs = [];
                let activeHubForCallout = null;

                for (const h of hubs) {
                    const isLit = h.i === activeStageIdx;
                    const isDone = h.i < activeStageIdx;
                    const radius = (isLit ? 16.5 : isDone ? 12.5 : 11) * h.pt[2];
                    const alpha = Math.max(0.35, Math.min(1, (h.z + R * 1.25) / (2.25 * R)));
                    ctx.globalAlpha = alpha;

                    if (isLit) {
                        if (!reducedMq.matches) {
                            const pulse = (timeSec * 0.85) % 1;
                            ctx.save();
                            ctx.globalAlpha = (1 - pulse) * 0.55;
                            ctx.strokeStyle = pal.accentBright;
                            ctx.lineWidth = 1.8;
                            ctx.beginPath(); ctx.arc(h.pt[0], h.pt[1], radius * (1.1 + pulse * 1.15), 0, Math.PI * 2); ctx.stroke();
                            ctx.restore();
                        }
                        ctx.globalAlpha = alpha;
                        ctx.fillStyle = pal.accentSoft;
                        ctx.beginPath(); ctx.arc(h.pt[0], h.pt[1], radius * 1.55, 0, Math.PI * 2); ctx.fill();
                    }

                    ctx.fillStyle = isLit ? pal.accent : isDone ? (isDark ? '#431407' : '#ffedd5') : pal.nodeBg;
                    ctx.strokeStyle = isLit || isDone ? pal.accentBright : pal.nodeStroke;
                    ctx.lineWidth = isLit ? 2.4 : 1.5;
                    ctx.beginPath(); ctx.arc(h.pt[0], h.pt[1], radius, 0, Math.PI * 2); ctx.fill(); ctx.stroke();

                    ctx.fillStyle = isLit ? '#ffffff' : isDone ? pal.accent : pal.textMain;
                    ctx.font = (isLit ? '800 10.5px' : '700 9px') + ' ui-monospace, SFMono-Regular, Menlo, monospace';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(STAGES[h.i].short, h.pt[0], h.pt[1] + 0.5);

                    renderedHubs.push({ i: h.i, x: h.pt[0], y: h.pt[1], r: Math.max(22, radius + 8) });
                    if (isLit) activeHubForCallout = { ...h, radius };
                }
                ctx.globalAlpha = 1;
                ctx.textBaseline = 'alphabetic';

                if (activeHubForCallout) {
                    const s = STAGES[activeHubForCallout.i];
                    const labelText = s.code + ' · ' + s.label + ' · ' + s.status;
                    ctx.font = '700 11.5px Inter, system-ui, sans-serif';
                    const textW = ctx.measureText(labelText).width;
                    const pillW = textW + 24;
                    const pillH = 28;
                    const placeLeft = activeHubForCallout.pt[0] > cx + 20;
                    let px = placeLeft ? activeHubForCallout.pt[0] - activeHubForCallout.radius - pillW - 12 : activeHubForCallout.pt[0] + activeHubForCallout.radius + 12;
                    let py = activeHubForCallout.pt[1] - pillH / 2;
                    px = Math.max(12, Math.min(viewW - pillW - 12, px));
                    py = Math.max(12, Math.min(viewH - pillH - 12, py));

                    const edgeX = placeLeft ? px + pillW : px;
                    ctx.strokeStyle = pal.calloutBorder;
                    ctx.lineWidth = 1.3;
                    ctx.beginPath();
                    ctx.moveTo(activeHubForCallout.pt[0] + (placeLeft ? -activeHubForCallout.radius : activeHubForCallout.radius), activeHubForCallout.pt[1]);
                    ctx.lineTo(edgeX, py + pillH / 2);
                    ctx.stroke();

                    ctx.fillStyle = pal.calloutBg;
                    ctx.strokeStyle = pal.calloutBorder;
                    ctx.lineWidth = 1.4;
                    drawRoundedRect(px, py, pillW, pillH, 10);
                    ctx.fill();
                    ctx.stroke();

                    ctx.fillStyle = pal.textMain;
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(labelText, px + 12, py + pillH / 2 + 0.5);
                    ctx.textBaseline = 'alphabetic';
                }
            }

            function updateHud() {
                const s = STAGES[activeStageIdx];
                const badge = s.code + ' · ' + s.label + ' · ' + s.status;
                if (readoutBadge && readoutBadge.textContent !== badge) readoutBadge.textContent = badge;
                if (stepTag) stepTag.textContent = 'LAYANAN ' + s.code;
                if (reqText && reqText.textContent !== s.req) reqText.textContent = s.req;
                if (pctHeader) {
                    pctHeader.textContent = s.status;
                    pctHeader.className = 'font-mono text-xs font-bold shrink-0 ' + (s.isAvailable ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400');
                }
                if (progressBar) progressBar.style.width = s.pct + '%';

                stageBtns.forEach((b, i) => {
                    const isActive = i === activeStageIdx;
                    const isAvailable = STAGES[i].isAvailable;
                    b.setAttribute('data-active', isActive ? 'true' : 'false');
                    b.setAttribute('aria-pressed', isActive ? 'true' : 'false');

                    const btnCls = isActive
                        ? 'bg-orange-50/90 dark:bg-orange-950/40 border-orange-500 ring-1 ring-orange-500/20 text-slate-900 dark:text-white shadow-2xs'
                        : 'bg-transparent border-slate-200/80 dark:border-slate-800/90 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 hover:border-slate-300 dark:hover:border-slate-700';
                    b.className = 'orb-stage-btn group flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer ' + btnCls;

                    const badgeEl = b.querySelector('[data-orb-badge]');
                    if (badgeEl) {
                        badgeEl.className = 'w-5 h-5 rounded-md flex items-center justify-center font-mono text-[10.5px] font-bold shrink-0 transition-colors ' + (
                            isActive
                                ? 'bg-orange-600 text-white'
                                : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'
                        );
                        badgeEl.textContent = STAGES[i].code;
                    }

                    const pctEl = b.querySelector('[data-orb-pct]');
                    if (pctEl) {
                        pctEl.className = 'font-mono text-[10.5px] font-bold shrink-0 ' + (
                            isActive
                                ? 'text-orange-600 dark:text-orange-400'
                                : isAvailable
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-slate-400 dark:text-slate-500'
                        );
                    }
                });
            }

            function selectStage(idx, fromUser = true) {
                activeStageIdx = Math.max(0, Math.min(STAGES.length - 1, idx));
                dragYaw = 0; dragPitch = 0; velYaw = 0; velPitch = 0;
                if (reducedMq.matches) {
                    yaw = STAGE_YAWS[activeStageIdx];
                    pitch = STAGE_PITCHES[activeStageIdx];
                    progressSmooth = STAGES[activeStageIdx].pct / 100;
                }
                updateHud();
                if (fromUser) kickUser();
                drawOrb(performance.now());
            }

            function kickUser() {
                touring = false;
                clearTimeout(idleTimer);
                idleTimer = setTimeout(() => {
                    touring = !reducedMq.matches;
                    tourClock = activeStageIdx * 2.8;
                }, 5500);
            }

            function tick(now) {
                if (!desktopMq.matches || document.hidden) {
                    rafId = 0;
                    lastNow = 0;
                    return;
                }
                const dt = lastNow ? Math.min((now - lastNow) / 1000, 1 / 20) : 1 / 60;
                lastNow = now;
                const calm = reducedMq.matches;

                if (touring && !isDragging) {
                    tourClock += dt;
                    const nextIdx = Math.floor(tourClock / 2.8) % STAGES.length;
                    if (nextIdx !== activeStageIdx) {
                        activeStageIdx = nextIdx;
                        updateHud();
                    }
                }

                const ease = (cur, want, rate = 0.25) => (calm ? want : cur + (want - cur) * (1 - Math.exp(-dt / rate)));
                hover.x = ease(hover.x, hover.tx, 0.16);
                hover.y = ease(hover.y, hover.ty, 0.16);
                progressSmooth = ease(progressSmooth, STAGES[activeStageIdx].pct / 100, 0.22);

                if (!isDragging) {
                    dragYaw += velYaw * dt;
                    dragPitch = Math.max(-0.7, Math.min(0.7, dragPitch + velPitch * dt));
                    const damp = Math.exp(-dt / 0.45);
                    velYaw *= damp;
                    velPitch *= damp;
                    if (touring) {
                        dragYaw = ease(dragYaw, 0, 0.65);
                        dragPitch = ease(dragPitch, 0, 0.65);
                    }
                }

                const idleDrift = calm || isDragging ? 0 : Math.sin(now * 0.00045) * 0.07;
                const wantYaw = STAGE_YAWS[activeStageIdx] + idleDrift;
                if (calm) {
                    yaw = wantYaw;
                    pitch = STAGE_PITCHES[activeStageIdx];
                } else {
                    const diff = (((wantYaw - yaw) % (Math.PI * 2)) + Math.PI * 3) % (Math.PI * 2) - Math.PI;
                    yaw += diff * (1 - Math.exp(-dt / 0.34));
                    pitch = ease(pitch, STAGE_PITCHES[activeStageIdx], 0.34);
                }

                drawOrb(now);
                rafId = requestAnimationFrame(tick);
            }

            function syncLoop() {
                if (desktopMq.matches && !document.hidden) {
                    resizeCanvas();
                    drawOrb(performance.now());
                    if (!rafId) {
                        lastNow = 0;
                        rafId = requestAnimationFrame(tick);
                    }
                } else if (rafId) {
                    cancelAnimationFrame(rafId);
                    rafId = 0;
                }
            }

            // Events
            stageBtns.forEach((btn, idx) => btn.addEventListener('click', () => selectStage(idx, true)));

            stageViewport.addEventListener('pointerdown', (e) => {
                if (!desktopMq.matches) return;
                isDragging = true;
                pointerDownPos = { x: e.clientX, y: e.clientY };
                lastPointerPos = { x: e.clientX, y: e.clientY, t: performance.now() };
                stageViewport.setPointerCapture(e.pointerId);
                kickUser();
            });

            stageViewport.addEventListener('pointermove', (e) => {
                if (!desktopMq.matches) return;
                const r = stageViewport.getBoundingClientRect();
                hover.tx = ((e.clientX - r.left) / r.width - 0.5) * 2;
                hover.ty = ((e.clientY - r.top) / r.height - 0.5) * 2;

                if (!isDragging || !lastPointerPos) return;
                const dx = e.clientX - lastPointerPos.x;
                const dy = e.clientY - lastPointerPos.y;
                const dtMs = Math.max(8, performance.now() - lastPointerPos.t);
                dragYaw += dx * 0.008;
                dragPitch = Math.max(-0.7, Math.min(0.7, dragPitch - dy * 0.006));
                velYaw = (dx * 0.008) / (dtMs / 1000);
                velPitch = (-dy * 0.006) / (dtMs / 1000);
                lastPointerPos = { x: e.clientX, y: e.clientY, t: performance.now() };
            });

            stageViewport.addEventListener('pointerup', (e) => {
                if (!isDragging) return;
                isDragging = false;
                const dist = pointerDownPos ? Math.hypot(e.clientX - pointerDownPos.x, e.clientY - pointerDownPos.y) : 99;
                if (dist < 6) {
                    const r = stageViewport.getBoundingClientRect();
                    const cx = e.clientX - r.left;
                    const cy = e.clientY - r.top;
                    const hit = [...renderedHubs].reverse().find((h) => Math.hypot(cx - h.x, cy - h.y) <= h.r);
                    if (hit) selectStage(hit.i, true);
                }
            });

            stageViewport.addEventListener('pointerleave', () => { hover.tx = 0; hover.ty = 0; isDragging = false; });

            pane.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight') { e.preventDefault(); selectStage((activeStageIdx + 1) % STAGES.length, true); }
                if (e.key === 'ArrowLeft') { e.preventDefault(); selectStage((activeStageIdx + STAGES.length - 1) % STAGES.length, true); }
            });

            new MutationObserver(() => {
                const nextDark = document.documentElement.classList.contains('dark');
                if (nextDark !== isDark) {
                    isDark = nextDark;
                    drawOrb(performance.now());
                }
            }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

            new ResizeObserver(() => syncLoop()).observe(pane);
            if (typeof desktopMq.addEventListener === 'function') desktopMq.addEventListener('change', syncLoop);
            document.addEventListener('visibilitychange', syncLoop);

            updateHud();
            syncLoop();
        })();
    </script>
</section>
