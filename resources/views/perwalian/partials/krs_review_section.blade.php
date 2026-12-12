{{-- Detail KRS Neo Feeder inside Alpine Review Modal (expects reviewData.krs) --}}
<div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 overflow-hidden">
    <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Data KRS Neo Feeder</span>
            <span
                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border"
                :class="reviewData.krs && reviewData.krs.submitted
                    ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60'
                    : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                x-text="reviewData.krs && reviewData.krs.synced
                    ? (reviewData.krs.submitted ? ('Sudah KRS · ' + reviewData.krs.totalSks + ' SKS (' + reviewData.krs.courseCount + ' MK)') : 'Belum Isi KRS')
                    : 'Belum Tersinkron'"
            ></span>
        </div>
        <div x-show="reviewData.krs && (reviewData.krs.ips !== null || reviewData.krs.ipk !== null)" x-cloak class="flex items-center gap-3 text-[11px] font-semibold text-slate-600 dark:text-slate-300 tabular-nums">
            <span x-show="reviewData.krs && reviewData.krs.ips !== null" x-text="'IPS: ' + reviewData.krs.ips"></span>
            <span x-show="reviewData.krs && reviewData.krs.ipk !== null" x-text="'IPK: ' + reviewData.krs.ipk"></span>
        </div>
    </div>

    <template x-if="reviewData.krs && reviewData.krs.courses && reviewData.krs.courses.length > 0">
        <div class="max-h-48 overflow-y-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-left text-xs">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40 sticky top-0">
                    <tr>
                        <th class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kode</th>
                        <th class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mata Kuliah</th>
                        <th class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kelas</th>
                        <th class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Nilai</th>
                        <th class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="(mk, idx) in reviewData.krs.courses" :key="idx">
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <td class="px-3 py-2 font-mono text-[11px] text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="mk.kode || '-'"></td>
                            <td class="px-3 py-2 text-slate-800 dark:text-slate-100 font-medium" x-text="mk.nama || '-'"></td>
                            <td class="px-3 py-2 text-center text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="mk.kelas || '-'"></td>
                            <td class="px-3 py-2 text-center whitespace-nowrap">
                                <span
                                    x-show="mk.nilai_huruf"
                                    :class="mk.is_failed ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'"
                                    class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border"
                                    x-text="mk.nilai_huruf"
                                ></span>
                                <span x-show="!mk.nilai_huruf" class="text-slate-400">-</span>
                            </td>
                            <td class="px-3 py-2 text-right font-semibold text-slate-800 dark:text-slate-100 tabular-nums whitespace-nowrap" x-text="mk.sks ?? 0"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </template>

    <template x-if="!reviewData.krs || !reviewData.krs.courses || reviewData.krs.courses.length === 0">
        <p class="px-3.5 py-3 text-xs text-slate-500 dark:text-slate-400">
            Daftar mata kuliah KRS dari Neo Feeder belum tersedia untuk periode ini.
        </p>
    </template>
</div>
