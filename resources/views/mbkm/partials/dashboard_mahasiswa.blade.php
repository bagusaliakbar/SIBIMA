@php
    $primary = $dashboardData['primary'] ?? null;
    $approvedLogbooks = (int) ($dashboardData['approved_logbooks'] ?? 0);
    $recentLogbooks = $dashboardData['recent_logbooks'] ?? collect();
@endphp

@if($primary)
    @php
        $pBadge = $primary->status_badge;
        $start = $primary->start_date->copy()->startOfDay();
        $end = $primary->end_date->copy()->startOfDay();
        $today = now()->startOfDay();
        $totalDays = max(1, (int) $start->diffInDays($end, false));
        $elapsedDays = (int) $start->diffInDays($today, false);
        $clampedDays = max(0, min($totalDays, $elapsedDays));
        $timePercent = (int) round(($clampedDays / $totalDays) * 100);
        $currentWeek = $elapsedDays < 0 ? 0 : min(52, (int) floor($elapsedDays / 7) + 1);

        $luaranItems = [
            ['label' => 'Laporan Akhir MBKM Final', 'done' => ! empty($primary->final_report_path)],
            ['label' => 'Video Dokumentasi', 'done' => ! empty($primary->video_doc_url)],
            ['label' => 'Foto Dokumentasi', 'done' => ! empty($primary->photo_doc_url)],
            ['label' => 'Sertifikat MBKM', 'done' => ! empty($primary->certificate_path)],
        ];
        if ($primary->program_type === 'studi_independen') {
            $luaranItems[] = ['label' => 'Aplikasi / Prototype', 'done' => ! empty($primary->prototype_url)];
        }
        $luaranItems[] = ['label' => 'Nilai Pembimbing Lapangan', 'done' => ! empty($primary->field_score_doc_url)];
        $luaranDoneCount = collect($luaranItems)->where('done', true)->count();
        $luaranTotalCount = count($luaranItems);
    @endphp

    {{-- Top Hero Card: Active Program & Duration Progress --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="space-y-2 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                        {{ $primary->program_label }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                        {{ $primary->academicPeriod?->name ?? '-' }}
                    </span>
                    <x-status-badge :type="$pBadge['type']" :label="$pBadge['label']" />
                </div>

                <h2 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    {{ $primary->activity_title }}
                </h2>

                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-x-2.5 gap-y-1">
                    <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        {{ $primary->partner_name }}{{ $primary->partner_location ? ' · ' . $primary->partner_location : '' }}
                    </span>
                    <span>&middot;</span>
                    <span>{{ $primary->start_date->format('d M Y') }} &ndash; {{ $primary->end_date->format('d M Y') }}</span>
                </p>
            </div>

            {{-- Right-Aligned Action Cluster --}}
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('mbkm.registrations.show', $primary) }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    <span>Buka Workspace &amp; Logbook</span>
                </a>
                <a href="{{ route('mbkm.registrations.logbook-pdf', $primary) }}" target="_blank"
                   class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                    <span>Cetak Logbook (PDF)</span>
                </a>
                @if((int) ($primary->total_sks ?? 0) > 0)
                    <a href="{{ route('mbkm.registrations.conversion-pdf', $primary) }}" target="_blank"
                       class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <span>Konversi SKS (PDF)</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Sleek Execution Period Progress Bar --}}
        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold text-slate-700 dark:text-slate-200">
                    Masa Pelaksanaan
                    @if($currentWeek > 0)
                        <span class="text-slate-500 dark:text-slate-400 font-normal">&middot; Minggu ke-{{ $currentWeek }}</span>
                    @endif
                </span>
                <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $timePercent }}%</span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-orange-600 transition-all" style="width: {{ $timePercent }}%"></div>
            </div>
        </div>
    </section>

    {{-- Connected 4-Metric Horizontal Strip --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 lg:divide-x lg:divide-slate-200 dark:lg:divide-slate-800">
            <div class="flex items-start gap-3 lg:pr-4">
                <span class="w-9 h-9 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Jam Logbook</p>
                    <p class="text-xl font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ number_format((float) ($primary->total_hours ?? 0), 1) }} <span class="text-xs font-normal text-slate-500">jam</span></p>
                </div>
            </div>

            <div class="flex items-start gap-3 lg:px-4">
                <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Logbook Disetujui</p>
                    <p class="text-xl font-bold text-blue-600 dark:text-blue-400 tabular-nums mt-0.5">{{ $approvedLogbooks }} <span class="text-xs font-normal text-slate-500">/ {{ (int) ($primary->logbooks_count ?? 0) }} entri</span></p>
                </div>
            </div>

            <div class="flex items-start gap-3 lg:px-4">
                <span class="w-9 h-9 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Konversi SKS</p>
                    <p class="text-xl font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ (int) ($primary->total_sks ?? 0) }} <span class="text-xs font-normal text-slate-500">SKS diakui</span></p>
                </div>
            </div>

            <div class="flex items-start gap-3 lg:pl-4">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Nilai Akhir</p>
                    <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">
                        @if($primary->final_score !== null)
                            {{ number_format($primary->final_score, 1) }} ({{ $primary->final_grade }})
                        @else
                            -
                        @endif
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">P1: {{ $primary->supervisor_score ?? '-' }} &middot; P2: {{ $primary->mitra_score ?? '-' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Bottom 12-Col Bento: Tim Pembimbing & Checklist Luaran (5) + Aktivitas Logbook Terbaru (7) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left (5 cols) --}}
        <div class="lg:col-span-5 space-y-5">
            {{-- Tim Pembimbing --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tim Pembimbing</h3>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">P1 &amp; P2</span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <div class="py-3 first:pt-0 flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-bold flex items-center justify-center shrink-0">P1</span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 1 (Dosen Prodi)</p>
                            <p class="font-semibold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $primary->supervisor?->name ?? 'Belum ditetapkan' }}</p>
                        </div>
                    </div>
                    <div class="py-3 last:pb-0 flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 text-[11px] font-bold flex items-center justify-center shrink-0">P2</span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 2 (Dosen/Mitra)</p>
                            <p class="font-semibold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $primary->second_supervisor_name !== '-' ? $primary->second_supervisor_name : 'Belum ditetapkan' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Checklist Luaran Akhir --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Checklist Luaran Akhir</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Tautan Google Drive dokumen luaran MBKM</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums {{ $luaranDoneCount === $luaranTotalCount ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                        {{ $luaranDoneCount }}/{{ $luaranTotalCount }}
                    </span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    @foreach($luaranItems as $item)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <span class="{{ $item['done'] ? 'text-slate-800 dark:text-slate-100 font-medium' : 'text-slate-500 dark:text-slate-400' }}">{{ $item['label'] }}</span>
                            @if($item['done'])
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                    Terisi
                                </span>
                            @else
                                <span class="text-[11px] text-slate-400 shrink-0">Belum</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="pt-1">
                    <a href="{{ route('mbkm.registrations.show', $primary) }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">
                        Lengkapi Dokumen &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Right: Aktivitas Logbook Terbaru (7 cols) --}}
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Aktivitas Logbook Terbaru</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">5 catatan kegiatan harian terakhir yang Anda kirimkan.</p>
                    </div>
                    <a href="{{ route('mbkm.students.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 shrink-0">
                        Lihat Semua Kegiatan &rarr;
                    </a>
                </div>

                @if($recentLogbooks->isNotEmpty())
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($recentLogbooks as $log)
                            @php
                                $logType = match ($log->status) {
                                    \App\Models\MbkmLogbook::STATUS_APPROVED => 'emerald',
                                    \App\Models\MbkmLogbook::STATUS_REVISION => 'rose',
                                    default => 'amber',
                                };
                                $logLabel = match ($log->status) {
                                    \App\Models\MbkmLogbook::STATUS_APPROVED => 'Disetujui',
                                    \App\Models\MbkmLogbook::STATUS_REVISION => 'Revisi',
                                    default => 'Menunggu',
                                };
                            @endphp
                            <div class="py-3.5 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $log->log_date?->format('d M Y') }}</span>
                                        @if($log->start_time && $log->end_time)
                                            <span class="px-2 py-0.5 rounded bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold tabular-nums">{{ $log->start_time }} &ndash; {{ $log->end_time }}</span>
                                        @endif
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format((float) $log->hours, 1) }} jam</span>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2">{{ $log->activity_summary }}</p>
                                </div>
                                <x-status-badge :type="$logType" :label="$logLabel" />
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-12 text-center rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700 space-y-2">
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Belum ada catatan logbook kegiatan.</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Klik tombol <strong>Buka Workspace &amp; Logbook</strong> untuk mulai mengisi logbook harian.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@else
    {{-- Clean Onboarding Card When Student Has No Registration Yet --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 sm:p-8 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="space-y-2 max-w-xl">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                    Workspace Mahasiswa MBKM
                </span>
                <h2 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100">Belum Ada Program MBKM / Praktik Kerja Aktif</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Ajukan pendaftaran 8 BKP MBKM atau Kerja Praktik untuk mulai mengisi logbook harian, bimbingan dengan Pembimbing 1 &amp; Pembimbing 2, serta mengajukan konversi SKS.
                </p>
            </div>
            <a href="{{ route('mbkm.create') }}"
               class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 shrink-0 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                <span>Ajukan Program MBKM</span>
            </a>
        </div>
    </section>
@endif
