@props([
    'stages' => [],
    'activeStageIndex' => 0,
    'progressPercent' => 0,
    'stageLabel' => 'Bimbingan Proposal',
])

@php
    $activeStage = $stages[$activeStageIndex] ?? [
        'code' => '01',
        'label' => $stageLabel,
        'pct' => $progressPercent,
        'detail' => '',
    ];
    $initialReadout = sprintf(
        '%s · %s · %s%%',
        $activeStage['code'] ?? '01',
        $activeStage['label'] ?? $stageLabel,
        $activeStage['pct'] ?? $progressPercent
    );
@endphp

<section
    id="history-3d-root"
    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
>
    {{-- Top Header & Live HUD --}}
    <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                    3D Journey Helix
                </span>
                <span id="history-3d-detail" class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $activeStage['detail'] ?? '' }}
                </span>
            </div>
            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">
                Tahap Aktif: <span id="history-3d-heading">{{ ($activeStage['code'] ?? '01') . ' · ' . ($activeStage['label'] ?? $stageLabel) }}</span>
            </h2>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <span
                id="history-3d-readout"
                class="inline-flex items-center px-3 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 font-mono text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums"
            >
                {{ $initialReadout }}
            </span>
            <button
                id="history-3d-tour-btn"
                type="button"
                class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span id="history-3d-tour-label">Putar Tur</span>
            </button>
        </div>
    </div>

    {{-- 3D Canvas Stage --}}
    <div class="relative bg-slate-50/70 dark:bg-slate-950/60">
        <div
            id="history-3d-wrap"
            class="w-full h-[320px] sm:h-[380px] relative select-none touch-none"
        >
            <canvas
                id="journey-3d-canvas"
                tabindex="0"
                role="img"
                aria-label="Visualisasi 3D perjalanan 6 tahap skripsi SIBIMA. Seret untuk memutar sudut pandang atau klik node tahap."
                class="block w-full h-full cursor-grab active:cursor-grabbing focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50"
            ></canvas>

            {{-- Floating Bottom-Left Hint --}}
            <div class="absolute bottom-3 left-3 flex flex-wrap items-center gap-2 pointer-events-none">
                <span class="px-2.5 py-1 rounded-lg bg-white/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-700 text-[11px] font-medium text-slate-600 dark:text-slate-300 backdrop-blur-sm shadow-xs">
                    Seret untuk memutar &middot; Klik node untuk filter log
                </span>
            </div>

            {{-- Floating Bottom-Right Reset Camera --}}
            <button
                id="history-3d-reset-btn"
                type="button"
                class="absolute bottom-3 right-3 h-8 px-3 rounded-lg bg-white/90 hover:bg-white dark:bg-slate-900/90 dark:hover:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer backdrop-blur-sm inline-flex items-center gap-1.5 shadow-xs transition-colors"
            >
                <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Reset Sudut</span>
            </button>
        </div>

        {{-- Synchronized 6-Stage Dock --}}
        <div class="p-3 sm:p-4 border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div
                id="history-3d-dock"
                class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2"
                role="tablist"
                aria-label="Pilih tahap skripsi"
            >
                @foreach($stages as $idx => $st)
                    @php
                        $isActiveIdx = $idx === (int) $activeStageIndex;
                        $dotClass = match($st['state'] ?? 'pending') {
                            'done' => 'bg-emerald-500',
                            'active' => 'bg-orange-500 ring-4 ring-orange-500/20',
                            default => 'bg-slate-300 dark:bg-slate-600',
                        };
                    @endphp
                    <button
                        type="button"
                        data-dock-index="{{ $idx }}"
                        data-stage-id="{{ $st['id'] }}"
                        class="history-3d-dock-btn text-left px-3 py-2.5 rounded-xl border transition-all cursor-pointer {{ $isActiveIdx ? 'bg-orange-50 border-orange-300 text-orange-950 dark:bg-orange-950/40 dark:border-orange-700/80 dark:text-orange-100 ring-1 ring-orange-500/30' : 'bg-slate-50/70 hover:bg-slate-100/80 border-slate-200 text-slate-700 dark:bg-slate-800/50 dark:hover:bg-slate-800 dark:border-slate-700/80 dark:text-slate-200' }}"
                    >
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold font-mono">
                                <span class="w-2 h-2 rounded-full {{ $dotClass }}"></span>
                                {{ $st['code'] }}
                            </span>
                            <span class="text-[11px] font-bold tabular-nums opacity-75">{{ $st['pct'] }}%</span>
                        </div>
                        <p class="text-xs font-semibold truncate mt-1">{{ $st['label'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                            @if(!empty($st['badge']))
                                {{ $st['badge'] }}
                            @elseif(($st['logCount'] ?? 0) > 0)
                                {{ $st['logCount'] }} aktivitas
                            @else
                                {{ $st['statusLabel'] ?? ucfirst($st['state'] ?? 'pending') }}
                            @endif
                        </p>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
(() => {
    const root = document.getElementById('history-3d-root');
    if (!root) return;

    const STAGES = @js($stages);
    const INITIAL_INDEX = @js((int) $activeStageIndex);
    if (!Array.isArray(STAGES) || STAGES.length === 0) return;

    const canvas = document.getElementById('journey-3d-canvas');
    const wrapEl = document.getElementById('history-3d-wrap');
    if (!canvas || !wrapEl) return;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const headingEl = document.getElementById('history-3d-heading');
    const detailEl = document.getElementById('history-3d-detail');
    const readoutEl = document.getElementById('history-3d-readout');
    const tourBtn = document.getElementById('history-3d-tour-btn');
    const tourLabelEl = document.getElementById('history-3d-tour-label');
    const resetBtn = document.getElementById('history-3d-reset-btn');
    const dockBtns = Array.from(root.querySelectorAll('.history-3d-dock-btn'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));

    const safeInitialIndex = clamp(INITIAL_INDEX, 0, STAGES.length - 1);

    const nodeBasePositions = STAGES.map((_, idx) => {
        const t = STAGES.length > 1 ? idx / (STAGES.length - 1) : 0;
        const angle = -Math.PI * 0.8 + idx * 0.96;
        const radius = 148;
        const y = 92 - t * 184;
        return {
            idx,
            x: Math.cos(angle) * radius,
            y,
            z: Math.sin(angle) * radius,
            angle,
        };
    });

    const uiState = {
        focusedIndex: safeInitialIndex,
        filteredStageId: null,
        tourActive: false,
        tourTimer: 0,
    };

    const cam = {
        yaw: 0.35,
        targetYaw: 0.35,
        pitch: 0.36,
        targetPitch: 0.36,
        autoSpin: true,
        dragging: false,
        dragMoved: false,
        lastX: 0,
        lastY: 0,
        hoveredIdx: -1,
    };

    let projectedHits = [];
    let rafId = 0;
    let visible = true;
    let lastTs = performance.now();
    let pulsePhase = 0;

    const isLightMode = () => !document.documentElement.classList.contains('dark');

    function getPalette() {
        const light = isLightMode();
        return {
            gridLine: light ? 'rgba(15, 23, 42, 0.08)' : 'rgba(148, 163, 184, 0.14)',
            railDone: light ? '#059669' : '#34d399',
            railActive: '#ea580c',
            railPending: light ? 'rgba(100, 116, 139, 0.35)' : 'rgba(148, 163, 184, 0.25)',
            stem: light ? 'rgba(100, 116, 139, 0.30)' : 'rgba(148, 163, 184, 0.25)',
            doneFill: '#10b981',
            doneCore: '#d1fae5',
            activeFill: '#ea580c',
            activeCore: '#ffedd5',
            pendingFill: light ? '#cbd5e1' : '#334155',
            pendingStroke: light ? '#94a3b8' : '#64748b',
            labelText: light ? '#0f172a' : '#f1f5f9',
            labelPillBg: light ? 'rgba(255,255,255,0.92)' : 'rgba(15,23,42,0.90)',
            labelPillBorder: light ? 'rgba(203,213,225,0.95)' : 'rgba(71,85,105,0.85)',
        };
    }

    function projectPoint(x, y, z, w, h) {
        const cy = Math.cos(cam.yaw);
        const sy = Math.sin(cam.yaw);
        const x1 = x * cy - z * sy;
        const z1 = x * sy + z * cy;

        const cp = Math.cos(cam.pitch);
        const sp = Math.sin(cam.pitch);
        const y2 = y * cp - z1 * sp;
        const z2 = y * sp + z1 * cp;

        const fov = 560;
        const depth = fov + z2;
        const scale = fov / Math.max(180, depth);
        return {
            sx: w * 0.5 + x1 * scale,
            sy: h * 0.5 + y2 * scale,
            scale,
            z: z2,
        };
    }

    function drawRoundedRect(x, y, w, h, r) {
        const rr = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + rr, y);
        ctx.lineTo(x + w - rr, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + rr);
        ctx.lineTo(x + w, y + h - rr);
        ctx.quadraticCurveTo(x + w, y + h, x + w - rr, y + h);
        ctx.lineTo(x + rr, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - rr);
        ctx.lineTo(x, y + rr);
        ctx.quadraticCurveTo(x, y, x + rr, y);
        ctx.closePath();
    }

    function ensureCanvasSize() {
        const w = wrapEl.clientWidth || wrapEl.getBoundingClientRect().width || 640;
        const h = wrapEl.clientHeight || wrapEl.getBoundingClientRect().height || 340;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const targetW = Math.max(1, Math.floor(w * dpr));
        const targetH = Math.max(1, Math.floor(h * dpr));
        if (canvas.width !== targetW || canvas.height !== targetH) {
            canvas.width = targetW;
            canvas.height = targetH;
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { w, h };
    }

    function updateHeaderAndDock() {
        const st = STAGES[uiState.focusedIndex] ?? STAGES[safeInitialIndex];
        if (headingEl) headingEl.textContent = st.code + ' · ' + st.label;
        if (detailEl) detailEl.textContent = st.detail || '';
        if (readoutEl) readoutEl.textContent = st.code + ' · ' + st.label + ' · ' + st.pct + '%';

        dockBtns.forEach((btn) => {
            const idx = Number(btn.getAttribute('data-dock-index'));
            const stageId = btn.getAttribute('data-stage-id');
            const isSelectedFilter = uiState.filteredStageId !== null && uiState.filteredStageId === stageId;
            const isFocused = idx === uiState.focusedIndex;

            btn.classList.remove(
                'bg-orange-50', 'border-orange-400', 'border-orange-300', 'text-orange-950',
                'dark:bg-orange-950/50', 'dark:bg-orange-950/40', 'dark:border-orange-500', 'dark:border-orange-700/80',
                'dark:text-orange-100', 'ring-1', 'ring-orange-500/40', 'ring-orange-500/30',
                'bg-slate-50/70', 'hover:bg-slate-100/80', 'border-slate-200', 'text-slate-700',
                'dark:bg-slate-800/50', 'dark:hover:bg-slate-800', 'dark:border-slate-700/80', 'dark:text-slate-200'
            );

            if (isSelectedFilter) {
                btn.classList.add('bg-orange-50', 'border-orange-400', 'text-orange-950', 'dark:bg-orange-950/50', 'dark:border-orange-500', 'dark:text-orange-100', 'ring-1', 'ring-orange-500/40');
            } else if (isFocused) {
                btn.classList.add('bg-orange-50', 'border-orange-300', 'text-orange-950', 'dark:bg-orange-950/40', 'dark:border-orange-700/80', 'dark:text-orange-100', 'ring-1', 'ring-orange-500/30');
            } else {
                btn.classList.add('bg-slate-50/70', 'hover:bg-slate-100/80', 'border-slate-200', 'text-slate-700', 'dark:bg-slate-800/50', 'dark:hover:bg-slate-800', 'dark:border-slate-700/80', 'dark:text-slate-200');
            }
        });
    }

    function updateTourButton() {
        if (tourLabelEl) {
            tourLabelEl.textContent = uiState.tourActive ? 'Hentikan Tur' : 'Putar Tur';
        }
    }

    function drawScene(now) {
        const dt = Math.min(0.05, Math.max(0.001, (now - lastTs) / 1000));
        lastTs = now;

        if (!document.hidden && visible) {
            if (uiState.tourActive) {
                pulsePhase = (pulsePhase + dt * 0.55) % 1;
                uiState.tourTimer += dt;
                if (uiState.tourTimer >= 1.9) {
                    uiState.tourTimer = 0;
                    const nextIdx = (uiState.focusedIndex + 1) % STAGES.length;
                    focusStage(nextIdx, false);
                }
            } else if (!reducedMotion) {
                pulsePhase = (pulsePhase + dt * 0.55) % 1;
                if (cam.autoSpin && !cam.dragging) {
                    cam.targetYaw += dt * 0.18;
                }
            }
        }

        cam.yaw += (cam.targetYaw - cam.yaw) * Math.min(1, dt * 8);
        cam.pitch += (cam.targetPitch - cam.pitch) * Math.min(1, dt * 8);

        const { w, h } = ensureCanvasSize();
        const pal = getPalette();

        ctx.clearRect(0, 0, w, h);

        // 1. Base orbital guide rings at y = +108
        [95, 148, 195].forEach((r, ringIdx) => {
            ctx.beginPath();
            const steps = 64;
            for (let i = 0; i <= steps; i++) {
                const a = (i / steps) * Math.PI * 2;
                const p = projectPoint(Math.cos(a) * r, 108, Math.sin(a) * r, w, h);
                if (i === 0) ctx.moveTo(p.sx, p.sy);
                else ctx.lineTo(p.sx, p.sy);
            }
            ctx.strokeStyle = pal.gridLine;
            ctx.lineWidth = ringIdx === 1 ? 1.4 : 1;
            ctx.setLineDash(ringIdx === 1 ? [] : [4, 5]);
            ctx.stroke();
            ctx.setLineDash([]);
        });

        // 2. Central axis spire
        const axisBot = projectPoint(0, 108, 0, w, h);
        const axisTop = projectPoint(0, -108, 0, w, h);
        ctx.beginPath();
        ctx.moveTo(axisBot.sx, axisBot.sy);
        ctx.lineTo(axisTop.sx, axisTop.sy);
        ctx.strokeStyle = pal.gridLine;
        ctx.lineWidth = 1;
        ctx.setLineDash([3, 4]);
        ctx.stroke();
        ctx.setLineDash([]);

        // 3. Interpolated helix segments
        const segPerGap = 16;
        const drawItems = [];

        for (let i = 0; i < nodeBasePositions.length - 1; i++) {
            const n0 = nodeBasePositions[i];
            const n1 = nodeBasePositions[i + 1];
            const st0 = STAGES[i];
            const st1 = STAGES[i + 1];
            const isCompletedSeg = st0.state === 'done' && (st1.state === 'done' || st1.state === 'active');

            for (let s = 0; s < segPerGap; s++) {
                const f0 = s / segPerGap;
                const f1 = (s + 1) / segPerGap;
                const a0 = n0.angle + (n1.angle - n0.angle) * f0;
                const a1 = n0.angle + (n1.angle - n0.angle) * f1;
                const y0 = n0.y + (n1.y - n0.y) * f0;
                const y1 = n0.y + (n1.y - n0.y) * f1;
                const p0 = projectPoint(Math.cos(a0) * 148, y0, Math.sin(a0) * 148, w, h);
                const p1 = projectPoint(Math.cos(a1) * 148, y1, Math.sin(a1) * 148, w, h);

                drawItems.push({
                    kind: 'seg',
                    z: (p0.z + p1.z) * 0.5,
                    p0,
                    p1,
                    isCompletedSeg,
                    isActiveSeg: st1.state === 'active',
                });
            }
        }

        // 4. Energy pulse orb along completed journey up to safeInitialIndex
        if (safeInitialIndex > 0) {
            const pulsePos = pulsePhase * safeInitialIndex;
            const pulseSeg = Math.min(safeInitialIndex - 1, Math.floor(pulsePos));
            const pulseFrac = pulsePos - pulseSeg;
            const pn0 = nodeBasePositions[pulseSeg];
            const pn1 = nodeBasePositions[pulseSeg + 1];
            const pa = pn0.angle + (pn1.angle - pn0.angle) * pulseFrac;
            const py = pn0.y + (pn1.y - pn0.y) * pulseFrac;
            const pulseProj = projectPoint(Math.cos(pa) * 148, py, Math.sin(pa) * 148, w, h);
            drawItems.push({ kind: 'pulse', z: pulseProj.z + 2, proj: pulseProj });
        } else if (nodeBasePositions[0]) {
            const n0 = nodeBasePositions[0];
            const pulseProj = projectPoint(n0.x, n0.y, n0.z, w, h);
            drawItems.push({ kind: 'pulse', z: pulseProj.z + 2, proj: pulseProj });
        }

        // 5. Milestone spheres
        const nodeRecords = [];
        nodeBasePositions.forEach((np, idx) => {
            const proj = projectPoint(np.x, np.y, np.z, w, h);
            const floorProj = projectPoint(np.x, 108, np.z, w, h);
            const r = Math.max(9, (STAGES[idx].state === 'active' ? 14 : 11) * proj.scale);
            const rec = {
                kind: 'node',
                idx,
                z: proj.z,
                proj,
                floorProj,
                r,
                stage: STAGES[idx],
            };
            drawItems.push(rec);
            nodeRecords.push(rec);
        });

        // Painter's order: furthest z first
        drawItems.sort((a, b) => b.z - a.z);
        projectedHits = nodeRecords
            .slice()
            .sort((a, b) => b.z - a.z)
            .map((rec) => ({ idx: rec.idx, sx: rec.proj.sx, sy: rec.proj.sy, r: rec.r + 8 }));

        drawItems.forEach((item) => {
            if (item.kind === 'seg') {
                ctx.beginPath();
                ctx.moveTo(item.p0.sx, item.p0.sy);
                ctx.lineTo(item.p1.sx, item.p1.sy);
                if (item.isCompletedSeg) {
                    ctx.strokeStyle = item.isActiveSeg ? pal.railActive : pal.railDone;
                    ctx.lineWidth = 3.2 * item.p0.scale;
                    ctx.lineCap = 'round';
                } else {
                    ctx.strokeStyle = pal.railPending;
                    ctx.lineWidth = 1.8 * item.p0.scale;
                    ctx.setLineDash([4, 4]);
                }
                ctx.stroke();
                ctx.setLineDash([]);
            } else if (item.kind === 'pulse') {
                const p = item.proj;
                const grad = ctx.createRadialGradient(p.sx, p.sy, 1, p.sx, p.sy, 12 * p.scale);
                grad.addColorStop(0, 'rgba(255, 255, 255, 0.95)');
                grad.addColorStop(0.4, 'rgba(234, 88, 12, 0.85)');
                grad.addColorStop(1, 'rgba(234, 88, 12, 0)');
                ctx.fillStyle = grad;
                ctx.beginPath();
                ctx.arc(p.sx, p.sy, 12 * p.scale, 0, Math.PI * 2);
                ctx.fill();
            } else if (item.kind === 'node') {
                const { proj, floorProj, r, stage, idx } = item;
                const isFocused = uiState.focusedIndex === idx;
                const isHovered = cam.hoveredIdx === idx;
                const isFiltered = uiState.filteredStageId === stage.id;

                // Vertical stem
                ctx.beginPath();
                ctx.moveTo(proj.sx, proj.sy);
                ctx.lineTo(floorProj.sx, floorProj.sy);
                ctx.strokeStyle = pal.stem;
                ctx.lineWidth = 1;
                ctx.setLineDash([2, 3]);
                ctx.stroke();
                ctx.setLineDash([]);

                // Base floor dot
                ctx.beginPath();
                ctx.arc(floorProj.sx, floorProj.sy, 2.5 * floorProj.scale, 0, Math.PI * 2);
                ctx.fillStyle = pal.stem;
                ctx.fill();

                // Halo ring
                if (stage.state === 'active' || isFocused || isHovered || isFiltered) {
                    const pulseR = stage.state === 'active' ? (Math.sin(now * 0.004) * 3 + 7) : 5;
                    ctx.beginPath();
                    ctx.arc(proj.sx, proj.sy, r + pulseR, 0, Math.PI * 2);
                    ctx.strokeStyle = stage.state === 'done' ? 'rgba(16,185,129,0.55)' : 'rgba(234,88,12,0.58)';
                    ctx.lineWidth = 2;
                    ctx.stroke();
                }

                // 3D sphere radial gradient
                const g = ctx.createRadialGradient(
                    proj.sx - r * 0.32,
                    proj.sy - r * 0.32,
                    r * 0.12,
                    proj.sx,
                    proj.sy,
                    r
                );

                if (stage.state === 'done') {
                    g.addColorStop(0, pal.doneCore);
                    g.addColorStop(1, pal.doneFill);
                } else if (stage.state === 'active') {
                    g.addColorStop(0, pal.activeCore);
                    g.addColorStop(1, pal.activeFill);
                } else {
                    g.addColorStop(0, isLightMode() ? '#f1f5f9' : '#475569');
                    g.addColorStop(1, pal.pendingFill);
                }

                ctx.beginPath();
                ctx.arc(proj.sx, proj.sy, r, 0, Math.PI * 2);
                ctx.fillStyle = g;
                ctx.fill();

                if (stage.state === 'pending') {
                    ctx.strokeStyle = pal.pendingStroke;
                    ctx.lineWidth = 1.2;
                    ctx.stroke();
                }

                const labelText = stage.code + ' ' + stage.label;
                ctx.font = '600 12px ui-sans-serif, system-ui, sans-serif';
                const tw = ctx.measureText(labelText).width;
                const px = proj.sx - tw / 2 - 8;
                const py = proj.sy + r + 7;
                const pw = tw + 16;
                const ph = 20;

                if (proj.scale > 0.72 || isFocused || isHovered || stage.state === 'active') {
                    drawRoundedRect(px, py, pw, ph, 6);
                    ctx.fillStyle = pal.labelPillBg;
                    ctx.fill();
                    ctx.strokeStyle = (isFocused || isFiltered) ? '#ea580c' : pal.labelPillBorder;
                    ctx.lineWidth = (isFocused || isFiltered) ? 1.4 : 1;
                    ctx.stroke();

                    ctx.fillStyle = pal.labelText;
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(labelText, proj.sx, py + ph / 2);
                }
            }
        });

        const needsAnim = visible && (!reducedMotion || uiState.tourActive || cam.dragging ||
            Math.abs(cam.targetYaw - cam.yaw) > 0.002 || Math.abs(cam.targetPitch - cam.pitch) > 0.002);
        if (needsAnim) {
            cancelAnimationFrame(rafId);
            rafId = requestAnimationFrame(drawScene);
        } else {
            rafId = 0;
        }
    }

    function ensureAnimating() {
        if (!rafId && visible) {
            lastTs = performance.now();
            rafId = requestAnimationFrame(drawScene);
        }
    }

    function focusStage(idx, shouldDispatch = true) {
        const safeIdx = clamp(idx, 0, STAGES.length - 1);
        uiState.focusedIndex = safeIdx;
        const st = STAGES[safeIdx];

        cam.targetYaw = Math.PI * 0.5 - nodeBasePositions[safeIdx].angle;
        cam.autoSpin = false;

        if (shouldDispatch) {
            uiState.filteredStageId = uiState.filteredStageId === st.id ? null : st.id;
            window.dispatchEvent(new CustomEvent('history-stage-select', {
                detail: {
                    index: safeIdx,
                    stageId: uiState.filteredStageId,
                    label: st.label,
                },
            }));
        }

        updateHeaderAndDock();
        if (reducedMotion || !visible) drawScene(performance.now());
        else ensureAnimating();
    }

    canvas.addEventListener('pointerdown', (e) => {
        cam.dragging = true;
        cam.dragMoved = false;
        cam.autoSpin = false;
        uiState.tourActive = false;
        updateTourButton();
        cam.lastX = e.clientX;
        cam.lastY = e.clientY;
        canvas.setPointerCapture(e.pointerId);
        ensureAnimating();
    });

    canvas.addEventListener('pointermove', (e) => {
        const rect = canvas.getBoundingClientRect();
        const mx = e.clientX - rect.left;
        const my = e.clientY - rect.top;

        if (cam.dragging) {
            const dx = e.clientX - cam.lastX;
            const dy = e.clientY - cam.lastY;
            if (Math.abs(dx) > 3 || Math.abs(dy) > 3) cam.dragMoved = true;
            cam.targetYaw += dx * 0.01;
            cam.targetPitch = clamp(cam.targetPitch + dy * 0.008, -0.2, 0.95);
            cam.lastX = e.clientX;
            cam.lastY = e.clientY;
            if (reducedMotion) drawScene(performance.now());
        } else {
            let hitIdx = -1;
            for (let i = projectedHits.length - 1; i >= 0; i--) {
                const h = projectedHits[i];
                if (Math.hypot(mx - h.sx, my - h.sy) <= h.r) {
                    hitIdx = h.idx;
                    break;
                }
            }
            cam.hoveredIdx = hitIdx;
            canvas.style.cursor = hitIdx >= 0 ? 'pointer' : 'grab';
        }
    });

    canvas.addEventListener('pointerup', (e) => {
        if (!cam.dragMoved) {
            const rect = canvas.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            const my = e.clientY - rect.top;
            for (let i = projectedHits.length - 1; i >= 0; i--) {
                const h = projectedHits[i];
                if (Math.hypot(mx - h.sx, my - h.sy) <= h.r) {
                    uiState.tourActive = false;
                    updateTourButton();
                    focusStage(h.idx, true);
                    break;
                }
            }
        }
        cam.dragging = false;
    });

    canvas.addEventListener('keydown', (e) => {
        let to = null;
        if (e.key === 'ArrowRight' || e.key === 'ArrowUp') to = Math.min(STAGES.length - 1, uiState.focusedIndex + 1);
        if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') to = Math.max(0, uiState.focusedIndex - 1);
        if (e.key === 'Home') to = 0;
        if (e.key === 'End') to = STAGES.length - 1;
        if (to === null) return;
        e.preventDefault();
        uiState.tourActive = false;
        updateTourButton();
        focusStage(to, true);
    });

    dockBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            uiState.tourActive = false;
            updateTourButton();
            focusStage(Number(btn.getAttribute('data-dock-index')), true);
        });
    });

    if (tourBtn) {
        tourBtn.addEventListener('click', () => {
            uiState.tourActive = !uiState.tourActive;
            uiState.tourTimer = 1.6;
            if (uiState.tourActive) {
                focusStage(0, false);
            }
            updateTourButton();
            ensureAnimating();
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            uiState.tourActive = false;
            updateTourButton();
            uiState.filteredStageId = null;
            uiState.focusedIndex = safeInitialIndex;
            cam.targetYaw = 0.35;
            cam.targetPitch = 0.36;
            cam.autoSpin = true;
            window.dispatchEvent(new CustomEvent('history-stage-select', {
                detail: { index: safeInitialIndex, stageId: null, label: STAGES[safeInitialIndex].label },
            }));
            updateHeaderAndDock();
            drawScene(performance.now());
            ensureAnimating();
        });
    }

    window.addEventListener('history-feed-sync', (e) => {
        const stageId = e.detail?.stageId ?? null;
        uiState.filteredStageId = stageId;
        uiState.tourActive = false;
        updateTourButton();

        if (stageId) {
            const idx = STAGES.findIndex((s) => s.id === stageId);
            if (idx >= 0) {
                focusStage(idx, false);
                return;
            }
        }

        uiState.focusedIndex = safeInitialIndex;
        cam.targetYaw = 0.35;
        cam.targetPitch = 0.36;
        cam.autoSpin = true;
        updateHeaderAndDock();
        ensureAnimating();
    });

    new MutationObserver(() => {
        drawScene(performance.now());
    }).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });

    new IntersectionObserver((entries) => {
        visible = entries[entries.length - 1].isIntersecting;
        if (visible) {
            lastTs = performance.now();
            drawScene(lastTs);
        }
    }, { rootMargin: '120px 0px' }).observe(wrapEl);

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => {
            ensureCanvasSize();
            drawScene(performance.now());
        }).observe(wrapEl);
    }

    window.addEventListener('resize', () => {
        ensureCanvasSize();
        drawScene(performance.now());
    });

    ensureCanvasSize();
    updateHeaderAndDock();
    drawScene(performance.now());
})();
</script>
@endpush
