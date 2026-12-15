<x-app-layout>
    @section('title', 'Beban Kerja Dosen')

    <div class="space-y-6" x-data="{ search: '' }">
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Matriks Beban Kerja Dosen</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Akumulasi bimbingan Dosen PA, MBKM (Pembimbing 1 &amp; 2), dan Tugas Akhir (Pembimbing 1 &amp; 2) {{ $selectedPeriod ? '— ' . $selectedPeriod->name : '' }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <input type="text" x-model="search" placeholder="Cari nama atau NIDN dosen..."
                           class="h-10 w-64 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    <a href="{{ route('executive.index', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        &larr; Kembali
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-3 px-4 text-left font-semibold">Dosen</th>
                            <th class="py-3 px-3 text-center font-semibold">PA</th>
                            <th class="py-3 px-3 text-center font-semibold">MBKM P1</th>
                            <th class="py-3 px-3 text-center font-semibold">MBKM P2</th>
                            <th class="py-3 px-3 text-center font-semibold">TA P1</th>
                            <th class="py-3 px-3 text-center font-semibold">TA P2</th>
                            <th class="py-3 px-3 text-center font-semibold">Total</th>
                            <th class="py-3 px-4 text-right font-semibold">Status Beban</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($workload as $row)
                            @php
                                $badgeClass = match ($row['status_level']) {
                                    'Overload' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                    'Padat' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                    default => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                };
                                $searchBlob = strtolower($row['name'] . ' ' . ($row['identifier'] ?? ''));
                            @endphp
                            <tr x-show="search === '' || {{ \Illuminate\Support\Js::from($searchBlob) }}.includes(search.toLowerCase())">
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $row['name'] }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $row['identifier'] ?: '-' }}</p>
                                </td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['pa_count'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['mbkm_p1_count'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['mbkm_p2_count'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['thesis_p1_count'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['thesis_p2_count'] }}</td>
                                <td class="py-3 px-3 text-center font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $row['total_load'] }}</td>
                                <td class="py-3 px-4 text-right">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                        {{ $row['status_level'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data dosen aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
