<x-app-layout>
    <x-slot name="header">
        <div class="w-full">
            <x-breadcrumb :items="[
                ['label' => 'Portal Modul', 'route' => route('portal.index')],
                ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                ['label' => 'Grafik Analitik MBKM', 'route' => null],
            ]" />

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                        Grafik Analitik MBKM &amp; Praktik Kerja
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Sebaran 8 BKP Kemendikbudristek, mitra terpopuler, capaian konversi SKS, dan distribusi nilai.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('mbkm.export.excel', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2">
                        Export Excel
                    </a>
                    <a href="{{ route('mbkm.export.pdf', request()->query()) }}" target="_blank"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2">
                        Export PDF
                    </a>
                    <button type="button" onclick="downloadAllMbkmChartsPng()"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Unduh Semua PNG
                    </button>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
        {{-- Filter Toolbar --}}
        <section class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <form method="GET" action="{{ route('mbkm.analytics.index') }}" class="flex flex-wrap items-center gap-2.5">
                <select name="period_id" class="w-full sm:w-52 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                <select name="program_type" class="w-full sm:w-56 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                    <option value="">Semua 8 BKP</option>
                    @foreach($programs as $prog)
                        <option value="{{ $prog['code'] }}" @selected($filters['program_type'] === $prog['code'])>{{ $prog['name'] }}</option>
                    @endforeach
                </select>
                <select name="entry_year" class="w-full sm:w-40 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                    <option value="">Semua Angkatan</option>
                    @foreach($entryYears as $yr)
                        <option value="{{ $yr }}" @selected($filters['entry_year'] === (string) $yr)>Angkatan {{ $yr }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Terapkan</button>
                @if($filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['entry_year'] !== '')
                    <a href="{{ route('mbkm.analytics.index') }}" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                @endif
            </form>
        </section>

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400">Total Peserta MBKM</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ number_format($kpis['total']) }}</p>
                <p class="text-[11px] text-slate-500 mt-1">{{ $kpis['active_and_completed'] }} aktif/selesai</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400">Total SKS Konversi</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ number_format($kpis['total_sks']) }}</p>
                <p class="text-[11px] text-slate-500 mt-1">Total SKS diakui</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400">Rata-rata Nilai Akhir</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $kpis['avg_score'] !== null ? number_format($kpis['avg_score'], 2) : '-' }}</p>
                <p class="text-[11px] text-slate-500 mt-1">{{ $kpis['completed'] }} kegiatan selesai</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs text-slate-500 dark:text-slate-400">Mitra Penempatan</p>
                <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ number_format($kpis['unique_partners']) }}</p>
                <p class="text-[11px] text-slate-500 mt-1">Instansi/perusahaan unik</p>
            </div>
        </section>

        {{-- 5 Charts --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Sebaran 8 Bentuk Kegiatan Pembelajaran (BKP)</h3>
                <div class="relative h-72"><canvas id="mbkmChartProgram"></canvas></div>
            </div>
            <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Status Pelaksanaan MBKM</h3>
                <div class="relative h-72"><canvas id="mbkmChartStatus"></canvas></div>
            </div>
            <div class="lg:col-span-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Peserta MBKM per Angkatan</h3>
                <div class="relative h-64"><canvas id="mbkmChartCohort"></canvas></div>
            </div>
            <div class="lg:col-span-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Distribusi Huruf Mutu Akhir</h3>
                <div class="relative h-64"><canvas id="mbkmChartGrade"></canvas></div>
            </div>
            <div class="lg:col-span-12 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Top 10 Mitra / Instansi Penempatan</h3>
                <div class="relative h-64"><canvas id="mbkmChartPartners"></canvas></div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <script src="{{ asset('assets/vendor/chartjs/chartjs-plugin-datalabels.min.js') }}"></script>
        <x-chart-animations />
        <script>
            function downloadAllMbkmChartsPng() {
                ['mbkmChartProgram', 'mbkmChartStatus', 'mbkmChartCohort', 'mbkmChartGrade', 'mbkmChartPartners'].forEach((id, i) => {
                    const canvas = document.getElementById(id);
                    if (!canvas) return;
                    setTimeout(() => {
                        const tmp = document.createElement('canvas');
                        tmp.width = canvas.width; tmp.height = canvas.height;
                        const ctx = tmp.getContext('2d');
                        ctx.fillStyle = document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff';
                        ctx.fillRect(0, 0, tmp.width, tmp.height);
                        ctx.drawImage(canvas, 0, 0);
                        const a = document.createElement('a');
                        a.download = `sibima-${id}.png`;
                        a.href = tmp.toDataURL('image/png', 1.0);
                        a.click();
                    }, i * 180);
                });
            }

            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;
                if (typeof ChartDataLabels !== 'undefined') Chart.register(ChartDataLabels);

                const d = @json($charts);
                const isDark = document.documentElement.classList.contains('dark');
                const textColor = isDark ? '#94a3b8' : '#64748b';
                const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.06)';
                Chart.defaults.font.family = "'Inter', sans-serif";
                Chart.defaults.color = textColor;

                const dl = {
                    color: '#ffffff',
                    font: { size: 10, weight: '700' },
                    textStrokeColor: 'rgba(0,0,0,0.35)',
                    textStrokeWidth: 2,
                    formatter: (v) => (v > 0 ? v : ''),
                    display: (c) => c.dataset.data[c.dataIndex] > 0,
                };

                new Chart(document.getElementById('mbkmChartProgram'), {
                    type: 'bar',
                    data: { labels: d.byProgram.labels, datasets: [{ data: d.byProgram.data, backgroundColor: '#ea580c', borderRadius: 6 }] },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, datalabels: dl }, scales: { x: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } }, y: { grid: { display: false } } } }
                });

                new Chart(document.getElementById('mbkmChartStatus'), {
                    type: 'doughnut',
                    data: { labels: d.byStatus.labels, datasets: [{ data: d.byStatus.data, backgroundColor: ['#f59e0b', '#fb923c', '#2563eb', '#e11d48', '#10b981'], borderWidth: 0 }] },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, font: { size: 11 } } }, datalabels: dl } }
                });

                new Chart(document.getElementById('mbkmChartCohort'), {
                    type: 'bar',
                    data: { labels: d.byCohort.labels, datasets: [{ data: d.byCohort.data, backgroundColor: '#2563eb', borderRadius: 6 }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, datalabels: dl }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } } } }
                });

                new Chart(document.getElementById('mbkmChartGrade'), {
                    type: 'bar',
                    data: { labels: d.gradeDistribution.labels, datasets: [{ data: d.gradeDistribution.data, backgroundColor: '#10b981', borderRadius: 6 }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, datalabels: dl }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } } } }
                });

                new Chart(document.getElementById('mbkmChartPartners'), {
                    type: 'bar',
                    data: { labels: d.topPartners.labels, datasets: [{ data: d.topPartners.data, backgroundColor: '#0284c7', borderRadius: 6 }] },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, datalabels: dl }, scales: { x: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0 } }, y: { grid: { display: false } } } }
                });
            });
        </script>
    @endpush
</x-app-layout>
