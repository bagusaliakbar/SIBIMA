<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                    ['label' => 'Seminar MBKM (UTS & UAS)', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100">
                    Seminar MBKM (UTS &amp; UAS)
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'mahasiswa')
                        Jadwal Seminar Kemajuan (UTS) dan Seminar Hasil (UAS), unggah tautan slide presentasi, serta pantau catatan revisi &amp; nilai.
                    @elseif($user->role === 'dosen' || $user->role === 'mitra')
                        Jadwal seminar mahasiswa MBKM &mdash; Seminar UTS (catatan revisi) dan Seminar UAS (nilai &amp; revisi Pembimbing 1, 2, dan Penguji).
                    @else
                        Penjadwalan Seminar UTS &amp; UAS MBKM, cetak jadwal resmi, berita acara, dan rekap penilaian 3 penilai.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div data-tour="mbkm-seminars-content" class="space-y-6 pb-12"
         x-data="{
            viewMode: {{ $user->role === 'mahasiswa' ? "'table'" : "(localStorage.getItem('mbkm_seminar_view') || 'table')" }},
            switchView(mode) {
                this.viewMode = mode;
                localStorage.setItem('mbkm_seminar_view', mode);
            },
            createModalOpen: false,
            importModalOpen: false,
            editModalOpen: false,
            editActionUrl: '',
            editForm: { seminar_date: '', start_time: '', end_time: '', delivery_mode: 'luring', room_or_link: '', examiner_id: '', status: 'scheduled', studentName: '', stageLabel: '' },
            openEdit(item) {
                this.editActionUrl = item.updateUrl;
                this.editForm = {
                    seminar_date: item.seminar_date,
                    start_time: item.start_time || '',
                    end_time: item.end_time || '',
                    delivery_mode: item.delivery_mode,
                    room_or_link: item.room_or_link || '',
                    examiner_id: item.examiner_id ? String(item.examiner_id) : '',
                    status: item.status,
                    studentName: item.studentName,
                    stageLabel: item.stageLabel
                };
                this.editModalOpen = true;
            },
            slideModalOpen: false,
            slideActionUrl: '',
            slideForm: { presentation_url: '', stageLabel: '' },
            openSlideModal(item) {
                this.slideActionUrl = item.slideUrl;
                this.slideForm = { presentation_url: item.presentation_url || '', stageLabel: item.stageLabel };
                this.slideModalOpen = true;
            },
            evalModalOpen: false,
            evalActionUrl: '',
            evalRoles: [
                { key: 'p1', title: 'Pembimbing 1 (Dosen Prodi)', scoreLabel: 'Nilai Pembimbing 1 (0–100)', scoreName: 'supervisor1_score', notesName: 'supervisor1_notes', canKey: 'canP1' },
                { key: 'p2', title: 'Pembimbing 2 (Dosen)', scoreLabel: 'Nilai Pembimbing 2 (0–100)', scoreName: 'supervisor2_score', notesName: 'supervisor2_notes', canKey: 'canP2' },
                { key: 'ex', title: 'Dosen Penguji', scoreLabel: 'Nilai Penguji (0–100)', scoreName: 'examiner_score', notesName: 'examiner_notes', canKey: 'canExaminer' }
            ],
            evalMeta: {
                studentName: '', studentNpm: '', programLabel: '', partnerName: '', activityTitle: '', presentationUrl: '',
                stage: 'uts', stageLabel: '', status: 'completed',
                canP1: false, canP2: false, canExaminer: false,
                p1Score: '', p2Score: '', exScore: '',
                p1Mode: 'points', p1Points: [''], p1Text: '',
                p2Mode: 'points', p2Points: [''], p2Text: '',
                exMode: 'points', exPoints: [''], exText: ''
            },
            parseRevisionNotes(raw) {
                const str = (raw || '').replace(/\r/g, '').trim();
                if (!str) return { mode: 'points', points: [''], text: '' };
                const lines = str.split('\n').map(l => l.trim()).filter(Boolean);
                const pts = [];
                let allNumbered = lines.length > 0;
                for (const line of lines) {
                    const m = line.match(/^(\d+)[\.\)]\s*(.+)$/);
                    if (m) pts.push(m[2]);
                    else { allNumbered = false; break; }
                }
                if (allNumbered && pts.length > 0) {
                    return { mode: 'points', points: pts, text: str };
                }
                return { mode: 'text', points: [''], text: str };
            },
            compileNotes(key) {
                const mode = this.evalMeta[key + 'Mode'];
                if (mode === 'text') return (this.evalMeta[key + 'Text'] || '').trim();
                const clean = (this.evalMeta[key + 'Points'] || []).map(p => (p || '').trim()).filter(Boolean);
                return clean.map((p, i) => (i + 1) + '. ' + p).join('\n');
            },
            addPoint(key) {
                this.evalMeta[key + 'Points'].push('');
            },
            removePoint(key, idx) {
                if (this.evalMeta[key + 'Points'].length > 1) {
                    this.evalMeta[key + 'Points'].splice(idx, 1);
                } else {
                    this.evalMeta[key + 'Points'][0] = '';
                }
            },
            appendTemplate(key, text) {
                if (this.evalMeta[key + 'Mode'] === 'text') {
                    const cur = (this.evalMeta[key + 'Text'] || '').trim();
                    this.evalMeta[key + 'Text'] = cur ? (cur + '\n' + text) : text;
                } else {
                    const arr = this.evalMeta[key + 'Points'];
                    if (arr.length === 1 && !arr[0].trim()) arr[0] = text;
                    else arr.push(text);
                }
            },
            openEvaluate(item) {
                this.evalActionUrl = item.evalUrl;
                const p1 = this.parseRevisionNotes(item.p1Notes);
                const p2 = this.parseRevisionNotes(item.p2Notes);
                const ex = this.parseRevisionNotes(item.exNotes);
                this.evalMeta = {
                    studentName: item.studentName,
                    studentNpm: item.studentNpm || '-',
                    programLabel: item.programLabel || '-',
                    partnerName: item.partnerName || '-',
                    activityTitle: item.activityTitle || '-',
                    presentationUrl: item.presentationUrl || '',
                    stage: item.stage,
                    stageLabel: item.stageLabel,
                    status: item.status,
                    canP1: item.canP1,
                    canP2: item.canP2,
                    canExaminer: item.canExaminer,
                    p1Score: item.p1Score ?? '',
                    p2Score: item.p2Score ?? '',
                    exScore: item.exScore ?? '',
                    p1Mode: p1.mode, p1Points: p1.points, p1Text: p1.text,
                    p2Mode: p2.mode, p2Points: p2.points, p2Text: p2.text,
                    exMode: ex.mode, exPoints: ex.points, exText: ex.text
                };
                this.evalModalOpen = true;
            },
            selectedIds: [],
            toggleAll(allIds, checked) {
                this.selectedIds = checked ? [...allIds] : [];
            }
         }">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-800 dark:text-rose-200">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 2-Tier Workspace --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 Header --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800">
                <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl border border-slate-200/80 dark:border-slate-700/80 w-fit">
                    @php
                        $tabParams = array_filter([
                            'period_id' => $selectedPeriodId ?? 'all',
                            'search' => $search !== '' ? $search : null,
                        ]);
                    @endphp
                    <a href="{{ route('mbkm.seminars.index', array_merge($tabParams, ['stage' => 'uts'])) }}"
                       class="h-8 px-3.5 rounded-lg text-xs font-bold inline-flex items-center gap-2 transition-all {{ $activeStage === 'uts' ? 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span>Seminar UTS</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $activeStage === 'uts' ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                            {{ $stats['uts'] }}
                        </span>
                    </a>
                    <a href="{{ route('mbkm.seminars.index', array_merge($tabParams, ['stage' => 'uas'])) }}"
                       class="h-8 px-3.5 rounded-lg text-xs font-bold inline-flex items-center gap-2 transition-all {{ $activeStage === 'uas' ? 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span>Seminar UAS</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $activeStage === 'uas' ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                            {{ $stats['uas'] }}
                        </span>
                    </a>
                    <a href="{{ route('mbkm.seminars.index', array_merge($tabParams, ['stage' => 'all'])) }}"
                       class="h-8 px-3 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-all {{ $activeStage === 'all' ? 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span>Semua</span>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($user->role !== 'mahasiswa')
                        <div class="h-10 inline-flex items-center p-1 bg-slate-100 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                            <button type="button" @click="switchView('table')"
                                    :class="viewMode === 'table' ? 'bg-white dark:bg-slate-700 text-orange-600 dark:text-orange-400 shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                                    class="h-full px-3 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <span>Tabel</span>
                            </button>
                            <button type="button" @click="switchView('cards')"
                                    :class="viewMode === 'cards' ? 'bg-white dark:bg-slate-700 text-orange-600 dark:text-orange-400 shadow-xs' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'"
                                    class="h-full px-3 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                                <span>Kartu</span>
                            </button>
                        </div>
                    @endif

                    <a href="{{ route('mbkm.seminars.schedule-pdf', array_filter(['stage' => $activeStage !== 'all' ? $activeStage : null, 'period_id' => $selectedPeriodId ?? 'all'])) }}" target="_blank"
                       class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        <span>Cetak Jadwal PDF</span>
                    </a>

                    @if($isManager)
                        <button type="button" @click="importModalOpen = true"
                                class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                            <span>Import Excel</span>
                        </button>
                    @endif

                    @if($isManager && $eligibleRegistrations->isNotEmpty())
                        <button type="button" @click="createModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            <span>Jadwalkan Seminar</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Tier 2 Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                <form method="GET" action="{{ route('mbkm.seminars.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="hidden" name="stage" value="{{ $activeStage }}">

                    <select name="period_id" onchange="this.form.submit()"
                            class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 pl-3.5 pr-9 min-w-[165px]">
                        <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>

                    <div class="relative flex-1 min-w-[220px] max-w-sm">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 dark:text-slate-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                               @input.debounce.400ms="$el.form.submit()"
                               placeholder="Cari mahasiswa, mitra, atau ruangan..."
                               class="w-full h-10 pl-9 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        @if($search !== '')
                            <button type="button"
                                    @click="$el.previousElementSibling.value = ''; $el.form.submit()"
                                    aria-label="Hapus pencarian"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        @endif
                    </div>

                    @if($search !== '')
                        <a href="{{ route('mbkm.seminars.index', ['stage' => $activeStage]) }}"
                           class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-600 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            {{-- MODE TABEL --}}
            <div x-show="viewMode === 'table'" class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-800/70 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-5">Jadwal &amp; Tempat</th>
                            <th class="py-3.5 px-4">Mahasiswa &amp; Program</th>
                            <th class="py-3.5 px-4">Tim Penilai</th>
                            <th class="py-3.5 px-4">Catatan &amp; Penilaian</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($seminars as $item)
                            @php
                                $reg = $item->registration;
                                $sBadge = $item->status_badge;
                                $isP2Mitra = $reg?->isSupervisor2Mitra() ?? false;
                                $canP1 = $isManager || ($user->role === 'dosen' && (int) $reg?->supervisor_id === (int) $user->id);
                                $canP2 = ! $isP2Mitra && ($isManager || ($user->role === 'dosen' && (int) $reg?->supervisor2_id === (int) $user->id));
                                $canEx = $isManager || ($user->role === 'dosen' && (int) $item->examiner_id === (int) $user->id);
                                $canEvaluate = $canP1 || $canP2 || $canEx;
                                $isOnlineUrl = $item->room_or_link && preg_match('#^https?://#i', $item->room_or_link);
                                $sName = $item->student?->name ?? 'Mahasiswa';
                                $sInitials = collect(explode(' ', trim($sName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

                                $evalPayload = [
                                    'evalUrl' => route('mbkm.seminars.evaluate', $item),
                                    'studentName' => $sName,
                                    'studentNpm' => $item->student?->identifier ?? '-',
                                    'programLabel' => $reg?->program_label ?? '-',
                                    'partnerName' => $reg?->partner_name ?? '-',
                                    'activityTitle' => $reg?->activity_title ?? '-',
                                    'presentationUrl' => $item->presentation_url ?? '',
                                    'stage' => $item->stage,
                                    'stageLabel' => $item->stage_label,
                                    'status' => $item->status,
                                    'canP1' => $canP1,
                                    'canP2' => $canP2,
                                    'canExaminer' => $canEx,
                                    'p1Score' => $item->supervisor1_score,
                                    'p1Notes' => $item->supervisor1_notes,
                                    'p2Score' => $item->supervisor2_score,
                                    'p2Notes' => $item->supervisor2_notes,
                                    'exScore' => $item->examiner_score,
                                    'exNotes' => $item->examiner_notes,
                                ];
                                $editPayload = [
                                    'updateUrl' => route('mbkm.seminars.update', $item),
                                    'seminar_date' => $item->seminar_date?->format('Y-m-d') ?? '',
                                    'start_time' => $item->start_time,
                                    'end_time' => $item->end_time,
                                    'delivery_mode' => $item->delivery_mode,
                                    'room_or_link' => $item->room_or_link,
                                    'examiner_id' => $item->examiner_id,
                                    'status' => $item->status,
                                    'studentName' => $sName,
                                    'stageLabel' => $item->stage_label,
                                ];
                                $slidePayload = [
                                    'slideUrl' => route('mbkm.seminars.presentation', $item),
                                    'presentation_url' => $item->presentation_url,
                                    'stageLabel' => $item->stage_label,
                                ];
                            @endphp
                            <tr class="group hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                {{-- 1. Jadwal & Tempat --}}
                                <td class="py-4 px-5 align-top">
                                    <div class="flex items-start gap-3">
                                        <div class="w-11 shrink-0 rounded-xl border text-center overflow-hidden shadow-2xs {{ $item->stage === 'uas' ? 'border-orange-200 dark:border-orange-800/60' : 'border-blue-200 dark:border-blue-800/60' }}">
                                            <div class="py-0.5 text-[9px] font-extrabold uppercase tracking-wider {{ $item->stage === 'uas' ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' }}">
                                                {{ $item->seminar_date?->locale('id')->translatedFormat('M') ?? '-' }}
                                            </div>
                                            <div class="py-1 bg-white dark:bg-slate-900">
                                                <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100 leading-none tabular-nums">{{ $item->seminar_date?->format('d') ?? '-' }}</p>
                                                <p class="text-[9px] font-medium text-slate-400 dark:text-slate-500 mt-0.5 tabular-nums">{{ $item->seminar_date?->format('Y') ?? '' }}</p>
                                            </div>
                                        </div>

                                        <div class="min-w-0 space-y-1.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold uppercase {{ $item->stage === 'uas' ? 'bg-orange-100 text-orange-800 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300' }}">
                                                    {{ strtoupper($item->stage) }}
                                                </span>
                                                @if($item->start_time)
                                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-700 dark:text-slate-200 tabular-nums">
                                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                        {{ $item->start_time }}{{ $item->end_time ? ' – ' . $item->end_time : '' }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if($isOnlineUrl)
                                                <a href="{{ $item->room_or_link }}" target="_blank" rel="noopener noreferrer" title="{{ $item->room_or_link }}"
                                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 dark:border-blue-800/60 text-[11px] font-semibold transition-colors">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                                    <span>Gabung Meeting &nearr;</span>
                                                </a>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-medium">
                                                    <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                    <span>{{ $item->room_or_link ?: (\App\Models\MbkmSeminar::DELIVERY_MODES[$item->delivery_mode] ?? $item->delivery_mode) }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- 2. Mahasiswa & Program --}}
                                <td class="py-4 px-4 align-top">
                                    <div class="flex items-start gap-3">
                                        @if($item->student && ($item->student->avatar || ($item->student->has_avatar ?? false)))
                                            <img src="{{ $item->student->avatar_url }}" alt="{{ $sName }}" loading="lazy"
                                                 class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0 shadow-2xs">
                                        @else
                                            <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 text-orange-700 dark:text-orange-300 text-xs font-extrabold flex items-center justify-center shrink-0">
                                                {{ $sInitials ?: 'M' }}
                                            </span>
                                        @endif
                                        <div class="min-w-0 space-y-1">
                                            <p class="font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $sName }}</p>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-mono text-[10.5px] font-semibold px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 tabular-nums">
                                                    {{ $item->student?->identifier ?? '-' }}
                                                </span>
                                                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $reg?->program_label ?? '-' }}</span>
                                            </div>
                                            <p class="text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ $reg?->partner_name ?? '-' }}</p>
                                            @if($item->presentation_url)
                                                <a href="{{ $item->presentation_url }}" target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1 pt-0.5 text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                                    <span>Slide Presentasi &nearr;</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- 3. Tim Penilai --}}
                                <td class="py-4 px-4 align-top">
                                    <div class="space-y-1.5 text-[11px]">
                                        <div class="flex items-center gap-2">
                                            <span class="w-12 text-center py-0.5 rounded-md font-bold text-[10px] bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 shrink-0">P1</span>
                                            <span class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg?->supervisor?->name ?? '-' }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="w-12 text-center py-0.5 rounded-md font-bold text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">P2</span>
                                            <span class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg?->second_supervisor_name ?? '-' }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="w-12 text-center py-0.5 rounded-md font-bold text-[10px] bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 shrink-0">Penguji</span>
                                            <span class="font-semibold {{ $item->examiner ? 'text-slate-800 dark:text-slate-100' : 'text-slate-400 dark:text-slate-500 font-normal' }} truncate">{{ $item->examiner?->name ?? 'Belum ditetapkan' }}</span>
                                        </div>
                                    </div>
                                </td>

                                {{-- 4. Catatan & Penilaian --}}
                                <td class="py-4 px-4 align-top space-y-2 min-w-[210px]">
                                    @if($item->stage === 'uas' && $item->final_score !== null)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 tabular-nums">
                                                Nilai Akhir: {{ number_format($item->final_score, 2) }} &middot; {{ $item->final_grade }}
                                            </span>
                                        </div>
                                    @endif

                                    @if($item->stage === 'uas')
                                        <div class="grid grid-cols-3 gap-1.5 text-center text-[10.5px] tabular-nums">
                                            <div class="px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70">
                                                <span class="text-slate-400 dark:text-slate-500 block text-[9px] uppercase font-bold">P1</span>
                                                <strong class="text-slate-800 dark:text-slate-100">{{ $item->supervisor1_score !== null ? number_format($item->supervisor1_score, 1) : '-' }}</strong>
                                            </div>
                                            <div class="px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70">
                                                <span class="text-slate-400 dark:text-slate-500 block text-[9px] uppercase font-bold">P2</span>
                                                <strong class="text-slate-800 dark:text-slate-100">{{ $item->supervisor2_score !== null ? number_format($item->supervisor2_score, 1) : '-' }}</strong>
                                            </div>
                                            <div class="px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70">
                                                <span class="text-slate-400 dark:text-slate-500 block text-[9px] uppercase font-bold">Penguji</span>
                                                <strong class="text-slate-800 dark:text-slate-100">{{ $item->examiner_score !== null ? number_format($item->examiner_score, 1) : '-' }}</strong>
                                            </div>
                                        </div>
                                    @endif

                                    @if($item->supervisor1_notes || ($item->supervisor2_notes && ! $isP2Mitra) || $item->examiner_notes)
                                        <div class="p-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 text-[11px] text-slate-700 dark:text-slate-200 space-y-2">
                                            @if($item->supervisor1_notes)
                                                <div>
                                                    <p class="font-bold text-blue-700 dark:text-blue-300 mb-1">Pembimbing 1</p>
                                                    <x-revision-message-content :message="$item->supervisor1_notes" :is-me="false" theme="orange" />
                                                </div>
                                            @endif
                                            @if($item->supervisor2_notes && ! $isP2Mitra)
                                                <div>
                                                    <p class="font-bold text-emerald-700 dark:text-emerald-300 mb-1">Pembimbing 2</p>
                                                    <x-revision-message-content :message="$item->supervisor2_notes" :is-me="false" theme="orange" />
                                                </div>
                                            @endif
                                            @if($item->examiner_notes)
                                                <div>
                                                    <p class="font-bold text-amber-700 dark:text-amber-300 mb-1">Penguji</p>
                                                    <x-revision-message-content :message="$item->examiner_notes" :is-me="false" theme="orange" />
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($item->stage === 'uts')
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 italic">Belum ada catatan revisi.</p>
                                    @endif
                                </td>

                                {{-- 5. Aksi --}}
                                <td class="py-4 px-5 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if($user->role === 'mahasiswa' && (int) $item->student_id === (int) $user->id)
                                            <button type="button" @click="openSlideModal({{ \Illuminate\Support\Js::from($slidePayload) }})"
                                                    class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-semibold shadow-2xs inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
                                                <span>{{ $item->presentation_url ? 'Ubah Slide' : 'Link Slide' }}</span>
                                            </button>
                                        @endif

                                        @if($canEvaluate)
                                            @if($item->stage === 'uas' && $reg)
                                                <a href="{{ route('mbkm.registrations.show', ['registration' => $reg->id, 'tab' => 'evaluation']) }}"
                                                   title="Input Nilai per Mata Kuliah Konversi"
                                                   class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center gap-1.5 transition-colors">
                                                    <span>Nilai per MK</span>
                                                </a>
                                            @endif
                                            <button type="button" @click="openEvaluate({{ \Illuminate\Support\Js::from($evalPayload) }})"
                                                    class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-semibold shadow-2xs inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                <span>{{ $item->stage === 'uts' ? 'Input Revisi' : 'Nilai & Revisi' }}</span>
                                            </button>
                                        @endif

                                        @if($user->role !== 'mahasiswa')
                                            <a href="{{ route('mbkm.seminars.berita-acara-pdf', $item) }}" target="_blank" title="Cetak Berita Acara PDF"
                                               class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center gap-1.5 transition-colors">
                                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                                <span>Berita Acara</span>
                                            </a>
                                        @endif

                                        @if($isManager)
                                            <button type="button" @click="openEdit({{ \Illuminate\Support\Js::from($editPayload) }})" title="Edit Jadwal"
                                                    class="h-8 w-8 rounded-lg bg-white hover:bg-slate-50 text-slate-600 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 inline-flex items-center justify-center cursor-pointer transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </button>
                                            <form method="POST" action="{{ route('mbkm.seminars.destroy', $item) }}" data-confirm="Hapus jadwal seminar ini secara permanen?" data-confirm-title="Hapus Jadwal Seminar" data-confirm-type="danger" data-confirm-button="Ya, Hapus" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Jadwal"
                                                        class="h-8 w-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 inline-flex items-center justify-center cursor-pointer transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-6 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada jadwal Seminar MBKM pada tahap ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- MODE KARTU --}}
            @if($user->role !== 'mahasiswa')
            <div x-show="viewMode === 'cards'" x-cloak class="p-5 sm:p-6 space-y-4">
                @forelse($seminars as $item)
                    @php
                        $reg = $item->registration;
                        $sBadge = $item->status_badge;
                        $isP2Mitra = $reg?->isSupervisor2Mitra() ?? false;
                        $canP1 = $isManager || ($user->role === 'dosen' && (int) $reg?->supervisor_id === (int) $user->id);
                        $canP2 = ! $isP2Mitra && ($isManager || ($user->role === 'dosen' && (int) $reg?->supervisor2_id === (int) $user->id));
                        $canEx = $isManager || ($user->role === 'dosen' && (int) $item->examiner_id === (int) $user->id);
                        $canEvaluate = $canP1 || $canP2 || $canEx;
                        $isOnlineUrl = $item->room_or_link && preg_match('#^https?://#i', $item->room_or_link);
                        $sName = $item->student?->name ?? 'Mahasiswa';
                        $sInitials = collect(explode(' ', trim($sName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

                        $evalPayload = [
                            'evalUrl' => route('mbkm.seminars.evaluate', $item),
                            'studentName' => $sName,
                            'studentNpm' => $item->student?->identifier ?? '-',
                            'programLabel' => $reg?->program_label ?? '-',
                            'partnerName' => $reg?->partner_name ?? '-',
                            'activityTitle' => $reg?->activity_title ?? '-',
                            'presentationUrl' => $item->presentation_url ?? '',
                            'stage' => $item->stage,
                            'stageLabel' => $item->stage_label,
                            'status' => $item->status,
                            'canP1' => $canP1,
                            'canP2' => $canP2,
                            'canExaminer' => $canEx,
                            'p1Score' => $item->supervisor1_score,
                            'p1Notes' => $item->supervisor1_notes,
                            'p2Score' => $item->supervisor2_score,
                            'p2Notes' => $item->supervisor2_notes,
                            'exScore' => $item->examiner_score,
                            'exNotes' => $item->examiner_notes,
                        ];
                        $editPayload = [
                            'updateUrl' => route('mbkm.seminars.update', $item),
                            'seminar_date' => $item->seminar_date?->format('Y-m-d') ?? '',
                            'start_time' => $item->start_time,
                            'end_time' => $item->end_time,
                            'delivery_mode' => $item->delivery_mode,
                            'room_or_link' => $item->room_or_link,
                            'examiner_id' => $item->examiner_id,
                            'status' => $item->status,
                            'studentName' => $sName,
                            'stageLabel' => $item->stage_label,
                        ];
                        $slidePayload = [
                            'slideUrl' => route('mbkm.seminars.presentation', $item),
                            'presentation_url' => $item->presentation_url,
                            'stageLabel' => $item->stage_label,
                        ];
                    @endphp
                    <article class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-2xs overflow-hidden">
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-start gap-3.5 min-w-0">
                                @if($item->student && ($item->student->avatar || ($item->student->has_avatar ?? false)))
                                    <img src="{{ $item->student->avatar_url }}" alt="{{ $sName }}" loading="lazy"
                                         class="w-10 h-10 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0 shadow-2xs">
                                @else
                                    <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 text-orange-700 dark:text-orange-300 text-xs font-extrabold flex items-center justify-center shrink-0">
                                        {{ $sInitials ?: 'M' }}
                                    </span>
                                @endif
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase {{ $item->stage === 'uas' ? 'bg-orange-100 text-orange-800 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300' }}">
                                            {{ $item->stage_label }}
                                        </span>
                                    </div>
                                    <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">{{ $sName }} <span class="font-mono text-xs font-medium text-slate-500 dark:text-slate-400">({{ $item->student?->identifier ?? '-' }})</span></h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $reg?->program_label ?? '-' }} &middot; {{ $reg?->partner_name ?? '-' }} &middot;
                                        <strong class="text-slate-700 dark:text-slate-200">{{ $item->seminar_date?->locale('id')->translatedFormat('d M Y') ?? '-' }}</strong>
                                        @if($item->start_time) ({{ $item->start_time }}{{ $item->end_time ? ' – ' . $item->end_time : '' }} WIB) @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                @if($isOnlineUrl)
                                    <a href="{{ $item->room_or_link }}" target="_blank" rel="noopener noreferrer"
                                       class="h-8 px-3 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 text-[11px] font-semibold inline-flex items-center gap-1.5">
                                        <span>Gabung Meeting &nearr;</span>
                                    </a>
                                @endif
                                @if($user->role === 'mahasiswa' && (int) $item->student_id === (int) $user->id)
                                    <button type="button" @click="openSlideModal({{ \Illuminate\Support\Js::from($slidePayload) }})"
                                            class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-semibold cursor-pointer">
                                        {{ $item->presentation_url ? 'Ubah Slide' : 'Link Slide' }}
                                    </button>
                                @endif
                                @if($canEvaluate)
                                    @if($item->stage === 'uas' && $reg)
                                        <a href="{{ route('mbkm.registrations.show', ['registration' => $reg->id, 'tab' => 'evaluation']) }}"
                                           class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center">
                                            Nilai per MK
                                        </a>
                                    @endif
                                    <button type="button" @click="openEvaluate({{ \Illuminate\Support\Js::from($evalPayload) }})"
                                            class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-semibold cursor-pointer">
                                        {{ $item->stage === 'uts' ? 'Input Revisi' : 'Nilai & Revisi' }}
                                    </button>
                                @endif
                                <a href="{{ route('mbkm.seminars.berita-acara-pdf', $item) }}" target="_blank"
                                   class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center">
                                    Berita Acara
                                </a>
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-slate-50/60 dark:bg-slate-800/30 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <p class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400">Pembimbing 1</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $reg?->supervisor?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400">Pembimbing 2 (Dosen/Mitra)</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $reg?->second_supervisor_name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400">Dosen Penguji</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->examiner?->name ?? 'Belum ditetapkan' }}</p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="py-12 px-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada jadwal Seminar MBKM pada tahap ini.
                    </div>
                @endforelse
            </div>
            @endif

            @if($seminars->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
                    {{ $seminars->links() }}
                </div>
            @endif
        </section>

        {{-- Modal: Import Excel Jadwal Seminar (Admin / Kaprodi) --}}
        @if($isManager)
            <div x-show="importModalOpen" x-cloak @click.self="importModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Jadwal Seminar MBKM (Excel)</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Unggah file .xlsx/.xls/.csv untuk menjadwalkan seminar UTS atau UAS secara massal.</p>
                        </div>
                        <button type="button" @click="importModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('mbkm.seminars.import') }}" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center justify-between gap-3">
                            <div class="text-xs text-blue-800 dark:text-blue-200">
                                <p class="font-bold">Template Import Seminar MBKM</p>
                                <p class="text-[11px] opacity-85">Gunakan kolom: npm, tahap (uts/uas), tanggal_seminar, jam_mulai, jam_selesai, metode, ruang_atau_link, penguji.</p>
                            </div>
                            <a href="{{ route('mbkm.seminars.import-template') }}"
                               class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-blue-700 border border-blue-200 dark:bg-slate-900 dark:border-blue-800 dark:text-blue-300 text-xs font-semibold inline-flex items-center shrink-0">
                                Unduh Template
                            </a>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik <span class="text-rose-600">*</span></label>
                                <select name="academic_period_id" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}" @selected((int) ($selectedPeriodId ?? $activePeriod?->id) === (int) $p->id)>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tahap Default <span class="text-rose-600">*</span></label>
                                <select name="default_stage" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                    @foreach(\App\Models\MbkmSeminar::STAGES as $k => $lbl)
                                        <option value="{{ $k }}" @selected($activeStage === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Berkas Excel / CSV <span class="text-rose-600">*</span></label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv" required
                                   class="w-full text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 dark:file:bg-orange-950/60 dark:file:text-orange-300">
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="importModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Import Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Modal: Jadwalkan Seminar (Admin / Kaprodi) --}}
        @if($isManager && $eligibleRegistrations->isNotEmpty())
            @php $allRegIds = $eligibleRegistrations->pluck('id')->values()->all(); @endphp
            <div x-show="createModalOpen" x-cloak @click.self="createModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto" role="dialog" aria-modal="true">
                <div class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden my-6">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Jadwalkan Seminar MBKM</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Pilih tahap Seminar UTS (revisi saja) atau UAS (penilaian 3 penilai) dan peserta.</p>
                        </div>
                        <button type="button" @click="createModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('mbkm.seminars.store') }}" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Pilih Mahasiswa MBKM <span class="text-rose-600">*</span></label>
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-orange-600 dark:text-orange-400 cursor-pointer">
                                    <input type="checkbox" @change="toggleAll({{ \Illuminate\Support\Js::from($allRegIds) }}, $event.target.checked)" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                    <span>Pilih Semua ({{ count($allRegIds) }})</span>
                                </label>
                            </div>
                            <div class="max-h-40 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($eligibleRegistrations as $regItem)
                                    <label class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/40 cursor-pointer text-xs">
                                        <input type="checkbox" name="mbkm_registration_ids[]" value="{{ $regItem->id }}" x-model="selectedIds" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                        <span class="min-w-0 flex-1">
                                            <span class="font-bold text-slate-800 dark:text-slate-100">{{ $regItem->student?->name ?? '-' }}</span>
                                            <span class="text-slate-500 dark:text-slate-400">({{ $regItem->student?->identifier ?? '-' }}) &middot; {{ $regItem->partner_name }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tahap Seminar <span class="text-rose-600">*</span></label>
                                <select name="stage" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach(\App\Models\MbkmSeminar::STAGES as $k => $lbl)
                                        <option value="{{ $k }}" @selected($activeStage === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Dosen Penguji (Opsional)</label>
                                <select name="examiner_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    <option value="">-- Pilih Dosen Penguji --</option>
                                    @foreach($examiners as $ex)
                                        <option value="{{ $ex->id }}">{{ $ex->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Seminar <span class="text-rose-600">*</span></label>
                                <x-date-picker name="seminar_date" :value="old('seminar_date', now()->toDateString())" required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai</label>
                                <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai</label>
                                <input type="time" name="end_time" value="{{ old('end_time', '11:00') }}" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Metode Pelaksanaan <span class="text-rose-600">*</span></label>
                                <select name="delivery_mode" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach(\App\Models\MbkmSeminar::DELIVERY_MODES as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Ruangan / Tautan Meeting</label>
                                <input type="text" name="room_or_link" value="{{ old('room_or_link') }}" placeholder="Misal: Ruang Lab 1 / https://meet.google.com/..."
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="createModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Jadwal Seminar</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal: Edit Jadwal Seminar --}}
            <div x-show="editModalOpen" x-cloak @click.self="editModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Edit Jadwal Seminar</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="editForm.studentName + ' · ' + editForm.stageLabel"></p>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form method="POST" :action="editActionUrl" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal</label>
                                <x-date-picker name="seminar_date" x-model="editForm.seminar_date" required />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Mulai</label>
                                <input type="time" name="start_time" x-model="editForm.start_time" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Selesai</label>
                                <input type="time" name="end_time" x-model="editForm.end_time" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Metode</label>
                            <select name="delivery_mode" x-model="editForm.delivery_mode" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs pl-3.5 pr-9">
                                @foreach(\App\Models\MbkmSeminar::DELIVERY_MODES as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Dosen Penguji</label>
                            <select name="examiner_id" x-model="editForm.examiner_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                <option value="">-- Tidak Ada / Opsional --</option>
                                @foreach($examiners as $ex)
                                    <option value="{{ $ex->id }}">{{ $ex->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Ruangan / Tautan Meeting</label>
                            <input type="text" name="room_or_link" x-model="editForm.room_or_link" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="editModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Modal: Mahasiswa Unggah Link Slide Presentasi --}}
        @if($user->role === 'mahasiswa')
            <div x-show="slideModalOpen" x-cloak @click.self="slideModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Tautan Slide Presentasi</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="slideForm.stageLabel"></p>
                        </div>
                        <button type="button" @click="slideModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <form method="POST" :action="slideActionUrl" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Google Drive Slide / Berkas <span class="text-rose-600">*</span></label>
                            <input type="url" name="presentation_url" x-model="slideForm.presentation_url" required placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="slideModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Tautan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Modal: Evaluasi / Revisi / Nilai (P1, P2, Penguji, Kaprodi/Admin) --}}
        <div x-show="evalModalOpen" x-cloak @click.self="evalModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto" role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden my-6">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="evalMeta.stage === 'uts' ? 'Input Catatan Revisi Seminar UTS' : 'Penilaian &amp; Revisi Seminar UAS'"></h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="evalMeta.studentName + ' · ' + evalMeta.stageLabel"></p>
                    </div>
                    <button type="button" @click="evalModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST" :action="evalActionUrl" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    @csrf
                    <div class="p-3.5 rounded-2xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-800 dark:text-slate-100" x-text="evalMeta.studentName"></span>
                                <span class="font-mono text-[10.5px] font-semibold px-1.5 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 tabular-nums" x-text="evalMeta.studentNpm"></span>
                            </div>
                            <template x-if="evalMeta.presentationUrl">
                                <a :href="evalMeta.presentationUrl" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                    <span>Slide Presentasi &nearr;</span>
                                </a>
                            </template>
                        </div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300">
                            <span x-text="evalMeta.programLabel"></span> &middot; <strong class="text-slate-700 dark:text-slate-200" x-text="evalMeta.partnerName"></strong>
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="evalMeta.activityTitle"></p>
                    </div>

                    <template x-for="role in evalRoles" :key="role.key">
                        <template x-if="evalMeta[role.canKey]">
                            <div class="p-4 rounded-2xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-slate-200/70 dark:border-slate-700/70">
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-orange-600"></span>
                                        <span x-text="role.title"></span>
                                    </p>

                                    {{-- Mode Poin vs Mode Deskripsi --}}
                                    <div class="inline-flex p-1 bg-slate-200/70 dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-700 self-start sm:self-auto">
                                        <button type="button"
                                                @click="evalMeta[role.key + 'Mode'] = 'points'"
                                                :class="evalMeta[role.key + 'Mode'] === 'points' ? 'bg-white dark:bg-slate-700 text-orange-600 dark:text-orange-400 shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 font-semibold'"
                                                class="px-2.5 py-1 rounded-lg text-[11px] inline-flex items-center gap-1 cursor-pointer transition-all">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
                                            <span>Per Poin</span>
                                        </button>
                                        <button type="button"
                                                @click="evalMeta[role.key + 'Mode'] = 'text'"
                                                :class="evalMeta[role.key + 'Mode'] === 'text' ? 'bg-white dark:bg-slate-700 text-orange-600 dark:text-orange-400 shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 font-semibold'"
                                                class="px-2.5 py-1 rounded-lg text-[11px] inline-flex items-center gap-1 cursor-pointer transition-all">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            <span>Deskripsi</span>
                                        </button>
                                    </div>
                                </div>

                                <template x-if="evalMeta.stage === 'uas'">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1" x-text="role.scoreLabel"></label>
                                        <input type="number" step="0.01" min="0" max="100" :name="role.scoreName" x-model="evalMeta[role.key + 'Score']"
                                               class="w-full h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                    </div>
                                </template>

                                {{-- Hidden compiled notes input --}}
                                <input type="hidden" :name="role.notesName" :value="compileNotes(role.key)">

                                {{-- Template Cepat MBKM --}}
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" @click="appendTemplate(role.key, 'Lengkapi catatan logbook harian beserta bukti dokumentasi kegiatan di mitra.')"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-orange-50 text-slate-700 hover:text-orange-700 dark:bg-slate-900 dark:hover:bg-orange-950/40 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[10.5px] font-semibold cursor-pointer transition-colors">
                                        + Lengkapi Logbook
                                    </button>
                                    <button type="button" @click="appendTemplate(role.key, 'Perbaiki sistematika penulisan laporan akhir MBKM sesuai pedoman fakultas.')"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-orange-50 text-slate-700 hover:text-orange-700 dark:bg-slate-900 dark:hover:bg-orange-950/40 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[10.5px] font-semibold cursor-pointer transition-colors">
                                        + Sistematika Laporan
                                    </button>
                                    <button type="button" @click="appendTemplate(role.key, 'Perjelas rincian hasil pekerjaan, kontribusi proyek, serta keterkaitan dengan mata kuliah konversi.')"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-orange-50 text-slate-700 hover:text-orange-700 dark:bg-slate-900 dark:hover:bg-orange-950/40 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[10.5px] font-semibold cursor-pointer transition-colors">
                                        + Hasil &amp; Kontribusi
                                    </button>
                                    <button type="button" @click="appendTemplate(role.key, 'Tidak ada revisi mayor, progres seminar disetujui untuk dilanjutkan.')"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 text-[10.5px] font-semibold cursor-pointer transition-colors">
                                        &#10003; Disetujui
                                    </button>
                                </div>

                                {{-- Mode Per Poin --}}
                                <div x-show="evalMeta[role.key + 'Mode'] === 'points'" class="space-y-2">
                                    <template x-for="(pt, idx) in evalMeta[role.key + 'Points']" :key="idx">
                                        <div class="flex items-start gap-2 p-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 focus-within:border-orange-500 focus-within:ring-2 focus-within:ring-orange-500/20">
                                            <span class="w-5 h-5 rounded-full bg-orange-600 text-white text-[10px] font-extrabold flex items-center justify-center shrink-0 mt-1" x-text="idx + 1"></span>
                                            <textarea x-model="evalMeta[role.key + 'Points'][idx]" rows="2" placeholder="Tuliskan poin revisi atau masukan..."
                                                      class="flex-1 border-0 p-0 bg-transparent text-xs text-slate-800 dark:text-slate-100 focus:ring-0 resize-none leading-relaxed"></textarea>
                                            <button type="button" @click="removePoint(role.key, idx)" title="Hapus poin"
                                                    class="w-6 h-6 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 flex items-center justify-center shrink-0 cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                            </button>
                                        </div>
                                    </template>
                                    <button type="button" @click="addPoint(role.key)"
                                            class="h-8 px-3 rounded-lg bg-white hover:bg-orange-50 text-orange-600 dark:bg-slate-900 dark:hover:bg-orange-950/40 dark:text-orange-400 border border-dashed border-orange-300 dark:border-orange-800 text-[11px] font-bold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                        <span>Tambah Poin Revisi</span>
                                    </button>
                                </div>

                                {{-- Mode Deskripsi Bebas --}}
                                <div x-show="evalMeta[role.key + 'Mode'] === 'text'">
                                    <textarea x-model="evalMeta[role.key + 'Text']" rows="3" placeholder="Tuliskan deskripsi catatan revisi atau masukan secara bebas..."
                                              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3 focus:border-orange-500 focus:ring-orange-500"></textarea>
                                </div>
                            </div>
                        </template>
                    </template>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                        <button type="button" @click="evalModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Evaluasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
