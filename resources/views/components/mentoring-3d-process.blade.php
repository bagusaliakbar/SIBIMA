@props([
    'role' => 'mahasiswa',
    'progress' => null,
    'pastSessionsCount' => 0,
    'embedded' => true,
])

@php
    $uid = 'sibima3d_' . uniqid();
    $currentStageNum = (int) ($progress['currentStage'] ?? 2);
    if ($currentStageNum < 1 || $currentStageNum > 6) {
        $currentStageNum = 2;
    }
    $activeIdx = $currentStageNum - 1;

    $rawStages = $progress['stages'] ?? [];
    $stagesPayload = [];

    foreach ($rawStages as $idx => $st) {
        $stageNo = (int) ($st['number'] ?? ($idx + 1));
        $numStr = str_pad((string) $stageNo, 2, '0', STR_PAD_LEFT);
        $cleanName = preg_replace('/^\d+\.\s*/', '', (string) ($st['name'] ?? ''));
        $cleanShort = preg_replace('/^\d+\.\s*/', '', (string) ($st['short_name'] ?? $cleanName));
        $badgeText = !empty($st['badge'])
            ? $st['badge']
            : (!empty($st['is_completed']) ? 'Selesai' : (!empty($st['is_current']) ? 'Sedang Berjalan' : 'Terkunci'));
        $stagesPayload[] = [
            'id' => 'stage-' . ($idx + 1),
            'stageNo' => $stageNo,
            'num' => $numStr,
            'short' => $cleanShort,
            'title' => $stageNo . '. ' . $cleanName,
            'desc' => $st['desc'] ?? '',
            'badge' => $badgeText,
            'subBadge' => !empty($st['is_completed']) ? 'Selesai' : (!empty($st['is_current']) ? 'Sedang Berjalan' : 'Terkunci'),
            'url' => $st['url'] ?? '#',
            'action' => !empty($st['is_locked']) ? 'Tahap Terkunci' : ('Buka ' . $cleanShort),
            'isCompleted' => !empty($st['is_completed']),
            'isCurrent' => !empty($st['is_current']),
            'isLocked' => !empty($st['is_locked']),
        ];
    }
@endphp

@once
<style>
    @keyframes sibimaFlowDash {
        to { stroke-dashoffset: -36; }
    }
    @keyframes sibimaWalkerBounce {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-5px); }
    }
    @keyframes sibimaWalkerIdle {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-3.5px); }
    }
    @keyframes sibimaLegLeft {
        0%, 100% { transform: rotate(-22deg); }
        50% { transform: rotate(22deg); }
    }
    @keyframes sibimaLegRight {
        0%, 100% { transform: rotate(22deg); }
        50% { transform: rotate(-22deg); }
    }
    @keyframes sibimaArmSwing {
        0%, 100% { transform: rotate(-14deg); }
        50% { transform: rotate(14deg); }
    }
    @keyframes sibimaTasselSway {
        0%, 100% { transform: rotate(-8deg); }
        50% { transform: rotate(10deg); }
    }
    @keyframes sibimaSparkleFloat {
        0%, 100% { transform: translateY(0px) scale(0.85); opacity: 0.35; }
        50% { transform: translateY(-8px) scale(1.2); opacity: 1; }
    }
    .sibima-flow-dash {
        stroke-dasharray: 9 9;
        animation: sibimaFlowDash 1.15s linear infinite;
    }
    .sibima-walker-moving {
        animation: sibimaWalkerBounce 0.48s ease-in-out infinite;
    }
    .sibima-walker-idle {
        animation: sibimaWalkerIdle 2.3s ease-in-out infinite;
    }
    .sibima-leg-l {
        transform-origin: 0px 0px;
        animation: sibimaLegLeft 0.42s ease-in-out infinite;
    }
    .sibima-leg-r {
        transform-origin: 0px 0px;
        animation: sibimaLegRight 0.42s ease-in-out infinite;
    }
    .sibima-arm-l {
        transform-origin: 0px 0px;
        animation: sibimaArmSwing 0.42s ease-in-out infinite;
    }
    .sibima-tassel {
        transform-origin: 0px 0px;
        animation: sibimaTasselSway 2s ease-in-out infinite;
    }
    .sibima-sparkle-1 { animation: sibimaSparkleFloat 1.8s ease-in-out infinite; }
    .sibima-sparkle-2 { animation: sibimaSparkleFloat 2.1s ease-in-out 0.45s infinite; }
    .sibima-sparkle-3 { animation: sibimaSparkleFloat 1.95s ease-in-out 0.9s infinite; }
    @media (prefers-reduced-motion: reduce) {
        .sibima-flow-dash,
        .sibima-walker-moving,
        .sibima-walker-idle,
        .sibima-leg-l,
        .sibima-leg-r,
        .sibima-arm-l,
        .sibima-tassel,
        .sibima-sparkle-1,
        .sibima-sparkle-2,
        .sibima-sparkle-3 {
            animation: none !important;
        }
    }
</style>
@endonce

<div id="{{ $uid }}_wrap" class="space-y-3.5">
    <!-- Large Interactive Winding Academic Journey Viewport -->
    <div class="relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-950/90 overflow-x-auto hide-scrollbar transition-colors duration-300">
        <div class="min-w-[860px] lg:min-w-0 w-full relative">
            <svg id="{{ $uid }}_svg"
                 viewBox="0 0 1080 280"
                 preserveAspectRatio="xMidYMid meet"
                 class="w-full h-[310px] sm:h-[345px] lg:h-[375px] block select-none"
                 role="img"
                 aria-label="Roadmap Perjalanan Akademik Skripsi Mahasiswa"></svg>
        </div>
    </div>

    <!-- Bottom Interactive Inspector Card -->
    <div class="p-4 rounded-2xl bg-slate-50/90 dark:bg-slate-800/60 border border-slate-200/90 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all">
        <div class="flex items-start sm:items-center gap-3.5 min-w-0">
            <div id="{{ $uid }}_inspIcon" class="w-11 h-11 rounded-xl bg-orange-600 text-white flex items-center justify-center shrink-0 font-black text-sm shadow-xs">
                02
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h5 id="{{ $uid }}_inspTitle" class="text-sm font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Memuat Tahapan...
                    </h5>
                    <span id="{{ $uid }}_inspBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wider bg-orange-50 text-orange-800 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                        Aktif
                    </span>
                </div>
                <p id="{{ $uid }}_inspDesc" class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                    Klik salah satu tahapan di atas untuk melihat rincian dan pintasan menu.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a id="{{ $uid }}_inspLink" href="#" class="w-full sm:w-auto justify-center px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                <span id="{{ $uid }}_inspAction">Buka Menu</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </div>
</div>

<script>
(function() {
    const uid = @json($uid);
    const stagesData = @json($stagesPayload);
    const activeStageIdx = @json($activeIdx);

    const svg = document.getElementById(uid + '_svg');
    if (!svg || !stagesData.length) return;

    const POINTS = [
        { x: 82,  y: 172 },
        { x: 265, y: 136 },
        { x: 448, y: 172 },
        { x: 631, y: 136 },
        { x: 814, y: 172 },
        { x: 998, y: 136 },
    ];

    const clampedActiveIdx = Math.max(0, Math.min(activeStageIdx, stagesData.length - 1, POINTS.length - 1));
    let isDarkScene = document.documentElement.classList.contains('dark');
    let selectedNodeId = stagesData[clampedActiveIdx] ? stagesData[clampedActiveIdx].id : stagesData[0].id;
    let isVisible = true;

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const targetActiveX = POINTS[clampedActiveIdx].x;

    // Start from stage 1 for a smooth entrance walk to the current stage
    let walkerX = (prefersReducedMotion || clampedActiveIdx === 0) ? targetActiveX : POINTS[0].x;
    let walkerTargetX = targetActiveX;
    let walkerFacing = 1; // 1 = right, -1 = left
    let walkerMoving = !prefersReducedMotion && Math.abs(walkerTargetX - walkerX) > 2;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function pathYAtX(x) {
        const count = Math.min(stagesData.length, POINTS.length);
        if (x <= POINTS[0].x) return POINTS[0].y;
        if (x >= POINTS[count - 1].x) return POINTS[count - 1].y;
        for (let i = 0; i < count - 1; i++) {
            const p1 = POINTS[i];
            const p2 = POINTS[i + 1];
            if (x >= p1.x && x <= p2.x) {
                const t = (x - p1.x) / (p2.x - p1.x);
                const smooth = t * t * (3 - 2 * t);
                return p1.y + (p2.y - p1.y) * smooth;
            }
        }
        return POINTS[count - 1].y;
    }

    function buildCurvedPath(points) {
        if (!points.length) return '';
        let d = `M ${points[0].x} ${points[0].y}`;
        for (let i = 0; i < points.length - 1; i++) {
            const p1 = points[i];
            const p2 = points[i + 1];
            const cx = (p1.x + p2.x) / 2;
            d += ` C ${cx} ${p1.y}, ${cx} ${p2.y}, ${p2.x} ${p2.y}`;
        }
        return d;
    }

    function updateInspector() {
        const idx = stagesData.findIndex(s => s.id === selectedNodeId);
        const stage = stagesData[idx >= 0 ? idx : clampedActiveIdx] || stagesData[0];

        const iconBox = document.getElementById(uid + '_inspIcon');
        const titleEl = document.getElementById(uid + '_inspTitle');
        const badgeEl = document.getElementById(uid + '_inspBadge');
        const descEl = document.getElementById(uid + '_inspDesc');
        const linkEl = document.getElementById(uid + '_inspLink');
        const actionEl = document.getElementById(uid + '_inspAction');

        if (!iconBox || !titleEl) return;

        titleEl.textContent = stage.title;
        descEl.textContent = stage.desc;
        badgeEl.textContent = stage.badge;
        actionEl.textContent = stage.action;
        linkEl.setAttribute('href', stage.url || '#');

        if (stage.isCurrent) {
            iconBox.className = 'w-11 h-11 rounded-xl bg-orange-600 text-white flex items-center justify-center shrink-0 font-black text-sm shadow-xs';
            iconBox.textContent = stage.num;
            badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60';
        } else if (stage.isCompleted) {
            iconBox.className = 'w-11 h-11 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 font-black text-sm shadow-xs';
            iconBox.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.8" d="M5 13l4 4L19 7"/></svg>';
            badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60';
        } else {
            iconBox.className = 'w-11 h-11 rounded-xl bg-slate-500 text-white flex items-center justify-center shrink-0 font-black text-sm shadow-xs';
            iconBox.textContent = stage.num;
            badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700';
        }

        if (stage.isLocked) {
            linkEl.className = 'w-full sm:w-auto justify-center px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-bold transition-all flex items-center gap-1.5 cursor-not-allowed pointer-events-none';
        } else {
            linkEl.className = 'w-full sm:w-auto justify-center px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition-all shadow-xs flex items-center gap-1.5 cursor-pointer';
        }
    }

    function renderScene() {
        const dark = isDarkScene;
        const count = Math.min(stagesData.length, POINTS.length);
        const activePoints = POINTS.slice(0, count);

        const surfaceBg = dark ? '#090d16' : '#f8fafc';
        const dotColor = dark ? '#334155' : '#cbd5e1';
        const roadBase = dark ? '#1e293b' : '#e2e8f0';
        const roadDash = dark ? '#475569' : '#94a3b8';
        const cardFill = dark ? '#0f172a' : '#ffffff';
        const lockedStroke = dark ? '#475569' : '#cbd5e1';
        const titleMain = dark ? '#f8fafc' : '#0f172a';
        const titleMuted = dark ? '#94a3b8' : '#64748b';
        const pillDoneBg = dark ? 'rgba(6, 78, 59, 0.72)' : '#ecfdf5';
        const pillDoneBorder = dark ? '#059669' : '#a7f3d0';
        const pillDoneText = dark ? '#6ee7b7' : '#047857';
        const pillLockBg = dark ? 'rgba(30, 41, 59, 0.85)' : '#f1f5f9';
        const pillLockBorder = dark ? '#334155' : '#cbd5e1';

        const fullRoad = buildCurvedPath(activePoints);
        const reachedPts = activePoints.slice(0, clampedActiveIdx + 1);
        const reachedRoad = reachedPts.length > 1 ? buildCurvedPath(reachedPts) : '';

        let nodesMarkup = '';
        stagesData.slice(0, count).forEach((st, idx) => {
            const pt = activePoints[idx];
            const isSel = st.id === selectedNodeId;

            const circleFill = st.isCompleted ? '#10b981' : (st.isCurrent ? '#ea580c' : cardFill);
            const circleStroke = st.isCompleted ? '#059669' : (st.isCurrent ? '#fb923c' : lockedStroke);
            const titleColor = st.isCurrent ? (dark ? '#fb923c' : '#ea580c') : (st.isCompleted ? titleMain : titleMuted);

            let innerGlyph = '';
            if (st.isCompleted) {
                innerGlyph = '<path d="M-9 0.5 L-2.5 7 L9.5 -6.5" fill="none" stroke="#ffffff" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>';
            } else if (st.isLocked) {
                innerGlyph = `<rect x="-7.5" y="-1.5" width="15" height="11" rx="2.4" fill="none" stroke="${titleMuted}" stroke-width="2.2"/>`
                    + `<path d="M-4.6 -1.5 V-5.8 A4.6 4.6 0 0 1 4.6 -5.8 V-1.5" fill="none" stroke="${titleMuted}" stroke-width="2.2"/>`;
            } else {
                innerGlyph = `<text x="0" y="6" text-anchor="middle" fill="#ffffff" font-size="18" font-weight="900" font-family="Inter, system-ui, sans-serif">${escapeHtml(st.num)}</text>`;
            }

            const pulseRing = (st.isCurrent && !prefersReducedMotion)
                ? `<circle cx="${pt.x}" cy="${pt.y}" r="33" fill="none" stroke="#f97316" stroke-width="2.8" opacity="0.55">
                     <animate attributeName="r" values="28;44;28" dur="2.2s" repeatCount="indefinite"/>
                     <animate attributeName="opacity" values="0.68;0.05;0.68" dur="2.2s" repeatCount="indefinite"/>
                   </circle>`
                : '';

            const selectionRing = isSel
                ? `<circle cx="${pt.x}" cy="${pt.y}" r="34" fill="none" stroke="${st.isCurrent ? '#f97316' : (st.isCompleted ? '#10b981' : '#94a3b8')}" stroke-width="2.4" stroke-dasharray="5 4" opacity="0.9"/>`
                : '';

            const celebrationSparkles = (idx === count - 1 && (st.isCurrent || st.isCompleted))
                ? `<g transform="translate(${pt.x}, ${pt.y - 102})">
                     <circle cx="-28" cy="-2" r="4.2" fill="#f59e0b" class="sibima-sparkle-1"/>
                     <circle cx="30" cy="-6" r="3.8" fill="#10b981" class="sibima-sparkle-2"/>
                     <circle cx="0" cy="-16" r="4.2" fill="#ea580c" class="sibima-sparkle-3"/>
                     <circle cx="-15" cy="-14" r="2.8" fill="#38bdf8" class="sibima-sparkle-2"/>
                     <circle cx="17" cy="-18" r="2.8" fill="#fbbf24" class="sibima-sparkle-1"/>
                   </g>`
                : '';

            const pillLabel = st.subBadge || st.badge;
            const pillW = Math.max(98, Math.min(154, pillLabel.length * 7.6 + 26));
            const pillFill = st.isCurrent ? '#ea580c' : (st.isCompleted ? pillDoneBg : pillLockBg);
            const pillStroke = st.isCurrent ? '#fb923c' : (st.isCompleted ? pillDoneBorder : pillLockBorder);
            const pillTextCol = st.isCurrent ? '#ffffff' : (st.isCompleted ? pillDoneText : titleMuted);

            const labelY = pt.y + 52;
            const pillY = pt.y + 78;

            nodesMarkup += `
                <g class="sibima-stage-node cursor-pointer" data-stage-id="${escapeHtml(st.id)}" data-stage-idx="${idx}" role="button" tabindex="0" aria-label="${escapeHtml(st.title + ' - ' + pillLabel)}">
                    ${pulseRing}
                    ${celebrationSparkles}
                    ${selectionRing}
                    <!-- Node Drop Shadow -->
                    <ellipse cx="${pt.x}" cy="${pt.y + 27}" rx="23" ry="6.5" fill="#000000" opacity="${dark ? '0.45' : '0.12'}"/>
                    <!-- Medallion Rim + Core -->
                    <circle cx="${pt.x}" cy="${pt.y}" r="28" fill="${cardFill}" opacity="0.96"/>
                    <circle cx="${pt.x}" cy="${pt.y}" r="25" fill="${circleFill}" stroke="${circleStroke}" stroke-width="3.2"/>
                    <g transform="translate(${pt.x}, ${pt.y})">${innerGlyph}</g>

                    <!-- Stage Title -->
                    <text x="${pt.x}" y="${labelY}" text-anchor="middle" fill="${titleColor}" font-size="14.5" font-weight="${(st.isCurrent || isSel) ? '800' : '700'}" font-family="Inter, system-ui, sans-serif">${escapeHtml((idx + 1) + '. ' + st.short)}</text>

                    <!-- Status Pill -->
                    <rect x="${pt.x - pillW / 2}" y="${pillY - 13}" width="${pillW}" height="26" rx="13" fill="${pillFill}" stroke="${pillStroke}" stroke-width="${isSel ? '1.6' : '1.1'}"/>
                    <text x="${pt.x}" y="${pillY + 4.5}" text-anchor="middle" fill="${pillTextCol}" font-size="12" font-weight="700" font-family="Inter, system-ui, sans-serif">${escapeHtml(pillLabel)}</text>
                </g>
            `;
        });

        const wy = pathYAtX(walkerX);
        const legLClass = walkerMoving ? 'sibima-leg-l' : '';
        const legRClass = walkerMoving ? 'sibima-leg-r' : '';
        const armLClass = walkerMoving ? 'sibima-arm-l' : '';
        const bodyAnimClass = walkerMoving ? 'sibima-walker-moving' : 'sibima-walker-idle';

        svg.innerHTML = `
            <defs>
                <pattern id="${uid}_dots" width="26" height="26" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.25" fill="${dotColor}" opacity="${dark ? '0.4' : '0.55'}"/>
                </pattern>
                <linearGradient id="${uid}_roadGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#10b981"/>
                    <stop offset="82%" stop-color="#10b981"/>
                    <stop offset="100%" stop-color="#ea580c"/>
                </linearGradient>
                <filter id="${uid}_softShadow" x="-20%" y="-20%" width="140%" height="140%">
                    <feDropShadow dx="0" dy="4" stdDeviation="4" flood-color="#0f172a" flood-opacity="${dark ? '0.55' : '0.16'}"/>
                </filter>
            </defs>

            <!-- Surface & Dot Grid -->
            <rect width="1080" height="280" fill="${surfaceBg}"/>
            <rect width="1080" height="280" fill="url(#${uid}_dots)"/>

            <!-- Base Winding Road -->
            <path d="${fullRoad}" fill="none" stroke="${roadBase}" stroke-width="16" stroke-linecap="round"/>
            <path d="${fullRoad}" fill="none" stroke="${roadDash}" stroke-width="2.8" stroke-dasharray="8 8" stroke-linecap="round" opacity="0.55"/>

            <!-- Completed / Active Winding Road + Flowing Highlight -->
            ${reachedRoad ? `
                <path d="${reachedRoad}" fill="none" stroke="url(#${uid}_roadGrad)" stroke-width="16" stroke-linecap="round"/>
                <path d="${reachedRoad}" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" opacity="0.55" class="sibima-flow-dash"/>
            ` : ''}

            <!-- Milestone Checkpoints -->
            ${nodesMarkup}

            <!-- Large Animated Student Character Mascot (1.75x hero scale) -->
            <g id="${uid}_walker" transform="translate(${walkerX.toFixed(1)}, ${(wy - 34).toFixed(1)})" filter="url(#${uid}_softShadow)" style="pointer-events: none;">
                <g id="${uid}_walkerFace" transform="scale(${walkerFacing}, 1)">
                    <g transform="scale(1.75)">
                        <g id="${uid}_walkerBody" class="${bodyAnimClass}">
                            <!-- Ground Shadow -->
                            <ellipse cx="0" cy="8" rx="12" ry="3.8" fill="#000000" opacity="${dark ? '0.45' : '0.18'}"/>

                            <!-- Left Arm (Back) -->
                            <g transform="translate(-7, -18)">
                                <g class="${armLClass}">
                                    <line x1="0" y1="0" x2="-3.5" y2="10" stroke="#c2410c" stroke-width="3.2" stroke-linecap="round"/>
                                </g>
                            </g>

                            <!-- Legs -->
                            <g transform="translate(-3.4, -6)">
                                <g class="${legLClass}">
                                    <line x1="0" y1="0" x2="0" y2="11.5" stroke="${dark ? '#94a3b8' : '#334155'}" stroke-width="3.6" stroke-linecap="round"/>
                                    <ellipse cx="1.2" cy="12" rx="3" ry="1.6" fill="#0f172a"/>
                                </g>
                            </g>
                            <g transform="translate(3.4, -6)">
                                <g class="${legRClass}">
                                    <line x1="0" y1="0" x2="0" y2="11.5" stroke="${dark ? '#cbd5e1' : '#1e293b'}" stroke-width="3.6" stroke-linecap="round"/>
                                    <ellipse cx="1.2" cy="12" rx="3" ry="1.6" fill="#0f172a"/>
                                </g>
                            </g>

                            <!-- Torso (SIBIMA Orange Academic Jacket) -->
                            <rect x="-8.5" y="-23" width="17" height="18.5" rx="6.5" fill="#ea580c"/>
                            <!-- Inner White Shirt V-Collar -->
                            <polygon points="-3.2,-23 3.2,-23 0,-18" fill="#ffffff" opacity="0.92"/>

                            <!-- Thesis Binder / Folder Under Arm -->
                            <g transform="translate(6.2, -18.5)">
                                <rect x="0" y="0" width="7" height="10.5" rx="1.8" fill="#10b981" stroke="#ffffff" stroke-width="1"/>
                                <line x1="2" y1="3.5" x2="5" y2="3.5" stroke="#ffffff" stroke-width="1" stroke-linecap="round"/>
                                <line x1="2" y1="6.2" x2="5" y2="6.2" stroke="#ffffff" stroke-width="1" stroke-linecap="round"/>
                            </g>

                            <!-- Head -->
                            <circle cx="0" cy="-31.5" r="9.2" fill="#fed7aa" stroke="#ea580c" stroke-width="1.2"/>
                            <!-- Rosy Cheeks -->
                            <circle cx="-4.8" cy="-29.5" r="1.5" fill="#fb7185" opacity="0.45"/>
                            <circle cx="5.2" cy="-29.5" r="1.5" fill="#fb7185" opacity="0.45"/>
                            <!-- Eyes -->
                            <circle cx="-2.6" cy="-32" r="1.35" fill="#0f172a"/>
                            <circle cx="3.2" cy="-32" r="1.35" fill="#0f172a"/>
                            <circle cx="-2.2" cy="-32.4" r="0.45" fill="#ffffff"/>
                            <circle cx="3.6" cy="-32.4" r="0.45" fill="#ffffff"/>
                            <!-- Friendly Smile -->
                            <path d="M-2 -28.2 Q0.6 -26 3.2 -28.2" fill="none" stroke="#0f172a" stroke-width="1.3" stroke-linecap="round"/>

                            <!-- Graduation Mortarboard Cap (Toga) -->
                            <polygon points="0,-45.5 13.5,-40 0,-35.5 -13.5,-40" fill="#1e293b" stroke="${dark ? '#475569' : '#0f172a'}" stroke-width="0.9"/>
                            <rect x="-6.2" y="-39" width="12.4" height="3.8" rx="1.2" fill="#334155"/>
                            <circle cx="0" cy="-40.4" r="1.4" fill="#f59e0b"/>
                            <!-- Golden Tassel -->
                            <g transform="translate(11.5, -40)">
                                <g class="sibima-tassel">
                                    <line x1="0" y1="0" x2="1.2" y2="7.2" stroke="#f59e0b" stroke-width="1.6" stroke-linecap="round"/>
                                    <circle cx="1.2" cy="8" r="1.8" fill="#fbbf24"/>
                                </g>
                            </g>
                        </g>
                    </g>
                </g>
            </g>
        `;

        svg.querySelectorAll('.sibima-stage-node').forEach(node => {
            const handleActivate = () => {
                const sid = node.getAttribute('data-stage-id');
                const sIdx = parseInt(node.getAttribute('data-stage-idx') || '0', 10);
                selectedNodeId = sid;
                updateInspector();

                // Walk character smoothly to any unlocked stage clicked (or stay at active stage for locked nodes)
                const stage = stagesData[sIdx];
                if (stage && !stage.isLocked && POINTS[sIdx]) {
                    const nextX = POINTS[sIdx].x;
                    if (Math.abs(nextX - walkerX) > 2) {
                        walkerFacing = nextX >= walkerX ? 1 : -1;
                        walkerTargetX = nextX;
                        walkerMoving = !prefersReducedMotion;
                        if (prefersReducedMotion) {
                            walkerX = nextX;
                        }
                    }
                }
                renderScene();
            };

            node.addEventListener('click', handleActivate);
            node.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    handleActivate();
                }
            });
        });
    }

    function stepWalker() {
        requestAnimationFrame(stepWalker);
        if (!isVisible || prefersReducedMotion) return;

        const diff = walkerTargetX - walkerX;
        if (Math.abs(diff) > 1.2) {
            const step = Math.sign(diff) * Math.min(Math.abs(diff), Math.max(2.4, Math.abs(diff) * 0.085));
            walkerX += step;
            walkerFacing = diff >= 0 ? 1 : -1;

            const walkerEl = document.getElementById(uid + '_walker');
            const faceEl = document.getElementById(uid + '_walkerFace');
            if (walkerEl) {
                const wy = pathYAtX(walkerX);
                walkerEl.setAttribute('transform', `translate(${walkerX.toFixed(1)}, ${(wy - 34).toFixed(1)})`);
            }
            if (faceEl) {
                faceEl.setAttribute('transform', `scale(${walkerFacing}, 1)`);
            }
        } else if (walkerMoving) {
            walkerX = walkerTargetX;
            walkerFacing = 1;
            walkerMoving = false;
            renderScene();
        }
    }

    const themeObserver = new MutationObserver(() => {
        const nextDark = document.documentElement.classList.contains('dark');
        if (nextDark !== isDarkScene) {
            isDarkScene = nextDark;
            renderScene();
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                isVisible = entry.isIntersecting;
            });
        }, { threshold: 0.05 });
        io.observe(svg);
    }

    updateInspector();
    renderScene();
    requestAnimationFrame(stepWalker);
})();
</script>
