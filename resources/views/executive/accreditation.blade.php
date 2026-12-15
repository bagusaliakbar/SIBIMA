<x-app-layout>
    @section('title', 'Laporan AMI & Akreditasi')

    <div class="space-y-6">
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Laporan AMI &amp; Akreditasi (LKPS)</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Rekapitulasi capaian mahasiswa per angkatan dan kesehatan MoU mitra untuk kebutuhan Audit Mutu Internal &amp; borang akreditasi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('executive.export.pdf', request()->query()) }}" target="_blank"
                       class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                        <span>Cetak PDF</span>
                    </a>
                    <a href="{{ route('executive.export.excel', request()->query()) }}"
                       class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                        <span>Export Excel</span>
                    </a>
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
                            <th class="py-3 px-4 text-left font-semibold">Angkatan</th>
                            <th class="py-3 px-3 text-center font-semibold">Total Mhs</th>
                            <th class="py-3 px-3 text-center font-semibold">Perwalian</th>
                            <th class="py-3 px-3 text-center font-semibold">MBKM</th>
                            <th class="py-3 px-3 text-center font-semibold">Skripsi Aktif</th>
                            <th class="py-3 px-3 text-center font-semibold">Lulus</th>
                            <th class="py-3 px-3 text-center font-semibold">% Lulus</th>
                            <th class="py-3 px-4 text-right font-semibold">Rata-rata IPK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($cohortTable as $row)
                            <tr>
                                <td class="py-3 px-4 font-bold text-slate-800 dark:text-slate-100">{{ $row['entry_year'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['total_students'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-blue-700 dark:text-blue-300 font-semibold">{{ $row['advising_done'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-emerald-700 dark:text-emerald-300 font-semibold">{{ $row['mbkm_count'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-orange-700 dark:text-orange-300 font-semibold">{{ $row['thesis_active'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-800 dark:text-slate-100 font-bold">{{ $row['graduated_count'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $row['graduation_rate'] }}%</td>
                                <td class="py-3 px-4 text-right tabular-nums font-semibold text-slate-800 dark:text-slate-100">{{ number_format((float) $row['avg_ipk'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data angkatan mahasiswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Partner MoU Health --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Status Kesehatan MoU Mitra MBKM</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Aktif: {{ $mouHealth['active'] }} &middot; Segera Berakhir (&le; 60 hari): {{ $mouHealth['expiring'] }} &middot; Kedaluwarsa: {{ $mouHealth['expired'] }}
                </p>
            </div>
            @if($alerts['mous']->isNotEmpty())
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($alerts['mous'] as $partner)
                        <div class="py-2.5 flex items-center justify-between gap-4 text-xs">
                            <div>
                                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $partner->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">No. MoU: {{ $partner->mou_number ?: '-' }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                Berakhir: {{ $partner->mou_end_date?->translatedFormat('d M Y') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
