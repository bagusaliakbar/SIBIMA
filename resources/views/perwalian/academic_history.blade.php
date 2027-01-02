<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Riwayat Akademik', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Riwayat Akademik
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Pantau KRS semester aktif, riwayat mata kuliah lintas semester, perkembangan IPS &amp; IPK, serta arsip Riwayat Perwalian Anda.
                </p>
            </div>
        </div>
    </x-slot>

    @php
        $snapshots = ($academicSnapshots ?? collect())->values();
        $defaultSnapshot = $snapshots->firstWhere('academic_period_id', $activeAcademicPeriod?->id) ?? $snapshots->first();
        $activeSnapshot = $activeAcademicPeriod
            ? $snapshots->firstWhere('academic_period_id', $activeAcademicPeriod->id)
            : $defaultSnapshot;

        $latestWithMetrics = $snapshots->first(fn ($s) => $s->ipk !== null || $s->ips !== null);
        $latestIpk = $latestWithMetrics?->ipk;
        $latestIps = $latestWithMetrics?->ips;
        $latestMetricPeriod = $latestWithMetrics?->academicPeriod?->name;
        $totalSksKumulatif = $snapshots->max('sks_total') ?? $snapshots->sum('krs_total_sks');

        $chartPoints = $snapshots
            ->filter(fn ($s) => $s->ips !== null || $s->ipk !== null)
            ->sortBy(fn ($s) => $s->academicPeriod?->code ?? '')
            ->values();

        $latestCourseGrades = [];
        foreach ($snapshots->sortBy(fn ($s) => $s->academicPeriod?->code ?? '') as $snapItem) {
            $gradeList = ! empty($snapItem->khs_courses) ? $snapItem->khs_courses : ($snapItem->krs_courses ?? []);
            if (! is_array($gradeList)) {
                continue;
            }
            foreach ($gradeList as $gc) {
                $huruf = $gc['nilai_huruf'] ?? null;
                $indeks = isset($gc['nilai_indeks']) && is_numeric($gc['nilai_indeks']) ? (float) $gc['nilai_indeks'] : null;
                if (($huruf === null || $huruf === '') && $indeks === null && ! array_key_exists('is_failed', $gc)) {
                    continue;
                }
                $key = strtoupper(trim((string) ($gc['kode'] ?? $gc['nama'] ?? '')));
                if ($key === '') {
                    continue;
                }
                $isFailed = array_key_exists('is_failed', $gc)
                    ? (bool) $gc['is_failed']
                    : \App\Services\NeoFeederService::isFailingGrade($huruf, $indeks);
                $latestCourseGrades[$key] = [
                    'kode' => $gc['kode'] ?? '-',
                    'nama' => $gc['nama'] ?? '-',
                    'sks' => $gc['sks'] ?? 0,
                    'nilai_huruf' => $huruf ?: '-',
                    'period' => $snapItem->academicPeriod?->name ?? '-',
                    'is_failed' => $isFailed,
                ];
            }
        }
        $unpassedCourses = array_values(array_filter($latestCourseGrades, fn ($c) => $c['is_failed']));
    @endphp

    <div
        data-tour="perwalian-academic-content"
        x-data="{ selectedId: @js((string) ($defaultSnapshot?->id ?? '')) }"
        class="w-full space-y-6"
    >
        {{-- 1. Single Top KPI Row --}}
        <section data-tour="perwalian-academic-kpi" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">IPK Kumulatif</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                    {{ $latestIpk !== null ? number_format((float) $latestIpk, 2) : '-' }}
                </p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $latestMetricPeriod ? 'Per ' . $latestMetricPeriod : 'Sinkronisasi Neo Feeder' }}
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">IPS Terakhir</p>
                <p class="mt-2 text-2xl font-bold text-orange-600 dark:text-orange-400 tabular-nums">
                    {{ $latestIps !== null ? number_format((float) $latestIps, 2) : '-' }}
                </p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Indeks Prestasi Semester
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total SKS Kumulatif</p>
                <p class="mt-2 text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $totalSksKumulatif ?? 0 }} SKS</p>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Tercatat pada {{ $snapshots->count() }} semester
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">KRS Semester Aktif</p>
                @if($activeSnapshot && $activeSnapshot->krs_submitted)
                    <p class="mt-2 text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400">Sudah KRS</p>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $activeSnapshot->krs_total_sks }} SKS &middot; {{ $activeSnapshot->krs_course_count }} Mata Kuliah
                    </p>
                @else
                    <p class="mt-2 text-xl sm:text-2xl font-bold text-amber-600 dark:text-amber-400">Belum KRS</p>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $activeAcademicPeriod?->name ?? 'Menunggu sinkronisasi' }}
                    </p>
                @endif
            </div>
        </section>

        {{-- 1b. Repeat / Failing Courses Alert (D/E) --}}
        @if(! empty($unpassedCourses))
            <section class="p-5 rounded-2xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-rose-900 dark:text-rose-200">Mata Kuliah Perlu Diulang (Nilai D / E)</h2>
                        <p class="text-xs text-rose-700 dark:text-rose-300">Terdapat {{ count($unpassedCourses) }} mata kuliah dengan nilai terakhir belum lulus. Prioritaskan untuk diambil ulang pada KRS berikutnya.</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($unpassedCourses as $uc)
                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-800/60 text-xs">
                            <span class="font-mono font-semibold text-slate-600 dark:text-slate-300">{{ $uc['kode'] }}</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $uc['nama'] }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-rose-100 dark:bg-rose-900/60 text-rose-800 dark:text-rose-200 font-bold text-[11px]">{{ $uc['nilai_huruf'] }}</span>
                        </span>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2. Analytics Row: Trend Chart + Compact Semester Summary --}}
        @if($chartPoints->isNotEmpty())
            @php
                $svgW = 620;
                $svgH = 220;
                $padL = 40;
                $padR = 24;
                $padT = 20;
                $padB = 38;
                $plotW = $svgW - $padL - $padR;
                $plotH = $svgH - $padT - $padB;
                $count = $chartPoints->count();
                $xFor = fn (int $idx) => $count <= 1 ? ($padL + $plotW / 2) : ($padL + ($idx / ($count - 1)) * $plotW);
                $yFor = fn (float $val) => $padT + $plotH - (min(4.0, max(0.0, $val)) / 4.0) * $plotH;

                $ipsCoords = [];
                $ipkCoords = [];
                foreach ($chartPoints as $i => $pt) {
                    $x = round($xFor($i), 1);
                    if ($pt->ips !== null) {
                        $ipsCoords[] = ['x' => $x, 'y' => round($yFor((float) $pt->ips), 1), 'val' => number_format((float) $pt->ips, 2), 'label' => $pt->academicPeriod?->code ?? '-'];
                    }
                    if ($pt->ipk !== null) {
                        $ipkCoords[] = ['x' => $x, 'y' => round($yFor((float) $pt->ipk), 1), 'val' => number_format((float) $pt->ipk, 2), 'label' => $pt->academicPeriod?->code ?? '-'];
                    }
                }
                $ipsPolyline = implode(' ', array_map(fn ($p) => "{$p['x']},{$p['y']}", $ipsCoords));
                $ipkPolyline = implode(' ', array_map(fn ($p) => "{$p['x']},{$p['y']}", $ipkCoords));
            @endphp
            <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div class="xl:col-span-7 p-5 sm:p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Grafik Tren IPS &amp; IPK per Semester</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Perkembangan Indeks Prestasi skala 0,00 &ndash; 4,00.</p>
                        </div>
                        <div class="flex items-center gap-4 text-xs font-semibold">
                            <span class="inline-flex items-center gap-1.5 text-orange-600 dark:text-orange-400">
                                <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span> IPS
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> IPK
                            </span>
                        </div>
                    </div>

                    <div class="w-full overflow-x-auto">
                        <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full min-w-[420px] h-56" role="img" aria-label="Grafik Tren IPS dan IPK">
                            @foreach([0, 1, 2, 3, 4] as $tick)
                                @php $gy = round($yFor((float) $tick), 1); @endphp
                                <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" class="stroke-slate-200 dark:stroke-slate-800" stroke-dasharray="3 3" stroke-width="1" />
                                <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" class="fill-slate-400 dark:fill-slate-500 text-[10px] font-mono">{{ number_format($tick, 1) }}</text>
                            @endforeach

                            @if(count($ipkCoords) > 1)
                                <polyline fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $ipkPolyline }}" />
                            @endif
                            @if(count($ipsCoords) > 1)
                                <polyline fill="none" stroke="#ea580c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $ipsPolyline }}" />
                            @endif

                            @foreach($ipkCoords as $p)
                                <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4" fill="#10b981" class="stroke-white dark:stroke-slate-900" stroke-width="1.5">
                                    <title>IPK {{ $p['label'] }}: {{ $p['val'] }}</title>
                                </circle>
                                <text x="{{ $p['x'] }}" y="{{ $p['y'] - 8 }}" text-anchor="middle" class="fill-emerald-600 dark:fill-emerald-400 text-[10px] font-bold">{{ $p['val'] }}</text>
                            @endforeach

                            @foreach($ipsCoords as $p)
                                <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4" fill="#ea580c" class="stroke-white dark:stroke-slate-900" stroke-width="1.5">
                                    <title>IPS {{ $p['label'] }}: {{ $p['val'] }}</title>
                                </circle>
                                <text x="{{ $p['x'] }}" y="{{ $p['y'] + 14 }}" text-anchor="middle" class="fill-orange-600 dark:fill-orange-400 text-[10px] font-bold">{{ $p['val'] }}</text>
                            @endforeach

                            @foreach($chartPoints as $i => $pt)
                                <text x="{{ round($xFor($i), 1) }}" y="{{ $svgH - 10 }}" text-anchor="middle" class="fill-slate-500 dark:fill-slate-400 text-[10px] font-semibold">
                                    {{ $pt->academicPeriod?->name ?? $pt->academicPeriod?->code ?? '-' }}
                                </text>
                            @endforeach
                        </svg>
                    </div>
                </div>

                <div class="xl:col-span-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Rekap Prestasi per Semester</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Klik baris semester untuk melihat daftar mata kuliah KRS.</p>
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-left text-xs">
                            <thead class="bg-slate-50/60 dark:bg-slate-800/40">
                                <tr>
                                    <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Semester</th>
                                    <th class="px-3 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                                    <th class="px-3 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">IPS</th>
                                    <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">IPK</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($snapshots as $row)
                                    <tr
                                        @click="selectedId = @js((string) $row->id)"
                                        :class="selectedId === @js((string) $row->id) ? 'bg-orange-50/70 dark:bg-orange-950/25' : 'hover:bg-slate-50/60 dark:hover:bg-slate-800/30'"
                                        class="cursor-pointer transition-colors"
                                    >
                                        <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                            {{ $row->academicPeriod?->name ?? ('Periode #' . $row->academic_period_id) }}
                                            @if($row->academicPeriod?->is_active)
                                                <span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Aktif</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-right text-slate-700 dark:text-slate-200 tabular-nums">{{ $row->krs_total_sks }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-orange-600 dark:text-orange-400 tabular-nums">{{ $row->ips !== null ? number_format((float) $row->ips, 2) : '-' }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $row->ipk !== null ? number_format((float) $row->ipk, 2) : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        {{-- 3. Unified Detail KRS per Semester --}}
        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-200/80 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Detail Mata Kuliah KRS</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pilih periode akademik untuk melihat daftar mata kuliah yang ditempuh.</p>
                </div>

                @if($snapshots->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach($snapshots as $snap)
                            <button
                                type="button"
                                @click="selectedId = @js((string) $snap->id)"
                                :class="selectedId === @js((string) $snap->id)
                                    ? 'bg-orange-600 text-white border-orange-600 shadow-xs'
                                    : 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                class="h-9 px-3 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors"
                            >
                                @if($snap->academicPeriod?->is_active)
                                    <span class="w-1.5 h-1.5 rounded-full" :class="selectedId === @js((string) $snap->id) ? 'bg-white' : 'bg-emerald-500'"></span>
                                @endif
                                {{ $snap->academicPeriod?->name ?? ('Periode #' . $snap->academic_period_id) }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="p-5 sm:p-6">
                @forelse($snapshots as $snap)
                    <div x-show="selectedId === @js((string) $snap->id)" @if($defaultSnapshot && $snap->id !== $defaultSnapshot->id) x-cloak @endif class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 text-xs">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border {{ $snap->krs_submitted ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                    {{ $snap->krs_submitted ? 'Sudah Isi KRS (' . $snap->krs_course_count . ' MK)' : 'Belum Isi KRS' }}
                                </span>
                                <span class="text-slate-600 dark:text-slate-300">
                                    Total: <strong class="text-slate-800 dark:text-slate-100">{{ $snap->krs_total_sks }} SKS</strong>
                                </span>
                                <span class="text-slate-500 dark:text-slate-400">&middot;</span>
                                <span class="text-slate-600 dark:text-slate-300">
                                    Status: <strong class="text-slate-800 dark:text-slate-100">{{ $snap->akm_status ?? 'Aktif' }}</strong>
                                </span>
                                @if($snap->ips !== null)
                                    <span class="text-slate-500 dark:text-slate-400">&middot;</span>
                                    <span class="text-slate-600 dark:text-slate-300">IPS: <strong class="text-orange-600 dark:text-orange-400">{{ number_format((float) $snap->ips, 2) }}</strong></span>
                                @endif
                                @if($snap->ipk !== null)
                                    <span class="text-slate-500 dark:text-slate-400">&middot;</span>
                                    <span class="text-slate-600 dark:text-slate-300">IPK: <strong class="text-emerald-600 dark:text-emerald-400">{{ number_format((float) $snap->ipk, 2) }}</strong></span>
                                @endif
                            </div>

                            @if($snap->synced_at)
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Sinkronisasi: {{ $snap->synced_at->locale('id')->translatedFormat('d M Y H:i') }} WIB
                                </span>
                            @endif
                        </div>

                        @php
                            $krsList = is_array($snap->krs_courses) ? $snap->krs_courses : [];
                            $khsList = is_array($snap->khs_courses) ? $snap->khs_courses : [];

                            if (! empty($khsList) && ! empty($krsList)) {
                                $krsByCode = [];
                                $krsByName = [];
                                foreach ($krsList as $kc) {
                                    $cKey = strtoupper(trim((string) ($kc['kode'] ?? '')));
                                    $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($kc['nama'] ?? ''))));
                                    if ($cKey !== '') $krsByCode[$cKey] = $kc;
                                    if ($nKey !== '') $krsByName[$nKey] = $kc;
                                }

                                $displayCourses = array_map(function ($course) use ($krsByCode, $krsByName) {
                                    $cKey = strtoupper(trim((string) ($course['kode'] ?? '')));
                                    $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($course['nama'] ?? ''))));
                                    $match = ($cKey !== '' ? ($krsByCode[$cKey] ?? null) : null) ?? ($nKey !== '' ? ($krsByName[$nKey] ?? null) : null);
                                    if ($match) {
                                        if (empty($course['kode']) && ! empty($match['kode'])) {
                                            $course['kode'] = $match['kode'];
                                        }
                                        if (empty($course['kelas']) && ! empty($match['kelas'])) {
                                            $course['kelas'] = $match['kelas'];
                                        }
                                    }
                                    return $course;
                                }, $khsList);
                            } else {
                                $displayCourses = ! empty($khsList) ? $khsList : $krsList;
                            }
                        @endphp
                        @if(! empty($displayCourses))
                            <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                                        <thead class="bg-slate-50/80 dark:bg-slate-800/50">
                                            <tr>
                                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 w-12">No</th>
                                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kode MK</th>
                                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Mata Kuliah</th>
                                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kelas</th>
                                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Nilai</th>
                                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            @foreach($displayCourses as $idx => $course)
                                                @php
                                                    $huruf = strtoupper(trim((string) ($course['nilai_huruf'] ?? '')));
                                                    $isFailed = (bool) ($course['is_failed'] ?? false);
                                                    $gradeBadge = match (true) {
                                                        $huruf === '' => 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700',
                                                        $isFailed => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                                        str_starts_with($huruf, 'A') => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                                        str_starts_with($huruf, 'B') => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                                        default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                    };
                                                @endphp
                                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                                    <td class="px-4 py-3 text-slate-500 dark:text-slate-400 tabular-nums">{{ $idx + 1 }}</td>
                                                    <td class="px-4 py-3 font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ filled($course['kode'] ?? null) ? $course['kode'] : '-' }}</td>
                                                    <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $course['nama'] ?? '-' }}</td>
                                                    <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ filled($course['kelas'] ?? null) ? $course['kelas'] : '-' }}</td>
                                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $gradeBadge }}">
                                                            {{ $huruf !== '' ? $huruf : '-' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-right font-bold text-slate-800 dark:text-slate-100 tabular-nums whitespace-nowrap">{{ $course['sks'] ?? 0 }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-200 dark:border-slate-800">
                                            <tr>
                                                <td colspan="5" class="px-4 py-3 text-right font-bold text-slate-700 dark:text-slate-200">Total SKS Diambil</td>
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
        </section>

        {{-- 4. Riwayat Perwalian Lintas Semester --}}
        <section
            id="riwayat-perwalian"
            x-data="studentAdvisingHistoryFilter()"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden scroll-mt-6"
        >
            {{-- Tier 1 Header --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat Perwalian</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700 tabular-nums">
                            <span x-text="totalAll">{{ $advisingTotalCount ?? 0 }}</span>&nbsp;sesi
                        </span>
                        <span x-show="loading" x-cloak class="inline-flex items-center gap-1 text-xs font-semibold text-orange-600 dark:text-orange-400">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Memuat...
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Arsip catatan konsultasi perwalian lintas semester. Menampilkan <span class="font-semibold text-slate-700 dark:text-slate-200 tabular-nums" x-text="total">{{ isset($advisingSessions) ? $advisingSessions->total() : 0 }}</span> catatan.
                    </p>
                </div>

                <a
                    :href="controlCardUrl()"
                    href="{{ route('perwalian.control-card', request()->filled('period_id') ? ['period_id' => request('period_id')] : []) }}"
                    target="_blank"
                    class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 shrink-0 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    Cetak Kartu PDF
                </a>
            </div>

            {{-- Tier 2 Toolbar --}}
            <div class="px-4 sm:px-6 py-3 bg-slate-50/60 dark:bg-slate-800/40 border-y border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center gap-2.5">
                <div class="relative flex-1 min-w-0">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        x-model="filters.search"
                        @input.debounce.350ms="applyFilters()"
                        placeholder="Cari rencana studi atau catatan Dosen PA..."
                        class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    />
                </div>

                <select
                    x-model="filters.period_id"
                    @change="applyFilters()"
                    class="w-full sm:w-52 h-10 pl-3.5 pr-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                >
                    <option value="">Semua Periode</option>
                    @foreach(($periods ?? collect()) as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                    @endforeach
                </select>

                <button
                    type="button"
                    x-show="hasActiveFilters()"
                    x-cloak
                    @click="resetFilters()"
                    class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold shrink-0 cursor-pointer transition-colors"
                >
                    Reset
                </button>
            </div>

            {{-- Live Results --}}
            <div
                id="riwayat-perwalian-results"
                x-ref="resultsContainer"
                @click="handlePaginationClick($event)"
                :class="loading ? 'opacity-60 transition-opacity' : 'transition-opacity'"
            >
                @include('perwalian.partials.history_results', ['user' => $user, 'sessions' => $advisingSessions])
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            function studentAdvisingHistoryFilter() {
                return {
                    baseUrl: @js(route('perwalian.academic-history')),
                    controlCardBase: @js(route('perwalian.control-card')),
                    loading: false,
                    abortController: null,
                    total: @js((int) (isset($advisingSessions) ? $advisingSessions->total() : 0)),
                    totalAll: @js((int) ($advisingTotalCount ?? 0)),
                    filters: {
                        search: @js((string) request('search', '')),
                        period_id: @js((string) request('period_id', '')),
                    },
                    hasActiveFilters() {
                        return (this.filters.search && this.filters.search.trim() !== '') || this.filters.period_id !== '';
                    },
                    buildQueryString(includePage = false, pageUrl = null) {
                        const params = new URLSearchParams();
                        if (this.filters.search && this.filters.search.trim() !== '') {
                            params.set('search', this.filters.search.trim());
                        }
                        if (this.filters.period_id !== '') {
                            params.set('period_id', this.filters.period_id);
                        }
                        if (includePage && pageUrl) {
                            try {
                                const parsed = new URL(pageUrl, window.location.origin);
                                const page = parsed.searchParams.get('riwayat_page');
                                if (page && page !== '1') {
                                    params.set('riwayat_page', page);
                                }
                            } catch (e) {}
                        }
                        return params.toString();
                    },
                    controlCardUrl() {
                        return this.filters.period_id
                            ? `${this.controlCardBase}?period_id=${encodeURIComponent(this.filters.period_id)}`
                            : this.controlCardBase;
                    },
                    applyFilters() {
                        const qs = this.buildQueryString(false);
                        const url = qs ? `${this.baseUrl}?${qs}` : this.baseUrl;
                        this.fetchHistory(url);
                    },
                    resetFilters() {
                        this.filters.search = '';
                        this.filters.period_id = '';
                        this.fetchHistory(this.baseUrl);
                    },
                    handlePaginationClick(event) {
                        const link = event.target.closest('a[href]');
                        if (!link || !this.$refs.resultsContainer.contains(link)) {
                            return;
                        }
                        const href = link.getAttribute('href');
                        if (!href || href === '#') {
                            return;
                        }
                        try {
                            const parsed = new URL(href, window.location.origin);
                            if (parsed.pathname === new URL(this.baseUrl, window.location.origin).pathname && parsed.searchParams.has('riwayat_page')) {
                                event.preventDefault();
                                const qs = this.buildQueryString(true, href);
                                const targetUrl = qs ? `${this.baseUrl}?${qs}` : this.baseUrl;
                                this.fetchHistory(targetUrl);
                            }
                        } catch (e) {}
                    },
                    async fetchHistory(url) {
                        if (this.abortController) {
                            this.abortController.abort();
                        }
                        this.abortController = new AbortController();
                        this.loading = true;

                        try {
                            const response = await fetch(url, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                },
                                signal: this.abortController.signal,
                            });
                            if (!response.ok) {
                                throw new Error('Gagal memuat riwayat perwalian.');
                            }
                            const data = await response.json();
                            this.$refs.resultsContainer.innerHTML = data.html;
                            this.total = data.total;
                            this.totalAll = data.total_all;
                            window.history.replaceState({}, '', url + '#riwayat-perwalian');
                        } catch (err) {
                            if (err.name !== 'AbortError') {
                                console.error(err);
                            }
                        } finally {
                            if (!this.abortController.signal.aborted) {
                                this.loading = false;
                            }
                        }
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
