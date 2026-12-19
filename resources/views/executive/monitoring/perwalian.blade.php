<x-app-layout>
    @php
        $sectionMeta = [
            'cakupan' => ['title' => 'Cakupan Perwalian & Kehadiran', 'desc' => 'Persentase penyelesaian perwalian semester dan kehadiran mahasiswa per angkatan.'],
            'ews' => ['title' => 'Radar Early Warning (EWS)', 'desc' => 'Deteksi dini mahasiswa dengan IPK < 2.00, penurunan IPS, nilai D/E, belum KRS, atau pasif LMS.'],
            'krs-ipk' => ['title' => 'Monitoring KRS & Capaian IPK/IPS', 'desc' => 'Tingkat pengisian KRS, rata-rata IPK/IPS per angkatan, serta mahasiswa dengan mata kuliah mengulang.'],
            'kinerja-pa' => ['title' => 'Kinerja & Kepatuhan Dosen PA', 'desc' => 'Rasio mahasiswa bimbingan yang telah menyelesaikan perwalian per Dosen Pembimbing Akademik.'],
            'wilayah' => ['title' => 'Sebaran Wilayah & Demografi', 'desc' => 'Ringkasan sebaran domisili mahasiswa aktif berdasarkan kota/provinsi.'],
            'tren' => ['title' => 'Tren Akademik Lintas Semester', 'desc' => 'Perbandingan cakupan perwalian, KRS, rata-rata IPK, dan sinkronisasi LMS antar periode.'],
        ];
        $meta = $sectionMeta[$section] ?? $sectionMeta['cakupan'];
    @endphp
    @section('title', $meta['title'] . ' — Dashboard Eksekutif')

    <div class="space-y-6">
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            Monitoring Perwalian (PA)
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            {{ $selectedPeriod ? 'Periode: ' . $selectedPeriod->name : 'Semua Periode' }}
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">{{ $meta['title'] }}</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ $meta['desc'] }}</p>
                </div>

                <a href="{{ route('executive.index', request()->query()) }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    <span>Ringkasan Eksekutif</span>
                </a>
            </div>

            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 space-y-3">
                <form method="GET" action="{{ route('executive.perwalian.index', $section) }}" class="flex flex-wrap items-center gap-2.5">
                    <select name="period_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) ($filters['period_id'] ?? 0) === (int) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="study_program" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        <option value="">Semua Program Studi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(($filters['study_program'] ?? '') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>
                    <select name="entry_year" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $yr)
                            <option value="{{ $yr }}" @selected((string) ($filters['entry_year'] ?? '') === (string) $yr)>Angkatan {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>

                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($sectionMeta as $key => $info)
                        <a href="{{ route('executive.perwalian.index', array_merge(['section' => $key], request()->query())) }}"
                           class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center transition-colors border {{ $section === $key ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                            {{ str_replace(['Monitoring ', 'Radar ', 'Kinerja & ', 'Sebaran '], '', $info['title']) }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Cakupan Perwalian</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5 tabular-nums">{{ $kpis['advising_rate'] }}%</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['advising_done'] }} dari {{ $kpis['total_students'] }} mahasiswa</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-rata IPK &amp; KRS</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1.5 tabular-nums">{{ number_format($kpis['avg_ipk'], 2) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['krs_submitted'] }} mahasiswa terdata KRS</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mahasiswa Risiko EWS</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1.5 tabular-nums">{{ number_format($kpis['ews_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">IPK rendah, MK mengulang, atau pasif</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Pasif LMS (&ge; 14 Hari)</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1.5 tabular-nums">{{ number_format($kpis['lms_passive_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Dari data sinkronisasi LMS Unsub</p>
            </div>
        </section>

        @if($section === 'cakupan')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Cakupan Perwalian &amp; Kehadiran per Angkatan</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Angkatan</th>
                                <th class="px-4 py-3 text-center">Mahasiswa</th>
                                <th class="px-4 py-3 text-center">Sudah Perwalian</th>
                                <th class="px-4 py-3 text-center">Cakupan</th>
                                <th class="px-6 py-3 text-right">Hadir / Izin / Alpha</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($cohortRows as $c)
                                <tr>
                                    <td class="px-6 py-3.5 font-bold text-slate-800 dark:text-slate-100">{{ $c['year'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $c['total'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums font-semibold text-blue-600 dark:text-blue-400">{{ $c['advising_done'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums font-bold">{{ $c['rate'] }}%</td>
                                    <td class="px-6 py-3.5 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ $c['hadir'] }} / {{ $c['izin'] }} / {{ $c['alpha'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada data mahasiswa aktif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'ews')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Mahasiswa Risiko Early Warning (EWS)</h2>
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                        <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300">IPK &lt; 2.00: {{ $ewsSummary['low_ipk_count'] ?? 0 }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300">MK D/E: {{ $ewsSummary['repeat_course_count'] ?? 0 }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300">Pasif LMS: {{ $ewsSummary['lms_passive_count'] ?? 0 }}</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3 text-center">IPK / IPS</th>
                                <th class="px-6 py-3">Indikator Risiko</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($ewsStudents->take(40) as $row)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $row['student']->name }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $row['student']->identifier ?? '-' }} &middot; Angk. {{ $row['student']->entry_year ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">
                                        {{ $row['ipk'] !== null ? number_format((float) $row['ipk'], 2) : '-' }} /
                                        {{ $row['ips'] !== null ? number_format((float) $row['ips'], 2) : '-' }}
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($row['reasons'] as $rs)
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $rs['severity'] === 'high' ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                                    {{ $rs['label'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-6 py-8 text-center text-slate-500">Tidak ada mahasiswa berisiko pada kriteria ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'krs-ipk')
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Capaian KRS &amp; IPK per Angkatan</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                                <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                    <th class="px-6 py-3">Angkatan</th>
                                    <th class="px-4 py-3 text-center">KRS Terdata</th>
                                    <th class="px-4 py-3 text-center">Rata-rata IPS</th>
                                    <th class="px-6 py-3 text-right">Rata-rata IPK</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($cohortRows as $c)
                                    <tr>
                                        <td class="px-6 py-3 font-bold">{{ $c['year'] }}</td>
                                        <td class="px-4 py-3 text-center tabular-nums">{{ $c['krs_yes'] }} ({{ $c['krs_rate'] }}%)</td>
                                        <td class="px-4 py-3 text-center tabular-nums">{{ number_format($c['avg_ips'], 2) }}</td>
                                        <td class="px-6 py-3 text-right font-bold tabular-nums">{{ number_format($c['avg_ipk'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Mahasiswa dengan Mata Kuliah Nilai D/E</h2>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($repeatStudents as $rs)
                            <div class="px-6 py-3 flex items-center justify-between text-xs">
                                <div>
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $rs['name'] }}</p>
                                    <p class="text-[11px] text-slate-500 font-mono">{{ $rs['nim'] }} &middot; IPK {{ $rs['ipk'] ? number_format((float) $rs['ipk'], 2) : '-' }}</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300">{{ $rs['failed_count'] }} MK D/E</span>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center text-xs text-slate-500">Tidak ada data nilai D/E pada snapshot periode ini.</div>
                        @endforelse
                    </div>
                </div>
            </section>

        @elseif($section === 'kinerja-pa')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Kinerja &amp; Kepatuhan Dosen Pembimbing Akademik</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Dosen PA</th>
                                <th class="px-4 py-3 text-center">Total Bimbingan</th>
                                <th class="px-4 py-3 text-center">Sudah Perwalian</th>
                                <th class="px-4 py-3 text-center">Belum</th>
                                <th class="px-6 py-3 text-right">Cakupan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($kinerjaPaRows as $pa)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $pa['name'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $pa['nidn'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $pa['total_students'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums text-emerald-600 dark:text-emerald-400 font-semibold">{{ $pa['advising_done'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums text-rose-600 dark:text-rose-400">{{ $pa['advising_pending'] }}</td>
                                    <td class="px-6 py-3.5 text-right font-bold tabular-nums">{{ $pa['rate'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada pemetaan Dosen PA.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'wilayah')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran Wilayah Domisili Mahasiswa</h2>
                    <a href="{{ route('perwalian.map.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">Buka Peta Interaktif &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Kota / Provinsi</th>
                                <th class="px-6 py-3 text-right">Jumlah Mahasiswa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($regionRows as $reg)
                                <tr>
                                    <td class="px-6 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $reg['region'] }}</td>
                                    <td class="px-6 py-3 text-right font-bold tabular-nums">{{ $reg['count'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-6 py-8 text-center text-slate-500">Data wilayah mahasiswa belum tersedia.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'tren')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tren Akademik Lintas Semester (6 Periode Terakhir)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Periode Akademik</th>
                                <th class="px-4 py-3 text-center">Perwalian</th>
                                <th class="px-4 py-3 text-center">KRS Terdata</th>
                                <th class="px-4 py-3 text-center">Rata-rata IPK</th>
                                <th class="px-6 py-3 text-right">Sinkron LMS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($trendRows as $tr)
                                <tr>
                                    <td class="px-6 py-3.5 font-bold text-slate-800 dark:text-slate-100">
                                        {{ $tr['period_name'] }}
                                        @if($tr['is_active'])
                                            <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300">Aktif</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $tr['advising_done'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $tr['krs_submitted'] }}</td>
                                    <td class="px-4 py-3.5 text-center font-bold tabular-nums">{{ number_format($tr['avg_ipk'], 2) }}</td>
                                    <td class="px-6 py-3.5 text-right tabular-nums">{{ $tr['lms_synced'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada data periode akademik.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
