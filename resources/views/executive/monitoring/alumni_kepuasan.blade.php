<x-app-layout>
    @php
        $sectionMeta = [
            'alumni' => ['title' => 'Direktori & Karier Alumni', 'desc' => 'Distribusi status pekerjaan, skala perusahaan, dan tren kelulusan alumni.'],
            'tracer' => ['title' => 'Tracer Study & IKU 1', 'desc' => 'Rekap status lulusan (F8), rata-rata waktu tunggu kerja, serta daftar responden terbaru.'],
            'kepuasan' => ['title' => 'Indeks Kepuasan Stakeholder (IKM)', 'desc' => 'Skor rata-rata kepuasan dari Mahasiswa, Dosen, Tendik, Mitra, Alumni, dan Pengguna Lulusan.'],
            'masukan' => ['title' => 'Saran & Masukan Stakeholder', 'desc' => 'Kumpulan catatan umpan balik kualitatif terbaru dari responden survei kepuasan.'],
        ];
        $meta = $sectionMeta[$section] ?? $sectionMeta['alumni'];
    @endphp
    @section('title', $meta['title'] . ' — Dashboard Eksekutif')

    <div class="space-y-6">
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                            Monitoring Alumni, Tracer &amp; Kepuasan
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
                    <span>Ringkasan Eksekutif</span>
                </a>
            </div>

            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 space-y-3">
                <form method="GET" action="{{ route('executive.alumni.index', $section) }}" class="flex flex-wrap items-center gap-2.5">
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
                </form>

                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($sectionMeta as $key => $info)
                        <a href="{{ route('executive.alumni.index', array_merge(['section' => $key], request()->query())) }}"
                           class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center transition-colors border {{ $section === $key ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                            {{ $info['title'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Alumni Terdata</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5 tabular-nums">{{ number_format($kpis['total_alumni']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['alumni_working_rate'] }}% bekerja / wirausaha / studi lanjut</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Responden Tracer Study</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1.5 tabular-nums">{{ number_format($kpis['tracer_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Rata-rata waktu tunggu: {{ $kpis['avg_waiting_months'] }} bulan</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Responden Survei</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5 tabular-nums">{{ number_format($kpis['survey_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Termasuk {{ $employerSurveysCount }} pengguna lulusan</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Indeks Kepuasan (IKM)</p>
                <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1.5 tabular-nums">{{ number_format($kpis['avg_ikm'], 2) }} <span class="text-xs font-normal text-slate-400">/ 4.00</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Rata-rata 5 dimensi SERVQUAL</p>
            </div>
        </section>

        @if($section === 'alumni')
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran Status Karier Alumni</h2>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($alumniStatusRows as $st)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-700 dark:text-slate-200">{{ $st['label'] }}</span>
                                <span class="font-bold tabular-nums text-slate-800 dark:text-slate-100">{{ $st['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Alumni per Tahun Lulus</h2>
                    </div>
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Tahun Lulus</th>
                                <th class="px-4 py-3 text-center">Total</th>
                                <th class="px-4 py-3 text-center">Bekerja / Usaha</th>
                                <th class="px-6 py-3 text-right">Rata-rata IPK</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($alumniGradYears as $gy)
                                <tr>
                                    <td class="px-6 py-3 font-bold">{{ $gy['year'] }}</td>
                                    <td class="px-4 py-3 text-center tabular-nums">{{ $gy['total'] }}</td>
                                    <td class="px-4 py-3 text-center tabular-nums text-emerald-600 dark:text-emerald-400 font-semibold">{{ $gy['working'] }}</td>
                                    <td class="px-6 py-3 text-right tabular-nums">{{ number_format($gy['avg_gpa'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada data profil alumni.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'tracer')
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Distribusi Status Lulusan (F8)</h2>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($tracerF8Rows as $f8)
                            <div class="py-2.5 flex items-center justify-between text-xs">
                                <span class="text-slate-700 dark:text-slate-200">{{ $f8['label'] }}</span>
                                <span class="font-bold tabular-nums">{{ $f8['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Responden Tracer Study Terbaru</h2>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($tracers as $t)
                            <div class="px-6 py-3 flex items-center justify-between text-xs">
                                <div>
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $t->name }}</p>
                                    <p class="text-[11px] text-slate-500 font-mono">{{ $t->nim }} &middot; Lulus {{ $t->graduation_year }}</p>
                                </div>
                                <span class="text-[11px] text-slate-600 dark:text-slate-300">{{ $t->company_name ?: (\App\Models\TracerStudyResponse::F8_OPTIONS[$t->f8] ?? '-') }}</span>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center text-xs text-slate-500">Belum ada responden tracer study.</div>
                        @endforelse
                    </div>
                </div>
            </section>

        @elseif($section === 'kepuasan')
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Skor Kepuasan per Kategori Stakeholder</h2>
                    </div>
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Kategori Survei</th>
                                <th class="px-4 py-3 text-center">Responden</th>
                                <th class="px-6 py-3 text-right">Rata-rata (1–4)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($categoryRows as $cat)
                                <tr>
                                    <td class="px-6 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $cat['label'] }}</td>
                                    <td class="px-4 py-3 text-center tabular-nums">{{ $cat['count'] }}</td>
                                    <td class="px-6 py-3 text-right font-bold tabular-nums">{{ number_format($cat['avg_score'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Skor 5 Dimensi Layanan (SERVQUAL)</h2>
                    <div class="space-y-3">
                        @foreach($aspectRows as $asp)
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ $asp['label'] }}</span>
                                    <span class="font-bold tabular-nums">{{ number_format($asp['avg_score'], 2) }} / 4.00</span>
                                </div>
                                <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                    <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, round(($asp['avg_score'] / 4) * 100)) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

        @elseif($section === 'masukan')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Saran &amp; Masukan Stakeholder Terbaru</h2>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($feedbackRows as $fb)
                        <div class="px-6 py-4 space-y-1">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-slate-800 dark:text-slate-100">{{ $fb['respondent_name'] }} <span class="font-normal text-slate-500">&middot; {{ $fb['category'] }}</span></span>
                                <span class="text-[11px] text-slate-500">{{ $fb['submitted_at'] }}</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $fb['feedback'] }}</p>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-center text-xs text-slate-500">Belum ada saran atau masukan tertulis pada periode ini.</div>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
