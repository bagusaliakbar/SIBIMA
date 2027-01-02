<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                    ['label' => 'Detail Kegiatan', 'route' => null],
                ]" />
                <div class="mt-1">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                        {{ $registration->activity_title }}
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ $registration->program_label }} &middot; {{ $registration->partner_name }}
                </p>
            </div>

            @if($isManager)
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('mbkm.registrations.certificate-pdf', $registration) }}" target="_blank"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" /></svg>
                        <span>Cetak Sertifikat MBKM</span>
                    </a>
                    <a href="{{ route('mbkm.registrations.conversion-pdf', $registration) }}" target="_blank"
                       class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Cetak Konversi SKS PDF</span>
                    </a>
                </div>
            @elseif($user->role === 'mahasiswa' && (int) $registration->student_id === (int) $user->id)
                <div data-tour="mbkm-student-cert-btn" class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if(in_array($registration->status, [\App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED], true))
                        <a href="{{ route('mbkm.registrations.certificate-pdf', $registration) }}" target="_blank"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" /></svg>
                            <span>Unduh Sertifikat MBKM</span>
                        </a>
                    @else
                        <button type="button" disabled title="Menunggu verifikasi pendaftaran oleh Kaprodi."
                                class="h-10 px-4 rounded-xl bg-slate-100 dark:bg-slate-800/80 text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            <span>Sertifikat (Menunggu Verifikasi)</span>
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </x-slot>

    @php
        $badge = $registration->status_badge;
        $isP2Mitra = $registration->isSupervisor2Mitra();
        $studentName = $registration->student?->name ?? 'Mahasiswa';
        $studentInitials = collect(explode(' ', trim($studentName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

        $periodStart = $registration->start_date;
        $periodEnd = $registration->end_date;
        $totalDays = ($periodStart && $periodEnd) ? max(1, $periodStart->diffInDays($periodEnd) + 1) : 1;
        $todayDate = now()->startOfDay();
        if (! $periodStart || ! $periodEnd) {
            $elapsedDays = 0;
            $periodProgress = 0;
            $periodStateText = 'Jadwal belum diatur';
        } elseif ($todayDate->lt($periodStart->copy()->startOfDay())) {
            $elapsedDays = 0;
            $periodProgress = 0;
            $periodStateText = 'Dimulai ' . $todayDate->diffInDays($periodStart->copy()->startOfDay()) . ' hari lagi';
        } elseif ($todayDate->gt($periodEnd->copy()->startOfDay())) {
            $elapsedDays = $totalDays;
            $periodProgress = 100;
            $periodStateText = 'Periode pelaksanaan selesai';
        } else {
            $elapsedDays = $periodStart->copy()->startOfDay()->diffInDays($todayDate) + 1;
            $periodProgress = (int) min(100, round(($elapsedDays / $totalDays) * 100));
            $remainingDays = max(0, $todayDate->diffInDays($periodEnd->copy()->startOfDay()));
            $periodStateText = 'Berjalan · sisa ' . $remainingDays . ' hari';
        }

        $p1Name = $registration->supervisor?->name;
        $p2Raw = $registration->second_supervisor_name;
        $p2Name = ($p2Raw && $p2Raw !== '-') ? $p2Raw : null;
        $p1Initials = $p1Name ? collect(explode(' ', trim($p1Name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') : 'P1';
        $p2Initials = $p2Name ? collect(explode(' ', trim($p2Name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') : 'P2';

        $reviewerName = $registration->reviewer?->name;
        $reviewerInitials = $reviewerName ? collect(explode(' ', trim($reviewerName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') : '?';

        $docLinks = [];
        if ($registration->loa_path) {
            $docLinks[] = ['label' => 'LoA / Surat Penerimaan', 'meta' => 'Dokumen Pendaftaran', 'url' => route('download.private', ['path' => $registration->loa_path]), 'external' => false, 'tone' => 'slate'];
        }
        if ($registration->cv_path) {
            $docLinks[] = ['label' => 'Curriculum Vitae (CV)', 'meta' => 'Dokumen Pendaftaran', 'url' => route('download.private', ['path' => $registration->cv_path]), 'external' => false, 'tone' => 'slate'];
        }
        if ($registration->commitment_letter_path) {
            $docLinks[] = ['label' => 'Surat Kesanggupan', 'meta' => 'Dokumen Pendaftaran', 'url' => route('download.private', ['path' => $registration->commitment_letter_path]), 'external' => false, 'tone' => 'slate'];
        }
        if ($registration->proposal_path) {
            $docLinks[] = ['label' => 'Proposal Rencana Kegiatan', 'meta' => 'Dokumen Pendaftaran', 'url' => route('download.private', ['path' => $registration->proposal_path]), 'external' => false, 'tone' => 'orange'];
        }
        if ($registration->external_docs_url) {
            $docLinks[] = ['label' => 'Berkas Google Drive', 'meta' => 'Tautan Eksternal', 'url' => $registration->external_docs_url, 'external' => true, 'tone' => 'blue'];
        }
        if ($registration->final_report_path) {
            $isReportUrl = (bool) preg_match('#^https?://#i', $registration->final_report_path);
            $docLinks[] = ['label' => 'Laporan Akhir MBKM', 'meta' => 'Luaran Akhir', 'url' => $isReportUrl ? $registration->final_report_path : route('download.private', ['path' => $registration->final_report_path]), 'external' => $isReportUrl, 'tone' => 'blue'];
        }
        if ($registration->video_doc_url) {
            $docLinks[] = ['label' => 'Video Dokumentasi', 'meta' => 'Luaran Akhir', 'url' => $registration->video_doc_url, 'external' => true, 'tone' => 'slate'];
        }
        if ($registration->photo_doc_url) {
            $docLinks[] = ['label' => 'Foto Dokumentasi', 'meta' => 'Luaran Akhir', 'url' => $registration->photo_doc_url, 'external' => true, 'tone' => 'slate'];
        }
        if ($registration->prototype_url) {
            $docLinks[] = ['label' => 'Aplikasi / Prototype', 'meta' => 'Luaran Akhir', 'url' => $registration->prototype_url, 'external' => true, 'tone' => 'orange'];
        }

        $docToneClasses = [
            'slate' => 'bg-slate-50 dark:bg-slate-800/60 border-slate-200/80 dark:border-slate-700/80 hover:border-slate-300 dark:hover:border-slate-600 text-slate-700 dark:text-slate-200',
            'orange' => 'bg-orange-50/70 dark:bg-orange-950/30 border-orange-200/70 dark:border-orange-800/60 hover:border-orange-300 dark:hover:border-orange-700 text-orange-800 dark:text-orange-200',
            'blue' => 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200/70 dark:border-blue-800/60 hover:border-blue-300 dark:hover:border-blue-700 text-blue-800 dark:text-blue-200',
        ];
        $docIconClasses = [
            'slate' => 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
            'orange' => 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 border-orange-200 dark:border-orange-800/60',
            'blue' => 'bg-white dark:bg-slate-900 text-blue-600 dark:text-blue-400 border-blue-200 dark:border-blue-800/60',
        ];

        $isVerified = in_array($registration->status, [\App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED], true);
        $isRejectedOrRev = in_array($registration->status, [\App\Models\MbkmRegistration::STATUS_REJECTED, \App\Models\MbkmRegistration::STATUS_REVISION], true);
        $statusDotClass = match ($registration->status) {
            \App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED => 'bg-emerald-500',
            \App\Models\MbkmRegistration::STATUS_REJECTED => 'bg-rose-500',
            default => 'bg-amber-500',
        };
        $statusPanelClass = match ($registration->status) {
            \App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED => 'bg-emerald-50/80 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/60 text-emerald-900 dark:text-emerald-200',
            \App\Models\MbkmRegistration::STATUS_REJECTED => 'bg-rose-50/80 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/60 text-rose-900 dark:text-rose-200',
            default => 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/60 text-amber-900 dark:text-amber-200',
        };
        $statusPanelIconClass = match ($registration->status) {
            \App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED => 'bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300',
            \App\Models\MbkmRegistration::STATUS_REJECTED => 'bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300',
            default => 'bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300',
        };
        $statusSummaryText = match ($registration->status) {
            \App\Models\MbkmRegistration::STATUS_APPROVED => 'Pengajuan telah disetujui. Kegiatan sedang aktif berjalan.',
            \App\Models\MbkmRegistration::STATUS_COMPLETED => 'Kegiatan MBKM telah selesai dan tervalidasi penuh.',
            \App\Models\MbkmRegistration::STATUS_REVISION => 'Pengajuan memerlukan perbaikan sesuai catatan Kaprodi.',
            \App\Models\MbkmRegistration::STATUS_REJECTED => 'Pengajuan tidak disetujui. Silakan tinjau catatan verifikasi.',
            default => 'Menunggu pemeriksaan dan persetujuan dari Kaprodi.',
        };
        $allowedTabs = $user->role === 'mitra'
            ? ['overview', 'logbooks', 'attendances', 'documents', 'evaluation']
            : ['overview', 'logbooks', 'attendances', 'evaluation', 'conversions'];
    @endphp

    <div class="space-y-5 sm:space-y-6 pb-12"
         x-data="{
            tab: 'overview',
            importLogbookModalOpen: false,
            init() {
                const params = new URLSearchParams(window.location.search);
                const fromQuery = params.get('tab');
                const fromHash = window.location.hash ? window.location.hash.replace('#', '') : '';
                const allowed = {{ \Illuminate\Support\Js::from($allowedTabs) }};
                if (fromQuery && allowed.includes(fromQuery)) {
                    this.tab = fromQuery;
                } else if (fromHash && allowed.includes(fromHash)) {
                    this.tab = fromHash;
                }
                this.$watch('tab', (value) => {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', value);
                    window.history.replaceState({}, '', url.toString());
                });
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
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-800 dark:text-rose-200 space-y-1">
                @foreach($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif

        {{-- Unified Workspace Command Bar --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Identity Header --}}
            <div class="px-4 py-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        @if($registration->student && ($registration->student->avatar || ($registration->student->has_avatar ?? false)))
                            <img src="{{ $registration->student->avatar_url }}" alt="{{ $studentName }}" loading="lazy"
                                 class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shadow-sm">
                        @else
                            <span class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 text-orange-700 dark:text-orange-300 text-base sm:text-lg font-bold flex items-center justify-center shadow-sm">
                                {{ $studentInitials ?: 'M' }}
                            </span>
                        @endif
                        <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full {{ $statusDotClass }} ring-2 ring-white dark:ring-slate-900" aria-hidden="true"></span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 leading-tight truncate">{{ $studentName }}</h2>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                {{ $registration->student?->identifier ?? '-' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1.5 mt-1.5">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200/70 dark:border-orange-800/60">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                {{ $registration->program_label }}
                            </span>
                            @if($registration->student?->study_program)
                                <span class="text-[11px] font-medium text-slate-600 dark:text-slate-300">{{ $registration->student->study_program }}</span>
                            @endif
                            <span class="hidden sm:inline text-slate-300 dark:text-slate-600">&bull;</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 inline-flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                {{ $registration->academicPeriod?->name ?? '-' }}
                                <span class="hidden md:inline">&middot; {{ $registration->start_date->format('d M Y') }} &ndash; {{ $registration->end_date->format('d M Y') }}</span>
                            </span>
                        </div>
                        <div class="sm:hidden mt-2.5">
                            <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                        </div>
                    </div>
                </div>

                <div class="hidden sm:flex flex-col items-end gap-1.5 shrink-0">
                    <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 tabular-nums">ID Registrasi #{{ $registration->id }}</span>
                </div>
            </div>

            {{-- Connected Summary Strip --}}
            @php
                $showFinalScoreCard = ! in_array($user->role, ['mahasiswa', 'mitra'], true);
                $showConversionsTab = $user->role !== 'mitra';
            @endphp
            <div data-tour="mbkm-show-summary" class="border-y border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 grid {{ $showFinalScoreCard ? 'grid-cols-2 lg:grid-cols-4' : ($showConversionsTab ? 'grid-cols-1 sm:grid-cols-3' : 'grid-cols-1 sm:grid-cols-2') }}">
                <button type="button" @click="tab = 'overview'"
                        class="text-left p-3.5 sm:px-5 sm:py-4 {{ $showFinalScoreCard ? 'border-r border-b lg:border-b-0' : 'border-b sm:border-b-0 sm:border-r' }} border-slate-200/70 dark:border-slate-700/70 hover:bg-white/70 dark:hover:bg-slate-800/70 transition-colors cursor-pointer group">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-slate-200/70 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        </span>
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Tim Pembimbing</span>
                    </div>
                    <p class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 mt-2 truncate">P1: {{ $p1Name ?? 'Belum ditetapkan' }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">P2: {{ $p2Name ?? 'Belum ditetapkan' }}</p>
                </button>

                <button type="button" @click="tab = 'logbooks'"
                        class="text-left p-3.5 sm:px-5 sm:py-4 {{ $showFinalScoreCard ? 'border-b lg:border-b-0 lg:border-r' : ($showConversionsTab ? 'border-b sm:border-b-0 sm:border-r' : '') }} border-slate-200/70 dark:border-slate-700/70 hover:bg-white/70 dark:hover:bg-slate-800/70 transition-colors cursor-pointer group">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-amber-100/80 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </span>
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Logbook Kegiatan</span>
                    </div>
                    <p class="text-xs sm:text-[13px] font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">
                        {{ $registration->logbooks->count() }} entri
                        <span class="font-normal text-slate-500 dark:text-slate-400 text-[11px]">({{ $approvedLogbooksCount }} disetujui)</span>
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5">Total {{ number_format($totalLogbookHours, 1) }} jam</p>
                </button>

                @if($showFinalScoreCard)
                <button type="button" @click="tab = 'evaluation'"
                        class="text-left p-3.5 sm:px-5 sm:py-4 border-r border-slate-200/70 dark:border-slate-700/70 hover:bg-white/70 dark:hover:bg-slate-800/70 transition-colors cursor-pointer group">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-emerald-100/80 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </span>
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Nilai Akhir</span>
                    </div>
                    <p class="text-xs sm:text-[13px] font-bold {{ $registration->final_score !== null ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-200' }} mt-2 tabular-nums">
                        {{ $registration->final_score !== null ? number_format($registration->final_score, 2) . ' (' . $registration->final_grade . ')' : 'Belum dinilai' }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5">
                        P1: {{ $registration->supervisor_score ?? '-' }} &middot; P2: {{ $registration->mitra_score ?? '-' }}@if($registration->examiner_score !== null || $registration->uasSeminar?->examiner_id) &middot; Penguji: {{ $registration->examiner_score ?? '-' }}@endif
                    </p>
                </button>
                @endif

                @if($showConversionsTab)
                <button type="button" @click="tab = 'conversions'"
                        class="text-left p-3.5 sm:px-5 sm:py-4 hover:bg-white/70 dark:hover:bg-slate-800/70 transition-colors cursor-pointer group">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-blue-100/80 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        </span>
                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Konversi SKS</span>
                    </div>
                    <p class="text-xs sm:text-[13px] font-bold text-blue-600 dark:text-blue-400 mt-2 tabular-nums">{{ $totalConvertedSks }} SKS</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5">{{ $registration->conversions->count() }} mata kuliah</p>
                </button>
                @endif
            </div>

            {{-- Integrated Underline Tabs --}}
            <div data-tour="mbkm-show-tabs" class="px-3 sm:px-6 flex items-center gap-1 sm:gap-5 overflow-x-auto no-scrollbar">
                <button type="button" @click="tab = 'overview'"
                        :class="tab === 'overview' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    <span>Detail &amp; Verifikasi</span>
                </button>

                <button type="button" @click="tab = 'logbooks'"
                        :class="tab === 'logbooks' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>Logbook</span>
                    <span :class="tab === 'logbooks' ? 'bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                          class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums">{{ $registration->logbooks->count() }}</span>
                </button>

                <button type="button" @click="tab = 'attendances'"
                        :class="tab === 'attendances' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Absensi</span>
                    <span :class="tab === 'attendances' ? 'bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                          class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums">{{ $registration->attendances->count() }}</span>
                </button>

                @if($user->role === 'mitra')
                    <button type="button" @click="tab = 'documents'"
                            :class="tab === 'documents' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                            class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                        <span>Pengumpulan Berkas</span>
                    </button>

                    <button type="button" @click="tab = 'evaluation'"
                            :class="tab === 'evaluation' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                            class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Penilaian</span>
                    </button>
                @else
                    <button type="button" @click="tab = 'evaluation'"
                            :class="tab === 'evaluation' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                            class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="sm:hidden">{{ $user->role === 'mahasiswa' ? 'Berkas Akhir' : 'Berkas & Nilai' }}</span>
                        <span class="hidden sm:inline">{{ $user->role === 'mahasiswa' ? 'Pengumpulan Berkas' : 'Pengumpulan Berkas & Penilaian' }}</span>
                    </button>
                @endif

                @if($showConversionsTab)
                <button type="button" @click="tab = 'conversions'"
                        :class="tab === 'conversions' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                    <span>Konversi SKS</span>
                    <span :class="tab === 'conversions' ? 'bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                          class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums">{{ $totalConvertedSks }} SKS</span>
                </button>
                @endif
            </div>
        </section>

        @include('mbkm.partials.show_overview')
        @include('mbkm.partials.show_logbooks')
        @include('mbkm.partials.show_evaluation')
        @if($showConversionsTab)
            @include('mbkm.partials.show_conversions')
        @endif
        @include('mbkm.partials.show_attendances')

        @if($isManager)
            <div x-show="importLogbookModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="importLogbookModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Logbook dari Excel / Word</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Mendukung berkas Excel (.xlsx, .xls, .csv) dan tabel pada Word (.docx).</p>
                        </div>
                        <button type="button" @click="importLogbookModalOpen = false" aria-label="Tutup dialog" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                    </div>

                    <form action="{{ route('mbkm.logbooks.import', $registration) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center justify-between gap-3">
                            <span class="text-xs text-blue-800 dark:text-blue-200">Unduh contoh format kolom Excel resmi:</span>
                            <a href="{{ route('mbkm.logbooks.import-template') }}" class="h-8 px-3 rounded-lg bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-700 text-xs font-semibold text-blue-700 dark:text-blue-300 inline-flex items-center shrink-0">
                                Unduh Template
                            </a>
                        </div>

                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Untuk file Word (<strong>.docx</strong>), pastikan logbook berbentuk tabel dengan header seperti <em>Tanggal</em>, <em>Jam Mulai</em>, <em>Jam Selesai</em>, dan <em>Penjelasan / Uraian Kegiatan</em>. Baris duplikat dilewati otomatis.
                        </p>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Status Default Entri Logbook</label>
                            <select name="default_status" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                <option value="approved" selected>Disetujui (Sudah Tervalidasi)</option>
                                <option value="pending">Menunggu Validasi</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Berkas Excel atau Word (.xlsx, .xls, .csv, .docx) *</label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv,.docx" required class="w-full text-xs text-slate-600 dark:text-slate-300">
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" name="replace_existing" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>Hapus &amp; timpa seluruh logbook lama sebelum import</span>
                        </label>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="importLogbookModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Import Logbook</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
    @include('mbkm.partials.photo_lightbox')
    @include('mbkm.partials.location_preview_modal')
</x-app-layout>
