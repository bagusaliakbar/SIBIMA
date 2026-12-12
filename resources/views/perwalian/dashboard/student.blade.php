@php
    $mandatory = $mandatorySessionThisPeriod;
    $hasPa = (bool) ($assignment && $assignment->advisor);
    $hasSchedule = $activePeriod && $activePeriod->hasAdvisingSchedule();
    $submitted = (bool) $mandatory;
    $approved = $mandatory && $mandatory->status === 'approved';
    $needsRevision = $mandatory && $mandatory->status === 'revision';

    if ($approved) {
        $statusTitle = 'Sudah Perwalian';
        $statusDesc = 'Perwalian semester ini telah disetujui Dosen PA' . ($mandatory->reviewed_at ? ' pada ' . $mandatory->reviewed_at->locale('id')->translatedFormat('d M Y') : '') . '. Kartu Kendali Perwalian siap dicetak.';
        $statusPill = 'Disetujui PA';
        $pillClass = 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60';
        $iconWrapClass = 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800/60';
        $titleClass = 'text-emerald-700 dark:text-emerald-400';
    } elseif ($needsRevision) {
        $statusTitle = 'Perlu Revisi Perwalian';
        $statusDesc = 'Pengajuan perwalian memerlukan perbaikan. Periksa catatan Dosen PA di bawah lalu ubah pengajuan Anda.';
        $statusPill = 'Perlu Revisi';
        $pillClass = 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
        $iconWrapClass = 'bg-rose-50 text-rose-600 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800/60';
        $titleClass = 'text-rose-700 dark:text-rose-400';
    } elseif ($submitted) {
        $statusTitle = 'Menunggu ACC PA';
        $statusDesc = 'Pengajuan perwalian telah dikirim pada ' . $mandatory->session_date->locale('id')->translatedFormat('d M Y') . ' dan sedang menunggu review Dosen PA.';
        $statusPill = 'Menunggu ACC PA';
        $pillClass = 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60';
        $iconWrapClass = 'bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-800/60';
        $titleClass = 'text-amber-700 dark:text-amber-400';
    } else {
        $statusTitle = 'Belum Perwalian';
        $statusDesc = $hasSchedule
            ? 'Jadwal perwalian wajib periode ' . $activePeriod->name . ': ' . $activePeriod->advising_start_date->locale('id')->translatedFormat('d M') . ' - ' . $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y') . '.'
            : 'Menunggu Kaprodi menetapkan jadwal perwalian untuk periode ' . ($activePeriod?->name ?? 'berjalan') . '.';
        $statusPill = 'Belum Perwalian';
        $pillClass = 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
        $iconWrapClass = 'bg-rose-50 text-rose-600 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800/60';
        $titleClass = 'text-rose-700 dark:text-rose-400';
    }

    $schedStatus = $activePeriod?->advising_schedule_status;
    $schedBadgeClass = match($schedStatus) {
        'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
        'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
        default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
    };
@endphp

{{-- Row 1: Unified Status Card (Left) + Dosen PA Card (Right) --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Status Perwalian Semester Ini --}}
    <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        {{ $activePeriod ? $activePeriod->name : 'Belum Ada Periode Aktif' }}
                    </span>
                    @if($activePeriod)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $schedBadgeClass }}">
                            {{ $activePeriod->advising_schedule_label }}
                        </span>
                    @endif
                </div>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">NPM: {{ $user->identifier ?? '-' }}</span>
            </div>

            <div class="flex items-start gap-4">
                <span class="w-12 h-12 rounded-2xl border flex items-center justify-center shrink-0 {{ $iconWrapClass }}">
                    @if($approved)
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" /></svg>
                    @elseif($submitted && ! $needsRevision)
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    @else
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    @endif
                </span>
                <div class="min-w-0 space-y-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Perwalian Semester Ini</p>
                    <h2 class="text-xl font-bold {{ $titleClass }}">{{ $statusTitle }}</h2>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $statusDesc }}</p>
                    @if($activePeriod?->advising_notes)
                        <p class="text-xs text-slate-500 dark:text-slate-400">Info Kaprodi: {{ $activePeriod->advising_notes }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-2.5">
            @if($assignment && $activePeriod && !$mandatorySessionThisPeriod && $activePeriod->isAdvisingOpen())
                <button
                    type="button"
                    @click="openCreateSession(@js(\App\Models\AdvisingSession::TYPE_MANDATORY))"
                    class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                    Ajukan Perwalian Semester
                </button>
            @elseif($approved)
                <a
                    href="{{ route('perwalian.control-card') }}"
                    target="_blank"
                    class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    Cetak Kartu Perwalian PDF
                </a>
            @endif

            @if($assignment && $activePeriod)
                <button
                    type="button"
                    @click="openCreateSession(@js(\App\Models\AdvisingSession::TYPE_CONSULTATION))"
                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                    Konsultasi Insidental
                </button>
            @endif

            @if(! $approved)
                <a
                    href="{{ route('perwalian.control-card') }}"
                    target="_blank"
                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors"
                >
                    <svg class="w-4 h-4 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    Kartu PDF
                </a>
            @endif
        </div>
    </div>

    {{-- Dosen Pembimbing Akademik (PA) Card --}}
    <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5">
        <div class="space-y-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen Pembimbing Akademik (PA)</p>

            @if($hasPa)
                <div class="flex items-center gap-3.5">
                    <img src="{{ $assignment->advisor->avatar_url }}" alt="{{ $assignment->advisor->name }}" class="w-12 h-12 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                    <div class="min-w-0">
                        <p class="text-base font-bold text-slate-800 dark:text-slate-100 truncate">{{ $assignment->advisor->name }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5">NIDN: {{ $assignment->advisor->identifier ?? '-' }}</p>
                    </div>
                </div>
            @else
                <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60">
                    <p class="text-xs font-bold text-amber-800 dark:text-amber-300">Dosen PA Belum Ditetapkan</p>
                    <p class="text-xs text-amber-700/90 dark:text-amber-300/80 mt-0.5">Hubungi Kaprodi atau Admin Prodi agar Dosen PA Anda segera dipetakan.</p>
                </div>
            @endif
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-2.5">
            <a href="{{ route('perwalian.schedule.index') }}" class="flex-1 h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                Jadwal Perwalian
            </a>
            @if($hasPa)
                <a href="{{ route('chat.show', $assignment->advisor) }}" class="flex-1 h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                    Chat Dosen PA
                </a>
            @endif
        </div>
    </div>
</section>

{{-- Row 2: Balanced 4-Column Academic KPI Strip --}}
<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status KRS</p>
        @if($academicSnapshot)
            <p class="text-lg sm:text-xl font-bold mt-1.5 {{ $academicSnapshot->krs_submitted ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                {{ $academicSnapshot->krs_submitted ? 'Sudah Isi KRS' : 'Belum Isi KRS' }}
            </p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $academicSnapshot->krs_total_sks }} SKS &middot; {{ $academicSnapshot->krs_course_count }} MK</p>
        @else
            <p class="text-base font-bold text-slate-400 dark:text-slate-500 mt-1.5">Belum Sinkron</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Sumber: Neo Feeder</p>
        @endif
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">IPS Terakhir</p>
        <p class="text-xl sm:text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1.5 tabular-nums">
            {{ $academicSnapshot?->ips !== null ? number_format((float) $academicSnapshot->ips, 2) : ($previousSnapshot?->ips !== null ? number_format((float) $previousSnapshot->ips, 2) : '-') }}
        </p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Indeks Prestasi Semester</p>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">IPK Kumulatif</p>
        <p class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5 tabular-nums">
            {{ $academicSnapshot?->ipk !== null ? number_format((float) $academicSnapshot->ipk, 2) : ($previousSnapshot?->ipk !== null ? number_format((float) $previousSnapshot->ipk, 2) : '-') }}
        </p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Sumber: Neo Feeder PDDIKTI</p>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Riwayat Sesi</p>
        <p class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5 tabular-nums">
            {{ $stats['total'] }} <span class="text-xs font-medium text-slate-500 dark:text-slate-400">sesi</span>
        </p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $stats['approved'] }} ACC &middot; {{ $stats['pending'] }} menunggu &middot; {{ $stats['revision'] }} revisi</p>
    </div>
</section>

{{-- Row 3: 2-Column Main Content (Riwayat Konsultasi + Mata Kuliah KRS Aktif) --}}
<section class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
    {{-- Left: Riwayat Konsultasi Perwalian --}}
    <div class="xl:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat Konsultasi Perwalian</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Catatan rencana studi dan arahan Dosen PA tiap semester.</p>
            </div>

            <form method="GET" action="{{ route('perwalian.index') }}" class="shrink-0">
                <select name="period_id" onchange="this.form.submit()" class="w-full sm:w-auto min-w-[170px] h-9 pl-3 pr-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((int) request('period_id') === $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($sessions as $session)
                <article class="p-4 sm:p-5 space-y-3 hover:bg-slate-50/40 dark:hover:bg-slate-800/20 transition-colors">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $session->status_badge_class }}">
                                {{ $session->status_label }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                {{ $session->session_type_label }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $session->academicPeriod?->name ?? '-' }} &middot; {{ $session->session_date->locale('id')->translatedFormat('d M Y') }}
                            </span>
                        </div>

                        @if($session->status !== 'approved')
                            <button
                                type="button"
                                @click="openEditSession(@js([
                                    'id' => $session->id,
                                    'session_type' => $session->session_type,
                                    'session_date' => $session->session_date->format('Y-m-d'),
                                    'ips_previous' => $session->ips_previous,
                                    'ipk_current' => $session->ipk_current,
                                    'sks_planned' => $session->sks_planned,
                                    'study_plan' => $session->study_plan,
                                    'student_notes' => $session->student_notes ?? '',
                                    'updateUrl' => route('perwalian.sessions.update', $session),
                                ]))"
                                class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                            >
                                Ubah Pengajuan
                            </button>
                        @endif
                    </div>

                    @if($session->advisor_notes)
                        <div class="p-3.5 rounded-xl {{ $session->status === 'approved' ? 'bg-emerald-50/70 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800/60' : 'bg-amber-50/70 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800/60' }} border space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider {{ $session->status === 'approved' ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                                Catatan Dosen PA ({{ $session->advisor?->name ?? '-' }})
                            </p>
                            <p class="text-xs sm:text-sm text-slate-800 dark:text-slate-100 leading-relaxed">{{ $session->advisor_notes }}</p>
                        </div>
                    @elseif($session->study_plan)
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rencana Studi / Topik Konsultasi</p>
                            <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $session->study_plan }}</p>
                        </div>
                    @endif

                    @if($session->student_notes)
                        <p class="text-xs text-slate-500 dark:text-slate-400">Catatan Anda: {{ $session->student_notes }}</p>
                    @endif
                </article>
            @empty
                <div class="p-8 text-center space-y-1.5">
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat Perwalian</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Riwayat catatan perwalian semester dan konsultasi dengan Dosen PA akan muncul di sini.</p>
                </div>
            @endforelse
        </div>

        @if($sessions->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $sessions->links() }}
            </div>
        @endif
    </div>

    {{-- Right: Mata Kuliah KRS Semester Ini --}}
    <div class="xl:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Mata Kuliah KRS Semester Ini</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    @if($academicSnapshot && $academicSnapshot->krs_submitted)
                        {{ $academicSnapshot->krs_course_count }} mata kuliah &middot; {{ $academicSnapshot->krs_total_sks }} SKS
                    @else
                        Sinkronisasi Neo Feeder PDDIKTI
                    @endif
                </p>
            </div>
            <a href="{{ route('perwalian.academic-history') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline shrink-0">
                Riwayat Lengkap &rarr;
            </a>
        </div>

        @if($academicSnapshot && $academicSnapshot->krs_submitted && ! empty($academicSnapshot->krs_courses))
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mata Kuliah</th>
                            <th class="px-3 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kls</th>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($academicSnapshot->krs_courses as $course)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                <td class="px-4 py-2.5">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100 leading-snug">{{ $course['nama'] ?? '-' }}</p>
                                    <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $course['kode'] ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-center text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $course['kelas'] ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-800 dark:text-slate-100 tabular-nums whitespace-nowrap">{{ $course['sks'] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center space-y-1.5">
                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Data KRS Aktif</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Daftar mata kuliah KRS semester aktif akan tampil otomatis setelah data Neo Feeder disinkronkan.</p>
            </div>
        @endif
    </div>
</section>
