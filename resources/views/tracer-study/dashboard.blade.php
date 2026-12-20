<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100 leading-tight">
                    Dashboard Tracer Study &amp; Survei
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Ringkasan capaian kuesioner Tracer Study Kemdikti dan partisipasi survei kepuasan stakeholder.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('tracer-study.index') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                    <span>Rekap Tracer Study</span>
                </a>
                <a href="{{ route('tracer-study.employer-surveys') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                    <span>Hasil Survei Kepuasan</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 space-y-6">
        {{-- Period Filter --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                    Periode: {{ $selectedPeriodId ? ($periods->firstWhere('id', $selectedPeriodId)?->name ?? 'Dipilih') : 'Semua Periode' }}
                </span>
            </div>
            <form method="GET" action="{{ route('tracer-study.dashboard') }}" class="flex items-center gap-2">
                <select name="academic_period_id" onchange="this.form.submit()"
                        style="padding-right: 2.25rem !important; padding-left: 0.875rem !important;"
                        class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-semibold text-slate-800 dark:text-slate-100 cursor-pointer">
                    <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Respons Tracer Study</span>
                    <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200/70 dark:border-blue-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3 tabular-nums">{{ number_format($totalResponses) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ number_format($verifiedResponses) }} sudah terverifikasi</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Lulusan Terserap (F8)</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3 tabular-nums">{{ $absorptionRate }}%</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ number_format($absorbedCount) }} bekerja / wirausaha / studi lanjut</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-rata Masa Tunggu</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200/70 dark:border-amber-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3 tabular-nums">{{ $avgWaitingMonths }} <span class="text-sm font-medium text-slate-500 dark:text-slate-400">bulan</span></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Berdasarkan indikator F502</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Survei Kepuasan</span>
                    <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 border border-orange-200/70 dark:border-orange-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3 tabular-nums">{{ number_format($allSurveys->count() + $employerSurveyCount) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ number_format($allSurveys->count()) }} internal · {{ number_format($employerSurveyCount) }} pengguna lulusan</p>
            </div>
        </div>

        {{-- Middle Grid: Distribusi F8 & Ringkasan Survei Kepuasan --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Distribusi Status Lulusan (F8)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Komposisi status alumni menurut standar Kemdikti</p>
                </div>
                <div class="space-y-3">
                    @forelse($f8Distribution as $row)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1 gap-2">
                                <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">{{ $row['label'] }}</span>
                                <span class="text-slate-500 dark:text-slate-400 shrink-0 tabular-nums">{{ number_format($row['count']) }} ({{ $row['pct'] }}%)</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full {{ in_array($row['code'], [1, 3, 4], true) ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ min(100, max(0, $row['pct'])) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada data respons Tracer Study.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Partisipasi Survei Kepuasan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Jumlah responden dan skor rata-rata per kategori</p>
                    </div>
                    <a href="{{ route('tracer-study.manage-surveys.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">Kelola &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-3 font-semibold">Kategori</th>
                                <th class="py-2 px-3 font-semibold text-right">Responden</th>
                                <th class="py-2 pl-3 font-semibold text-right">Skor Rata-rata</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($categorySummaries as $cat)
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold text-slate-700 dark:text-slate-200">{{ $cat['label'] }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ number_format($cat['count']) }}</td>
                                    <td class="py-2.5 pl-3 text-right">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 tabular-nums">
                                            {{ $cat['avg_score'] > 0 ? number_format($cat['avg_score'], 2) : '-' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                            <tr>
                                <td class="py-2.5 pr-3 font-semibold text-slate-700 dark:text-slate-200">Pengguna Lulusan</td>
                                <td class="py-2.5 px-3 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ number_format($employerSurveyCount) }}</td>
                                <td class="py-2.5 pl-3 text-right">
                                    <a href="{{ route('tracer-study.employer-surveys') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">Lihat &rarr;</a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Recent Tracer Study Submissions --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Respons Tracer Study Terbaru</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">8 pengisian kuesioner terakhir</p>
                </div>
                <a href="{{ route('tracer-study.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">Lihat semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                            <th class="py-2.5 px-5 font-semibold">Alumni</th>
                            <th class="py-2.5 px-4 font-semibold">Prodi</th>
                            <th class="py-2.5 px-4 font-semibold">Instansi</th>
                            <th class="py-2.5 px-4 font-semibold text-center">Status</th>
                            <th class="py-2.5 px-5 font-semibold text-right">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentTracers as $item)
                            <tr>
                                <td class="py-3 px-5">
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $item->name }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $item->nim }}</p>
                                </td>
                                <td class="py-3 px-4 text-slate-700 dark:text-slate-300">{{ $item->study_program ?: '-' }}</td>
                                <td class="py-3 px-4 text-slate-700 dark:text-slate-300">{{ $item->company_name ?: '-' }}</td>
                                <td class="py-3 px-4 text-center">
                                    @if($item->status === 'verified')
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Terverifikasi</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Menunggu</span>
                                    @endif
                                </td>
                                <td class="py-3 px-5 text-right text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $item->created_at?->translatedFormat('d M Y') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500 dark:text-slate-400">Belum ada respons Tracer Study pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
