<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100 leading-tight">
                    Dashboard Alumni
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Ringkasan profil lulusan, keterserapan karier, sebaran kota &amp; instansi, serta pembaruan data terbaru.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('alumni.index') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    <span>Buka Direktori Alumni</span>
                </a>
                @if($user->role === 'mahasiswa')
                    <a href="{{ route('alumni.my-profile') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span>Profil Karier Saya</span>
                    </a>
                @endif
                @if($isManager)
                    <a href="{{ route('alumni.analytics') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                        <span>Analitik &amp; LKPS</span>
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6 space-y-6">
        {{-- Alert unsynced graduates for Admin/Kaprodi --}}
        @if($isManager && $unsyncedGraduatesCount > 0)
            <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-950 dark:text-amber-100">{{ $unsyncedGraduatesCount }} Lulusan Baru Siap Disinkronkan</p>
                        <p class="text-xs text-amber-800 dark:text-amber-200 mt-0.5">Terdapat data yudisium yang sudah disetujui namun belum masuk ke direktori alumni.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('alumni.sync-graduates') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="h-10 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        <span>Sinkronkan Sekarang</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Alumni Terdata</span>
                    <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200/70 dark:border-blue-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3">{{ number_format($kpis['total_alumni']) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ number_format($linkedAccountCount) }} akun terhubung</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Tingkat Keterserapan</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3">{{ $kpis['absorption_rate'] }}%</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ number_format($kpis['absorbed_count']) }} bekerja / wirausaha / studi lanjut</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-rata Masa Tunggu</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200/70 dark:border-amber-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3">{{ $kpis['avg_waiting_months'] }} <span class="text-sm font-medium text-slate-500 dark:text-slate-400">bulan</span></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Sejak kelulusan hingga pekerjaan pertama</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Relevansi Bidang Tinggi</span>
                    <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 border border-orange-200/70 dark:border-orange-800/60 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-3">{{ $kpis['high_relevance_rate'] }}%</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ number_format($totalCareers) }} riwayat karier tercatat</p>
            </div>
        </div>

        {{-- Middle Grid: Status Distribution & Graduation Trend --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Distribusi Status Alumni</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Komposisi status aktivitas lulusan saat ini</p>
                    </div>
                </div>
                <div class="space-y-3">
                    @forelse($statusDistribution as $row)
                        @php
                            $barClass = match($row['key']) {
                                'working' => 'bg-emerald-500',
                                'entrepreneur' => 'bg-orange-500',
                                'further_study' => 'bg-blue-500',
                                'job_seeking' => 'bg-amber-500',
                                default => 'bg-slate-400',
                            };
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $row['label'] }}</span>
                                <span class="text-slate-500 dark:text-slate-400">{{ number_format($row['count']) }} ({{ $row['pct'] }}%)</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full {{ $barClass }}" style="width: {{ min(100, max(0, $row['pct'])) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada data status alumni.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Ringkasan per Tahun Lulus</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Perbandingan total alumni dan lulusan terserap (6 tahun terakhir)</p>
                </div>
                @if($graduationTrend->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-500 dark:text-slate-400">
                                    <th class="py-2 pr-3 font-semibold">Tahun</th>
                                    <th class="py-2 px-3 font-semibold text-right">Total Alumni</th>
                                    <th class="py-2 px-3 font-semibold text-right">Terserap</th>
                                    <th class="py-2 pl-3 font-semibold text-right">Rasio</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($graduationTrend as $t)
                                    @php $rate = $t['total'] > 0 ? round(($t['absorbed'] / $t['total']) * 100, 1) : 0; @endphp
                                    <tr>
                                        <td class="py-2.5 pr-3 font-bold text-slate-800 dark:text-slate-100">{{ $t['year'] }}</td>
                                        <td class="py-2.5 px-3 text-right text-slate-700 dark:text-slate-300">{{ number_format($t['total']) }}</td>
                                        <td class="py-2.5 px-3 text-right text-emerald-700 dark:text-emerald-400 font-semibold">{{ number_format($t['absorbed']) }}</td>
                                        <td class="py-2.5 pl-3 text-right">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                {{ $rate }}%
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400 py-6 text-center">Belum ada data tahun lulus alumni.</p>
                @endif
            </div>
        </div>

        {{-- Bottom Grid: Top Cities, Top Companies & Recent Updates --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Kota Domisili Terbanyak</h3>
                @forelse($topCities as $city => $count)
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100 dark:border-slate-800 last:border-0">
                        <span class="text-slate-700 dark:text-slate-200 truncate pr-3">{{ $city }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold shrink-0">{{ $count }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada data kota domisili.</p>
                @endforelse
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Instansi / Perusahaan Terbanyak</h3>
                @forelse($topCompanies as $company => $count)
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100 dark:border-slate-800 last:border-0">
                        <span class="text-slate-700 dark:text-slate-200 truncate pr-3">{{ $company }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 font-semibold shrink-0">{{ $count }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada data instansi/perusahaan.</p>
                @endforelse
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Pembaruan Terbaru</h3>
                    <a href="{{ route('alumni.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">Lihat semua &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($recentAlumni as $item)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $item->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                    {{ $item->company_name ?: ($item->study_program ?: '-') }}@if($item->graduation_year) · Lulus {{ $item->graduation_year }}@endif
                                </p>
                            </div>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0">
                                {{ \App\Models\AlumniProfile::EMPLOYMENT_STATUSES[$item->employment_status] ?? 'Alumni' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400 py-4 text-center">Belum ada pembaruan data alumni.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
