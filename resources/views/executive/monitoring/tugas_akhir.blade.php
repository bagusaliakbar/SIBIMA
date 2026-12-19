<x-app-layout>
    @php
        $sectionMeta = [
            'funnel' => ['title' => 'Ringkasan & Funnel Tugas Akhir', 'desc' => 'Distribusi mahasiswa dari pengajuan judul, bimbingan, seminar UP, sidang skripsi, hingga kelulusan.'],
            'bimbingan' => ['title' => 'Keaktifan Bimbingan & Logbook TA', 'desc' => 'Frekuensi sesi bimbingan selesai, logbook menunggu persetujuan, dan aktivitas terakhir mahasiswa.'],
            'kritis' => ['title' => 'Radar Skripsi Kritis / Macet', 'desc' => 'Skripsi aktif yang tidak memiliki aktivitas bimbingan/logbook >= 30 hari atau revisi belum selesai.'],
            'seminar-sidang' => ['title' => 'Monitoring Seminar UP & Sidang Skripsi', 'desc' => 'Rekap status pengajuan berkas Seminar UP dan Sidang Skripsi mahasiswa.'],
            'kelulusan' => ['title' => 'Rekap Nilai, Yudisium & Repositori', 'desc' => 'Daftar kelulusan yudisium, IPK akhir, nomor SKL, serta kepatuhan unggah repositori.'],
            'beban' => ['title' => 'Beban Pembimbing & Penguji TA', 'desc' => 'Distribusi jumlah mahasiswa bimbingan P1, P2, dan penugasan penguji per dosen.'],
            'masa-studi' => ['title' => 'Monitoring Masa Studi', 'desc' => 'Mahasiswa yang telah memasuki semester kritis masa studi dan memerlukan percepatan penyelesaian tugas akhir.'],
            'belum-judul' => ['title' => 'Belum Mengajukan Judul', 'desc' => 'Daftar mahasiswa aktif yang belum mengajukan judul tugas akhir.'],
        ];
        $meta = $sectionMeta[$section] ?? $sectionMeta['funnel'];
    @endphp
    @section('title', $meta['title'] . ' — Dashboard Eksekutif')

    <div class="space-y-6">
        {{-- 2-Tier Header & Filter --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Monitoring Tugas Akhir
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
                <form method="GET" action="{{ route('executive.ta.index', $section) }}" class="flex flex-wrap items-center gap-2.5">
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
                        <a href="{{ route('executive.ta.index', array_merge(['section' => $key], request()->query())) }}"
                           class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center transition-colors border {{ $section === $key ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                            {{ str_replace(['Ringkasan & ', 'Keaktifan ', 'Monitoring ', 'Rekap '], '', $info['title']) }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Skripsi Aktif</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5 tabular-nums">{{ number_format($kpis['active_theses']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Dari {{ number_format($kpis['total_theses']) }} total pengajuan TA</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Skripsi Kritis / Macet</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1.5 tabular-nums">{{ number_format($kpis['stalled_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Pasif &ge; 30 hari atau revisi tertunda</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Seminar UP &amp; Sidang</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1.5 tabular-nums">{{ number_format($kpis['seminar_apps_count'] + $kpis['defense_apps_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['seminar_apps_count'] }} Seminar UP &middot; {{ $kpis['defense_apps_count'] }} Sidang</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Lulus Yudisium &amp; IPK</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5 tabular-nums">{{ number_format($kpis['graduated_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Rata-rata IPK {{ number_format($kpis['avg_gpa'], 2) }} &middot; {{ $kpis['repo_count'] }} repositori</p>
            </div>
        </section>

        {{-- Section Content --}}
        @if($section === 'funnel')
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tahapan Progres Tugas Akhir</h2>
                    @php $maxStage = max(1, max($stageCounts)); @endphp
                    <div class="space-y-3">
                        @foreach($stageCounts as $label => $cnt)
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                    <span class="font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $cnt }} mhs</span>
                                </div>
                                <div class="h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                    <div class="h-full rounded-full bg-orange-600" style="width: {{ round(($cnt / $maxStage) * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran Tugas Akhir per Angkatan</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead>
                                <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                    <th class="py-2.5">Angkatan</th>
                                    <th class="py-2.5 text-center">Total</th>
                                    <th class="py-2.5 text-center">Aktif</th>
                                    <th class="py-2.5 text-right">Selesai / Lulus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($cohortRows as $c)
                                    <tr>
                                        <td class="py-2.5 font-bold text-slate-800 dark:text-slate-100">{{ $c['year'] }}</td>
                                        <td class="py-2.5 text-center tabular-nums text-slate-700 dark:text-slate-300">{{ $c['total'] }}</td>
                                        <td class="py-2.5 text-center tabular-nums text-blue-600 dark:text-blue-400 font-semibold">{{ $c['active'] }}</td>
                                        <td class="py-2.5 text-right tabular-nums text-emerald-600 dark:text-emerald-400 font-semibold">{{ $c['completed'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-6 text-center text-slate-500 dark:text-slate-400">Belum ada data tugas akhir.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        @elseif($section === 'bimbingan' || $section === 'kritis')
            @php $rows = $section === 'kritis' ? $kritisRows : $bimbinganRows; @endphp
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                        {{ $section === 'kritis' ? 'Daftar Skripsi Kritis / Terhenti' : 'Daftar Keaktifan Bimbingan & Logbook TA' }}
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 tabular-nums">{{ $rows->count() }} mahasiswa</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa &amp; Judul</th>
                                <th class="px-4 py-3">Pembimbing</th>
                                <th class="px-4 py-3 text-center">Bimbingan / Logbook</th>
                                <th class="px-6 py-3 text-right">Aktivitas Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($rows as $r)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                    <td class="px-6 py-3.5 max-w-md">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $r['student_name'] }} <span class="font-mono font-normal text-slate-500">({{ $r['nim'] }})</span></p>
                                        <p class="text-slate-600 dark:text-slate-300 line-clamp-1 mt-0.5">{{ $r['title'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">
                                        <p>P1: {{ $r['p1_name'] }}</p>
                                        <p class="text-[11px] text-slate-500">P2: {{ $r['p2_name'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">
                                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $r['sessions_done'] }}</span> sesi &middot;
                                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $r['logbooks_total'] }}</span> logbook
                                        @if($r['logbooks_pending'] > 0)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-[10px]">{{ $r['logbooks_pending'] }} pending</span>
                                        @endif
                                        @if($r['pending_revisions'] > 0)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-[10px]">{{ $r['pending_revisions'] }} revisi</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                        @if($r['days_since'] !== null && $r['days_since'] >= 30)
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">Pasif {{ $r['days_since'] }} hari</span>
                                        @elseif($r['last_activity_at'])
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">{{ $r['last_activity_at']->locale('id')->diffForHumans() }}</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Belum Ada Aktivitas</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Tidak ada data pada kriteria ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'seminar-sidang')
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach([['title' => 'Pengajuan Seminar UP', 'counts' => $seminarStatusCounts, 'items' => $seminarApps], ['title' => 'Pengajuan Sidang Skripsi', 'counts' => $defenseStatusCounts, 'items' => $defenseApps]] as $panel)
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $panel['title'] }}</h2>
                            <div class="flex flex-wrap gap-2 mt-2 text-[11px] font-semibold">
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300">Menunggu: {{ $panel['counts']['pending'] }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300">Revisi: {{ $panel['counts']['revision'] }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300">Disetujui: {{ $panel['counts']['approved'] }}</span>
                            </div>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($panel['items'] as $app)
                                <div class="px-6 py-3 flex items-center justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $app->thesis?->student?->name ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $app->thesis?->student?->identifier ?? '-' }}</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $app->status === 'approved' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' : ($app->status === 'rejected' ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300') }}">
                                        {{ ucfirst($app->status) }}
                                    </span>
                                </div>
                            @empty
                                <div class="px-6 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada pengajuan.</div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </section>

        @elseif($section === 'kelulusan')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Yudisium, SKL &amp; Repositori</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 tabular-nums">{{ $kelulusanRows->count() }} data</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3 text-center">IPK / Predikat</th>
                                <th class="px-4 py-3">No. SKL &amp; Tanggal Lulus</th>
                                <th class="px-6 py-3 text-right">Repositori</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($kelulusanRows as $g)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $g['student_name'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $g['nim'] }} &middot; Angk. {{ $g['entry_year'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $g['gpa'] ? number_format((float) $g['gpa'], 2) : '-' }}</span>
                                        <span class="text-slate-500"> &middot; {{ $g['predicate'] }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">
                                        <p class="font-mono">{{ $g['skl_number'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $g['graduation_date'] }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $g['has_repository'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                            {{ $g['has_repository'] ? 'Terunggah' : 'Belum Ada' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data kelulusan yudisium.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'beban')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Beban Pembimbing &amp; Penguji Tugas Akhir</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Dosen</th>
                                <th class="px-4 py-3 text-center">Pembimbing 1</th>
                                <th class="px-4 py-3 text-center">Pembimbing 2</th>
                                <th class="px-4 py-3 text-center">Penguji</th>
                                <th class="px-4 py-3 text-center">Total Bimbingan</th>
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
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $b['examiner_count'] }}</td>
                                    <td class="px-4 py-3.5 text-center font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $b['total_load'] }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $b['load_status'] === 'Overload' ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : ($b['load_status'] === 'Padat' ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300') }}">
                                            {{ $b['load_status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada data dosen.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'masa-studi')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Monitoring Masa Studi (Semester Kritis)</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 tabular-nums">{{ $masaStudiRows->count() }} mahasiswa</span>
                    </div>
                    <a href="{{ route('monitoring.critical') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">Buka Halaman Lengkap &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3 text-center">Semester</th>
                                <th class="px-4 py-3">Judul Tugas Akhir</th>
                                <th class="px-6 py-3">Pembimbing</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($masaStudiRows as $m)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $m['name'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $m['nim'] }} &middot; Angk. {{ $m['entry_year'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">Sem. {{ $m['current_semester'] }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 max-w-md text-slate-600 dark:text-slate-300">
                                        @if($m['has_thesis'])
                                            <span class="line-clamp-2">{{ $m['thesis_title'] }}</span>
                                        @else
                                            <span class="text-amber-700 dark:text-amber-300 font-semibold">Belum mengajukan judul</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-slate-600 dark:text-slate-300">
                                        <p>P1: {{ $m['p1_name'] }}</p>
                                        <p class="text-[11px] text-slate-500">P2: {{ $m['p2_name'] }}</p>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Tidak ada mahasiswa pada semester kritis masa studi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'belum-judul')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Mahasiswa Belum Mengajukan Judul</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums">{{ $belumJudulRows->count() }} mahasiswa</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('theses.unsubmitted-students.export-excel') }}" class="h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center">Export Excel</a>
                        <a href="{{ route('theses.unsubmitted-students.export-pdf') }}" target="_blank" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center">Export PDF</a>
                        <a href="{{ route('theses.unsubmitted-students') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline ml-1">Buka Halaman Lengkap &rarr;</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Program Studi</th>
                                <th class="px-4 py-3 text-center">Angkatan</th>
                                <th class="px-6 py-3 text-right">Semester</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($belumJudulRows as $bj)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $bj['name'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $bj['nim'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $bj['study_program'] }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums text-slate-700 dark:text-slate-200">{{ $bj['entry_year'] }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $bj['is_critical'] ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                                            Sem. {{ $bj['current_semester'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Seluruh mahasiswa aktif telah mengajukan judul tugas akhir.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
