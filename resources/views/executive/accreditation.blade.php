<x-app-layout>
    @section('title', 'Laporan AMI & Akreditasi (LKPS)')

    <div class="space-y-6">
        {{-- 2-Tier Header & 1-Click Export Bundle --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                            Paket Borang Akreditasi &amp; AMI
                        </span>
                        @if($selectedPeriod)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                Periode: {{ $selectedPeriod->name }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Laporan AMI &amp; Akreditasi (LKPS)</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Bundel data lintas modul otomatis: Tugas Akhir &amp; Masa Studi, Perwalian &amp; IPK, MBKM &amp; Konversi SKS, Tracer Study IKU 1, serta Indeks Kepuasan Stakeholder.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('executive.export.excel', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Export Paket Excel LKPS (5 Sheet)</span>
                    </a>
                    <a href="{{ route('executive.export.pdf', request()->query()) }}" target="_blank"
                       class="h-10 px-4 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span>Cetak Bundel PDF AMI</span>
                    </a>
                    <a href="{{ route('executive.index', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        &larr; Kembali
                    </a>
                </div>
            </div>

            {{-- Tier 2: Filter Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('executive.accreditation') }}" class="flex flex-wrap items-center gap-2.5">
                    <select name="period_id" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}" @selected((int) ($filters['period_id'] ?? 0) === (int) $period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>

                    <select name="study_program" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Program Studi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(($filters['study_program'] ?? '') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>

                    <select name="entry_year" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $yr)
                            <option value="{{ $yr }}" @selected((string) ($filters['entry_year'] ?? '') === (string) $yr)>Angkatan {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </section>

        {{-- 5 Cross-Module LKPS Summary Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Perwalian &amp; IPK</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ number_format((float) $kpis['avg_ipk'], 2) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['advising_done'] }}/{{ $kpis['total_students'] }} mhs perwalian ({{ $kpis['advising_rate'] }}%)</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Masa Studi &amp; Lulus</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1 tabular-nums">
                    {{ $kpis['avg_study_years'] > 0 ? number_format((float) $kpis['avg_study_years'], 2) . ' thn' : '-' }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['thesis_graduated'] }} lulus &middot; Tepat waktu {{ $kpis['on_time_rate'] }}%</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">MBKM &amp; Konversi SKS</p>
                <p class="text-2xl font-bold text-blue-700 dark:text-blue-400 mt-1 tabular-nums">{{ number_format($kpis['mbkm_total_sks']) }} <span class="text-sm font-semibold">SKS</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['mbkm_active'] + $kpis['mbkm_completed'] }} peserta aktif/selesai</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Tracer Study (IKU 1)</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $kpis['tracer_iku_rate'] }}%</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['tracer_respondents'] }} responden &middot; Tunggu {{ $kpis['tracer_avg_waiting'] }} bln</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Indeks Kepuasan</p>
                <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ number_format((float) $kpis['satisfaction_avg_score'], 2) }} <span class="text-sm font-semibold">/ 4.00</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Dari {{ number_format($kpis['satisfaction_respondents']) }} responden survei</p>
            </div>
        </section>

        {{-- Tabel 1: Mahasiswa, Perwalian, MBKM, Skripsi & Masa Studi per Angkatan --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">1. Rekapitulasi Mahasiswa, Masa Studi &amp; IPK per Angkatan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Sumber data: Modul Perwalian, MBKM, dan Tugas Akhir / Yudisium.</p>
            </div>
            <div class="overflow-x-auto">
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
                            <th class="py-3 px-3 text-center font-semibold">Masa Studi</th>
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
                                <td class="py-3 px-3 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ ($row['avg_study_years'] ?? 0) > 0 ? number_format((float) $row['avg_study_years'], 2) . ' thn' : '-' }}</td>
                                <td class="py-3 px-4 text-right tabular-nums font-semibold text-slate-800 dark:text-slate-100">{{ number_format((float) $row['avg_ipk'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data angkatan mahasiswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Tabel 2 & 3: MBKM + Tracer Study --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Tabel 2: Partisipasi & Konversi SKS MBKM --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">2. Partisipasi &amp; Konversi SKS MBKM</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Rekapitulasi peserta per program dan total SKS konversi.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="py-3 px-4 text-left font-semibold">Program MBKM</th>
                                <th class="py-3 px-3 text-center font-semibold">Aktif</th>
                                <th class="py-3 px-3 text-center font-semibold">Selesai</th>
                                <th class="py-3 px-3 text-center font-semibold">Total SKS</th>
                                <th class="py-3 px-4 text-right font-semibold">Rata-rata Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($mbkmSummary as $row)
                                <tr>
                                    <td class="py-3 px-4 font-semibold text-slate-800 dark:text-slate-100">{{ $row['program_name'] }}</td>
                                    <td class="py-3 px-3 text-center tabular-nums text-blue-700 dark:text-blue-300 font-semibold">{{ $row['active_count'] }}</td>
                                    <td class="py-3 px-3 text-center tabular-nums text-emerald-700 dark:text-emerald-300 font-semibold">{{ $row['completed_count'] }}</td>
                                    <td class="py-3 px-3 text-center tabular-nums font-bold text-slate-800 dark:text-slate-100">{{ $row['total_sks'] }}</td>
                                    <td class="py-3 px-4 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row['avg_score'] > 0 ? number_format((float) $row['avg_score'], 2) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data MBKM pada filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Tabel 3: Tracer Study & IKU 1 --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">3. Capaian Tracer Study &amp; IKU 1</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            &le; 6 bulan: <strong>{{ $tracerSummary['under_six_months_rate'] }}%</strong> &middot; Relevansi F14: <strong>{{ $tracerSummary['f14_relevant_rate'] }}%</strong>
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                        {{ $tracerSummary['total_respondents'] }} Responden
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="py-3 px-4 text-left font-semibold">Status Lulusan (F8)</th>
                                <th class="py-3 px-3 text-center font-semibold">Jumlah</th>
                                <th class="py-3 px-4 text-right font-semibold">Persentase</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($tracerSummary['f8_breakdown'] as $row)
                                <tr>
                                    <td class="py-2.5 px-4 font-medium text-slate-800 dark:text-slate-100">[{{ $row['code'] }}] {{ $row['label'] }}</td>
                                    <td class="py-2.5 px-3 text-center tabular-nums font-semibold text-slate-700 dark:text-slate-200">{{ $row['count'] }}</td>
                                    <td class="py-2.5 px-4 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ $row['percentage'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Tabel 4: Indeks Kepuasan Stakeholder (8 Kategori) --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">4. Indeks Kepuasan Stakeholder (8 Kategori Standar Akreditasi)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Rekap kepuasan Mahasiswa, Dosen, Tendik, Mitra, Lulusan, dan Pengguna Lulusan (Skala 1.00–4.00).</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-3 px-4 text-left font-semibold">Kategori Survei</th>
                            <th class="py-3 px-3 text-left font-semibold">Target Responden</th>
                            <th class="py-3 px-3 text-center font-semibold">Responden</th>
                            <th class="py-3 px-3 text-center font-semibold">Skor Rata-rata</th>
                            <th class="py-3 px-3 text-center font-semibold">Capaian</th>
                            <th class="py-3 px-4 text-right font-semibold">Predikat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($satisfactionSummary as $row)
                            @php
                                $predCls = match ($row['predicate']) {
                                    'Sangat Baik' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                    'Baik' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                    'Cukup' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                    'Kurang' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700',
                                };
                            @endphp
                            <tr>
                                <td class="py-3 px-4 font-semibold text-slate-800 dark:text-slate-100">{{ $row['short_label'] }}</td>
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-300">{{ $row['target_label'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums font-semibold text-slate-700 dark:text-slate-200">{{ $row['count'] }}</td>
                                <td class="py-3 px-3 text-center tabular-nums font-bold text-slate-800 dark:text-slate-100">
                                    {{ $row['count'] > 0 ? number_format((float) $row['avg_score'], 2) . ' / 4.00' : '-' }}
                                </td>
                                <td class="py-3 px-3 text-center tabular-nums text-slate-600 dark:text-slate-300">
                                    {{ $row['count'] > 0 ? $row['percentage'] . '%' : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $predCls }}">
                                        {{ $row['predicate'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Partner MoU Health --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">5. Status Kesehatan MoU Mitra MBKM</h2>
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
