@php
    $previousOnly = $previousOnly ?? true;
    $snapshots = ($academicSnapshots ?? collect())->values();
    $defaultSnapshot = $snapshots->firstWhere('academic_period_id', $activeAcademicPeriod?->id) ?? $snapshots->first();
@endphp

<div
    x-data="{ selectedId: @js((string) ($defaultSnapshot?->id ?? '')) }"
    class="p-6 sm:p-8 space-y-6"
>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">
                {{ $previousOnly ? 'Riwayat Akademik Semester Sebelumnya' : 'Riwayat Akademik & Kartu Rencana Studi (KRS)' }}
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                @if($previousOnly)
                    Ringkasan KRS dan prestasi akademik dari semester sebelumnya yang telah tersinkronisasi dari Neo Feeder PDDIKTI.
                @else
                    Data akademik tersinkronisasi dari Neo Feeder PDDIKTI untuk seluruh semester (aktif maupun riwayat).
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($previousOnly)
                <a
                    href="{{ route('perwalian.academic-history') }}"
                    class="inline-flex items-center gap-1.5 h-10 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    Lihat Semester Aktif &amp; Lengkap
                </a>
            @endif

            @if($snapshots->count() > 1)
                <select
                    x-model="selectedId"
                    aria-label="Pilih Periode Akademik"
                    class="h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                >
                    @foreach($snapshots as $snap)
                        <option value="{{ $snap->id }}">{{ $snap->academicPeriod?->name ?? ('Periode #' . $snap->academic_period_id) }}</option>
                    @endforeach
                </select>
            @elseif($defaultSnapshot)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                    {{ $defaultSnapshot->academicPeriod?->name ?? '-' }}
                </span>
            @endif
        </div>
    </div>

    @if($snapshots->isNotEmpty())
        {{-- Ringkasan Riwayat Lintas Semester --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Ringkasan Riwayat KRS &amp; Prestasi per Semester</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/50 dark:bg-slate-800/30">
                        <tr>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Semester</th>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status KRS</th>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">IPS</th>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">IPK</th>
                            <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($snapshots as $row)
                            <tr
                                :class="selectedId === @js((string) $row->id) ? 'bg-orange-50/60 dark:bg-orange-950/20' : 'hover:bg-slate-50/50 dark:hover:bg-slate-800/20'"
                                class="transition-colors"
                            >
                                <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                    {{ $row->academicPeriod?->name ?? ('Periode #' . $row->academic_period_id) }}
                                    @if($row->academicPeriod?->code)
                                        <span class="ml-1 text-[11px] font-mono text-slate-400">({{ $row->academicPeriod->code }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $row->krs_submitted ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                                        {{ $row->krs_submitted ? 'Sudah KRS (' . $row->krs_course_count . ' MK)' : 'Belum KRS' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100 tabular-nums">{{ $row->krs_total_sks }} SKS</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-700 dark:text-slate-200 tabular-nums">{{ $row->ips !== null ? number_format((float) $row->ips, 2) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-700 dark:text-slate-200 tabular-nums">{{ $row->ipk !== null ? number_format((float) $row->ipk, 2) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="selectedId = @js((string) $row->id)"
                                        :class="selectedId === @js((string) $row->id)
                                            ? 'bg-orange-600 text-white border-orange-600'
                                            : 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                        class="h-7 px-2.5 rounded-lg border text-[11px] font-semibold cursor-pointer transition-colors"
                                    >
                                        Lihat MK
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @forelse($snapshots as $snap)
        <div x-show="selectedId === @js((string) $snap->id)" @if($defaultSnapshot && $snap->id !== $defaultSnapshot->id) x-cloak @endif class="space-y-6">
            {{-- Summary KPI --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status KRS</p>
                    <p class="text-base font-bold mt-1 {{ $snap->krs_submitted ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                        {{ $snap->krs_submitted ? 'Sudah Isi KRS' : 'Belum Isi KRS' }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $snap->krs_course_count }} mata kuliah</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total SKS Semester</p>
                    <p class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $snap->krs_total_sks }} SKS</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Status: {{ $snap->akm_status ?? 'Aktif' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">IPS Terakhir</p>
                    <p class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">
                        {{ $snap->ips !== null ? number_format((float) $snap->ips, 2) : '-' }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Indeks Prestasi Semester</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">IPK Kumulatif</p>
                    <p class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">
                        {{ $snap->ipk !== null ? number_format((float) $snap->ipk, 2) : '-' }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ $snap->sks_total !== null ? 'Total lulus: ' . $snap->sks_total . ' SKS' : 'Kumulatif Neo Feeder' }}
                    </p>
                </div>
            </div>

            {{-- Courses Table --}}
            @if($snap->krs_submitted && ! empty($snap->krs_courses))
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                            <thead class="bg-slate-50/80 dark:bg-slate-800/50">
                                <tr>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 w-12">No</th>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kode MK</th>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Mata Kuliah</th>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kelas</th>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($snap->krs_courses as $idx => $course)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                        <td class="px-4 py-3 text-slate-500 dark:text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
                                        <td class="px-4 py-3 font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ $course['kode'] ?? '-' }}</td>
                                        <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $course['nama'] ?? '-' }}</td>
                                        <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $course['kelas'] ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right font-bold text-slate-800 dark:text-slate-100 tabular-nums whitespace-nowrap">{{ $course['sks'] ?? 0 }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-200 dark:border-slate-800">
                                <tr>
                                    <td colspan="4" class="px-4 py-3 text-right font-bold text-slate-700 dark:text-slate-200">Total SKS Diambil</td>
                                    <td class="px-4 py-3 text-right font-bold text-orange-600 dark:text-orange-400 tabular-nums">{{ $snap->krs_total_sks }} SKS</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @else
                <div class="p-6 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 text-center space-y-1">
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Daftar Mata Kuliah KRS</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Data mata kuliah KRS pada periode ini belum terdeteksi pada hasil sinkronisasi Neo Feeder terakhir.
                    </p>
                </div>
            @endif

            @if($snap->synced_at)
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Terakhir disinkronkan: {{ $snap->synced_at->locale('id')->translatedFormat('d M Y H:i') }} WIB
                </p>
            @endif
        </div>
    @empty
        <div class="p-8 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 text-center space-y-1">
            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Data KRS Belum Tersinkron</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Data KRS dan IPS/IPK dari Neo Feeder PDDIKTI belum disinkronkan untuk akun Anda. Silakan hubungi Admin/Kaprodi atau pantau setelah sinkronisasi berkala.
            </p>
        </div>
    @endforelse
</div>
