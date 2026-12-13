@php
    $primary = $dashboardData['primary'] ?? null;
    $approvedLogbooks = (int) ($dashboardData['approved_logbooks'] ?? 0);
    $recentLogbooks = $dashboardData['recent_logbooks'] ?? collect();
    $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '';
@endphp

{{-- Top 12-Col Bento: Active Program Spotlight + Pembimbing & Logbook --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Left: Active Program Spotlight (8 cols) --}}
    <div class="lg:col-span-8 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-orange-600 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-5">
        @if($primary)
            @php
                $pBadge = $primary->status_badge;
                $hasSupervisor = $primary->supervisor_id !== null || $primary->supervisor2_id !== null || $primary->mitra_user_id !== null;
                $step1Done = true;
                $step2Done = $primary->status !== \App\Models\MbkmRegistration::STATUS_PENDING && $hasSupervisor;
                $step3Done = ($primary->logbooks_count ?? 0) > 0;
                $step4Done = $primary->status === \App\Models\MbkmRegistration::STATUS_COMPLETED || ! empty($primary->final_report_path) || ($primary->total_sks ?? 0) > 0;
                $steps = [
                    ['label' => 'Pendaftaran', 'done' => $step1Done],
                    ['label' => 'Penetapan Pembimbing', 'done' => $step2Done],
                    ['label' => 'Logbook & Bimbingan', 'done' => $step3Done],
                    ['label' => 'Laporan & Konversi SKS', 'done' => $step4Done],
                ];
            @endphp

            <div class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                                {{ $primary->program_label }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                {{ $primary->academicPeriod?->name ?? '-' }}
                            </span>
                        </div>
                        <h2 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                            {{ $primary->activity_title }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 dark:text-slate-200">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                {{ $primary->partner_name }}
                            </span>
                            <span>&middot;</span>
                            <span>{{ $primary->start_date->format('d M Y') }} – {{ $primary->end_date->format('d M Y') }}</span>
                        </p>
                    </div>

                    <x-status-badge :type="$pBadge['type']" :label="$pBadge['label']" />
                </div>

                {{-- 4-Step Horizontal Progress Stepper --}}
                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2.5">Progres Pelaksanaan MBKM</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach($steps as $idx => $st)
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ $st['done'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                                    @if($st['done'])
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                    @else
                                        {{ $idx + 1 }}
                                    @endif
                                </span>
                                <span class="text-xs font-semibold {{ $st['done'] ? 'text-slate-800 dark:text-slate-100' : 'text-slate-500 dark:text-slate-400' }}">
                                    {{ $st['label'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 4 Inline Stat Chips --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Jam</p>
                        <p class="text-lg font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ number_format((float) ($primary->total_hours ?? 0), 1) }} <span class="text-xs font-normal text-slate-500">jam</span></p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Logbook Disetujui</p>
                        <p class="text-lg font-bold text-blue-600 dark:text-blue-400 tabular-nums mt-0.5">{{ $approvedLogbooks }} <span class="text-xs font-normal text-slate-500">/ {{ (int) ($primary->logbooks_count ?? 0) }}</span></p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">SKS Konversi</p>
                        <p class="text-lg font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ (int) ($primary->total_sks ?? 0) }} <span class="text-xs font-normal text-slate-500">SKS</span></p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Nilai Akhir</p>
                        <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">
                            @if($primary->final_score !== null)
                                {{ number_format($primary->final_score, 1) }} ({{ $primary->final_grade }})
                            @else
                                -
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('mbkm.registrations.show', $primary) }}"
                   class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                    <span>Buka Workspace &amp; Logbook</span>
                </a>
                @if(! ($hasActiveSemesterRegistration ?? false))
                    <a href="{{ route('mbkm.create') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <span>Daftar Program Baru</span>
                    </a>
                @endif
            </div>
        @else
            <div class="py-6 text-center sm:text-left flex flex-col sm:flex-row items-center justify-between gap-5">
                <div class="space-y-2 max-w-xl">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                        Workspace Mahasiswa MBKM
                    </span>
                    <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">Belum Ada Program MBKM / Praktik Kerja Aktif</h2>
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
        @endif
    </div>

    {{-- Right: Tim Pembimbing & Logbook Terbaru (4 cols) --}}
    <div class="lg:col-span-4 space-y-5">
        {{-- Tim Pembimbing Card --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3.5">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tim Pembimbing</h3>
                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">P1 &amp; P2</span>
            </div>

            @if($primary)
                <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <div class="py-2.5 first:pt-0">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 1 (Dosen Prodi)</p>
                        <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ $primary->supervisor?->name ?? 'Belum ditetapkan' }}</p>
                    </div>
                    <div class="py-2.5">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 2 (Dosen/Mitra)</p>
                        <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ $primary->second_supervisor_name !== '-' ? $primary->second_supervisor_name : 'Belum ditetapkan' }}</p>
                    </div>
                    <div class="py-2.5 last:pb-0">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing Lapangan</p>
                        <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ $primary->partner_mentor_name ?: '-' }}</p>
                    </div>
                </div>
            @else
                <p class="text-xs text-slate-500 dark:text-slate-400">Pembimbing 1 dan Pembimbing 2 akan tampil setelah pengajuan diverifikasi Kaprodi.</p>
            @endif
        </div>

        {{-- Logbook Terbaru Card --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3">
            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Logbook Terbaru</h3>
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
                        <div class="py-2.5 first:pt-0 last:pb-0 flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $log->activity_summary }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $log->log_date?->format('d M Y') }} &middot; {{ number_format((float) $log->hours, 1) }} jam</p>
                            </div>
                            <x-status-badge :type="$logType" :label="$logLabel" />
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada catatan logbook yang diinput.</p>
            @endif
        </div>
    </div>
</section>

{{-- Bottom Section: Riwayat Program MBKM Saya (Card Grid) --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat Program MBKM Saya</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Daftar seluruh pengajuan MBKM dan Kerja Praktik yang pernah Anda ikuti.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format($stats['total']) }} pengajuan</span>
            <a href="{{ route('mbkm.students.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">
                Lihat Semua &rarr;
            </a>
        </div>
    </div>

    <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
        <form method="GET" action="{{ route('mbkm.index') }}" class="flex flex-wrap items-center gap-2.5">
            <select name="period_id" class="w-full sm:w-48 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                <option value="">Semua Periode</option>
                @foreach($periods as $p)
                    <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>

            <select name="status" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                <option value="">Semua Status</option>
                @foreach(\App\Models\MbkmRegistration::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                Filter
            </button>

            @if($hasActiveFilter)
                <a href="{{ route('mbkm.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <div class="p-5 sm:p-6 border-t border-slate-100 dark:border-slate-800">
        @if($registrations->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($registrations as $reg)
                    @php $badge = $reg->status_badge; @endphp
                    <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 flex flex-col justify-between gap-3">
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700">
                                    {{ $reg->program_label }}
                                </span>
                                <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $reg->activity_title }}</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $reg->partner_name }} &middot; {{ $reg->academicPeriod?->name ?? '-' }}</p>
                            </div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                <p>P1: <span class="font-semibold">{{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}</span></p>
                                <p>P2: <span class="font-semibold">{{ $reg->second_supervisor_name !== '-' ? $reg->second_supervisor_name : 'Belum ditetapkan' }}</span></p>
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-200/70 dark:border-slate-700/70 flex items-center justify-between gap-2 text-xs">
                            <span class="text-slate-500 dark:text-slate-400 tabular-nums">{{ $reg->logbooks_count }} logbook &middot; {{ (int) ($reg->total_sks ?? 0) }} SKS</span>
                            <a href="{{ route('mbkm.registrations.show', $reg) }}" class="font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">
                                Buka Detail &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-8 text-center space-y-2">
                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat Program MBKM</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Klik tombol <strong>Ajukan Program MBKM</strong> di atas untuk memulai pendaftaran.</p>
            </div>
        @endif
    </div>

    @if($registrations->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
            {{ $registrations->links() }}
        </div>
    @endif
</section>
