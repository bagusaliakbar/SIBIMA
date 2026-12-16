<x-app-layout>
    @section('title', 'Analitik & Sebaran Alumni')

    <div class="space-y-6">
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100">Analitik Keterserapan &amp; Sebaran Alumni</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Ringkasan indikator alumni untuk kebutuhan evaluasi program studi dan dokumen akreditasi / LKPS.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('alumni.index') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Kembali ke Direktori
                    </a>
                    @if($canManage)
                        <a href="{{ route('alumni.export-excel', request()->query()) }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center">
                            Export Excel
                        </a>
                    @endif
                </div>
            </div>

            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('alumni.analytics') }}" class="flex flex-wrap items-center gap-2.5">
                    <select name="graduation_year" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Tahun Lulus</option>
                        @foreach($graduationYears as $year)
                            <option value="{{ $year }}" @selected((string) request('graduation_year') === (string) $year)>Lulus {{ $year }}</option>
                        @endforeach
                    </select>
                    <select name="study_program" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Program Studi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(request('study_program') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </section>

        {{-- KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Alumni</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1">{{ number_format($kpis['total_alumni']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Tingkat Keterserapan</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ $kpis['absorption_rate'] }}%</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-rata Masa Tunggu</p>
                <p class="text-2xl font-bold text-indigo-700 dark:text-indigo-400 mt-1">{{ $kpis['avg_waiting_months'] }} bln</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kesesuaian Bidang Tinggi</p>
                <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1">{{ $kpis['high_relevance_rate'] }}%</p>
            </div>
        </section>

        {{-- Charts Grid --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4">Distribusi Status Karier</h2>
                <div class="h-64"><canvas id="alumniStatusChart"></canvas></div>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4">Kesesuaian Bidang Pekerjaan</h2>
                <div class="h-64"><canvas id="alumniRelevanceChart"></canvas></div>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4">Skala Perusahaan / Instansi</h2>
                <div class="h-64"><canvas id="alumniScaleChart"></canvas></div>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4">Jumlah Lulusan Terdata per Tahun</h2>
                <div class="h-64"><canvas id="alumniGradYearChart"></canvas></div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;

                const isDark = document.documentElement.classList.contains('dark');
                const tickColor = isDark ? '#94a3b8' : '#475569';
                const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.08)';

                const statusData = @json($statusChart);
                const relevanceData = @json($relevanceChart);
                const scaleData = @json($scaleChart);
                const gradYearData = @json($graduationYearChart);

                new Chart(document.getElementById('alumniStatusChart'), {
                    type: 'doughnut',
                    data: {
                        labels: statusData.labels,
                        datasets: [{
                            data: statusData.values,
                            backgroundColor: ['#10b981', '#6366f1', '#3b82f6', '#f59e0b', '#94a3b8'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { color: tickColor } } }
                    }
                });

                const makeBar = (elId, data, color) => new Chart(document.getElementById(elId), {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: 'Jumlah Alumni',
                            data: data.values,
                            backgroundColor: color,
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: tickColor }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } }
                        }
                    }
                });

                makeBar('alumniRelevanceChart', relevanceData, '#ea580c');
                makeBar('alumniScaleChart', scaleData, '#4f46e5');
                makeBar('alumniGradYearChart', gradYearData, '#059669');
            });
        </script>
    @endpush
</x-app-layout>
