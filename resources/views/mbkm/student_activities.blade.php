<x-app-layout>
    @php
        $totalHours = (float) ($studentTotals['total_hours'] ?? 0);
        $totalSks = (int) ($studentTotals['total_sks'] ?? 0);
        $hasActiveFilter = $filters['period_id'] !== '' || $filters['status'] !== '';
        $statusTabs = [
            '' => 'Semua',
            \App\Models\MbkmRegistration::STATUS_APPROVED => 'Aktif Berjalan',
            \App\Models\MbkmRegistration::STATUS_PENDING => 'Menunggu Verifikasi',
            \App\Models\MbkmRegistration::STATUS_COMPLETED => 'Selesai',
        ];
    @endphp

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Dashboard MBKM', 'route' => route('mbkm.index')],
                    ['label' => 'Kegiatan MBKM Saya', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Kegiatan MBKM Saya</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Portofolio perjalanan program 8 BKP MBKM &amp; Kerja Praktik, progres logbook, nilai pembimbing, dan pengakuan SKS Anda.
                </p>
            </div>

            <a href="{{ route('mbkm.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors shrink-0">
                <span>&larr; Dashboard MBKM</span>
            </a>
        </div>
    </x-slot>

    <div class="w-full space-y-6">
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

        {{-- Personal Portfolio Summary Bar --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="grid grid-cols-3 divide-x divide-slate-200 dark:divide-slate-800 flex-1">
                    <div class="pr-4">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Program Diikuti</p>
                        <p class="text-xl font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ number_format($stats['total']) }}</p>
                    </div>
                    <div class="px-4">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Jam Logbook</p>
                        <p class="text-xl font-bold text-blue-600 dark:text-blue-400 tabular-nums mt-0.5">{{ number_format($totalHours, 1) }} <span class="text-xs font-normal text-slate-500">jam</span></p>
                    </div>
                    <div class="pl-4">
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total SKS Diakui</p>
                        <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">{{ number_format($totalSks) }} <span class="text-xs font-normal text-slate-500">SKS</span></p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    @if(! ($hasActiveSemesterRegistration ?? false))
                        <a href="{{ route('mbkm.create') }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            <span>Daftar Program Baru</span>
                        </a>
                    @else
                        <span class="h-10 px-4 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span>Terdaftar di Semester Berjalan</span>
                        </span>
                    @endif
                </div>
            </div>
        </section>

        {{-- Compact Filter Pills & Period Selector --}}
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @foreach($statusTabs as $statusCode => $statusLabel)
                    @php
                        $isSelected = $filters['status'] === $statusCode;
                        $tabUrl = route('mbkm.students.index', array_filter([
                            'period_id' => $filters['period_id'],
                            'status' => $statusCode,
                        ], fn ($v) => $v !== ''));
                    @endphp
                    <a href="{{ $tabUrl }}"
                       class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center transition-colors {{ $isSelected ? 'bg-orange-600 text-white shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700' }}">
                        {{ $statusLabel }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('mbkm.students.index') }}" class="flex items-center gap-2">
                @if($filters['status'] !== '')
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                @endif
                <select name="period_id" onchange="this.form.submit()"
                        class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>

                @if($hasActiveFilter)
                    <a href="{{ route('mbkm.students.index') }}" class="h-10 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Reset
                    </a>
                @endif
            </form>
        </section>

        {{-- Rich Activity Portfolio Cards --}}
        <section class="space-y-4">
            @forelse($registrations as $reg)
                @php
                    $badge = $reg->status_badge;
                    $borderAccent = match ($reg->status) {
                        \App\Models\MbkmRegistration::STATUS_APPROVED => 'border-l-blue-600',
                        \App\Models\MbkmRegistration::STATUS_COMPLETED => 'border-l-emerald-600',
                        \App\Models\MbkmRegistration::STATUS_REJECTED => 'border-l-rose-500',
                        default => 'border-l-amber-500',
                    };
                    $docs = [
                        ['label' => 'LoA', 'ok' => ! empty($reg->loa_path)],
                        ['label' => 'CV', 'ok' => ! empty($reg->cv_path)],
                        ['label' => 'Kesanggupan', 'ok' => ! empty($reg->commitment_letter_path)],
                        ['label' => 'Laporan Akhir', 'ok' => ! empty($reg->final_report_path)],
                    ];
                @endphp

                <article class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 {{ $borderAccent }} rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    {{-- Card Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                                {{ $reg->program_label }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                {{ $reg->academicPeriod?->name ?? '-' }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $reg->start_date->format('d M Y') }} &ndash; {{ $reg->end_date->format('d M Y') }}
                            </span>
                        </div>

                        <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                    </div>

                    {{-- Card Body (12-col Split) --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        {{-- Left: Activity & Supervisors (7 cols) --}}
                        <div class="lg:col-span-7 space-y-3">
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100">{{ $reg->activity_title }}</h2>
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-0.5">
                                    {{ $reg->partner_name }}{{ $reg->partner_location ? ' · ' . $reg->partner_location : '' }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70">
                                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 1 (Dosen Prodi)</p>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}</p>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70">
                                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 2 (Dosen/Mitra)</p>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ $reg->second_supervisor_name !== '-' ? $reg->second_supervisor_name : 'Belum ditetapkan' }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mr-1">Kelengkapan Berkas:</span>
                                @foreach($docs as $doc)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $doc['ok'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700' }}">
                                        @if($doc['ok'])
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                        @endif
                                        {{ $doc['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        {{-- Right: Achievement Panel (5 cols) --}}
                        <div class="lg:col-span-5 p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 grid grid-cols-3 gap-3 items-center">
                            <div>
                                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Logbook</p>
                                <p class="text-base font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">
                                    {{ (int) ($reg->approved_logbooks_count ?? 0) }}<span class="text-xs font-normal text-slate-500">/{{ (int) $reg->logbooks_count }}</span>
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format((float) ($reg->total_hours ?? 0), 1) }} jam</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Konversi</p>
                                <p class="text-base font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ (int) ($reg->total_sks ?? 0) }} <span class="text-xs font-normal text-slate-500">SKS</span></p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Diakui</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Nilai Akhir</p>
                                <p class="text-base font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">
                                    @if($reg->final_score !== null)
                                        {{ number_format($reg->final_score, 1) }} ({{ $reg->final_grade }})
                                    @else
                                        -
                                    @endif
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">P1: {{ $reg->supervisor_score ?? '-' }} &middot; P2: {{ $reg->mitra_score ?? '-' }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Card Footer Actions --}}
                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2.5">
                        <a href="{{ route('mbkm.registrations.show', $reg) }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                            <span>Buka Workspace &amp; Logbook &rarr;</span>
                        </a>

                        <div class="flex flex-wrap items-center gap-2">
                            @if((int) ($reg->total_sks ?? 0) > 0)
                                <a href="{{ route('mbkm.registrations.conversion-pdf', $reg) }}" target="_blank"
                                   class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                    <span>Cetak Konversi SKS (PDF)</span>
                                </a>
                            @endif
                            @if($reg->external_docs_url)
                                <a href="{{ $reg->external_docs_url }}" target="_blank" rel="noopener noreferrer"
                                   class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                    <span>Berkas Drive</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center space-y-3 shadow-sm">
                    <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 inline-flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                    </span>
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Belum Ada Kegiatan MBKM</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        @if($hasActiveFilter)
                            Tidak ada kegiatan MBKM yang sesuai dengan filter status atau periode yang dipilih.
                        @else
                            Anda belum memiliki pengajuan program MBKM atau Kerja Praktik. Mulai ajukan program pertama Anda sekarang.
                        @endif
                    </p>
                    @if(! ($hasActiveSemesterRegistration ?? false) && ! $hasActiveFilter)
                        <div class="pt-1">
                            <a href="{{ route('mbkm.create') }}"
                               class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5">
                                <span>Daftar Program MBKM</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endforelse
        </section>

        @if($registrations->hasPages())
            <div class="pt-2">
                {{ $registrations->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
