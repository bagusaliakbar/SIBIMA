<x-app-layout>
    <x-slot name="header">
        <div class="w-full">
            <x-breadcrumb :items="[
                ['label' => 'Portal Modul', 'route' => route('portal.index')],
                ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                ['label' => 'Grafik Perwalian', 'route' => null],
            ]" />

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                        Grafik &amp; Analitik Perwalian
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Visualisasi menyeluruh capaian perwalian, KRS, kehadiran, beban Dosen PA, performa IPK/SKS, dan Early Warning System.
                    </p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('perwalian.monitoring.index', ['period_id' => $filters['period_id']]) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors inline-flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Rekap &amp; EWS</span>
                    </a>

                    <button type="button" onclick="downloadAllPerwalianChartsPng()"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm transition-colors inline-flex items-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Unduh Semua PNG</span>
                    </button>
                </div>
            </div>
        </div>
    </x-slot>

    @php
        $hasActiveFilter = $filters['study_program'] !== '' || $filters['entry_year'] !== '' || $filters['advisor_id'] !== '';
    @endphp

    <div class="space-y-6 pb-12">
        {{-- Filter Toolbar --}}
        <section class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Filter Data Analitik</h2>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    Periode Aktif: <strong class="text-slate-700 dark:text-slate-200">{{ $selectedPeriod?->name ?? 'Semua Periode' }}</strong>
                </span>
            </div>

            <div class="px-5 py-4 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('perwalian.analytics.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <div class="w-full sm:w-52">
                        <select name="period_id" aria-label="Filter Periode Akademik"
                                class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                            @foreach($periods as $period)
                                <option value="{{ $period->id }}" @selected((string) $filters['period_id'] === (string) $period->id)>
                                    {{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-48">
                        <select name="study_program" aria-label="Filter Program Studi"
                                class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                            <option value="">Semua Program Studi</option>
                            @foreach($studyPrograms as $prodi)
                                <option value="{{ $prodi }}" @selected($filters['study_program'] === $prodi)>{{ $prodi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-40">
                        <select name="entry_year" aria-label="Filter Angkatan"
                                class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                            <option value="">Semua Angkatan</option>
                            @foreach($entryYears as $year)
                                <option value="{{ $year }}" @selected($filters['entry_year'] === (string) $year)>Angkatan {{ $year }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-56">
                        <select name="advisor_id" aria-label="Filter Dosen PA"
                                class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                            <option value="">Semua Dosen PA</option>
                            @foreach($advisors as $advisor)
                                <option value="{{ $advisor->id }}" @selected($filters['advisor_id'] === (string) $advisor->id)>{{ $advisor->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                        <span>Terapkan</span>
                    </button>

                    @if($hasActiveFilter)
                        <a href="{{ route('perwalian.analytics.index', ['period_id' => $filters['period_id']]) }}"
                           class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>
        </section>

        {{-- 6 KPI Cards --}}
        <section class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa Aktif</span>
                <p class="mt-1.5 text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ number_format($kpis['total_students']) }}</p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">{{ number_format($kpis['assigned_students']) }} punya Dosen PA</p>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sudah Perwalian</span>
                <p class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($kpis['completed_advising']) }}</p>
                <p class="mt-1 text-[11px] text-emerald-700 dark:text-emerald-400 font-medium tabular-nums">{{ $kpis['advising_rate'] }}% tercapai</p>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sudah Isi KRS</span>
                <p class="mt-1.5 text-2xl font-bold text-blue-600 dark:text-blue-400 tabular-nums">{{ number_format($kpis['krs_submitted']) }}</p>
                <p class="mt-1 text-[11px] text-blue-700 dark:text-blue-400 font-medium tabular-nums">{{ $kpis['krs_rate'] }}% sinkron Feeder</p>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kehadiran Hadir</span>
                <p class="mt-1.5 text-2xl font-bold text-orange-600 dark:text-orange-400 tabular-nums">{{ number_format($kpis['attendance_hadir']) }}</p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $kpis['attendance_rate'] }}% hadir tatap muka</p>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rata-rata IPK</span>
                <p class="mt-1.5 text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $kpis['avg_ipk'] !== null ? number_format($kpis['avg_ipk'], 2) : '-' }}</p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">IPS: {{ $kpis['avg_ips'] !== null ? number_format($kpis['avg_ips'], 2) : '-' }}</p>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Risiko EWS</span>
                <p class="mt-1.5 text-2xl font-bold text-rose-600 dark:text-rose-400 tabular-nums">{{ number_format($kpis['ews_at_risk']) }}</p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Mahasiswa perlu atensi</p>
            </div>
        </section>

        {{-- Row 1: 3 Doughnut Charts --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @foreach([
                ['id' => 'chartAdvisingStatus', 'title' => 'Status Perwalian Semester', 'subtitle' => 'Proporsi mahasiswa sudah vs belum perwalian wajib', 'file' => 'status-perwalian'],
                ['id' => 'chartKrsStatus', 'title' => 'Status Pengisian KRS', 'subtitle' => 'Distribusi pengisian KRS dari Neo Feeder', 'file' => 'status-krs'],
                ['id' => 'chartAttendance', 'title' => 'Rekap Kehadiran Perwalian', 'subtitle' => 'Hadir, izin, tidak hadir, dan belum diabsen', 'file' => 'kehadiran-perwalian'],
            ] as $card)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5 flex flex-col">
                    <div class="flex items-start justify-between gap-2 mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $card['title'] }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $card['subtitle'] }}</p>
                        </div>
                        <button type="button" onclick="downloadChartPng('{{ $card['id'] }}', '{{ $card['file'] }}')"
                                class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                                title="Unduh grafik PNG">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        </button>
                    </div>
                    <div class="relative h-64 w-full">
                        <canvas id="{{ $card['id'] }}"></canvas>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Row 2: Multi-Period Trend (Full Width) --}}
        <section class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <div class="flex items-start justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tren Perwalian, KRS &amp; Rata-rata IPK Lintas Semester</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Perbandingan capaian mahasiswa dan tren rata-rata IPK pada hingga 6 periode akademik terakhir.</p>
                </div>
                <button type="button" onclick="downloadChartPng('chartMultiPeriodTrend', 'tren-lintas-semester')"
                        class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                        title="Unduh grafik PNG">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                </button>
            </div>
            <div class="relative h-72 w-full">
                <canvas id="chartMultiPeriodTrend"></canvas>
            </div>
        </section>

        {{-- Row 3: Cohort Progress & Advisor Workload --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Capaian Perwalian per Angkatan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Jumlah mahasiswa sudah dan belum perwalian berdasarkan tahun angkatan.</p>
                    </div>
                    <button type="button" onclick="downloadChartPng('chartCohortProgress', 'perwalian-per-angkatan')"
                            class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                            title="Unduh grafik PNG">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    </button>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="chartCohortProgress"></canvas>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Beban &amp; Capaian per Dosen PA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Top 15 Dosen PA berdasarkan jumlah mahasiswa bimbingan dan progres perwalian.</p>
                    </div>
                    <button type="button" onclick="downloadChartPng('chartAdvisorWorkload', 'beban-dosen-pa')"
                            class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                            title="Unduh grafik PNG">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    </button>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="chartAdvisorWorkload"></canvas>
                </div>
            </div>
        </section>

        {{-- Row 4: IPK Distribution & SKS Load --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran Rentang IPK Mahasiswa</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Distribusi indeks prestasi kumulatif mahasiswa pada periode terpilih.</p>
                    </div>
                    <button type="button" onclick="downloadChartPng('chartIpkDistribution', 'sebaran-ipk')"
                            class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                            title="Unduh grafik PNG">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    </button>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="chartIpkDistribution"></canvas>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Distribusi Beban SKS KRS</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Kelompok jumlah SKS yang diambil mahasiswa pada periode terpilih.</p>
                    </div>
                    <button type="button" onclick="downloadChartPng('chartSksDistribution', 'distribusi-sks')"
                            class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                            title="Unduh grafik PNG">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    </button>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="chartSksDistribution"></canvas>
                </div>
            </div>
        </section>

        {{-- Row 5: EWS Risk Profile & Session Breakdown --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Profil Indikator Risiko Early Warning System (EWS)</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Rincian pemicu peringatan dini akademik yang perlu ditindaklanjuti Dosen PA &amp; Kaprodi.</p>
                    </div>
                    <button type="button" onclick="downloadChartPng('chartEwsBreakdown', 'profil-risiko-ews')"
                            class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                            title="Unduh grafik PNG">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    </button>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="chartEwsBreakdown"></canvas>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5 flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Ringkasan Sesi Konsultasi</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Total catatan sesi perwalian pada periode terpilih berdasarkan jenisnya.</p>

                    <div class="space-y-3">
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700/80 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Perwalian Semester (Wajib)</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 tabular-nums">
                                {{ number_format($kpis['session_counts']['mandatory']) }}
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700/80 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Konsultasi Tambahan</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 tabular-nums">
                                {{ number_format($kpis['session_counts']['consultation']) }}
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700/80 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Total Sesi Tercatat</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums">
                                {{ number_format($kpis['session_counts']['total']) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                    <span class="text-slate-500 dark:text-slate-400">Belum punya Dosen PA</span>
                    <a href="{{ route('perwalian.assignments.index') }}" class="font-bold text-orange-600 dark:text-orange-400 hover:underline tabular-nums">
                        {{ number_format(max(0, $kpis['total_students'] - $kpis['assigned_students'])) }} mahasiswa &rarr;
                    </a>
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <script src="{{ asset('assets/vendor/chartjs/chartjs-plugin-datalabels.min.js') }}"></script>
        <x-chart-animations />
        <script>
            window.perwalianCharts = {};

            function getPerwalianChartTheme(isDark) {
                return {
                    textColor: isDark ? '#94a3b8' : '#64748b',
                    gridColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)',
                    tooltipBg: isDark ? '#0f172a' : '#1e293b',
                };
            }

            function downloadChartPng(canvasId, filename) {
                const canvas = document.getElementById(canvasId);
                if (!canvas) return;
                const tmp = document.createElement('canvas');
                tmp.width = canvas.width;
                tmp.height = canvas.height;
                const ctx = tmp.getContext('2d');
                ctx.fillStyle = document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff';
                ctx.fillRect(0, 0, tmp.width, tmp.height);
                ctx.drawImage(canvas, 0, 0);
                const link = document.createElement('a');
                link.download = `sibima-perwalian-${filename}.png`;
                link.href = tmp.toDataURL('image/png', 1.0);
                link.click();
            }

            function downloadAllPerwalianChartsPng() {
                const list = [
                    ['chartAdvisingStatus', 'status-perwalian'],
                    ['chartKrsStatus', 'status-krs'],
                    ['chartAttendance', 'kehadiran-perwalian'],
                    ['chartMultiPeriodTrend', 'tren-lintas-semester'],
                    ['chartCohortProgress', 'perwalian-per-angkatan'],
                    ['chartAdvisorWorkload', 'beban-dosen-pa'],
                    ['chartIpkDistribution', 'sebaran-ipk'],
                    ['chartSksDistribution', 'distribusi-sks'],
                    ['chartEwsBreakdown', 'profil-risiko-ews'],
                ];
                list.forEach(([id, name], idx) => {
                    setTimeout(() => downloadChartPng(id, name), idx * 180);
                });
            }

            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;
                if (typeof ChartDataLabels !== 'undefined') {
                    Chart.register(ChartDataLabels);
                }

                const data = @json($charts);
                let isDark = document.documentElement.classList.contains('dark');
                let theme = getPerwalianChartTheme(isDark);

                Chart.defaults.font.family = "'Inter', sans-serif";
                Chart.defaults.color = theme.textColor;

                const commonLegend = {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 14,
                        font: { size: 11, weight: '600' },
                        color: theme.textColor,
                    },
                };

                const commonDatalabels = {
                    color: '#ffffff',
                    font: { size: 10, weight: '700' },
                    textStrokeColor: 'rgba(0,0,0,0.35)',
                    textStrokeWidth: 2,
                    formatter: (val) => (val > 0 ? val : ''),
                    display: (ctx) => ctx.dataset.data[ctx.dataIndex] > 0,
                };

                // 1. Advising Status Doughnut
                window.perwalianCharts.advisingStatus = new Chart(document.getElementById('chartAdvisingStatus'), {
                    type: 'doughnut',
                    data: {
                        labels: data.advisingStatus.labels,
                        datasets: [{
                            data: data.advisingStatus.data,
                            backgroundColor: ['#10b981', '#f43f5e'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: { legend: commonLegend, datalabels: commonDatalabels },
                    },
                });

                // 2. KRS Status Doughnut
                window.perwalianCharts.krsStatus = new Chart(document.getElementById('chartKrsStatus'), {
                    type: 'doughnut',
                    data: {
                        labels: data.krsStatus.labels,
                        datasets: [{
                            data: data.krsStatus.data,
                            backgroundColor: ['#2563eb', '#f59e0b', '#94a3b8'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: { legend: commonLegend, datalabels: commonDatalabels },
                    },
                });

                // 3. Attendance Doughnut
                window.perwalianCharts.attendance = new Chart(document.getElementById('chartAttendance'), {
                    type: 'doughnut',
                    data: {
                        labels: data.attendanceDistribution.labels,
                        datasets: [{
                            data: data.attendanceDistribution.data,
                            backgroundColor: ['#10b981', '#3b82f6', '#ef4444', '#cbd5e1'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: { legend: commonLegend, datalabels: commonDatalabels },
                    },
                });

                // 4. Multi-Period Trend (Bar + Line)
                window.perwalianCharts.multiPeriodTrend = new Chart(document.getElementById('chartMultiPeriodTrend'), {
                    type: 'bar',
                    data: {
                        labels: data.multiPeriodTrend.labels,
                        datasets: [
                            {
                                label: 'Sudah Perwalian',
                                data: data.multiPeriodTrend.advising,
                                backgroundColor: '#ea580c',
                                borderRadius: 6,
                                yAxisID: 'y',
                            },
                            {
                                label: 'Sudah Isi KRS',
                                data: data.multiPeriodTrend.krs,
                                backgroundColor: '#2563eb',
                                borderRadius: 6,
                                yAxisID: 'y',
                            },
                            {
                                label: 'Rata-rata IPK',
                                data: data.multiPeriodTrend.avg_ipk,
                                type: 'line',
                                borderColor: '#10b981',
                                backgroundColor: '#10b981',
                                tension: 0.3,
                                borderWidth: 2.5,
                                pointRadius: 4,
                                yAxisID: 'y1',
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: commonLegend,
                            datalabels: {
                                anchor: 'end',
                                align: 'top',
                                color: theme.textColor,
                                font: { size: 10, weight: '700' },
                                formatter: (val) => (val > 0 ? val : ''),
                                display: (ctx) => ctx.dataset.data[ctx.dataIndex] > 0,
                            },
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: theme.textColor } },
                            y: { beginAtZero: true, grid: { color: theme.gridColor }, ticks: { color: theme.textColor, precision: 0 } },
                            y1: {
                                position: 'right',
                                min: 0,
                                max: 4,
                                grid: { drawOnChartArea: false },
                                ticks: { color: '#10b981' },
                            },
                        },
                    },
                });

                // 5. Cohort Progress Stacked Bar
                window.perwalianCharts.cohortProgress = new Chart(document.getElementById('chartCohortProgress'), {
                    type: 'bar',
                    data: {
                        labels: data.cohortProgress.labels,
                        datasets: [
                            { label: 'Sudah Perwalian', data: data.cohortProgress.completed, backgroundColor: '#10b981', borderRadius: 4 },
                            { label: 'Belum Perwalian', data: data.cohortProgress.pending, backgroundColor: '#f43f5e', borderRadius: 4 },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: commonLegend, datalabels: commonDatalabels },
                        scales: {
                            x: { stacked: true, grid: { display: false }, ticks: { color: theme.textColor } },
                            y: { stacked: true, beginAtZero: true, grid: { color: theme.gridColor }, ticks: { color: theme.textColor, precision: 0 } },
                        },
                    },
                });

                // 6. Advisor Workload Horizontal Stacked Bar
                window.perwalianCharts.advisorWorkload = new Chart(document.getElementById('chartAdvisorWorkload'), {
                    type: 'bar',
                    data: {
                        labels: data.advisorWorkload.labels,
                        datasets: [
                            { label: 'Sudah Perwalian', data: data.advisorWorkload.completed, backgroundColor: '#ea580c', borderRadius: 4 },
                            { label: 'Belum Perwalian', data: data.advisorWorkload.pending, backgroundColor: '#cbd5e1', borderRadius: 4 },
                        ],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: commonLegend, datalabels: commonDatalabels },
                        scales: {
                            x: { stacked: true, beginAtZero: true, grid: { color: theme.gridColor }, ticks: { color: theme.textColor, precision: 0 } },
                            y: { stacked: true, grid: { display: false }, ticks: { color: theme.textColor, font: { size: 11 } } },
                        },
                    },
                });

                // 7. IPK Distribution Bar
                window.perwalianCharts.ipkDistribution = new Chart(document.getElementById('chartIpkDistribution'), {
                    type: 'bar',
                    data: {
                        labels: data.ipkDistribution.labels,
                        datasets: [{
                            label: 'Jumlah Mahasiswa',
                            data: data.ipkDistribution.data,
                            backgroundColor: ['#ef4444', '#f59e0b', '#3b82f6', '#10b981', '#059669'],
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, datalabels: commonDatalabels },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: theme.textColor } },
                            y: { beginAtZero: true, grid: { color: theme.gridColor }, ticks: { color: theme.textColor, precision: 0 } },
                        },
                    },
                });

                // 8. SKS Distribution Bar
                window.perwalianCharts.sksDistribution = new Chart(document.getElementById('chartSksDistribution'), {
                    type: 'bar',
                    data: {
                        labels: data.sksDistribution.labels,
                        datasets: [{
                            label: 'Jumlah Mahasiswa',
                            data: data.sksDistribution.data,
                            backgroundColor: ['#94a3b8', '#f59e0b', '#3b82f6', '#ea580c', '#10b981'],
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, datalabels: commonDatalabels },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: theme.textColor } },
                            y: { beginAtZero: true, grid: { color: theme.gridColor }, ticks: { color: theme.textColor, precision: 0 } },
                        },
                    },
                });

                // 9. EWS Risk Breakdown Horizontal Bar
                window.perwalianCharts.ewsBreakdown = new Chart(document.getElementById('chartEwsBreakdown'), {
                    type: 'bar',
                    data: {
                        labels: data.ewsBreakdown.labels,
                        datasets: [{
                            label: 'Mahasiswa Terindikasi',
                            data: data.ewsBreakdown.data,
                            backgroundColor: '#e11d48',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, datalabels: commonDatalabels },
                        scales: {
                            x: { beginAtZero: true, grid: { color: theme.gridColor }, ticks: { color: theme.textColor, precision: 0 } },
                            y: { grid: { display: false }, ticks: { color: theme.textColor } },
                        },
                    },
                });

                // Live dark/light mode chart theme sync
                const observer = new MutationObserver(() => {
                    const nowDark = document.documentElement.classList.contains('dark');
                    if (nowDark === isDark) return;
                    isDark = nowDark;
                    theme = getPerwalianChartTheme(isDark);
                    Chart.defaults.color = theme.textColor;

                    Object.values(window.perwalianCharts).forEach((chart) => {
                        if (chart.options.plugins?.legend?.labels) {
                            chart.options.plugins.legend.labels.color = theme.textColor;
                        }
                        if (chart.options.scales) {
                            Object.values(chart.options.scales).forEach((scale) => {
                                if (scale.ticks && scale.id !== 'y1') scale.ticks.color = theme.textColor;
                                if (scale.grid && scale.grid.drawOnChartArea !== false) scale.grid.color = theme.gridColor;
                            });
                        }
                        chart.update();
                    });
                });
                observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
            });
        </script>
    @endpush
</x-app-layout>
