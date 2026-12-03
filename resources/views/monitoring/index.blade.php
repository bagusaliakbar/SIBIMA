<x-app-layout>
    <x-slot name="header">
        <x-breadcrumb :items="[
            ['label' => 'Monitoring', 'route' => null]
        ]" />
    </x-slot>

    <div class="w-full" x-data="monitoringAccModal()">
        @include('monitoring.partials.tabs')

        <!-- Chart Section -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700 mb-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                <div>
                    <h3 class="text-base font-black text-slate-800 dark:text-slate-100 uppercase tracking-tight flex items-center gap-2">
                        <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        Grafik Distribusi Bimbingan per Dosen
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Pemetaan tahapan mahasiswa 
                        <span class="font-bold text-orange-600 dark:text-orange-400">
                            {{ ($graduationStatus ?? 'active') === 'graduated' ? 'yang sudah lulus' : (($graduationStatus ?? 'active') === 'all' ? 'seluruh angkatan (aktif & lulus)' : 'aktif (belum lulus)') }}
                        </span> 
                        disaring berdasarkan Dosen & Angkatan.
                    </p>
                </div>

                <!-- Combined Filters for Chart & Table -->
                <form action="{{ route('monitoring.index') }}" method="GET" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @if(request('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif
                    @if(request('graduation_status'))
                        <input type="hidden" name="graduation_status" value="{{ request('graduation_status') }}">
                    @endif
                    @if(request('acc_status'))
                        <input type="hidden" name="acc_status" value="{{ request('acc_status') }}">
                    @endif

                    <!-- Filter Angkatan -->
                    <select name="entry_year" 
                            onchange="this.form.submit()" 
                            style="padding-right: 2.25rem !important; padding-left: 0.875rem !important;"
                            class="py-2 border border-slate-200 dark:border-slate-700 rounded-xl leading-5 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 text-xs font-semibold shadow-sm cursor-pointer">
                        <option value="">-- Semua Angkatan --</option>
                        @foreach($entryYears as $year)
                            <option value="{{ $year }}" {{ ($entryYear ?? '') == $year ? 'selected' : '' }}>Angkatan {{ $year }}</option>
                        @endforeach
                    </select>

                    <!-- Filter Dosen Pembimbing -->
                    <select name="pembimbing_id" 
                            onchange="this.form.submit()" 
                            style="padding-right: 2.25rem !important; padding-left: 0.875rem !important;"
                            class="py-2 border border-slate-200 dark:border-slate-700 rounded-xl leading-5 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 text-xs font-semibold shadow-sm cursor-pointer">
                        <option value="">-- Semua Dosen Pembimbing --</option>
                        @foreach($dosens as $dosen)
                            <option value="{{ $dosen->id }}" {{ ($pembimbingId ?? '') == $dosen->id ? 'selected' : '' }}>{{ $dosen->name }}</option>
                        @endforeach
                    </select>

                    @if(request('entry_year') || request('pembimbing_id') || request('acc_status') || (request('graduation_status') && request('graduation_status') !== 'active') || request('search'))
                        <a href="{{ route('monitoring.index') }}" class="px-3 py-2 text-xs font-bold text-red-500 hover:text-red-700 transition-colors">Reset Filter</a>
                    @endif
                </form>
            </div>

            <!-- Canvas Container -->
            <div class="h-64 sm:h-80 w-full relative">
                @if(count($chartData['labels']) > 0)
                    <canvas id="monitoringSupervisorChart"></canvas>
                @else
                    <div class="h-full w-full flex flex-col items-center justify-center text-slate-500 dark:text-slate-400 py-12">
                        <svg class="w-12 h-12 mb-3 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        <p class="text-xs font-semibold">Tidak ada data bimbingan aktif yang sesuai dengan filter.</p>
                    </div>
                @endif
            </div>
        </div>

        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <x-chart-animations />
        @if(count($chartData['labels']) > 0)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const ctx = document.getElementById('monitoringSupervisorChart');
                if (!ctx) return;

                const rawData = @json($chartData);

                const isDark = document.documentElement.classList.contains('dark');
                window.sibimaCreateAnimatedChart(ctx, {
                    type: 'bar',
                    data: rawData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    usePointStyle: true,
                                    font: { family: 'Inter', size: 11, weight: '600' }
                                }
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleFont: { family: 'Inter', size: 12, weight: '700' },
                                bodyFont: { family: 'Inter', size: 11 },
                                padding: 10,
                                cornerRadius: 8
                            }
                        },
                        scales: {
                            x: {
                                stacked: true,
                                grid: { display: false },
                                ticks: { font: { family: 'Inter', size: 10, weight: '600' } }
                            },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                grid: { color: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(226, 232, 240, 0.6)' },
                                ticks: { stepSize: 1, color: isDark ? '#94a3b8' : '#64748b', font: { family: 'Inter', size: 10 } }
                            }
                        }
                    }
                });
            });
        </script>
        @endif

        <!-- Interactive KPI Summary Cards for ACC Status -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
            <!-- 1. Siap Seminar UP -->
            <a href="{{ route('monitoring.index', array_merge(request()->query(), ['acc_status' => ($accStatus ?? 'all') === 'ready_seminar' ? 'all' : 'ready_seminar'])) }}"
               class="group relative overflow-hidden rounded-2xl p-4 sm:p-5 transition-all duration-200 border cursor-pointer {{ ($accStatus ?? 'all') === 'ready_seminar' ? 'bg-emerald-500/10 dark:bg-emerald-500/15 border-emerald-500/50 dark:border-emerald-500/60 shadow-md ring-2 ring-emerald-500/20' : 'bg-white dark:bg-slate-800 border-slate-100 dark:border-slate-700/80 hover:border-emerald-300 dark:hover:border-emerald-500/40 hover:shadow-sm' }}">
                <div class="flex items-center justify-between">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-100 dark:border-emerald-800/60">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    </div>
                    @if(($accStatus ?? 'all') === 'ready_seminar')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-600 text-white shadow-2xs">
                            Aktif
                        </span>
                    @endif
                </div>
                <div class="mt-3">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white tracking-tight">{{ $accCounts['ready_seminar'] ?? 0 }}</span>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">mhs</span>
                    </div>
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200 mt-0.5">Siap Seminar UP</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">ACC Lengkap (P1 & P2)</p>
                </div>
            </a>

            <!-- 2. Siap Sidang Akhir -->
            <a href="{{ route('monitoring.index', array_merge(request()->query(), ['acc_status' => ($accStatus ?? 'all') === 'ready_defense' ? 'all' : 'ready_defense'])) }}"
               class="group relative overflow-hidden rounded-2xl p-4 sm:p-5 transition-all duration-200 border cursor-pointer {{ ($accStatus ?? 'all') === 'ready_defense' ? 'bg-indigo-500/10 dark:bg-indigo-500/15 border-indigo-500/50 dark:border-indigo-500/60 shadow-md ring-2 ring-indigo-500/20' : 'bg-white dark:bg-slate-800 border-slate-100 dark:border-slate-700/80 hover:border-indigo-300 dark:hover:border-indigo-500/40 hover:shadow-sm' }}">
                <div class="flex items-center justify-between">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-800/60">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    @if(($accStatus ?? 'all') === 'ready_defense')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-indigo-600 text-white shadow-2xs">
                            Aktif
                        </span>
                    @endif
                </div>
                <div class="mt-3">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white tracking-tight">{{ $accCounts['ready_defense'] ?? 0 }}</span>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">mhs</span>
                    </div>
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200 mt-0.5">Siap Sidang Akhir</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">ACC Lengkap (P1 & P2)</p>
                </div>
            </a>

            <!-- 3. ACC Parsial (1/2) -->
            <a href="{{ route('monitoring.index', array_merge(request()->query(), ['acc_status' => ($accStatus ?? 'all') === 'partial_acc' ? 'all' : 'partial_acc'])) }}"
               class="group relative overflow-hidden rounded-2xl p-4 sm:p-5 transition-all duration-200 border cursor-pointer {{ ($accStatus ?? 'all') === 'partial_acc' ? 'bg-amber-500/10 dark:bg-amber-500/15 border-amber-500/50 dark:border-amber-500/60 shadow-md ring-2 ring-amber-500/20' : 'bg-white dark:bg-slate-800 border-slate-100 dark:border-slate-700/80 hover:border-amber-300 dark:hover:border-amber-500/40 hover:shadow-sm' }}">
                <div class="flex items-center justify-between">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-100 dark:border-amber-800/60">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    @if(($accStatus ?? 'all') === 'partial_acc')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-amber-600 text-white shadow-2xs">
                            Aktif
                        </span>
                    @endif
                </div>
                <div class="mt-3">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white tracking-tight">{{ $accCounts['partial_acc'] ?? 0 }}</span>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">mhs</span>
                    </div>
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200 mt-0.5">ACC Parsial (1/2)</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Menunggu 1 Pembimbing</p>
                </div>
            </a>

            <!-- 4. Dalam Bimbingan (Belum ACC) -->
            <a href="{{ route('monitoring.index', array_merge(request()->query(), ['acc_status' => ($accStatus ?? 'all') === 'in_mentoring' ? 'all' : 'in_mentoring'])) }}"
               class="group relative overflow-hidden rounded-2xl p-4 sm:p-5 transition-all duration-200 border cursor-pointer {{ ($accStatus ?? 'all') === 'in_mentoring' ? 'bg-slate-500/10 dark:bg-slate-500/15 border-slate-400 dark:border-slate-500 shadow-md ring-2 ring-slate-500/20' : 'bg-white dark:bg-slate-800 border-slate-100 dark:border-slate-700/80 hover:border-slate-300 dark:hover:border-slate-600 hover:shadow-sm' }}">
                <div class="flex items-center justify-between">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 flex items-center justify-center shrink-0 border border-slate-200 dark:border-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </div>
                    @if(($accStatus ?? 'all') === 'in_mentoring')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-slate-700 dark:bg-slate-600 text-white shadow-2xs">
                            Aktif
                        </span>
                    @endif
                </div>
                <div class="mt-3">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white tracking-tight">{{ $accCounts['in_mentoring'] ?? 0 }}</span>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">mhs</span>
                    </div>
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200 mt-0.5">Dalam Bimbingan</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Belum di-ACC Ujian</p>
                </div>
            </a>
        </div>

        <x-table-card 
            title="Status Progres Mahasiswa"
            :footer="$theses->links()">
            
            <x-slot name="headerActions">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 w-full">
                    <!-- Segmented Filter Status Kelulusan (Left) -->
                    <div class="inline-flex p-1 bg-slate-100 dark:bg-slate-900/80 rounded-xl border border-slate-200/80 dark:border-slate-700/80 text-xs font-bold w-fit">
                        <a href="{{ route('monitoring.index', array_merge(request()->query(), ['graduation_status' => 'active'])) }}"
                           class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5 {{ ($graduationStatus ?? 'active') === 'active' ? 'bg-white dark:bg-slate-800 text-orange-600 dark:text-orange-400 shadow-2xs font-black' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            <span>Belum Lulus</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ ($graduationStatus ?? 'active') === 'active' ? 'bg-orange-100 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-500' }}">{{ $graduationCounts['active'] ?? 0 }}</span>
                        </a>
                        <a href="{{ route('monitoring.index', array_merge(request()->query(), ['graduation_status' => 'graduated'])) }}"
                           class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5 {{ ($graduationStatus ?? 'active') === 'graduated' ? 'bg-white dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 shadow-2xs font-black' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Sudah Lulus</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ ($graduationStatus ?? 'active') === 'graduated' ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-500' }}">{{ $graduationCounts['graduated'] ?? 0 }}</span>
                        </a>
                        <a href="{{ route('monitoring.index', array_merge(request()->query(), ['graduation_status' => 'all'])) }}"
                           class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5 {{ ($graduationStatus ?? 'active') === 'all' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xs font-black' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}">
                            <span>Semua</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ ($graduationStatus ?? 'active') === 'all' ? 'bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-500' }}">{{ $graduationCounts['all'] ?? 0 }}</span>
                        </a>
                    </div>

                    <!-- Right Controls: Search, Dropdown ACC, Reset, Export -->
                    <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                        <!-- Search Input -->
                        <div class="w-full sm:w-56">
                            <x-search-input 
                                name="search" 
                                :value="$search ?? ''" 
                                placeholder="Cari mahasiswa, judul..." 
                                route="monitoring.index"
                                :params="['pembimbing_id' => $pembimbingId ?? '', 'entry_year' => $entryYear ?? '', 'acc_status' => $accStatus ?? 'all', 'graduation_status' => $graduationStatus ?? 'active']" />
                        </div>

                        <!-- Dropdown Filter ACC Status -->
                        <form action="{{ route('monitoring.index') }}" method="GET" class="relative">
                            @if($search)
                                <input type="hidden" name="search" value="{{ $search }}">
                            @endif
                            @if($pembimbingId)
                                <input type="hidden" name="pembimbing_id" value="{{ $pembimbingId }}">
                            @endif
                            @if($entryYear)
                                <input type="hidden" name="entry_year" value="{{ $entryYear }}">
                            @endif
                            @if(($graduationStatus ?? 'active') !== 'active')
                                <input type="hidden" name="graduation_status" value="{{ $graduationStatus }}">
                            @endif
                            <select name="acc_status" onchange="this.form.submit()" 
                                    style="padding-right: 2.25rem !important; padding-left: 0.875rem !important;"
                                    class="py-2 border border-slate-200 dark:border-slate-700 rounded-xl leading-5 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 text-xs font-bold shadow-2xs cursor-pointer">
                                <option value="all" {{ ($accStatus ?? 'all') === 'all' ? 'selected' : '' }}>
                                    Semua Status ACC ({{ $accCounts['all'] ?? 0 }})
                                </option>
                                <option value="ready_seminar" {{ ($accStatus ?? '') === 'ready_seminar' ? 'selected' : '' }}>
                                    Siap Seminar UP ({{ $accCounts['ready_seminar'] ?? 0 }})
                                </option>
                                <option value="ready_defense" {{ ($accStatus ?? '') === 'ready_defense' ? 'selected' : '' }}>
                                    Siap Sidang Akhir ({{ $accCounts['ready_defense'] ?? 0 }})
                                </option>
                                <option value="partial_acc" {{ ($accStatus ?? '') === 'partial_acc' ? 'selected' : '' }}>
                                    ACC Parsial 1/2 ({{ $accCounts['partial_acc'] ?? 0 }})
                                </option>
                                <option value="in_mentoring" {{ ($accStatus ?? '') === 'in_mentoring' ? 'selected' : '' }}>
                                    Dalam Bimbingan ({{ $accCounts['in_mentoring'] ?? 0 }})
                                </option>
                            </select>
                        </form>

                        @if(($accStatus ?? 'all') !== 'all')
                            <a href="{{ route('monitoring.index', array_merge(request()->query(), ['acc_status' => 'all'])) }}" 
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-950/40 border border-orange-200/80 dark:border-orange-800/60 hover:bg-orange-100 transition-colors"
                               title="Reset filter status ACC">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Reset ACC</span>
                            </a>
                        @endif

                        <!-- Export Data Button -->
                        <a href="{{ route('monitoring.export', array_merge(request()->query(), [
                            'type' => 'akademik',
                            'graduation_status' => $graduationStatus ?? request('graduation_status', 'active'),
                            'acc_status' => $accStatus ?? request('acc_status', 'all'),
                            'pembimbing_id' => $pembimbingId ?? request('pembimbing_id', ''),
                            'entry_year' => $entryYear ?? request('entry_year', ''),
                            'search' => $search ?? request('search', '')
                        ])) }}" 
                           class="inline-flex items-center px-3.5 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl hover:bg-emerald-700 active:scale-95 transition-all shadow-2xs whitespace-nowrap gap-1.5 group"
                           title="Export Excel data bimbingan">
                            <svg class="w-3.5 h-3.5 text-emerald-100 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Export Data ({{ ($graduationStatus ?? 'active') === 'graduated' ? 'Lulus' : (($graduationStatus ?? 'active') === 'all' ? 'Semua' : 'Aktif') }})</span>
                        </a>
                    </div>
                </div>
            </x-slot>

            {{-- Desktop Table View --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/40 text-[11px] font-bold uppercase tracking-wider">
                            <th class="sibima-sticky-th py-3.5 px-6 whitespace-nowrap">Mahasiswa</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Bimbingan</th>
                            <th class="py-3.5 px-6 whitespace-nowrap">Dosen Pembimbing</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Status ACC UP</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Status ACC Sidang</th>
                            <th class="py-3.5 px-6 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($theses as $thesis)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors align-top group">
                                <td class="sibima-sticky-col py-4 px-6">
                                    <div class="flex items-center gap-2">
                                        <div class="font-bold text-sm text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors tracking-tight">
                                            {{ ucwords(strtolower($thesis->student->name)) }}
                                        </div>
                                        @if($thesis->isGraduated())
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 shrink-0">
                                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                <span>Lulus</span>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-medium">
                                        <span class="font-mono">{{ $thesis->student->identifier }}</span>
                                        @if($thesis->student->entry_year)
                                            <span class="text-slate-300 dark:text-slate-700">•</span>
                                            <span>Angkatan {{ $thesis->student->entry_year }}</span>
                                        @endif
                                        @if(!$thesis->isGraduated())
                                            <span class="text-slate-300 dark:text-slate-700">•</span>
                                            <span class="text-indigo-600 dark:text-indigo-400 font-semibold">Aktif</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-1.5 line-clamp-2 max-w-[280px] leading-relaxed font-normal" title="{{ $thesis->final_title ?? $thesis->title }}">
                                        {{ $thesis->final_title ?? $thesis->title }}
                                    </p>
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl font-bold text-xs {{ $thesis->total_sessions >= 8 ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : ($thesis->total_sessions >= 4 ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400') }}">
                                            {{ $thesis->total_sessions }}
                                        </span>
                                        <div class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                            <span class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/80">P1: {{ $thesis->sessions_p1 }}x</span>
                                            <span class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/80">P2: {{ $thesis->sessions_p2 }}x</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 shrink-0">1</span>
                                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 tracking-tight">{{ $thesis->pembimbing1 ? ($thesis->pembimbing1->name === strtoupper($thesis->pembimbing1->name) ? ucwords(strtolower($thesis->pembimbing1->name)) : $thesis->pembimbing1->name) : 'Belum Ditugaskan' }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-400 shrink-0">2</span>
                                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 tracking-tight">{{ $thesis->pembimbing2 ? ($thesis->pembimbing2->name === strtoupper($thesis->pembimbing2->name) ? ucwords(strtolower($thesis->pembimbing2->name)) : $thesis->pembimbing2->name) : 'Belum Ditugaskan' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-center">
                                    @if($thesis->isGraduated())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800/50">
                                            <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span>Selesai</span>
                                        </span>
                                    @else
                                        <div class="flex flex-col items-center gap-1.5">
                                            <!-- Dual Micro-Pill Status -->
                                            <div class="inline-flex items-center p-0.5 rounded-full {{ $thesis->isAccUpFinal() ? 'bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/60 dark:border-emerald-800/50' : 'bg-slate-100 dark:bg-slate-800/80' }} gap-0.5">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $thesis->acc_up_p1 ? 'bg-emerald-500 text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400' }}" title="Pembimbing 1: {{ $thesis->acc_up_p1 ? 'Sudah ACC' : 'Belum ACC' }}">
                                                    <svg class="w-2.5 h-2.5 {{ $thesis->acc_up_p1 ? 'text-white' : 'text-slate-300 dark:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="{{ $thesis->acc_up_p1 ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12' }}"/></svg>
                                                    <span>P1</span>
                                                </span>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $thesis->acc_up_p2 ? 'bg-emerald-500 text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400' }}" title="Pembimbing 2: {{ $thesis->acc_up_p2 ? 'Sudah ACC' : 'Belum ACC' }}">
                                                    <svg class="w-2.5 h-2.5 {{ $thesis->acc_up_p2 ? 'text-white' : 'text-slate-300 dark:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="{{ $thesis->acc_up_p2 ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12' }}"/></svg>
                                                    <span>P2</span>
                                                </span>
                                            </div>

                                            <!-- Overall Badge & Action Trigger -->
                                            <div class="inline-flex items-center gap-1">
                                                @if($thesis->isAccUpFinal())
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                        Siap Seminar
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ ($thesis->acc_up_p1 || $thesis->acc_up_p2) ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }}">
                                                        <span>Progres</span>
                                                        <span class="font-bold text-[11px]">({{ ($thesis->acc_up_p1 ? 1 : 0) + ($thesis->acc_up_p2 ? 1 : 0) }}/2)</span>
                                                    </span>
                                                @endif

                                                @if(in_array(Auth::user()->role, ['admin', 'kaprodi']))
                                                    <button type="button" 
                                                            @click="openModal({
                                                                thesisId: {{ $thesis->id }},
                                                                type: 'up',
                                                                typeName: 'Seminar UP',
                                                                studentName: '{{ addslashes(ucwords(strtolower($thesis->student->name))) }}',
                                                                studentNpm: '{{ $thesis->student->identifier }}',
                                                                isFinal: {{ $thesis->isAccUpFinal() ? 'true' : 'false' }},
                                                                accP1: {{ $thesis->acc_up_p1 ? 'true' : 'false' }},
                                                                accP2: {{ $thesis->acc_up_p2 ? 'true' : 'false' }},
                                                                p1Name: '{{ addslashes($thesis->pembimbing1->name ?? 'Dosen 1') }}',
                                                                p2Name: '{{ addslashes($thesis->pembimbing2->name ?? 'Dosen 2') }}'
                                                            })"
                                                            class="w-5 h-5 rounded-md flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-orange-600 hover:bg-orange-50 dark:hover:bg-slate-800 transition-colors cursor-pointer" 
                                                            title="Aksi Cepat Kaprodi: Kelola ACC Seminar" aria-label="Aksi Cepat Kaprodi: Kelola ACC Seminar">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-center">
                                    @if($thesis->isGraduated())
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 font-bold text-xs shadow-2xs">
                                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span>Lulus Sidang</span>
                                        </div>
                                    @else
                                        <div class="flex flex-col items-center gap-1.5">
                                            <!-- Dual Micro-Pill Status -->
                                            <div class="inline-flex items-center p-0.5 rounded-full {{ $thesis->isAccSidangFinal() ? 'bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/60 dark:border-emerald-800/50' : 'bg-slate-100 dark:bg-slate-800/80' }} gap-0.5">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $thesis->acc_sidang_p1 ? 'bg-emerald-500 text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400' }}" title="Pembimbing 1: {{ $thesis->acc_sidang_p1 ? 'Sudah ACC' : 'Belum ACC' }}">
                                                    <svg class="w-2.5 h-2.5 {{ $thesis->acc_sidang_p1 ? 'text-white' : 'text-slate-300 dark:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="{{ $thesis->acc_sidang_p1 ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12' }}"/></svg>
                                                    <span>P1</span>
                                                </span>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $thesis->acc_sidang_p2 ? 'bg-emerald-500 text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400' }}" title="Pembimbing 2: {{ $thesis->acc_sidang_p2 ? 'Sudah ACC' : 'Belum ACC' }}">
                                                    <svg class="w-2.5 h-2.5 {{ $thesis->acc_sidang_p2 ? 'text-white' : 'text-slate-300 dark:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="{{ $thesis->acc_sidang_p2 ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12' }}"/></svg>
                                                    <span>P2</span>
                                                </span>
                                            </div>

                                            <!-- Overall Badge & Action Trigger -->
                                            <div class="inline-flex items-center gap-1">
                                                @if($thesis->isAccSidangFinal())
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                        Siap Sidang
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ ($thesis->acc_sidang_p1 || $thesis->acc_sidang_p2) ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }}">
                                                        <span>Progres</span>
                                                        <span class="font-bold text-[11px]">({{ ($thesis->acc_sidang_p1 ? 1 : 0) + ($thesis->acc_sidang_p2 ? 1 : 0) }}/2)</span>
                                                    </span>
                                                @endif

                                                @if(in_array(Auth::user()->role, ['admin', 'kaprodi']))
                                                    <button type="button" 
                                                            @click="openModal({
                                                                thesisId: {{ $thesis->id }},
                                                                type: 'sidang',
                                                                typeName: 'Sidang Akhir',
                                                                studentName: '{{ addslashes(ucwords(strtolower($thesis->student->name))) }}',
                                                                studentNpm: '{{ $thesis->student->identifier }}',
                                                                isFinal: {{ $thesis->isAccSidangFinal() ? 'true' : 'false' }},
                                                                accP1: {{ $thesis->acc_sidang_p1 ? 'true' : 'false' }},
                                                                accP2: {{ $thesis->acc_sidang_p2 ? 'true' : 'false' }},
                                                                p1Name: '{{ addslashes($thesis->pembimbing1->name ?? 'Dosen 1') }}',
                                                                p2Name: '{{ addslashes($thesis->pembimbing2->name ?? 'Dosen 2') }}'
                                                            })"
                                                            class="w-5 h-5 rounded-md flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-orange-600 hover:bg-orange-50 dark:hover:bg-slate-800 transition-colors cursor-pointer" 
                                                            title="Aksi Cepat Kaprodi: Kelola ACC Sidang" aria-label="Aksi Cepat Kaprodi: Kelola ACC Sidang">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <a href="{{ route('theses.logbooks', $thesis->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-orange-50 hover:text-orange-600 hover:border-orange-200 dark:hover:bg-slate-700 dark:hover:text-orange-400 transition-all shadow-2xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state colspan="6" description="Coba kata kunci pencarian yang berbeda" icon="monitoring" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card View --}}
            <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($theses as $thesis)
                    <div class="p-4 space-y-3 bg-white dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <div class="font-bold text-sm text-slate-900 dark:text-white tracking-tight">
                                        {{ ucwords(strtolower($thesis->student->name)) }}
                                    </div>
                                    @if($thesis->isGraduated())
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                            Lulus
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-medium">
                                    <span class="font-mono">{{ $thesis->student->identifier }}</span>
                                    @if($thesis->student->entry_year)
                                        &bull; Angkatan {{ $thesis->student->entry_year }}
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-col items-end shrink-0">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-xl font-black text-xs {{ $thesis->total_sessions >= 8 ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : ($thesis->total_sessions >= 4 ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300') }}">
                                    {{ $thesis->total_sessions }} Sesi
                                </span>
                                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-0.5">
                                    P1: {{ $thesis->sessions_p1 }}x &bull; P2: {{ $thesis->sessions_p2 }}x
                                </span>
                            </div>
                        </div>

                        <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">
                            {{ $thesis->final_title ?? $thesis->title }}
                        </p>

                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/80 space-y-1.5 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-orange-100 dark:bg-orange-950/60 text-[11px] font-bold text-orange-700 dark:text-orange-300 shrink-0">1</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $thesis->pembimbing1 ? ($thesis->pembimbing1->name === strtoupper($thesis->pembimbing1->name) ? ucwords(strtolower($thesis->pembimbing1->name)) : $thesis->pembimbing1->name) : 'Belum Ditugaskan' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-300 shrink-0">2</span>
                                <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">{{ $thesis->pembimbing2 ? ($thesis->pembimbing2->name === strtoupper($thesis->pembimbing2->name) ? ucwords(strtolower($thesis->pembimbing2->name)) : $thesis->pembimbing2->name) : 'Belum Ditugaskan' }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <!-- ACC UP -->
                            <div class="p-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700/70 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-black uppercase text-slate-500 dark:text-slate-400">ACC UP</span>
                                    @if(!$thesis->isGraduated() && in_array(Auth::user()->role, ['admin', 'kaprodi']))
                                        <button type="button"
                                                @click="openModal({
                                                    thesisId: {{ $thesis->id }},
                                                    type: 'up',
                                                    typeName: 'Seminar UP',
                                                    studentName: '{{ addslashes(ucwords(strtolower($thesis->student->name))) }}',
                                                    studentNpm: '{{ $thesis->student->identifier }}',
                                                    isFinal: {{ $thesis->isAccUpFinal() ? 'true' : 'false' }},
                                                    accP1: {{ $thesis->acc_up_p1 ? 'true' : 'false' }},
                                                    accP2: {{ $thesis->acc_up_p2 ? 'true' : 'false' }},
                                                    p1Name: '{{ addslashes($thesis->pembimbing1->name ?? 'Dosen 1') }}',
                                                    p2Name: '{{ addslashes($thesis->pembimbing2->name ?? 'Dosen 2') }}'
                                                })"
                                                class="p-1 rounded-md text-slate-500 hover:text-orange-600 hover:bg-orange-50 dark:hover:bg-slate-700 cursor-pointer"
                                                title="Kelola ACC Seminar" aria-label="Kelola ACC Seminar {{ $thesis->student->name }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                </div>
                                @if($thesis->isGraduated())
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">Selesai</span>
                                @elseif($thesis->isAccUpFinal())
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">Siap Seminar (2/2)</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($thesis->acc_up_p1 || $thesis->acc_up_p2) ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                                        Progres ({{ ($thesis->acc_up_p1 ? 1 : 0) + ($thesis->acc_up_p2 ? 1 : 0) }}/2)
                                    </span>
                                @endif
                            </div>

                            <!-- ACC Sidang -->
                            <div class="p-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700/70 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-black uppercase text-slate-500 dark:text-slate-400">ACC Sidang</span>
                                    @if(!$thesis->isGraduated() && in_array(Auth::user()->role, ['admin', 'kaprodi']))
                                        <button type="button"
                                                @click="openModal({
                                                    thesisId: {{ $thesis->id }},
                                                    type: 'sidang',
                                                    typeName: 'Sidang Akhir',
                                                    studentName: '{{ addslashes(ucwords(strtolower($thesis->student->name))) }}',
                                                    studentNpm: '{{ $thesis->student->identifier }}',
                                                    isFinal: {{ $thesis->isAccSidangFinal() ? 'true' : 'false' }},
                                                    accP1: {{ $thesis->acc_sidang_p1 ? 'true' : 'false' }},
                                                    accP2: {{ $thesis->acc_sidang_p2 ? 'true' : 'false' }},
                                                    p1Name: '{{ addslashes($thesis->pembimbing1->name ?? 'Dosen 1') }}',
                                                    p2Name: '{{ addslashes($thesis->pembimbing2->name ?? 'Dosen 2') }}'
                                                })"
                                                class="p-1 rounded-md text-slate-500 hover:text-orange-600 hover:bg-orange-50 dark:hover:bg-slate-700 cursor-pointer"
                                                title="Kelola ACC Sidang" aria-label="Kelola ACC Sidang {{ $thesis->student->name }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                    @endif
                                </div>
                                @if($thesis->isGraduated())
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">Lulus Sidang</span>
                                @elseif($thesis->isAccSidangFinal())
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">Siap Sidang (2/2)</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($thesis->acc_sidang_p1 || $thesis->acc_sidang_p2) ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                                        Progres ({{ ($thesis->acc_sidang_p1 ? 1 : 0) + ($thesis->acc_sidang_p2 ? 1 : 0) }}/2)
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <a href="{{ route('theses.logbooks', $thesis->id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                Detail Logbook
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="py-12 px-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Tidak ditemukan data monitoring yang cocok dengan filter pencarian.
                    </div>
                @endforelse
            </div>
        </x-table-card>

        <!-- Hidden Form for Kaprodi ACC Submission -->
        <form id="kaprodi-acc-form" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="slot" id="kaprodi-acc-slot" value="all">
            <input type="hidden" name="via_kaprodi" value="1">
        </form>

        <!-- Centralized Kaprodi Quick ACC Modal Dialog -->
        <div x-show="isOpen" 
             x-cloak 
             role="dialog"
             aria-modal="true"
             class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="isOpen = false">
          
          <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-200/80 dark:border-slate-700 w-full max-w-sm overflow-hidden"
               @click.away="isOpen = false"
               x-transition:enter="transition ease-out duration-200"
               x-transition:enter-start="opacity-0 scale-95 translate-y-2"
               x-transition:enter-end="opacity-100 scale-100 translate-y-0"
               x-transition:leave="transition ease-in duration-150"
               x-transition:leave-start="opacity-100 scale-100 translate-y-0"
               x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            
            <!-- Modal Header -->
            <div class="p-4 border-b border-slate-100 dark:border-slate-700/80 flex items-center justify-between bg-slate-50/50 dark:bg-slate-800/50">
              <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-orange-500/10 text-orange-600 dark:text-orange-400 flex items-center justify-center shadow-2xs shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                  </svg>
                </span>
                <div>
                  <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100" x-text="'Kelola ACC ' + modalData.typeName"></h3>
                  <p class="text-[11px] text-slate-500 dark:text-slate-400">Persetujuan Seminar & Sidang Mahasiswa</p>
                </div>
              </div>
              <button @click="isOpen = false" type="button" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 text-lg font-bold transition-colors cursor-pointer">&times;</button>
            </div>

            <!-- Modal Body -->
            <div class="p-4 space-y-3.5">
              <!-- Student Info Box -->
              <div class="p-3 bg-slate-50 dark:bg-slate-900/60 rounded-xl border border-slate-100 dark:border-slate-700/60">
                <div class="text-xs font-bold text-slate-900 dark:text-white" x-text="modalData.studentName"></div>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="modalData.studentNpm"></div>
                
                <div class="mt-2.5 pt-2 border-t border-slate-200/60 dark:border-slate-800 flex items-center justify-between text-xs">
                  <span class="text-slate-500 dark:text-slate-400 text-[11px]">Status Saat Ini:</span>
                  <template x-if="modalData.isFinal">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                      Siap <span x-text="modalData.type === 'up' ? 'Seminar' : 'Sidang'"></span> (Lengkap)
                    </span>
                  </template>
                  <template x-if="!modalData.isFinal">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200/60 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                      Belum Lengkap
                    </span>
                  </template>
                </div>
              </div>

              <!-- Action Buttons -->
              <div class="space-y-2 pt-1">
                <!-- Full ACC Toggle (Primary) -->
                <template x-if="!modalData.isFinal">
                  <button type="button" 
                          @click="submitAcc('all')"
                          class="w-full py-2.5 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Beri ACC Penuh (P1 & P2)</span>
                  </button>
                </template>

                <template x-if="modalData.isFinal">
                  <button type="button" 
                          @click="submitAcc('all')"
                          class="w-full py-2.5 px-3 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Batalkan Semua Persetujuan (Reset)</span>
                  </button>
                </template>

                <!-- Secondary Actions: Individual Slots -->
                <div class="pt-2 border-t border-slate-100 dark:border-slate-700/60">
                  <p class="text-[11px] uppercase font-bold text-slate-500 dark:text-slate-400 mb-1.5">Atau Ubah per Pembimbing:</p>
                  <div class="grid grid-cols-2 gap-2">
                    <button type="button" 
                            @click="submitAcc('p1')"
                            class="py-1.5 px-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700/80 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-[11px] font-semibold transition-colors text-center cursor-pointer">
                      <span x-text="modalData.accP1 ? 'Cabut ACC P1' : 'Beri ACC P1'"></span>
                    </button>
                    <button type="button" 
                            @click="submitAcc('p2')"
                            class="py-1.5 px-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700/80 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-[11px] font-semibold transition-colors text-center cursor-pointer">
                      <span x-text="modalData.accP2 ? 'Cabut ACC P2' : 'Beri ACC P2'"></span>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-3 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-100 dark:border-slate-700/80 flex justify-end">
              <button type="button" @click="isOpen = false" class="px-3 py-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                Batal
              </button>
            </div>

          </div>
        </div>

        <script>
            function monitoringAccModal() {
                return {
                    isOpen: false,
                    modalData: {
                        thesisId: null,
                        type: 'up',
                        typeName: '',
                        studentName: '',
                        studentNpm: '',
                        isFinal: false,
                        accP1: false,
                        accP2: false,
                        p1Name: '',
                        p2Name: ''
                    },
                    openModal(data) {
                        this.modalData = data;
                        this.isOpen = true;
                    },
                    submitAcc(slot) {
                        const form = document.getElementById('kaprodi-acc-form');
                        if (!form) return;
                        form.action = `/theses/${this.modalData.thesisId}/toggle-acc/${this.modalData.type}`;
                        document.getElementById('kaprodi-acc-slot').value = slot;
                        form.submit();
                    }
                }
            }
        </script>
    </div>
</x-app-layout>
