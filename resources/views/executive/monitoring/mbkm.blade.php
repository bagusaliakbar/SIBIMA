<x-app-layout>
    @php
        $sectionMeta = [
            'ringkasan' => ['title' => 'Ringkasan & Sebaran 8 BKP MBKM', 'desc' => 'Distribusi peserta MBKM aktif dan selesai di seluruh 8 program BKP per periode.'],
            'logbook-absensi' => ['title' => 'Keaktifan Logbook & Absensi MBKM', 'desc' => 'Pemantauan kepatuhan logbook harian, total jam kegiatan, absensi, dan deteksi peserta pasif >= 7 hari.'],
            'bimbingan-seminar' => ['title' => 'Bimbingan & Seminar Hasil MBKM', 'desc' => 'Progres bimbingan dosen/mitra serta status pelaksanaan Seminar UTS & Seminar UAS.'],
            'nilai-konversi' => ['title' => 'Penilaian, Konversi SKS & Sertifikat', 'desc' => 'Rekap nilai dosen pembimbing vs mitra, total SKS konversi diakui, dan kesiapan sertifikat MBKM.'],
            'mitra-mou' => ['title' => 'Kesehatan Mitra & Status MoU', 'desc' => 'Daftar mitra aktif, jumlah peserta per mitra, dan peringatan MoU mendekati berakhir.'],
            'beban' => ['title' => 'Beban Pembimbing MBKM', 'desc' => 'Pemerataan mahasiswa bimbingan MBKM (Pembimbing 1 & Pembimbing 2) per dosen.'],
        ];
        $meta = $sectionMeta[$section] ?? $sectionMeta['ringkasan'];
    @endphp
    @section('title', $meta['title'] . ' — Dashboard Eksekutif')

    <div class="space-y-6">
        {{-- 2-Tier Header & Filter --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Monitoring MBKM / PDPS
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            {{ $selectedPeriod ? 'Periode: ' . $selectedPeriod->name : 'Semua Periode' }}
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">{{ $meta['title'] }}</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ $meta['desc'] }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('executive.index', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                        <span>Ringkasan Eksekutif</span>
                    </a>
                </div>
            </div>

            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 space-y-3">
                <form method="GET" action="{{ route('executive.mbkm.index', $section) }}" class="flex flex-wrap items-center gap-2.5">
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
                        <a href="{{ route('executive.mbkm.index', array_merge(['section' => $key], request()->query())) }}"
                           class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center transition-colors border {{ $section === $key ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                            {{ str_replace(['Ringkasan & ', 'Keaktifan ', 'Kesehatan '], '', $info['title']) }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Peserta MBKM</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5 tabular-nums">{{ number_format($kpis['active_regs'] + $kpis['completed_regs']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['active_regs'] }} aktif &middot; {{ $kpis['completed_regs'] }} selesai &middot; {{ $kpis['pending_regs'] }} menunggu</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Logbook &amp; Peserta Pasif</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1.5 tabular-nums">{{ number_format($kpis['passive_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ number_format($kpis['total_logbooks']) }} logbook &middot; {{ number_format($kpis['total_hours'], 1) }} jam</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Konversi SKS &amp; Nilai</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1.5 tabular-nums">{{ number_format($kpis['total_sks']) }} SKS</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Rata-rata nilai akhir: {{ number_format($kpis['avg_final_score'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mitra &amp; Peringatan MoU</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5 tabular-nums">{{ number_format($kpis['partners_active']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['mou_warning_count'] }} mitra butuh pembaruan MoU</p>
            </div>
        </section>

        {{-- Section Content --}}
        @if($section === 'ringkasan')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran 8 BKP MBKM</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Program BKP</th>
                                <th class="px-4 py-3 text-center">Aktif</th>
                                <th class="px-4 py-3 text-center">Selesai</th>
                                <th class="px-4 py-3 text-center">Menunggu / Revisi</th>
                                <th class="px-6 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($bkpRows as $bkp)
                                <tr>
                                    <td class="px-6 py-3.5 font-semibold text-slate-800 dark:text-slate-100">{{ $bkp['name'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums text-blue-600 dark:text-blue-400 font-semibold">{{ $bkp['active'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums text-emerald-600 dark:text-emerald-400 font-semibold">{{ $bkp['completed'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums text-amber-600 dark:text-amber-400">{{ $bkp['pending'] }}</td>
                                    <td class="px-6 py-3.5 text-right font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $bkp['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'logbook-absensi')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Keaktifan Logbook &amp; Absensi Harian</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 tabular-nums">{{ $logbookRows->count() }} peserta</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Program &amp; Mitra</th>
                                <th class="px-4 py-3 text-center">Logbook / Jam</th>
                                <th class="px-4 py-3 text-center">Absensi</th>
                                <th class="px-6 py-3 text-right">Status Keaktifan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($logbookRows as $r)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $r['student_name'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $r['nim'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $r['program_label'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $r['partner_name'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">
                                        <span class="font-semibold">{{ $r['logbooks_approved'] }}/{{ $r['logbooks_total'] }}</span> ACC &middot; {{ $r['total_hours'] }} jam
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $r['attendance_count'] }} hari</td>
                                    <td class="px-6 py-3.5 text-right">
                                        @if($r['is_passive'])
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300">
                                                {{ $r['days_inactive'] !== null ? ('Pasif ' . $r['days_inactive'] . ' hr') : 'Belum Mengisi' }}
                                            </span>
                                        @elseif($r['last_activity'])
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                {{ $r['last_activity']->locale('id')->diffForHumans() }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada peserta MBKM aktif atau selesai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'bimbingan-seminar')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Bimbingan &amp; Seminar Hasil MBKM</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Pembimbing (P1 / P2)</th>
                                <th class="px-4 py-3 text-center">Sesi Bimbingan</th>
                                <th class="px-4 py-3 text-center">Seminar UTS</th>
                                <th class="px-6 py-3 text-right">Seminar UAS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($bimbinganRows as $r)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $r['student_name'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $r['nim'] }} &middot; {{ $r['program_label'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">
                                        <p>P1: {{ $r['supervisor_name'] }}</p>
                                        <p class="text-[11px] text-slate-500">P2: {{ $r['supervisor2_name'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $r['mentoring_approved'] }}/{{ $r['mentoring_count'] }} ACC</td>
                                    <td class="px-4 py-3.5 text-center">{{ $r['uts_status'] }}</td>
                                    <td class="px-6 py-3.5 text-right">{{ $r['uas_status'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data bimbingan &amp; seminar MBKM.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'nilai-konversi')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Penilaian, Konversi SKS &amp; Sertifikat</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3 text-center">Nilai P1 / Mitra</th>
                                <th class="px-4 py-3 text-center">Nilai Akhir</th>
                                <th class="px-4 py-3 text-center">Konversi SKS</th>
                                <th class="px-6 py-3 text-right">Sertifikat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($nilaiRows as $r)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $r['student_name'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $r['nim'] }} &middot; {{ $r['program_label'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">
                                        {{ $r['supervisor_score'] !== null ? number_format((float) $r['supervisor_score'], 1) : '-' }} /
                                        {{ $r['mitra_score'] !== null ? number_format((float) $r['mitra_score'], 1) : '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-bold tabular-nums text-slate-800 dark:text-slate-100">
                                        {{ $r['final_score'] !== null ? number_format((float) $r['final_score'], 1) : '-' }} ({{ $r['final_grade'] }})
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $r['sks_count'] }} SKS ({{ $r['course_count'] }} MK)</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $r['certificate_ready'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                                            {{ $r['certificate_ready'] ? 'Siap Unduh' : 'Berjalan' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data penilaian &amp; konversi SKS.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'mitra-mou')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Mitra &amp; Status MoU</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Nama Mitra</th>
                                <th class="px-4 py-3">Kota</th>
                                <th class="px-4 py-3 text-center">Mahasiswa Aktif</th>
                                <th class="px-4 py-3">Berakhir MoU</th>
                                <th class="px-6 py-3 text-right">Status MoU</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($partnerRows as $p)
                                <tr>
                                    <td class="px-6 py-3.5 font-bold text-slate-800 dark:text-slate-100">{{ $p['name'] }}</td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $p['city'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums font-semibold">{{ $p['active_students_count'] }}</td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $p['mou_end_date'] }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $p['mou_status'] === 'Kedaluwarsa' ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : ($p['mou_status'] === 'Segera Habis' ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300') }}">
                                            {{ $p['mou_status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada mitra MBKM terdaftar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'beban')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Beban Pembimbing MBKM</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Dosen</th>
                                <th class="px-4 py-3 text-center">Pembimbing 1</th>
                                <th class="px-4 py-3 text-center">Pembimbing 2</th>
                                <th class="px-4 py-3 text-center">Total Mahasiswa</th>
                                <th class="px-6 py-3 text-right">Status Beban</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($bebanRows as $b)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $b['name'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $b['nidn'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $b['p1_count'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $b['p2_count'] }}</td>
                                    <td class="px-4 py-3.5 text-center font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $b['total_load'] }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $b['load_status'] === 'Overload' ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : ($b['load_status'] === 'Padat' ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300') }}">
                                            {{ $b['load_status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data dosen.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
