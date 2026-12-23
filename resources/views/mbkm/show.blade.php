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
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if($registration->status === \App\Models\MbkmRegistration::STATUS_COMPLETED)
                        <a href="{{ route('mbkm.registrations.certificate-pdf', $registration) }}" target="_blank"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" /></svg>
                            <span>Unduh Sertifikat MBKM</span>
                        </a>
                    @else
                        <button type="button" disabled title="Menunggu: Nilai P1, Nilai P2, dan validasi selesai oleh Kaprodi."
                                class="h-10 px-4 rounded-xl bg-slate-100 dark:bg-slate-800/80 text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            <span>Sertifikat (Menunggu Selesai)</span>
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </x-slot>

    @php
        $badge = $registration->status_badge;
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
    @endphp

    <div class="space-y-5 sm:space-y-6 pb-12"
         x-data="{
            tab: 'overview',
            importLogbookModalOpen: false,
            init() {
                const params = new URLSearchParams(window.location.search);
                const fromQuery = params.get('tab');
                const fromHash = window.location.hash ? window.location.hash.replace('#', '') : '';
                const allowed = ['overview', 'logbooks', 'attendances', 'evaluation', 'conversions'];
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

            {{-- Connected 4-Column Summary Strip --}}
            <div class="border-y border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 grid grid-cols-2 lg:grid-cols-4">
                <button type="button" @click="tab = 'overview'"
                        class="text-left p-3.5 sm:px-5 sm:py-4 border-r border-b lg:border-b-0 border-slate-200/70 dark:border-slate-700/70 hover:bg-white/70 dark:hover:bg-slate-800/70 transition-colors cursor-pointer group">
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
                        class="text-left p-3.5 sm:px-5 sm:py-4 border-b lg:border-b-0 lg:border-r border-slate-200/70 dark:border-slate-700/70 hover:bg-white/70 dark:hover:bg-slate-800/70 transition-colors cursor-pointer group">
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
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5">P1: {{ $registration->supervisor_score ?? '-' }} &middot; P2: {{ $registration->mitra_score ?? '-' }}</p>
                </button>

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
            </div>

            {{-- Integrated Underline Tabs --}}
            <div class="px-3 sm:px-6 flex items-center gap-1 sm:gap-5 overflow-x-auto no-scrollbar">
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

                <button type="button" @click="tab = 'evaluation'"
                        :class="tab === 'evaluation' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span class="sm:hidden">Berkas &amp; Nilai</span>
                    <span class="hidden sm:inline">Pengumpulan Berkas &amp; Penilaian</span>
                </button>

                <button type="button" @click="tab = 'conversions'"
                        :class="tab === 'conversions' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                    <span>Konversi SKS</span>
                    <span :class="tab === 'conversions' ? 'bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                          class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums">{{ $totalConvertedSks }} SKS</span>
                </button>
            </div>
        </section>

        {{-- Tab 1: Overview & Kaprodi Review --}}
        <section x-show="tab === 'overview'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
            {{-- Left Column: Informasi Program & Mitra --}}
            <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200/70 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">Informasi Program &amp; Mitra</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Ringkasan pelaksanaan, instansi tujuan, dan pembimbing</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-mono font-semibold text-slate-600 dark:text-slate-300 shrink-0">ID #{{ $registration->id }}</span>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    {{-- Timeline Progress Masa Pelaksanaan --}}
                    <div class="p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200">
                                <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                Progres Masa Pelaksanaan
                            </span>
                            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 tabular-nums">{{ $periodStateText }} &middot; {{ $periodProgress }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200/80 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full {{ $periodProgress >= 100 ? 'bg-emerald-500' : 'bg-orange-600 dark:bg-orange-500' }} transition-all duration-500"
                                 style="width: {{ $periodProgress }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                            <span>{{ $registration->start_date->format('d M Y') }}</span>
                            <span class="hidden sm:inline font-medium text-slate-600 dark:text-slate-300">{{ $elapsedDays }} / {{ $totalDays }} hari</span>
                            <span>{{ $registration->end_date->format('d M Y') }}</span>
                        </div>
                    </div>

                    {{-- Metadata Grid --}}
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                            <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                Periode Akademik
                            </dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-1">{{ $registration->academicPeriod?->name ?? '-' }}</dd>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                            <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Mode Kehadiran
                            </dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-1">
                                {{ $registration->usesGeofenceAttendance() ? 'Presensi Lokasi (Geofence)' : 'Fleksibel / Mandiri' }}
                            </dd>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 sm:col-span-2">
                            <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5" /></svg>
                                Instansi &amp; Lokasi Mitra
                            </dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-1">{{ $registration->partner_name }}</dd>
                            @if($registration->partner_location)
                                <dd class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                    {{ $registration->partner_location }}
                                </dd>
                            @endif
                            @if($registration->partner_mentor_name)
                                <dd class="text-[11px] text-slate-600 dark:text-slate-300 mt-1.5 pt-1.5 border-t border-slate-200/70 dark:border-slate-700/70">
                                    Mentor Lapangan: <span class="font-semibold">{{ $registration->partner_mentor_name }}</span>
                                    @if($registration->partner_mentor_contact)
                                        <span class="text-slate-400">&middot; {{ $registration->partner_mentor_contact }}</span>
                                    @endif
                                </dd>
                            @endif
                        </div>
                    </dl>

                    {{-- Tim Pembimbing Cards --}}
                    <div class="space-y-2.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tim Pembimbing</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-xl bg-white dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/60 text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $p1Initials }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold uppercase text-blue-700 dark:text-blue-300">Pembimbing 1</span>
                                        <span class="text-[10px] text-slate-400">&middot; Dosen</span>
                                    </div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $p1Name ?? 'Belum ditetapkan' }}</p>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-white dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $p2Initials }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Pembimbing 2</span>
                                        <span class="text-[10px] text-slate-400">&middot; Mitra/Dosen</span>
                                    </div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $p2Name ?? 'Belum ditetapkan' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($registration->description)
                        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-1.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Deskripsi Kegiatan</p>
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                                <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $registration->description }}</p>
                            </div>
                        </div>
                    @endif

                    {{-- Berkas Pendaftaran & Luaran --}}
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Berkas Pendaftaran &amp; Luaran</p>
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 tabular-nums">{{ count($docLinks) }} berkas</span>
                        </div>

                        @if(count($docLinks) > 0)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($docLinks as $doc)
                                    <a href="{{ $doc['url'] }}" target="_blank" @if($doc['external']) rel="noopener noreferrer" @endif
                                       class="group p-3 rounded-xl border transition-colors flex items-center gap-3 min-h-[52px] {{ $docToneClasses[$doc['tone']] ?? $docToneClasses['slate'] }}">
                                        <span class="w-8 h-8 rounded-lg border flex items-center justify-center shrink-0 {{ $docIconClasses[$doc['tone']] ?? $docIconClasses['slate'] }}">
                                            @if($doc['external'])
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                            @endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-semibold truncate">{{ $doc['label'] }}</p>
                                            <p class="text-[10px] opacity-75 truncate">{{ $doc['meta'] }} &middot; {{ $doc['external'] ? 'Buka tautan' : 'Unduh berkas' }}</p>
                                        </div>
                                        <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/30 border border-dashed border-slate-200 dark:border-slate-700 flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                <span class="w-8 h-8 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                </span>
                                <span>Belum ada berkas pendaftaran atau luaran yang dilampirkan.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right Column: Verifikasi & Penetapan Pembimbing --}}
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/70 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">Verifikasi &amp; Pembimbing</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Status persetujuan &amp; tahapan kegiatan</p>
                        </div>
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    @if($isManager)
                        @if($reviewerName)
                            <div class="p-3.5 rounded-xl border {{ $statusPanelClass }} flex items-center gap-3 text-xs">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $statusPanelIconClass }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="font-semibold truncate">Terakhir diverifikasi oleh {{ $reviewerName }}</p>
                                    @if($registration->reviewed_at)
                                        <p class="text-[11px] opacity-80">{{ $registration->reviewed_at->translatedFormat('d M Y, H:i') }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <form action="{{ route('mbkm.registrations.review', $registration) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Status Pengajuan</label>
                                <select name="status" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-orange-500">
                                    @foreach(\App\Models\MbkmRegistration::STATUSES as $k => $lbl)
                                        <option value="{{ $k }}" @selected($registration->status === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pembimbing 1 (Dosen Prodi)</label>
                                <select name="supervisor_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-orange-500">
                                    <option value="">-- Pilih Dosen Prodi --</option>
                                    @foreach($supervisors as $sup)
                                        <option value="{{ $sup->id }}" @selected((int) $registration->supervisor_id === (int) $sup->id)>{{ $sup->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pembimbing 2 (Dosen Prodi / Mitra)</label>
                                <select name="supervisor2_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-orange-500">
                                    <option value="">-- Pilih Dosen Prodi atau Mitra --</option>
                                    @foreach($secondSupervisors as $sup2)
                                        <option value="{{ $sup2->id }}" @selected((int) ($registration->supervisor2_id ?? $registration->mitra_user_id) === (int) $sup2->id)>{{ $sup2->name }} ({{ $sup2->role === 'mitra' ? 'Mitra' : 'Dosen Prodi' }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Verifikasi</label>
                                <textarea name="review_notes" rows="3" placeholder="Tambahkan catatan untuk mahasiswa atau pembimbing..." class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3 focus:border-orange-500 focus:ring-orange-500">{{ old('review_notes', $registration->review_notes) }}</textarea>
                            </div>
                            <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-2 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                <span>Simpan Verifikasi &amp; Pembimbing</span>
                            </button>
                        </form>
                    @else
                        {{-- Status Summary Banner --}}
                        <div class="p-4 rounded-xl border {{ $statusPanelClass }} flex items-start gap-3">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $statusPanelIconClass }}">
                                @if($isVerified)
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" /></svg>
                                @elseif($isRejectedOrRev)
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" /></svg>
                                @else
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold">{{ $badge['label'] }}</p>
                                <p class="text-[11px] opacity-85 mt-0.5 leading-relaxed">{{ $statusSummaryText }}</p>
                            </div>
                        </div>

                        {{-- Verifier Card --}}
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $reviewerInitials }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Diverifikasi Oleh</p>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $reviewerName ?? 'Menunggu Verifikasi Kaprodi' }}</p>
                                @if($registration->reviewed_at)
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $registration->reviewed_at->translatedFormat('d M Y, H:i') }} WIB</p>
                                @endif
                            </div>
                        </div>

                        {{-- Review Notes --}}
                        @if($registration->review_notes)
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border-l-4 border-orange-500 text-xs space-y-1">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Catatan Kaprodi</p>
                                <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $registration->review_notes }}</p>
                            </div>
                        @endif

                        {{-- Milestone Timeline --}}
                        <div class="pt-1 space-y-2.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahapan Kegiatan</p>
                            <ol class="relative border-l border-slate-200 dark:border-slate-700 ml-2.5 space-y-3.5 text-xs">
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full bg-emerald-500 ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Pendaftaran Diajukan</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $registration->created_at ? $registration->created_at->translatedFormat('d M Y') : '-' }}</p>
                                </li>
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full {{ $isVerified ? 'bg-emerald-500' : ($isRejectedOrRev ? 'bg-rose-500' : 'bg-amber-400') }} ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Verifikasi &amp; Penetapan Pembimbing</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        @if($p1Name && $p2Name)
                                            P1 &amp; P2 telah ditetapkan
                                        @elseif($p1Name || $p2Name)
                                            Sebagian pembimbing ditetapkan
                                        @else
                                            Menunggu penetapan pembimbing
                                        @endif
                                    </p>
                                </li>
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full {{ $registration->logbooks->count() > 0 ? ($registration->status === \App\Models\MbkmRegistration::STATUS_COMPLETED ? 'bg-emerald-500' : 'bg-orange-500') : 'bg-slate-300 dark:bg-slate-600' }} ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Pelaksanaan &amp; Logbook</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $registration->logbooks->count() }} logbook &middot; {{ number_format($totalLogbookHours, 1) }} jam tercatat</p>
                                </li>
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full {{ $registration->final_score !== null ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }} ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Penilaian &amp; Konversi SKS</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                        {{ $registration->final_score !== null ? 'Nilai ' . number_format($registration->final_score, 2) . ' (' . $registration->final_grade . ')' : 'Menunggu penilaian' }}
                                        &middot; {{ $totalConvertedSks }} SKS
                                    </p>
                                </li>
                            </ol>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Tab 2: Logbooks --}}
        <section x-show="tab === 'logbooks'" x-cloak class="space-y-6">
            @if($user->role === 'mahasiswa' && in_array($registration->status, [\App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED], true))
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm"
                     x-data="{
                        startTime: '08:00',
                        endTime: '16:00',
                        duration: '8.00',
                        calcDuration() {
                            if (!this.startTime || !this.endTime) { this.duration = ''; return; }
                            const [sh, sm] = this.startTime.split(':').map(Number);
                            const [eh, em] = this.endTime.split(':').map(Number);
                            const diff = (eh * 60 + em) - (sh * 60 + sm);
                            this.duration = diff > 0 ? (diff / 60).toFixed(2) : '0.00';
                        }
                     }">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tambah Catatan Logbook Kegiatan</h2>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Durasi jam terhitung otomatis dari Jam Mulai &amp; Jam Selesai.</span>
                    </div>
                    @php
                        $hasTodayAttendance = $registration->attendances->contains(function ($att) {
                            return $att->attendance_date && $att->attendance_date->isToday()
                                && in_array($att->status, [\App\Models\MbkmAttendance::STATUS_PRESENT, \App\Models\MbkmAttendance::STATUS_WFH], true);
                        });
                        $hasTodayLogbook = $registration->logbooks->contains(function ($lb) {
                            return $lb->log_date && $lb->log_date->isToday();
                        });
                    @endphp
                    @if(! $hasTodayAttendance)
                        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" /></svg>
                                <span>Untuk mengisi logbook <strong>hari ini</strong>, Anda wajib melakukan <strong>{{ $registration->usesGeofenceAttendance() ? 'Absen Masuk' : 'Mulai Sesi Kegiatan' }}</strong> terlebih dahulu. Pengisian logbook untuk tanggal lampau tetap dapat dilakukan.</span>
                            </div>
                            <a href="{{ route('mbkm.index') }}" class="h-8 px-3 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold inline-flex items-center shrink-0">
                                Isi Absensi Sekarang
                            </a>
                        </div>
                    @elseif($hasTodayLogbook)
                        <div class="mb-4 p-3.5 rounded-xl bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-start gap-2.5 text-xs">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span>Logbook untuk <strong>hari ini</strong> sudah tercatat (maksimal 1 entri per tanggal). Anda masih dapat mengisi tanggal lampau yang belum memiliki logbook.</span>
                        </div>
                    @endif
                    <form action="{{ route('mbkm.logbooks.store', $registration) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal <span class="text-rose-600">*</span></label>
                            <x-date-picker name="log_date" :value="old('log_date', now()->toDateString())" required />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai <span class="text-rose-600">*</span></label>
                            <input type="time" name="start_time" x-model="startTime" @input="calcDuration()" @change="calcDuration()" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai <span class="text-rose-600">*</span></label>
                            <input type="time" name="end_time" x-model="endTime" @input="calcDuration()" @change="calcDuration()" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Durasi Jam (Otomatis)</label>
                            <input type="number" name="hours" x-model="duration" step="0.01" min="0.25" max="24" readonly class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs font-bold text-slate-800 dark:text-slate-100 px-3 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Minggu Ke- (Opsional)</label>
                            <input type="number" name="week_number" min="1" max="52" placeholder="Otomatis" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-5">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Penjelasan Kegiatan <span class="text-rose-600">*</span></label>
                            <textarea name="activity_summary" rows="2" required placeholder="Jelaskan aktivitas dan progres pekerjaan..." class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3">{{ old('activity_summary') }}</textarea>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Bukti / Output Google Drive (Opsional)</label>
                            <input type="url" name="attachment_url" value="{{ old('attachment_url') }}" placeholder="https://drive.google.com/..." class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div class="flex items-end justify-end">
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                Simpan Logbook
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            @php
                $approvedLogbookIds = $isManager
                    ? $registration->logbooks
                        ->filter(fn ($l) => $l->status === 'approved' || $l->supervisor1_status === 'approved' || $l->supervisor2_status === 'approved')
                        ->pluck('id')
                        ->map(fn ($id) => (string) $id)
                        ->values()
                        ->all()
                    : [];
            @endphp
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
                 x-data="{
                     selectedLogbooks: [],
                     approvedIds: @js($approvedLogbookIds),
                     toggleAll(checked) {
                         this.selectedLogbooks = checked ? [...this.approvedIds] : [];
                     }
                 }">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Riwayat Catatan Logbook</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Total {{ $registration->logbooks->count() }} entri &middot; {{ number_format($totalLogbookHours, 2) }} jam</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($isManager)
                            <button type="button" @click="importLogbookModalOpen = true"
                                    class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                                <span>Import Excel / Word</span>
                            </button>
                            @if($registration->logbooks->isNotEmpty())
                                <form action="{{ route('mbkm.logbooks.clear', $registration) }}" method="POST"
                                      data-confirm="Hapus seluruh {{ $registration->logbooks->count() }} entri logbook mahasiswa ini? Tindakan ini tidak dapat dibatalkan."
                                      data-confirm-title="Hapus Seluruh Logbook"
                                      data-confirm-type="danger"
                                      data-confirm-button="Ya, Hapus Semua">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        <span>Hapus Semua</span>
                                    </button>
                                </form>
                            @endif
                        @endif
                        <a href="{{ route('mbkm.registrations.logbook-pdf', $registration) }}" target="_blank"
                           class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            <span>Cetak Logbook (PDF)</span>
                        </a>
                    </div>
                </div>
                @if($isManager && count($approvedLogbookIds) > 0)
                    <div class="px-5 py-2.5 sm:px-6 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox"
                                   :checked="selectedLogbooks.length > 0 && selectedLogbooks.length === approvedIds.length"
                                   @change="toggleAll($event.target.checked)"
                                   class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                            <span>Pilih Semua yang Disetujui ({{ count($approvedLogbookIds) }})</span>
                        </label>
                        <form x-show="selectedLogbooks.length > 0" x-cloak
                              action="{{ route('mbkm.logbooks.bulk-unapprove') }}" method="POST"
                              data-confirm="Batalkan persetujuan untuk logbook yang dipilih agar mahasiswa dapat mengedit kembali?"
                              data-confirm-title="Batalkan Persetujuan Logbook"
                              data-confirm-type="warning"
                              data-confirm-button="Ya, Batalkan"
                              class="inline-flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="validator_slot" value="both">
                            <template x-for="id in selectedLogbooks" :key="id">
                                <input type="hidden" name="logbook_ids[]" :value="id">
                            </template>
                            <button type="submit"
                                    class="h-8 px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:hover:bg-amber-900/50 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" /></svg>
                                <span>Batalkan Persetujuan (<span x-text="selectedLogbooks.length"></span>)</span>
                            </button>
                        </form>
                    </div>
                @endif
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($registration->logbooks as $log)
                        @php
                            $canStudentEditLogbook = $user->role === 'mahasiswa'
                                && (int) $log->student_id === (int) $user->id
                                && $log->status !== \App\Models\MbkmLogbook::STATUS_APPROVED;
                        @endphp
                        <div class="px-5 py-4 sm:px-6 space-y-2.5 hover:bg-slate-50/40 dark:hover:bg-slate-800/20 transition-colors"
                             x-data="{
                                 editing: false,
                                 startTime: @js($log->start_time ?? '08:00'),
                                 endTime: @js($log->end_time ?? '16:00'),
                                 duration: @js(number_format((float) $log->hours, 2, '.', '')),
                                 calcDuration() {
                                     if (!this.startTime || !this.endTime) return;
                                     const [sh, sm] = this.startTime.split(':').map(Number);
                                     const [eh, em] = this.endTime.split(':').map(Number);
                                     const diff = (eh * 60 + em) - (sh * 60 + sm);
                                     this.duration = diff > 0 ? (diff / 60).toFixed(2) : '0.00';
                                 }
                             }">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    @if($isManager && in_array((string) $log->id, $approvedLogbookIds, true))
                                        <input type="checkbox" value="{{ $log->id }}" x-model="selectedLogbooks"
                                               title="Pilih logbook untuk batalkan persetujuan"
                                               class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                                    @endif
                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $log->log_date->format('d M Y') }}</span>
                                    @if($log->start_time && $log->end_time)
                                        <span class="px-2 py-0.5 rounded bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold tabular-nums">{{ $log->start_time }} &ndash; {{ $log->end_time }}</span>
                                    @endif
                                    @if($log->week_number)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold">Minggu {{ $log->week_number }}</span>
                                    @endif
                                    <span class="text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format($log->hours, 2) }} jam</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-status-badge
                                        :type="$log->status === 'approved' ? 'emerald' : ($log->status === 'revision' ? 'rose' : 'amber')"
                                        :label="$log->status === 'approved' ? 'Disetujui' : ($log->status === 'revision' ? 'Perlu Perbaikan' : 'Menunggu Validasi')" />
                                    @if($canStudentEditLogbook)
                                        <button type="button"
                                                @click="editing = !editing"
                                                class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer {{ $log->status === \App\Models\MbkmLogbook::STATUS_REVISION ? 'bg-orange-600 hover:bg-orange-700 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700' }}">
                                            <span x-text="editing ? 'Tutup' : '{{ $log->status === \App\Models\MbkmLogbook::STATUS_REVISION ? 'Perbaiki' : 'Edit' }}'">{{ $log->status === \App\Models\MbkmLogbook::STATUS_REVISION ? 'Perbaiki' : 'Edit' }}</span>
                                        </button>
                                    @endif
                                    @if($isManager)
                                        <form action="{{ route('mbkm.logbooks.destroy', $log) }}" method="POST"
                                              data-confirm="Hapus catatan logbook tanggal {{ $log->log_date->format('d M Y') }}?"
                                              data-confirm-title="Hapus Entri Logbook"
                                              data-confirm-type="danger"
                                              data-confirm-button="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus entri logbook"
                                                    class="h-7 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed">{{ $log->activity_summary }}</p>

                            @if($log->attachment_path && preg_match('#^https?://#i', $log->attachment_path))
                                <div>
                                    <a href="{{ $log->attachment_path }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                        <span>Buka Bukti Google Drive</span>
                                    </a>
                                </div>
                            @endif

                            @php
                                $hasSup2 = (bool) ($registration->supervisor2_id || $registration->mitra_user_id);
                                $s1Status = $log->supervisor1_status ?: \App\Models\MbkmLogbook::STATUS_PENDING;
                                $s2Status = $log->supervisor2_status ?: \App\Models\MbkmLogbook::STATUS_PENDING;
                                $isSup1User = (int) $registration->supervisor_id === (int) $user->id;
                                $isSup2User = (int) $registration->supervisor2_id === (int) $user->id || (int) $registration->mitra_user_id === (int) $user->id;
                                $canReviewLogbook = $isManager || $isSup1User || $isSup2User;
                                $needsOwnReview = ($isManager && $log->status !== \App\Models\MbkmLogbook::STATUS_APPROVED)
                                    || ($isSup1User && $s1Status !== \App\Models\MbkmLogbook::STATUS_APPROVED)
                                    || ($isSup2User && $s2Status !== \App\Models\MbkmLogbook::STATUS_APPROVED);
                            @endphp

                            {{-- Status Validasi Pembimbing 1 & Pembimbing 2 --}}
                            <div class="grid grid-cols-1 {{ $hasSup2 ? 'sm:grid-cols-2' : '' }} gap-2 pt-1">
                                <div class="rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3 py-2 flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                            Pembimbing 1
                                            @if($registration->supervisor)
                                                <span class="font-medium text-slate-500 dark:text-slate-400">&middot; {{ $registration->supervisor->name }}</span>
                                            @endif
                                        </p>
                                        @if($log->supervisor1_notes)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $log->supervisor1_notes }}</p>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $s1Status === 'approved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : ($s1Status === 'revision' ? 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60') }}">
                                            {{ $s1Status === 'approved' ? 'Disetujui' : ($s1Status === 'revision' ? 'Revisi' : 'Menunggu') }}
                                        </span>
                                        @if($s1Status === 'approved' && ($isManager || $isSup1User))
                                            <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST"
                                                  data-confirm="Batalkan persetujuan Pembimbing 1 pada logbook ini?"
                                                  data-confirm-title="Batalkan Persetujuan P1"
                                                  data-confirm-type="warning"
                                                  data-confirm-button="Ya, Batalkan">
                                                @csrf
                                                <input type="hidden" name="status" value="pending">
                                                <input type="hidden" name="validator_slot" value="p1">
                                                <button type="submit" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 cursor-pointer">
                                                    Batalkan Setujui
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>

                                @if($hasSup2)
                                    <div class="rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 px-3 py-2 flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                                Pembimbing 2
                                                @if($registration->supervisor2 || $registration->mitraUser)
                                                    <span class="font-medium text-slate-500 dark:text-slate-400">&middot; {{ $registration->supervisor2?->name ?? $registration->mitraUser?->name }}</span>
                                                @endif
                                            </p>
                                            @if($log->supervisor2_notes)
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $log->supervisor2_notes }}</p>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $s2Status === 'approved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : ($s2Status === 'revision' ? 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60') }}">
                                                {{ $s2Status === 'approved' ? 'Disetujui' : ($s2Status === 'revision' ? 'Revisi' : 'Menunggu') }}
                                            </span>
                                            @if($s2Status === 'approved' && ($isManager || $isSup2User))
                                                <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST"
                                                      data-confirm="Batalkan persetujuan Pembimbing 2 pada logbook ini?"
                                                      data-confirm-title="Batalkan Persetujuan P2"
                                                      data-confirm-type="warning"
                                                      data-confirm-button="Ya, Batalkan">
                                                    @csrf
                                                    <input type="hidden" name="status" value="pending">
                                                    <input type="hidden" name="validator_slot" value="p2">
                                                    <button type="submit" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 cursor-pointer">
                                                        Batalkan Setujui
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                            @if($canReviewLogbook && $needsOwnReview)
                                <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-1">
                                    @csrf
                                    @if($isManager)
                                        <select name="validator_slot" class="h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-2.5 text-slate-700 dark:text-slate-200">
                                            <option value="both">Validasi P1 &amp; P2</option>
                                            <option value="p1">Khusus Pembimbing 1</option>
                                            <option value="p2">Khusus Pembimbing 2</option>
                                        </select>
                                    @endif
                                    <input type="text" name="reviewer_notes" value="{{ $isSup1User && ! $isManager ? $log->supervisor1_notes : ($isSup2User && ! $isManager ? $log->supervisor2_notes : $log->reviewer_notes) }}" placeholder="Catatan validasi (opsional)..."
                                           class="flex-1 min-w-[200px] h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                    <button type="submit" name="status" value="approved" class="h-9 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                                        {{ $isSup1User && ! $isSup2User && ! $isManager ? 'Setujui (P1)' : ($isSup2User && ! $isSup1User && ! $isManager ? 'Setujui (P2)' : 'Setujui') }}
                                    </button>
                                    <button type="submit" name="status" value="revision" class="h-9 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                                        Revisi
                                    </button>
                                </form>
                            @endif

                            @if($canStudentEditLogbook)
                                <form x-show="editing"
                                      x-cloak
                                      action="{{ route('mbkm.logbooks.update', $log) }}"
                                      method="POST"
                                      class="mt-2 p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-3">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal *</label>
                                            <input type="date" name="log_date" value="{{ $log->log_date->format('Y-m-d') }}" required class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai</label>
                                            <input type="time" name="start_time" x-model="startTime" @input="calcDuration()" @change="calcDuration()" class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai</label>
                                            <input type="time" name="end_time" x-model="endTime" @input="calcDuration()" @change="calcDuration()" class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Durasi Jam</label>
                                            <input type="number" name="hours" x-model="duration" step="0.01" min="0.25" max="24" readonly class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 px-2.5 tabular-nums">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Minggu Ke-</label>
                                            <input type="number" name="week_number" value="{{ $log->week_number }}" min="1" max="52" class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-2.5">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Penjelasan Kegiatan *</label>
                                        <textarea name="activity_summary" rows="2" required class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-2.5">{{ $log->activity_summary }}</textarea>
                                    </div>
                                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Bukti / Output Google Drive (Opsional)</label>
                                            <input type="url" name="attachment_url" value="{{ preg_match('#^https?://#i', (string) $log->attachment_path) ? $log->attachment_path : '' }}" placeholder="https://drive.google.com/..." class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                        </div>
                                        <div class="flex items-center justify-end gap-2 shrink-0">
                                            <button type="button" @click="editing = false" class="h-9 px-3.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                                Batal
                                            </button>
                                            <button type="submit" class="h-9 px-4 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-xs cursor-pointer">
                                                Simpan Perbaikan
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada catatan logbook kegiatan.</div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Tab 3: Final Report & Evaluation --}}
        <section x-show="tab === 'evaluation'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Dokumen Laporan Akhir &amp; Luaran MBKM (Link Google Drive)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Pastikan akses tautan Google Drive diatur agar dapat dilihat oleh dosen pembimbing &amp; kaprodi.</p>
                </div>

                @if($user->role === 'mahasiswa')
                    <form action="{{ route('mbkm.registrations.final-submission', $registration) }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">1. Laporan Akhir MBKM Final (Link Google Drive)</label>
                            <input type="url" name="final_report_url"
                                   value="{{ old('final_report_url', preg_match('#^https?://#i', (string) $registration->final_report_path) ? $registration->final_report_path : '') }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">2. Video Dokumentasi (Link Google Drive)</label>
                            <input type="url" name="video_doc_url"
                                   value="{{ old('video_doc_url', $registration->video_doc_url) }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">3. Foto Dokumentasi (Link Google Drive)</label>
                            <input type="url" name="photo_doc_url"
                                   value="{{ old('photo_doc_url', $registration->photo_doc_url) }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        @if($registration->program_type === 'studi_independen')
                            <div>
                                <label class="block text-xs font-semibold text-orange-700 dark:text-orange-300 mb-1">4. Aplikasi / Prototype (Khusus Studi / Proyek Independen — Link Google Drive)</label>
                                <input type="url" name="prototype_url"
                                       value="{{ old('prototype_url', $registration->prototype_url) }}"
                                       placeholder="https://drive.google.com/..."
                                       class="w-full h-10 rounded-xl border border-orange-200 dark:border-orange-800/60 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        @endif
                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Simpan Tautan Dokumen Akhir
                        </button>
                    </form>
                @endif

                @php
                    $finalDocs = [
                        ['label' => 'Laporan Akhir MBKM Final', 'val' => $registration->final_report_path],
                        ['label' => 'Video Dokumentasi', 'val' => $registration->video_doc_url],
                        ['label' => 'Foto Dokumentasi', 'val' => $registration->photo_doc_url],
                    ];
                    if ($registration->program_type === 'studi_independen') {
                        $finalDocs[] = ['label' => 'Aplikasi / Prototype', 'val' => $registration->prototype_url];
                    }
                @endphp

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Tautan Dokumen Akhir</p>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @foreach($finalDocs as $fDoc)
                            @php
                                $hasVal = ! empty($fDoc['val']);
                                $isUrl = $hasVal && preg_match('#^https?://#i', (string) $fDoc['val']);
                            @endphp
                            <div class="py-2 flex items-center justify-between gap-2">
                                <span class="font-medium text-slate-700 dark:text-slate-200">{{ $fDoc['label'] }}</span>
                                @if($hasVal)
                                    <a href="{{ $isUrl ? $fDoc['val'] : route('download.private', ['path' => $fDoc['val']]) }}"
                                       target="_blank" @if($isUrl) rel="noopener noreferrer" @endif
                                       class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 shrink-0">
                                        Buka Tautan &nearr;
                                    </a>
                                @else
                                    <span class="text-[11px] text-slate-400">Belum diisi</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @php
                $isP2Mitra = $registration->isSupervisor2Mitra();
                $canEditP1 = $isManager || (int) $registration->supervisor_id === (int) $user->id;
                $canEditP2 = $isManager || (int) $registration->supervisor2_id === (int) $user->id || (int) $registration->mitra_user_id === (int) $user->id;
                $mitraCriteriaMap = \App\Models\MbkmRegistration::MITRA_EVALUATION_CRITERIA;
                $savedMitraCriteria = is_array($registration->mitra_evaluation_criteria) ? $registration->mitra_evaluation_criteria : [];
            @endphp
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                            {{ $isP2Mitra ? 'Penilaian Dosen Pembimbing 1 & Pembimbing Lapangan (Mitra)' : 'Penilaian Dosen Pembimbing 1 & Pembimbing 2' }}
                        </h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Bobot penilaian gabungan 50% Pembimbing 1 dan 50% {{ $isP2Mitra ? 'Mitra (5 Kriteria)' : 'Pembimbing 2 (Dosen Prodi)' }}.
                        </p>
                    </div>
                    @if($isP2Mitra)
                        <a href="{{ route('mbkm.registrations.mitra-evaluation-pdf', $registration) }}" target="_blank"
                           class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            <span>Cetak Penilaian Mitra (PDF)</span>
                        </a>
                    @endif
                </div>

                {{-- Score Summary Strip --}}
                <div class="grid grid-cols-4 gap-2 p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 text-center text-xs">
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Nilai P1 (Dosen)</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ $registration->supervisor_score ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">{{ $isP2Mitra ? 'Nilai Mitra' : 'Nilai P2 (Dosen)' }}</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ $registration->mitra_score ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Nilai Akhir</p>
                        <p class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">{{ $registration->final_score !== null ? number_format($registration->final_score, 2) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Huruf</p>
                        <p class="font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $registration->final_grade ?? '-' }}</p>
                    </div>
                </div>

                @if(in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true))
                    <form action="{{ route('mbkm.registrations.evaluate', $registration) }}" method="POST" class="space-y-5">
                        @csrf

                        {{-- A. RUBRIK KHUSUS MITRA (5 KRITERIA + SARAN) --}}
                        @if($isP2Mitra && $canEditP2)
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden"
                                 x-data="{
                                     scores: {
                                         @foreach($mitraCriteriaMap as $k => $lbl)
                                             '{{ $k }}': @js(old('mitra_criteria.' . $k, $savedMitraCriteria[$k] ?? '')),
                                         @endforeach
                                     },
                                     get avgScore() {
                                         const vals = Object.values(this.scores).map(v => parseFloat(v)).filter(v => !isNaN(v) && v > 0);
                                         if (!vals.length) return '-';
                                         return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(2);
                                     }
                                 }">
                                <div class="px-4 py-3 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Form Penilaian Pembimbing Lapangan (Mitra)</h3>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Isi nilai skala 1–100 pada setiap kriteria penilaian di bawah ini.</p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-[11px] font-bold tabular-nums">
                                        Rata-rata: <span x-text="avgScore">-</span>
                                    </span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                        <thead class="bg-slate-50/60 dark:bg-slate-800/40 text-slate-500 dark:text-slate-400">
                                            <tr>
                                                <th class="px-4 py-2.5 text-center w-12 font-bold">No</th>
                                                <th class="px-4 py-2.5 text-left font-bold">Kriteria Penilaian</th>
                                                <th class="px-4 py-2.5 text-center w-40 font-bold">Nilai (1–100)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            @foreach($mitraCriteriaMap as $cKey => $cLabel)
                                                <tr>
                                                    <td class="px-4 py-2.5 text-center font-semibold text-slate-500 dark:text-slate-400">{{ $loop->iteration }}</td>
                                                    <td class="px-4 py-2.5 font-medium text-slate-800 dark:text-slate-100">{{ $cLabel }}</td>
                                                    <td class="px-4 py-2.5 text-center">
                                                        <input type="number" step="0.01" min="1" max="100"
                                                               name="mitra_criteria[{{ $cKey }}]"
                                                               x-model="scores['{{ $cKey }}']"
                                                               placeholder="1–100"
                                                               class="w-28 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-semibold tabular-nums px-2.5">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="p-4 bg-slate-50/50 dark:bg-slate-800/30 border-t border-slate-200 dark:border-slate-700">
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Saran dari Mitra</label>
                                    <textarea name="mitra_suggestion" rows="2" placeholder="Tuliskan saran atau masukan untuk mahasiswa/prodi..."
                                              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs p-3">{{ old('mitra_suggestion', $registration->mitra_suggestion) }}</textarea>
                                </div>
                            </div>
                        @elseif($isP2Mitra && ! empty($savedMitraCriteria))
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-4 bg-slate-50/50 dark:bg-slate-800/30 space-y-2 text-xs">
                                <div class="font-bold text-slate-800 dark:text-slate-100">Rincian Penilaian Mitra (Rata-rata: {{ $registration->mitra_score ?? '-' }})</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                    @foreach($mitraCriteriaMap as $cKey => $cLabel)
                                        <div class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700">
                                            <span class="text-slate-600 dark:text-slate-300">{{ $loop->iteration }}. {{ $cLabel }}</span>
                                            <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $savedMitraCriteria[$cKey] ?? '-' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                @if($registration->mitra_suggestion)
                                    <p class="text-slate-600 dark:text-slate-300 pt-1"><strong>Saran Mitra:</strong> {{ $registration->mitra_suggestion }}</p>
                                @endif
                            </div>
                        @endif

                        {{-- B. PENILAIAN DOSEN PRODI BERDASARKAN MATA KULIAH KONVERSI --}}
                        @if($canEditP1 || ($canEditP2 && ! $isP2Mitra))
                            @if($registration->conversions->isNotEmpty())
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                                    <div class="px-4 py-3 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Penilaian Dosen Prodi per Mata Kuliah Konversi</h3>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                Nilai Akhir tiap MK otomatis dihitung 50% P1 + 50% {{ $isP2Mitra ? 'Mitra' : 'P2' }}.
                                                @if($isManager) Kaprodi/Admin dapat menyesuaikan nilai akhir tiap MK secara manual. @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                            <thead class="bg-slate-50/60 dark:bg-slate-800/40 text-slate-500 dark:text-slate-400">
                                                <tr>
                                                    <th class="px-4 py-2.5 text-left font-bold">Mata Kuliah Konversi</th>
                                                    <th class="px-3 py-2.5 text-center font-bold w-16">SKS</th>
                                                    <th class="px-3 py-2.5 text-center font-bold w-32">Nilai P1 (50%)</th>
                                                    <th class="px-3 py-2.5 text-center font-bold w-32">{{ $isP2Mitra ? 'Nilai Mitra (50%)' : 'Nilai P2 (50%)' }}</th>
                                                    <th class="px-4 py-2.5 text-center font-bold w-36">Nilai Akhir MK</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                @foreach($registration->conversions as $conv)
                                                    <tr>
                                                        <td class="px-4 py-2.5">
                                                            <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $conv->course_code }}</span>
                                                            <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $conv->course_name }}</div>
                                                        </td>
                                                        <td class="px-3 py-2.5 text-center tabular-nums">{{ $conv->sks }}</td>
                                                        <td class="px-3 py-2.5 text-center">
                                                            @if($canEditP1)
                                                                <input type="number" step="0.01" min="0" max="100"
                                                                       name="conversion_p1[{{ $conv->id }}]"
                                                                       value="{{ old('conversion_p1.' . $conv->id, $conv->supervisor1_score) }}"
                                                                       placeholder="0–100"
                                                                       class="w-24 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-semibold tabular-nums px-2">
                                                            @else
                                                                <span class="font-semibold tabular-nums">{{ $conv->supervisor1_score ?? '-' }}</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-3 py-2.5 text-center">
                                                            @if(! $isP2Mitra && $canEditP2)
                                                                <input type="number" step="0.01" min="0" max="100"
                                                                       name="conversion_p2[{{ $conv->id }}]"
                                                                       value="{{ old('conversion_p2.' . $conv->id, $conv->supervisor2_score) }}"
                                                                       placeholder="0–100"
                                                                       class="w-24 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-semibold tabular-nums px-2">
                                                            @elseif($isP2Mitra)
                                                                <span class="font-semibold text-blue-700 dark:text-blue-300 tabular-nums">{{ $registration->mitra_score ?? '-' }}</span>
                                                            @else
                                                                <span class="font-semibold tabular-nums">{{ $conv->supervisor2_score ?? '-' }}</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-4 py-2.5 text-center">
                                                            @if($isManager)
                                                                <div class="inline-flex items-center gap-1.5">
                                                                    <input type="number" step="0.01" min="0" max="100"
                                                                           name="conversion_final[{{ $conv->id }}]"
                                                                           value="{{ old('conversion_final.' . $conv->id, $conv->numeric_score) }}"
                                                                           title="Kosongkan untuk hitung otomatis 50%+50%, atau isi untuk penyesuaian Kaprodi"
                                                                           class="w-20 h-9 rounded-lg border border-orange-200 dark:border-orange-800/60 bg-orange-50/40 dark:bg-orange-950/20 text-xs text-center font-bold tabular-nums px-2">
                                                                    <span class="font-bold text-emerald-700 dark:text-emerald-300">{{ $conv->grade_letter ?? '-' }}</span>
                                                                </div>
                                                            @else
                                                                <span class="font-bold text-emerald-700 dark:text-emerald-300 tabular-nums">
                                                                    {{ $conv->numeric_score !== null ? number_format($conv->numeric_score, 2) : '-' }} ({{ $conv->grade_letter ?? '-' }})
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    @if($canEditP1)
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai Pembimbing 1 (0–100)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="supervisor_score" value="{{ old('supervisor_score', $registration->supervisor_score) }}"
                                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                                        </div>
                                    @endif
                                    @if(! $isP2Mitra && $canEditP2)
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai Pembimbing 2 (0–100)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="mitra_score" value="{{ old('mitra_score', $registration->mitra_score) }}"
                                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Evaluasi</label>
                            <textarea name="evaluation_notes" rows="2" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs p-3">{{ old('evaluation_notes', $registration->evaluation_notes) }}</textarea>
                        </div>
                        @if($isManager)
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" name="mark_completed" value="1" @checked($registration->status === \App\Models\MbkmRegistration::STATUS_COMPLETED) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                <span>Tandai Kegiatan Selesai</span>
                            </label>
                        @endif
                        <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Simpan Penilaian
                        </button>
                    </form>
                @else
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Nilai Akhir Anda: <strong>{{ $registration->final_score ?? '-' }} ({{ $registration->final_grade ?? '-' }})</strong>
                        @if($registration->evaluation_notes)
                            <span class="block mt-1.5 text-slate-500 dark:text-slate-400">Catatan evaluasi: {{ $registration->evaluation_notes }}</span>
                        @endif
                    </p>
                @endif
            </div>
        </section>

        {{-- Tab 4: Course Conversions --}}
        <section x-show="tab === 'conversions'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Mata Kuliah Konversi SKS</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Total {{ $registration->conversions->count() }} mata kuliah &middot; {{ $totalConvertedSks }} SKS diakui</p>
                </div>
                @if($isManager)
                    <a href="{{ route('mbkm.registrations.conversion-pdf', $registration) }}" target="_blank"
                       class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 w-fit">
                        <span>Cetak Lembar Konversi PDF</span>
                    </a>
                @endif
            </div>

            @if($isManager)
                <div class="px-5 py-4 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                    <form action="{{ route('mbkm.conversions.store', $registration) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-6 gap-3">
                        @csrf
                        <input type="text" name="course_code" required placeholder="Kode MK (cth: IF701)" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <input type="text" name="course_name" required placeholder="Nama Mata Kuliah" class="sm:col-span-2 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <input type="number" name="sks" min="1" max="24" value="3" required placeholder="SKS" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <input type="number" step="0.01" min="0" max="100" name="numeric_score" value="{{ $registration->final_score }}" placeholder="Nilai (0-100)" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <button type="submit" class="h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            + Tambah MK
                        </button>
                    </form>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Kode MK</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Mata Kuliah</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">SKS</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">P1</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">{{ $isP2Mitra ? 'Mitra' : 'P2' }}</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Nilai Akhir</th>
                            @if($isManager)
                                <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($registration->conversions as $conv)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-5 py-3 font-mono text-slate-700 dark:text-slate-200">{{ $conv->course_code }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $conv->course_name }}</td>
                                <td class="px-4 py-3 text-center tabular-nums">{{ $conv->sks }}</td>
                                <td class="px-4 py-3 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $conv->supervisor1_score ?? '-' }}</td>
                                <td class="px-4 py-3 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $isP2Mitra ? ($registration->mitra_score ?? '-') : ($conv->supervisor2_score ?? '-') }}</td>
                                <td class="px-4 py-3 text-center font-bold tabular-nums">
                                    @if($isManager)
                                        <form action="{{ route('mbkm.conversions.update', $conv) }}" method="POST" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            @method('PUT')
                                            <input type="number" step="0.01" min="0" max="100" name="numeric_score" value="{{ $conv->numeric_score }}"
                                                   class="w-20 h-8 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-bold tabular-nums px-1.5">
                                            <span class="text-emerald-700 dark:text-emerald-300">({{ $conv->grade_letter ?? '-' }})</span>
                                            <button type="submit" class="h-8 px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold cursor-pointer">
                                                Simpan
                                            </button>
                                        </form>
                                    @else
                                        {{ $conv->numeric_score ?? '-' }} ({{ $conv->grade_letter ?? '-' }})
                                    @endif
                                </td>
                                @if($isManager)
                                    <td class="px-5 py-3 text-right">
                                        <form action="{{ route('mbkm.conversions.destroy', $conv) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isManager ? 7 : 6 }}" class="px-6 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada mata kuliah konversi SKS.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($registration->conversions->isNotEmpty())
                        <tfoot class="bg-slate-50/70 dark:bg-slate-800/50 border-t border-slate-200 dark:border-slate-700">
                            <tr>
                                <td colspan="2" class="px-5 py-3 font-bold text-slate-700 dark:text-slate-200 text-right">Total SKS Diakui</td>
                                <td class="px-4 py-3 text-center font-bold text-blue-600 dark:text-blue-400 tabular-nums">{{ $totalConvertedSks }}</td>
                                <td colspan="{{ $isManager ? 4 : 3 }}"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

        {{-- Tab: Attendances --}}
        <section x-show="tab === 'attendances'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Riwayat Absensi Peserta MBKM</h2>
                        @if($isManager)
                            @php $usesGeo = $registration->usesGeofenceAttendance(); @endphp
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $usesGeo ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $usesGeo ? 'bg-blue-500' : 'bg-emerald-500' }}"></span>
                                <span>{{ $usesGeo ? 'Lokasi Mitra (Geofence)' : 'Fleksibel (Anywhere)' }}</span>
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Total {{ $registration->attendances->count() }} hari tercatat.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($isManager)
                        <form action="{{ route('mbkm.attendance.sync-logbooks', $registration) }}" method="POST" class="inline"
                              data-confirm="Tarik riwayat logbook yang belum memiliki absensi ke daftar hadir?"
                              data-confirm-title="Tarik dari Logbook"
                              data-confirm-type="warning"
                              data-confirm-button="Ya, Tarik">
                            @csrf
                            <button type="submit" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                <span>Tarik dari Logbook</span>
                            </button>
                        </form>
                        <form action="{{ route('mbkm.attendance.mode', $registration) }}" method="POST" class="inline-flex items-center gap-1.5">
                            @csrf
                            <select name="attendance_mode" onchange="this.form.submit()" class="h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold px-3">
                                <option value="auto" @selected(($registration->attendance_mode ?? 'auto') === 'auto')>Mode: Otomatis ({{ $registration->usesGeofenceAttendance() ? 'Geofence' : 'Fleksibel' }})</option>
                                <option value="geofence" @selected($registration->attendance_mode === 'geofence')>Mode: Wajib Lokasi Mitra</option>
                                <option value="flexible" @selected($registration->attendance_mode === 'flexible')>Mode: Fleksibel (Anywhere)</option>
                            </select>
                        </form>
                    @endif
                    <a href="{{ route('mbkm.registrations.attendance-pdf', $registration) }}" target="_blank"
                       class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        <span>Cetak Daftar Hadir (PDF)</span>
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Tanggal</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Status</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">{{ $registration->usesGeofenceAttendance() ? 'Masuk' : 'Mulai' }} &ndash; {{ $registration->usesGeofenceAttendance() ? 'Pulang' : 'Selesai' }}</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Lokasi / Jarak</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Verifikasi</th>
                            @if(in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true))
                                <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($registration->attendances as $att)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ $att->attendance_date?->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3"><x-status-badge :type="$att->status_badge['type']" :label="$att->status_badge['label']" /></td>
                                <td class="px-4 py-3 text-center tabular-nums whitespace-nowrap">
                                    {{ $att->check_in_at?->format('H:i') ?? '-' }} &ndash; {{ $att->check_out_at?->format('H:i') ?? '-' }}
                                    @if($att->work_hours !== null)
                                        <span class="text-slate-500 dark:text-slate-400">({{ number_format($att->work_hours, 2) }} j)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                    <div>{{ $att->check_in_location_note ?: ($att->notes ?: '-') }}</div>
                                    @if($att->check_in_distance_m !== null || ($att->check_in_lat !== null && $att->check_in_lng !== null))
                                        <button type="button"
                                                x-on:click="$dispatch('open-location-preview', {
                                                    title: @js('Lokasi Absensi — ' . ($registration->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_location_note ? ' · ' . $att->check_in_location_note : '')),
                                                    partnerName: @js($registration->partner?->name ?? $registration->partner_name ?? 'Lokasi Mitra'),
                                                    partnerLat: @js($registration->partner?->latitude),
                                                    partnerLng: @js($registration->partner?->longitude),
                                                    partnerRadius: @js($registration->partner?->geofence_radius_m ?? 200),
                                                    checkInLat: @js($att->check_in_lat),
                                                    checkInLng: @js($att->check_in_lng),
                                                    checkInTime: @js($att->check_in_at?->format('H:i')),
                                                    checkInDistance: @js($att->check_in_distance_m),
                                                    checkOutLat: @js($att->check_out_lat),
                                                    checkOutLng: @js($att->check_out_lng),
                                                    checkOutTime: @js($att->check_out_at?->format('H:i')),
                                                    photoUrl: @js($att->check_in_photo_path ? route('mbkm.attendance.file', [$att, 'check-in']) : ''),
                                                })"
                                                class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 hover:underline inline-flex items-center gap-1 cursor-pointer mr-2">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            <span>{{ $att->check_in_distance_m !== null ? 'Jarak: ' . number_format($att->check_in_distance_m) . ' m' : 'Lihat Lokasi' }}</span>
                                        </button>
                                    @endif
                                    @if($att->check_in_photo_path)
                                        <button type="button"
                                                @click="$dispatch('open-photo-preview', {
                                                    url: @js(route('mbkm.attendance.file', [$att, 'check-in'])),
                                                    title: @js('Foto Kehadiran — ' . ($registration->student?->name ?? 'Mahasiswa')),
                                                    subtitle: @js(($att->attendance_date?->translatedFormat('d M Y') ?? '-') . ($att->check_in_distance_m !== null ? ' · Jarak ' . number_format($att->check_in_distance_m) . ' m' : '') . ($att->check_in_location_note ? ' · ' . $att->check_in_location_note : ''))
                                                })"
                                                class="text-[11px] font-semibold text-orange-600 hover:text-orange-700 hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            <span>Lihat Foto</span>
                                        </button>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center"><x-status-badge :type="$att->verification_badge['type']" :label="$att->verification_badge['label']" /></td>
                                @if(in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true))
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if($att->verification_status === 'pending')
                                                <form action="{{ route('mbkm.attendance.verify', $att) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="verification_status" value="approved">
                                                    <button type="submit" class="h-7 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer">Setujui</button>
                                                </form>
                                                <form action="{{ route('mbkm.attendance.verify', $att) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="verification_status" value="rejected">
                                                    <button type="submit" class="h-7 px-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Tolak</button>
                                                </form>
                                            @elseif(! $isManager)
                                                <span class="text-[11px] text-slate-400">&mdash;</span>
                                            @endif
                                            @if($isManager)
                                                <form action="{{ route('mbkm.attendance.destroy', $att) }}" method="POST" class="inline"
                                                      data-confirm="Hapus catatan absensi ini secara permanen?"
                                                      data-confirm-title="Hapus Absensi"
                                                      data-confirm-type="danger"
                                                      data-confirm-button="Ya, Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Hapus absensi"
                                                            class="h-7 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-[11px] font-semibold inline-flex items-center gap-1 cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada catatan absensi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if($isManager)
            <div x-show="importLogbookModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="importLogbookModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Logbook dari Excel / Word</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Mendukung berkas Excel (.xlsx, .xls, .csv) dan tabel pada Word (.docx).</p>
                        </div>
                        <button type="button" @click="importLogbookModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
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
