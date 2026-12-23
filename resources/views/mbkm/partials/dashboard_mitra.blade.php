@php
    $totalHours = (float) ($dashboardData['total_hours'] ?? 0);
    $unscoredCount = (int) ($dashboardData['unscored_count'] ?? 0);
    $scoredCount = (int) ($dashboardData['scored_count'] ?? 0);
    $eligibleScoreCount = (int) ($dashboardData['eligible_score_count'] ?? 0);
    $totalLogbooksCount = (int) ($dashboardData['total_logbooks_count'] ?? 0);
    $approvedLogbooksCount = (int) ($dashboardData['approved_logbooks_count'] ?? 0);
    $hoursByRegistration = $dashboardData['hours_by_registration'] ?? [];
    $pendingByRegistration = $dashboardData['pending_by_registration'] ?? [];
    $pendingLogbooksCount = (int) ($dashboardData['pending_logbooks_count'] ?? 0);
    $pendingLogbooks = $dashboardData['pending_logbooks'] ?? collect();
    $todayAttendances = $dashboardData['today_attendances'] ?? collect();
    $pendingAttendances = $dashboardData['pending_attendances'] ?? collect();
    $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '';

    $logbookPct = $totalLogbooksCount > 0 ? (int) min(100, round(($approvedLogbooksCount / $totalLogbooksCount) * 100)) : 0;
    $scorePct = $eligibleScoreCount > 0 ? (int) min(100, round(($scoredCount / $eligibleScoreCount) * 100)) : 0;
@endphp

{{-- Banner Pengingat Lengkapi NIP/NIK (Jika Masih Kosong) --}}
@if(empty($user->nip_nik))
    <div class="px-4 py-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900 dark:text-amber-200 shadow-sm">
        <div class="flex items-center gap-2.5 min-w-0">
            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span><strong>NIP/NIK belum dilengkapi.</strong> Lengkapi di halaman profil agar tercantum otomatis pada Berita Acara &amp; Lembar Penilaian PDF.</span>
        </div>
        <a href="{{ route('profile.edit') }}" class="h-8 px-3.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold inline-flex items-center transition-colors shrink-0">
            Lengkapi Profil &rarr;
        </a>
    </div>
@endif

{{-- Top Hero + Progress + 4 KPI (Sample 1 + Sample 2) --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Left: Partner Identity & Progress Bars (5 cols) --}}
    <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 mt-2">{{ $user->name }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Validasi logbook harian dan berikan penilaian 5 kriteria peserta MBKM.</p>
            </div>
        </div>

        {{-- 2 Progress Bars (Sample 2) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Validasi Logbook</span>
                    <strong class="text-slate-800 dark:text-slate-100 tabular-nums">{{ $logbookPct }}%</strong>
                </div>
                <div class="h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full transition-all" style="width: {{ $logbookPct }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $approvedLogbooksCount }} dari {{ $totalLogbooksCount }} entri disetujui</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Penilaian Mitra</span>
                    <strong class="text-slate-800 dark:text-slate-100 tabular-nums">{{ $scoredCount }} / {{ $eligibleScoreCount }}</strong>
                </div>
                <div class="h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                    <div class="h-full bg-orange-500 rounded-full transition-all" style="width: {{ $scorePct }}%"></div>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $unscoredCount }} peserta menunggu nilai</p>
            </div>
        </div>
    </div>

    {{-- Right: 4 Icon KPI Cards (Sample 1) (7 cols) --}}
    <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-3.5">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col justify-between">
            <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200/70 dark:border-blue-800/60 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ number_format($stats['approved']) }}</p>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Peserta Aktif</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col justify-between">
            <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200/70 dark:border-amber-800/60 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($pendingLogbooksCount) }}</p>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Logbook Pending</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col justify-between">
            <div class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200/70 dark:border-rose-800/60 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 tabular-nums">{{ number_format($unscoredCount) }}</p>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Belum Dinilai</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col justify-between">
            <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-800/60 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                    {{ number_format($totalHours, 1) }} <span class="text-xs font-semibold text-emerald-700/80 dark:text-emerald-300/80">jam</span>
                </p>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-0.5">Akumulasi Jam Lapangan</p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 tabular-nums">
                    Total dari {{ number_format($stats['total']) }} peserta
                    @if($stats['total'] > 0)
                        &middot; Rata-rata {{ number_format($totalHours / $stats['total'], 1) }} jam/mhs
                    @endif
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Middle 12-Col Split Workbench --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Left: Daftar Peserta Magang / MBKM (Progress Cards, 7 cols) --}}
    <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Peserta Magang / MBKM</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Mahasiswa yang dibimbing langsung pada instansi/mitra Anda.</p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format($stats['total']) }} peserta</span>
                <a href="{{ route('mbkm.students.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">
                    Lihat Semua &rarr;
                </a>
            </div>
        </div>

        <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
            <form method="GET" action="{{ route('mbkm.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, NPM, atau posisi..."
                       class="flex-1 min-w-[160px] h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3.5 focus:border-orange-500 focus:ring-orange-500">
                <select name="status" class="w-full sm:w-40 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                    <option value="">Semua Status</option>
                    @foreach(\App\Models\MbkmRegistration::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Filter</button>
                @if($hasActiveFilter)
                    <a href="{{ route('mbkm.index') }}" class="h-10 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                @endif
            </form>
        </div>

        <div class="p-5 grid grid-cols-1 gap-3.5">
            @forelse($registrations as $reg)
                @php
                    $badge = $reg->status_badge;
                    $regHours = (float) ($hoursByRegistration[$reg->id] ?? 0);
                    $regPendingCount = (int) ($pendingByRegistration[$reg->id] ?? 0);
                    $hourPct = (int) min(100, round(($regHours / 200) * 100));
                    $initials = collect(explode(' ', trim((string) ($reg->student?->name ?? 'M'))))
                        ->filter()
                        ->take(2)
                        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                        ->implode('');
                @endphp
                <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200/80 dark:border-orange-800/60 font-bold text-xs flex items-center justify-center shrink-0">
                                {{ $initials ?: 'M' }}
                            </div>
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-slate-800 dark:text-slate-100">{{ $reg->student?->name ?? '-' }}</span>
                                    <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $reg->student?->identifier ?? '-' }}</span>
                                    <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                                </div>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 truncate">
                                    {{ $reg->program_label }} &middot; {{ $reg->activity_title }}
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Pembimbing 1: {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}
                                </p>
                                @php
                                    $lbCount = (int) ($reg->logbooks_count ?? 0);
                                    $attCount = (int) ($reg->present_attendances_count ?? 0);
                                    $sksCount = (int) ($reg->total_sks ?? 0);
                                @endphp
                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border tabular-nums {{ $lbCount > 0 ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700' }}">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                        <span>{{ $lbCount }} Logbook</span>
                                        @if($regPendingCount > 0)
                                            <span class="text-amber-700 dark:text-amber-200">({{ $regPendingCount }} pending)</span>
                                        @endif
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border tabular-nums {{ $attCount > 0 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700' }}">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        <span>{{ $attCount }} Hadir</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border tabular-nums {{ $sksCount > 0 ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700' }}">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                        <span>{{ $sksCount }} SKS</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0">
                            @if($reg->mitra_score !== null)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 tabular-nums">
                                    Nilai Mitra: {{ number_format($reg->mitra_score, 1) }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                    Belum Dinilai
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Progress Bar Jam Magang --}}
                    @php
                        $workDaysEq = $regHours / 8;
                        $loggedDaysCount = $attCount > 0 ? $attCount : $lbCount;
                    @endphp
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">
                                Progres Jam Lapangan
                                @if($loggedDaysCount > 0)
                                    <span class="text-slate-400 dark:text-slate-500">&middot; {{ $loggedDaysCount }} hari tercatat</span>
                                @endif
                            </span>
                            <span class="font-bold text-slate-700 dark:text-slate-200 tabular-nums">
                                {{ number_format($regHours, 1) }} jam
                                <span class="font-normal text-slate-500 dark:text-slate-400">(&plusmn;{{ number_format($workDaysEq, 1) }} hari kerja @ 8 jam)</span>
                            </span>
                        </div>
                        <div class="h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full {{ $hourPct >= 80 ? 'bg-emerald-500' : 'bg-blue-500' }}" style="width: {{ $hourPct }}%"></div>
                        </div>
                    </div>

                    {{-- Quick Actions (Sample 1 + Sample 2) --}}
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-0.5">
                        <a href="{{ route('mbkm.registrations.mitra-evaluation-pdf', $reg) }}" target="_blank"
                           class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>PDF Nilai</span>
                        </a>
                        <a href="{{ route('mbkm.registrations.show', ['registration' => $reg, 'tab' => $reg->mitra_score === null ? 'evaluation' : 'logbooks']) }}"
                           class="h-8 px-3.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center transition-colors shadow-2xs">
                            {{ $reg->mitra_score === null ? 'Input Nilai & Validasi' : 'Validasi & Nilai' }} &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-10 text-center">
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Peserta Bimbingan Mitra</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Peserta akan tampil setelah Kaprodi menautkan akun mitra Anda sebagai Pembimbing 2.</p>
                </div>
            @endforelse
        </div>

        @if($registrations->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
                {{ $registrations->links() }}
            </div>
        @endif
    </div>

    {{-- Right: Antrean Validasi Logbook dengan Setujui Cepat (5 cols) --}}
    <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4 h-fit">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Logbook Lapangan Menunggu Persetujuan</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Setujui cepat aktivitas harian peserta atau buka detailnya.</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums shrink-0">
                {{ $pendingLogbooksCount }} Pending
            </span>
        </div>

        @if($pendingLogbooks->isNotEmpty())
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($pendingLogbooks as $log)
                    <div class="py-3.5 first:pt-0 last:pb-0 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $log->student?->name ?? '-' }}</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $log->log_date?->format('d M Y') }} &middot; {{ number_format((float) $log->hours, 1) }} jam</span>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2">{{ $log->activity_summary }}</p>
                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $log->registration?->activity_title }}</span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="approved">
                                    <input type="hidden" name="validator_slot" value="p2">
                                    <input type="hidden" name="return_to" value="dashboard">
                                    <button type="submit"
                                            class="h-7 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer transition-colors">
                                        Setujui
                                    </button>
                                </form>
                                <a href="{{ route('mbkm.registrations.show', ['registration' => $log->mbkm_registration_id, 'tab' => 'logbooks']) }}"
                                   class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center transition-colors">
                                    Detail
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-5 px-4 text-center rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Tidak ada logbook yang menunggu validasi saat ini.</p>
            </div>
        @endif

        {{-- Kehadiran Hari Ini & Verifikasi Absensi (Tanpa Duplikasi) --}}
        @php
            $todayIds = $todayAttendances->pluck('id');
            $olderPendingAttendances = $pendingAttendances->reject(fn ($p) => $todayIds->contains($p->id))->values();
        @endphp
        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Kehadiran Hari Ini</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ now()->translatedFormat('d M Y') }}</p>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 tabular-nums">
                    {{ $todayAttendances->count() }} Tercatat
                </span>
            </div>

            @if($todayAttendances->isNotEmpty())
                <div class="space-y-2.5">
                    @foreach($todayAttendances as $att)
                        @php $isPendingAtt = $att->verification_status === \App\Models\MbkmAttendance::VERIFICATION_PENDING; @endphp
                        <div class="p-3 rounded-xl border text-xs space-y-2 {{ $isPendingAtt ? 'bg-amber-50/50 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/60' : 'bg-slate-50/70 dark:bg-slate-800/40 border-slate-200/80 dark:border-slate-700/80' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $att->student?->name ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        {{ $att->status_badge['label'] }}{{ $att->check_in_at ? ' · Masuk ' . $att->check_in_at->format('H:i') : '' }}
                                    </div>
                                </div>
                                <x-status-badge :type="$att->verification_badge['type']" :label="$att->verification_badge['label']" />
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                <div class="flex flex-wrap items-center gap-2.5 text-[11px]">
                                    @if($att->check_in_distance_m !== null || ($att->check_in_lat !== null && $att->check_in_lng !== null))
                                        <button type="button"
                                                x-on:click="$dispatch('open-location-preview', {
                                                    title: @js('Lokasi Absensi — ' . ($att->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_location_note ? ' · ' . $att->check_in_location_note : '')),
                                                    partnerName: @js($att->registration?->partner?->name ?? $att->registration?->partner_name ?? 'Lokasi Mitra'),
                                                    partnerLat: @js($att->registration?->partner?->latitude),
                                                    partnerLng: @js($att->registration?->partner?->longitude),
                                                    partnerRadius: @js($att->registration?->partner?->geofence_radius_m ?? 200),
                                                    checkInLat: @js($att->check_in_lat),
                                                    checkInLng: @js($att->check_in_lng),
                                                    checkInTime: @js($att->check_in_at?->format('H:i')),
                                                    checkInDistance: @js($att->check_in_distance_m),
                                                    checkOutLat: @js($att->check_out_lat),
                                                    checkOutLng: @js($att->check_out_lng),
                                                    checkOutTime: @js($att->check_out_at?->format('H:i')),
                                                    photoUrl: @js($att->check_in_photo_path ? route('mbkm.attendance.file', [$att, 'check-in']) : ''),
                                                })"
                                                class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            <span>{{ $att->check_in_distance_m !== null ? number_format($att->check_in_distance_m) . ' m' : 'Lokasi' }}</span>
                                        </button>
                                    @endif
                                    @if($att->check_in_photo_path)
                                        <button type="button"
                                                x-on:click="$dispatch('open-photo-preview', {
                                                    url: @js(route('mbkm.attendance.file', [$att, 'check-in'])),
                                                    title: @js('Foto Kehadiran — ' . ($att->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_distance_m !== null ? ' · Jarak ' . number_format($att->check_in_distance_m) . ' m' : '')),
                                                })"
                                                class="font-semibold text-orange-600 hover:text-orange-700 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            <span>Foto</span>
                                        </button>
                                    @endif
                                </div>

                                @if($isPendingAtt)
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <form action="{{ route('mbkm.attendance.verify', $att) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="verification_status" value="approved">
                                            <button type="submit" class="h-7 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer transition-colors">Setujui</button>
                                        </form>
                                        <form action="{{ route('mbkm.attendance.verify', $att) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="verification_status" value="rejected">
                                            <button type="submit" class="h-7 px-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer transition-colors">Tolak</button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Belum ada peserta yang mencatat kehadiran hari ini.</p>
            @endif

            @if($olderPendingAttendances->isNotEmpty())
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    <p class="text-[11px] font-bold text-amber-700 dark:text-amber-300">Perlu Verifikasi Hari Sebelumnya ({{ $olderPendingAttendances->count() }})</p>
                    @foreach($olderPendingAttendances as $pAtt)
                        <div class="p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 text-xs space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $pAtt->student?->name }} &middot; {{ $pAtt->attendance_date?->format('d M') }}</div>
                                    <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                                        {{ $pAtt->status_badge['label'] }}{{ $pAtt->check_in_at ? ' · Masuk ' . $pAtt->check_in_at->format('H:i') : '' }}
                                    </div>
                                </div>
                                <x-status-badge :type="$pAtt->verification_badge['type']" :label="$pAtt->verification_badge['label']" />
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                <div class="flex flex-wrap items-center gap-2.5 text-[11px]">
                                    @if($pAtt->check_in_distance_m !== null || ($pAtt->check_in_lat !== null && $pAtt->check_in_lng !== null))
                                        <button type="button"
                                                x-on:click="$dispatch('open-location-preview', {
                                                    title: @js('Lokasi Absensi — ' . ($pAtt->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($pAtt->attendance_date?->translatedFormat('d M Y') ?? '-') . ($pAtt->check_in_location_note ? ' · ' . $pAtt->check_in_location_note : '')),
                                                    partnerName: @js($pAtt->registration?->partner?->name ?? $pAtt->registration?->partner_name ?? 'Lokasi Mitra'),
                                                    partnerLat: @js($pAtt->registration?->partner?->latitude),
                                                    partnerLng: @js($pAtt->registration?->partner?->longitude),
                                                    partnerRadius: @js($pAtt->registration?->partner?->geofence_radius_m ?? 200),
                                                    checkInLat: @js($pAtt->check_in_lat),
                                                    checkInLng: @js($pAtt->check_in_lng),
                                                    checkInTime: @js($pAtt->check_in_at?->format('H:i')),
                                                    checkInDistance: @js($pAtt->check_in_distance_m),
                                                    checkOutLat: @js($pAtt->check_out_lat),
                                                    checkOutLng: @js($pAtt->check_out_lng),
                                                    checkOutTime: @js($pAtt->check_out_at?->format('H:i')),
                                                    photoUrl: @js($pAtt->check_in_photo_path ? route('mbkm.attendance.file', [$pAtt, 'check-in']) : ''),
                                                })"
                                                class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            <span>{{ $pAtt->check_in_distance_m !== null ? number_format($pAtt->check_in_distance_m) . ' m' : 'Lokasi' }}</span>
                                        </button>
                                    @endif
                                    @if($pAtt->check_in_photo_path)
                                        <button type="button"
                                                x-on:click="$dispatch('open-photo-preview', {
                                                    url: @js(route('mbkm.attendance.file', [$pAtt, 'check-in'])),
                                                    title: @js('Foto Kehadiran — ' . ($pAtt->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($pAtt->attendance_date?->translatedFormat('d M Y') ?? '-') . ($pAtt->check_in_distance_m !== null ? ' · Jarak ' . number_format($pAtt->check_in_distance_m) . ' m' : '')),
                                                })"
                                                class="font-semibold text-orange-600 hover:text-orange-700 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            <span>Foto</span>
                                        </button>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <form action="{{ route('mbkm.attendance.verify', $pAtt) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="verification_status" value="approved">
                                        <button type="submit" class="h-7 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer">Setujui</button>
                                    </form>
                                    <form action="{{ route('mbkm.attendance.verify', $pAtt) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="verification_status" value="rejected">
                                        <button type="submit" class="h-7 px-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Tolak</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

@include('mbkm.partials.photo_lightbox')
@include('mbkm.partials.location_preview_modal')
