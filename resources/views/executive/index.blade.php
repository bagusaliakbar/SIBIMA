<x-app-layout>
    @section('title', 'Dashboard Eksekutif')

    <div class="space-y-6">
        {{-- 2-Tier Executive Header & Filter Toolbar --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Ringkasan Pimpinan
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            {{ $selectedPeriod ? 'Periode: ' . $selectedPeriod->name : 'Semua Periode' }}
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Dashboard Eksekutif</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Pemantauan strategis lintas modul Perwalian, MBKM / PDPS, Tugas Akhir, beban dosen, serta kesiapan AMI &amp; Akreditasi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('executive.workload', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <span>Beban Dosen</span>
                    </a>
                    <a href="{{ route('executive.accreditation', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5">
                        <span>Laporan AMI / LKPS</span>
                    </a>
                </div>
            </div>

            {{-- Tier 2: Filter & Export Bar --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <form method="GET" action="{{ route('executive.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <select name="period_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) ($filters['period_id'] ?? 0) === (int) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>

                    <select name="study_program" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        <option value="">Semua Program Studi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(($filters['study_program'] ?? '') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>

                    <select name="entry_year" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $yr)
                            <option value="{{ $yr }}" @selected((string) ($filters['entry_year'] ?? '') === (string) $yr)>Angkatan {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('executive.export.pdf', request()->query()) }}" target="_blank"
                       class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                        <span>Cetak PDF</span>
                    </a>
                    <a href="{{ route('executive.export.excel', request()->query()) }}"
                       class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        <span>Export Excel</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- 4 Cross-Module KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mahasiswa &amp; Perwalian</p>
                    <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ number_format($kpis['total_students']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    Sudah Perwalian: <strong class="text-blue-600 dark:text-blue-400">{{ $kpis['advising_done'] }} ({{ $kpis['advising_rate'] }}%)</strong> &middot; IPK: {{ number_format($kpis['avg_ipk'], 2) }}
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Partisipasi MBKM</p>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ number_format($kpis['mbkm_active'] + $kpis['mbkm_completed']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    {{ $kpis['mbkm_active'] }} aktif &middot; {{ $kpis['mbkm_completed'] }} selesai &middot; {{ $kpis['mbkm_partners_active'] }} mitra aktif
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Tugas Akhir &amp; Kelulusan</p>
                    <span class="w-9 h-9 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ number_format($kpis['thesis_graduated']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    Lulus ({{ $kpis['graduation_rate'] }}%) &middot; {{ $kpis['thesis_active'] }} skripsi aktif
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Indeks Perhatian (EWS)</p>
                    <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ number_format($kpis['ews_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    Mahasiswa risiko IPK &lt; 2.00 / &ge; 3 MK gagal &middot; {{ $mouHealth['expiring'] + $mouHealth['expired'] }} MoU butuh tindak lanjut
                </p>
            </div>
        </section>

        {{-- 2x2 Charts Grid --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Funnel Akademik Lintas Modul</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Sebaran mahasiswa dari perwalian, MBKM, skripsi aktif, hingga kelulusan.</p>
                <div class="h-64"><canvas id="execChartFunnel"></canvas></div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Performa per Angkatan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Perbandingan perwalian selesai, peserta MBKM, dan lulusan per tahun masuk.</p>
                <div class="h-64"><canvas id="execChartCohort"></canvas></div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran 8 BKP MBKM</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Distribusi partisipasi mahasiswa berdasarkan jenis kegiatan MBKM.</p>
                <div class="h-64"><canvas id="execChartMbkm"></canvas></div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Proporsi Tugas Akhir &amp; MBKM</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Komposisi mahasiswa aktif dan selesai pada Tugas Akhir dan MBKM.</p>
                <div class="h-64"><canvas id="execChartStages"></canvas></div>
            </div>
        </section>

        {{-- Bottom 2-Column Summary: Executive Alerts & Top Workload --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Perhatian Pimpinan</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Indikator kritis yang memerlukan tindak lanjut Kaprodi/Admin.</p>
                </div>

                <div class="space-y-3">
                    <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-bold text-rose-700 dark:text-rose-300">Mahasiswa Risiko EWS ({{ $kpis['ews_count'] }})</p>
                        @forelse($alerts['ews'] as $item)
                            <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">{{ $item['name'] }} ({{ $item['nim'] }}) &mdash; IPK {{ number_format((float) $item['ipk'], 2) }}, {{ $item['failed'] }} MK gagal</p>
                        @empty
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tidak ada mahasiswa berisiko tinggi pada periode ini.</p>
                        @endforelse
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-bold text-amber-700 dark:text-amber-300">Mitra MBKM / MoU Perlu Pembaruan ({{ $mouHealth['expiring'] + $mouHealth['expired'] }})</p>
                        @forelse($alerts['mous'] as $partner)
                            <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">{{ $partner->name }} &mdash; Berakhir {{ $partner->mou_end_date?->translatedFormat('d M Y') }}</p>
                        @empty
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Seluruh MoU mitra dalam status aktif.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Beban Bimbingan Dosen (Top 8)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Gabungan bimbingan PA, MBKM (P1/P2), dan Tugas Akhir (P1/P2).</p>
                    </div>
                    <a href="{{ route('executive.workload', request()->query()) }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">Lihat Semua &rarr;</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                                <th class="py-2 text-left font-semibold">Nama Dosen</th>
                                <th class="py-2 text-center font-semibold">PA</th>
                                <th class="py-2 text-center font-semibold">MBKM</th>
                                <th class="py-2 text-center font-semibold">TA</th>
                                <th class="py-2 text-right font-semibold">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($workload->take(8) as $row)
                                <tr>
                                    <td class="py-2.5 font-medium text-slate-800 dark:text-slate-100">{{ $row['name'] }}</td>
                                    <td class="py-2.5 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $row['pa_count'] }}</td>
                                    <td class="py-2.5 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $row['mbkm_p1_count'] + $row['mbkm_p2_count'] }}</td>
                                    <td class="py-2.5 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $row['thesis_p1_count'] + $row['thesis_p2_count'] }}</td>
                                    <td class="py-2.5 text-right font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $row['total_load'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-slate-500 dark:text-slate-400">Belum ada data dosen.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <script src="{{ asset('assets/vendor/chartjs/chartjs-plugin-datalabels.min.js') }}"></script>
        <x-chart-animations />
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;
                if (typeof ChartDataLabels !== 'undefined') Chart.register(ChartDataLabels);

                const d = @json($charts);
                const isDark = document.documentElement.classList.contains('dark');
                const textColor = isDark ? '#94a3b8' : '#64748b';
                const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.06)';
                Chart.defaults.font.family = "'Inter', sans-serif";
                Chart.defaults.color = textColor;

                new Chart(document.getElementById('execChartFunnel'), {
                    type: 'bar',
                    data: {
                        labels: d.moduleFunnel.labels,
                        datasets: [{
                            label: 'Mahasiswa',
                            data: d.moduleFunnel.data,
                            backgroundColor: ['#3b82f6', '#0ea5e9', '#10b981', '#f97316', '#e11d48'],
                            borderRadius: 8,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, datalabels: { anchor: 'end', align: 'top', color: textColor, font: { size: 11, weight: '700' } } },
                        scales: { y: { beginAtZero: true, grid: { color: gridColor } }, x: { grid: { display: false } } }
                    }
                });

                new Chart(document.getElementById('execChartCohort'), {
                    type: 'bar',
                    data: {
                        labels: d.cohortPerformance.labels,
                        datasets: [
                            { label: 'Perwalian', data: d.cohortPerformance.advising, backgroundColor: '#3b82f6', borderRadius: 6 },
                            { label: 'MBKM', data: d.cohortPerformance.mbkm, backgroundColor: '#10b981', borderRadius: 6 },
                            { label: 'Lulus', data: d.cohortPerformance.graduated, backgroundColor: '#f97316', borderRadius: 6 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { datalabels: { display: false } },
                        scales: { y: { beginAtZero: true, grid: { color: gridColor } }, x: { grid: { display: false } } }
                    }
                });

                new Chart(document.getElementById('execChartMbkm'), {
                    type: 'doughnut',
                    data: {
                        labels: d.mbkmByProgram.labels.length ? d.mbkmByProgram.labels : ['Belum Ada Data'],
                        datasets: [{
                            data: d.mbkmByProgram.data.length ? d.mbkmByProgram.data : [1],
                            backgroundColor: ['#10b981', '#3b82f6', '#f97316', '#f59e0b', '#e11d48', '#6366f1', '#14b8a6', '#64748b'],
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' }, datalabels: { color: '#ffffff', font: { size: 10, weight: '700' } } }
                    }
                });

                new Chart(document.getElementById('execChartStages'), {
                    type: 'doughnut',
                    data: {
                        labels: d.thesisStages.labels,
                        datasets: [{
                            data: d.thesisStages.data,
                            backgroundColor: ['#f97316', '#e11d48', '#10b981', '#3b82f6'],
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' }, datalabels: { color: '#ffffff', font: { size: 10, weight: '700' } } }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
