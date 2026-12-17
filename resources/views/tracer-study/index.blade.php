<x-app-layout>
    @section('title', 'Rekap Tracer Study Alumni')

    <div
        class="space-y-6"
        x-data="{
            importModalOpen: false,
            detailItem: null,
            copiedPublicLink: false,
            copyPublicTracerLink() {
                navigator.clipboard.writeText(@js($publicTracerUrl));
                this.copiedPublicLink = true;
                setTimeout(() => this.copiedPublicLink = false, 2000);
            },
            openDetail(item) {
                this.detailItem = item;
            }
        }"
    >
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200 flex items-start gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-rose-600 dark:text-rose-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200 space-y-1">
                <div class="flex items-center gap-2 font-semibold">
                    <svg class="w-5 h-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Gagal mengunggah file import:</span>
                </div>
                <ul class="list-disc pl-7 text-xs space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(is_array(session('import_errors')) && count(session('import_errors')) > 0)
            <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 px-4 py-3 text-sm text-amber-900 dark:text-amber-200 space-y-1.5">
                <div class="flex items-center gap-2 font-semibold text-xs sm:text-sm">
                    <svg class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Rincian Baris yang Dilewati / Gagal Saat Import:</span>
                </div>
                <ul class="list-disc pl-7 text-xs space-y-0.5 max-h-48 overflow-y-auto">
                    @foreach(session('import_errors') as $rowErr)
                        <li>{{ $rowErr }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 4 KPI Cards (Fokus Kemdiktisaintek) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Responden Tracer</p>
                    <span class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5">{{ number_format($kpis['total_respondents']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ number_format($kpis['approved_count']) }}</span> disetujui &middot; Instrumen Kemdiktisaintek
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Keterserapan IKU 1 (F8)</p>
                    <span class="p-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1.5">{{ $kpis['iku_absorption_rate'] }}%</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Bekerja (1), Wirausaha (3), atau Studi Lanjut (4)</p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Masa Tunggu (F502 &amp; F504)</p>
                    <span class="p-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1.5">{{ $kpis['avg_waiting_months'] }} <span class="text-sm font-semibold">bln</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $kpis['under_six_months_rate'] }}%</span> mendapat kerja/usaha &le; 6 bulan
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Penghasilan (F505) &amp; Relevansi</p>
                    <span class="p-1.5 rounded-lg bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5">
                    {{ $kpis['avg_salary'] > 0 ? 'Rp ' . number_format($kpis['avg_salary'], 0, ',', '.') : 'Rp 0' }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $kpis['f14_relevant_rate'] }}%</span> bidang studi erat/sangat erat (F14)
                </p>
            </div>
        </section>

        {{-- 3 Charts --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Status Lulusan (F8)</h2>
                <div class="h-56"><canvas id="tracerF8Chart"></canvas></div>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-3">Keeratan Bidang Studi (F14)</h2>
                <div class="h-56"><canvas id="tracerF14Chart"></canvas></div>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-1">Kompetensi Lulusan vs Dunia Kerja (F17)</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-2">Rata-rata skala 1–5 (Saat Lulus vs Kebutuhan Kerja)</p>
                <div class="h-52"><canvas id="tracerCompetencyChart"></canvas></div>
            </div>
        </section>

        {{-- Main 2-Tier Table Section --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                            Standar Kemdiktisaintek (21 Variabel)
                        </span>
                        @if($activePeriod)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                Periode Aktif: {{ $activePeriod->name }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Rekap Tracer Study Alumni</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Data pelacakan lulusan lengkap (F8, F502–F505, F5a–d, F1101, F1201, F14–F18, F21–F27, F301–F1613) siap ekspor ke portal Kemdiktisaintek.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if($canManage)
                        <button type="button" @click="copyPublicTracerLink()"
                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition">
                            <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span x-text="copiedPublicLink ? 'Tautan Publik Disalin!' : 'Salin Link Publik Tracer'"></span>
                        </button>

                        <a href="{{ route('tracer-study.employer-surveys') }}"
                           class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                            <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>Hasil Survei Kepuasan</span>
                        </a>

                        <button type="button" @click="importModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Import Excel Dikti</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Tier 2: Filter & Export --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <form method="GET" action="{{ route('tracer-study.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari NIM, nama, perusahaan, kota..."
                           class="h-10 w-full sm:w-56 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 box-border">

                    <select name="academic_period_id" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}" @selected((int) $selectedPeriodId === (int) $period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>

                    <select name="survey_year" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Tahun Survei</option>
                        @foreach($surveyYears as $year)
                            <option value="{{ $year }}" @selected((string) request('survey_year') === (string) $year)>Survei {{ $year }}</option>
                        @endforeach
                    </select>

                    <select name="academic_year" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua TA</option>
                        @foreach($academicYears as $ta)
                            <option value="{{ $ta }}" @selected((string) request('academic_year') === (string) $ta)>TA {{ $ta }}</option>
                        @endforeach
                    </select>

                    <select name="graduation_year" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Tahun Lulus</option>
                        @foreach($graduationYears as $year)
                            <option value="{{ $year }}" @selected((string) request('graduation_year') === (string) $year)>Lulus {{ $year }}</option>
                        @endforeach
                    </select>

                    <select name="study_program" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Prodi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(request('study_program') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>

                    <select name="f8" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="">Semua Status (F8)</option>
                        @foreach(\App\Models\TracerStudyResponse::F8_OPTIONS as $code => $label)
                            <option value="{{ $code }}" @selected((string) request('f8') === (string) $code)>{{ $code }} - {{ $label }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                        Cari
                    </button>
                </form>

                @if($canManage)
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('tracer-study.export-excel', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Excel Kemdikti</span>
                        </a>
                        <a href="{{ route('tracer-study.export-pdf', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span>PDF</span>
                        </a>
                    </div>
                @endif
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-y border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/60 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-5 py-3.5">Alumni &amp; Identitas</th>
                            <th class="px-5 py-3.5">Status (F8) &amp; Transisi</th>
                            <th class="px-5 py-3.5">Instansi / Studi &amp; Kesesuaian</th>
                            <th class="px-5 py-3.5">Validasi</th>
                            @if($canManage)
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        @forelse($responses as $item)
                            @php
                                $extra = is_array($item->extra_answers) ? $item->extra_answers : [];
                                $f504Label = isset($extra['f504']) ? (\App\Models\TracerStudyResponse::F504_OPTIONS[$extra['f504']] ?? null) : null;
                                $f5cLabel = isset($extra['f5c']) ? (\App\Models\TracerStudyResponse::F5C_OPTIONS[$extra['f5c']] ?? null) : null;
                                $f5dLabel = isset($extra['f5d']) ? (\App\Models\TracerStudyResponse::F5D_OPTIONS[$extra['f5d']] ?? null) : null;
                                $f1201Label = isset($extra['f1201']) ? (\App\Models\TracerStudyResponse::F1201_OPTIONS[$extra['f1201']] ?? null) : null;
                                $f18aLabel = isset($extra['f18a']) ? (\App\Models\TracerStudyResponse::F18A_OPTIONS[$extra['f18a']] ?? null) : null;
                                $f301Label = isset($extra['f301']) ? (\App\Models\TracerStudyResponse::F301_OPTIONS[$extra['f301']] ?? null) : null;
                                $f1001Label = isset($extra['f1001']) ? (\App\Models\TracerStudyResponse::F1001_OPTIONS[$extra['f1001']] ?? null) : null;

                                $compRows = [];
                                foreach (\App\Models\TracerStudyResponse::F17_COMPETENCIES as $key => $meta) {
                                    $compRows[] = [
                                        'label' => $meta['label'],
                                        'lulus' => $item->competencies[$key] ?? ($extra[$meta['lulus_code']] ?? null),
                                        'kerja' => $extra[$meta['kerja_code']] ?? null,
                                    ];
                                }

                                $methodRows = [];
                                foreach (\App\Models\TracerStudyResponse::F2_LEARNING_METHODS as $code => $label) {
                                    $val = $extra[$code] ?? null;
                                    $methodRows[] = [
                                        'code' => strtoupper($code),
                                        'label' => $label,
                                        'score' => $val,
                                        'score_label' => $val ? (\App\Models\TracerStudyResponse::F2_SCALE_OPTIONS[$val] ?? $val) : '-',
                                    ];
                                }

                                $searchMethods = [];
                                foreach (\App\Models\TracerStudyResponse::F4_JOB_SEARCH_METHODS as $code => $label) {
                                    if (! empty($extra[$code])) {
                                        $searchMethods[] = $code === 'f415' && ! empty($extra['f416']) ? $label . ': ' . $extra['f416'] : $label;
                                    }
                                }

                                $situations = [];
                                foreach (\App\Models\TracerStudyResponse::F9_SITUATION_OPTIONS as $code => $label) {
                                    if (! empty($extra[$code])) {
                                        $situations[] = $code === 'f905' && ! empty($extra['f906']) ? $label . ': ' . $extra['f906'] : $label;
                                    }
                                }

                                $mismatches = [];
                                foreach (\App\Models\TracerStudyResponse::F16_MISMATCH_REASONS as $code => $label) {
                                    if (! empty($extra[$code])) {
                                        $mismatches[] = $code === 'f1613' && ! empty($extra['f1614']) ? $label . ': ' . $extra['f1614'] : $label;
                                    }
                                }

                                $detailPayload = [
                                    'name' => $item->name,
                                    'nim' => $item->nim,
                                    'nik' => $item->nik,
                                    'npwp' => $item->npwp,
                                    'study_program' => $item->study_program,
                                    'graduation_year' => $item->graduation_year,
                                    'survey_year' => $item->survey_year,
                                    'academic_year' => $item->academic_year,
                                    'email' => $item->email,
                                    'phone_number' => $item->phone_number,
                                    'f8' => $item->f8,
                                    'f8_label' => $item->f8Label(),
                                    'f504_label' => $f504Label,
                                    'f502' => $item->f502,
                                    'f505' => $item->f505 !== null ? 'Rp ' . number_format($item->f505, 0, ',', '.') : null,
                                    'f5a1' => $item->f5a1,
                                    'f5a2' => $item->f5a2,
                                    'f1101_label' => $item->f1101 ? ($item->f1101 == 7 && ! empty($extra['f1102']) ? 'Lainnya: ' . $extra['f1102'] : $item->f1101Label()) : null,
                                    'company_name' => $item->company_name,
                                    'job_title' => $item->job_title,
                                    'f5c_label' => $f5cLabel,
                                    'f5d_label' => $f5dLabel,
                                    'f18a_label' => $f18aLabel,
                                    'f18b' => $extra['f18b'] ?? null,
                                    'f18c' => $extra['f18c'] ?? null,
                                    'f18d' => $extra['f18d'] ?? null,
                                    'f1201_label' => $f1201Label ? (($extra['f1201'] ?? '') == '7' && ! empty($extra['f1202']) ? 'Lainnya: ' . $extra['f1202'] : $f1201Label) : null,
                                    'f14_label' => $item->f14 ? $item->f14Label() : null,
                                    'f15_label' => $item->f15 ? $item->f15Label() : null,
                                    'competencies' => $compRows,
                                    'learning_methods' => $methodRows,
                                    'f301_label' => $f301Label,
                                    'f302' => $extra['f302'] ?? null,
                                    'f303' => $extra['f303'] ?? null,
                                    'search_methods' => $searchMethods,
                                    'f6' => $extra['f6'] ?? null,
                                    'f7' => $extra['f7'] ?? null,
                                    'f7a' => $extra['f7a'] ?? null,
                                    'situations' => $situations,
                                    'f1001_label' => $f1001Label ? (($extra['f1001'] ?? '') == '5' && ! empty($extra['f1002']) ? 'Lainnya: ' . $extra['f1002'] : $f1001Label) : null,
                                    'mismatches' => $mismatches,
                                    'suggestions' => $item->suggestions,
                                    'status' => $item->status,
                                    'source' => $item->source,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-5 py-4 align-top">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        NIM: <span class="font-mono font-semibold">{{ $item->nim }}</span>
                                        @if($item->study_program) &middot; {{ $item->study_program }} @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap gap-x-2 gap-y-0.5">
                                        <span>Survei {{ $item->survey_year }}@if($item->academic_year) &middot; TA {{ $item->academic_year }}@endif @if($item->graduation_year) &middot; Lulus {{ $item->graduation_year }} @endif</span>
                                        @if($item->nik)
                                            <span>&middot; NIK: <span class="font-mono">{{ $item->nik }}</span></span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top text-xs space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                            [{{ $item->f8 }}] {{ $item->f8Label() }}
                                        </span>
                                        @if(isset($extra['f504']))
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ (string) $extra['f504'] === '1' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                                                {{ (string) $extra['f504'] === '1' ? 'F504: ≤ 6 Bln' : 'F504: > 6 Bln' }}
                                            </span>
                                        @endif
                                    </div>

                                    @if((int) $item->f8 === 4)
                                        <div class="text-slate-600 dark:text-slate-300">
                                            Studi lanjut: <strong>{{ $extra['f18b'] ?? '-' }}</strong>
                                            @if(! empty($extra['f18c'])) ({{ $extra['f18c'] }}) @endif
                                        </div>
                                    @else
                                        <div class="text-slate-600 dark:text-slate-300">
                                            {{ (int) $item->f8 === 3 ? 'Mulai wiraswasta' : 'Masa tunggu' }} (F502):
                                            <strong>{{ $item->f502 !== null ? $item->f502 . ' bln' : '-' }}</strong>
                                        </div>
                                        @if($item->f505 !== null)
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                                Penghasilan (F505): Rp {{ number_format($item->f505, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-xs space-y-1">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $item->job_title ?: ($f5cLabel ?: '-') }} @if($item->company_name) &mdash; {{ $item->company_name }} @endif
                                    </div>
                                    <div class="text-slate-500 dark:text-slate-400">
                                        Keeratan (F14): {{ $item->f14Label() }} &middot; Tingkat (F15): {{ $item->f15Label() }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 flex flex-wrap gap-x-2">
                                        @if($item->f5a2 || $item->f5a1)
                                            <span>Lokasi: {{ trim(($item->f5a2 ?? '') . ($item->f5a1 ? ', ' . $item->f5a1 : ''), ', ') }}</span>
                                        @endif
                                        @if($f5dLabel)
                                            <span>&middot; Skala: {{ $f5dLabel }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top text-xs space-y-1.5">
                                    @if($item->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                            Disetujui
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                            Menunggu Verifikasi
                                        </span>
                                    @endif
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500">
                                        Sumber: {{ strtoupper($item->source ?: 'web') }}
                                    </div>
                                </td>
                                @if($canManage)
                                    <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" @click="openDetail(@js($detailPayload))"
                                                class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer transition">
                                                Detail
                                            </button>
                                            <a href="{{ route('tracer-study.edit', $item) }}"
                                               class="h-8 px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:hover:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold inline-flex items-center transition">
                                                Edit
                                            </a>
                                            @if($item->status !== 'approved')
                                                <form action="{{ route('tracer-study.verify', $item) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold cursor-pointer transition">
                                                        Setujui
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('tracer-study.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus respon Tracer Study ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 5 : 4 }}" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada data respon Tracer Study.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($responses->hasPages())
                <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $responses->links() }}
                </div>
            @endif
        </section>

        {{-- Detail Modal (21 Variabel Kemdiktisaintek) --}}
        <div x-show="detailItem !== null" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="detailItem = null" class="w-full max-w-4xl max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/40 shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="detailItem?.name || 'Detail Tracer Study'"></h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            NIM: <span class="font-mono font-semibold" x-text="detailItem?.nim"></span>
                            &middot; Survei <span x-text="detailItem?.survey_year"></span>
                            <template x-if="detailItem?.academic_year">
                                <span> &middot; TA <span x-text="detailItem.academic_year"></span></span>
                            </template>
                            <template x-if="detailItem?.graduation_year">
                                <span> &middot; Lulus <span x-text="detailItem.graduation_year"></span></span>
                            </template>
                        </p>
                    </div>
                    <button type="button" @click="detailItem = null" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto space-y-5 text-xs">
                    {{-- Identitas & Status --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800">
                        <div>
                            <div class="text-slate-400 font-semibold uppercase text-[10px]">Program Studi</div>
                            <div class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem?.study_program || '-'"></div>
                        </div>
                        <div>
                            <div class="text-slate-400 font-semibold uppercase text-[10px]">Kontak</div>
                            <div class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem?.phone_number || '-'"></div>
                            <div class="text-slate-500 dark:text-slate-400 truncate" x-text="detailItem?.email || ''"></div>
                        </div>
                        <div>
                            <div class="text-slate-400 font-semibold uppercase text-[10px]">NIK / NPWP</div>
                            <div class="font-mono font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem?.nik || '-'"></div>
                            <div class="font-mono text-slate-500 dark:text-slate-400" x-text="detailItem?.npwp ? 'NPWP: ' + detailItem.npwp : ''"></div>
                        </div>
                        <div>
                            <div class="text-slate-400 font-semibold uppercase text-[10px]">Status (F8) &amp; Biaya (F1201)</div>
                            <div class="font-semibold text-orange-600 dark:text-orange-400 mt-0.5" x-text="detailItem?.f8_label || '-'"></div>
                            <div class="text-slate-500 dark:text-slate-400" x-text="detailItem?.f1201_label || ''"></div>
                        </div>
                    </div>

                    {{-- Pekerjaan / Wiraswasta atau Studi Lanjut --}}
                    <template x-if="detailItem && [1, 3].includes(Number(detailItem.f8))">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                            <h4 class="font-bold text-slate-800 dark:text-slate-100 text-xs uppercase tracking-wider">Detail Pekerjaan &amp; Wiraswasta (F504–F15)</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <div><span class="text-slate-400">Mendapat kerja &le; 6 bln (F504):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f504_label || '-'"></span></div>
                                <div><span class="text-slate-400">Waktu tunggu / mulai usaha (F502):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f502 !== null ? detailItem.f502 + ' bulan' : '-'"></span></div>
                                <div><span class="text-slate-400">Pendapatan/bln (F505):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f505 || '-'"></span></div>
                                <div><span class="text-slate-400">Perusahaan (F5b):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.company_name || '-'"></span></div>
                                <div><span class="text-slate-400">Jabatan / Posisi (F5c):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.job_title || detailItem.f5c_label || '-'"></span></div>
                                <div><span class="text-slate-400">Jenis Instansi (F1101):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f1101_label || '-'"></span></div>
                                <div><span class="text-slate-400">Lokasi (F5a1/F5a2):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="[detailItem.f5a2, detailItem.f5a1].filter(Boolean).join(', ') || '-'"></span></div>
                                <div><span class="text-slate-400">Skala Tempat Kerja (F5d):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f5d_label || '-'"></span></div>
                                <div><span class="text-slate-400">Keeratan (F14) / Tingkat (F15):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="(detailItem.f14_label || '-') + ' / ' + (detailItem.f15_label || '-')"></span></div>
                            </div>
                        </div>
                    </template>

                    <template x-if="detailItem && Number(detailItem.f8) === 4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                            <h4 class="font-bold text-slate-800 dark:text-slate-100 text-xs uppercase tracking-wider">Informasi Studi Lanjut (F18a–F18d)</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div><span class="text-slate-400">Sumber Biaya (F18a):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f18a_label || '-'"></span></div>
                                <div><span class="text-slate-400">Tanggal Masuk (F18d):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f18d || '-'"></span></div>
                                <div><span class="text-slate-400">Perguruan Tinggi (F18b):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f18b || '-'"></span></div>
                                <div><span class="text-slate-400">Program Studi (F18c):</span> <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem.f18c || '-'"></span></div>
                            </div>
                        </div>
                    </template>

                    {{-- Kompetensi & Metode Belajar --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                            <h4 class="font-bold text-slate-800 dark:text-slate-100 text-xs uppercase tracking-wider">Evaluasi Kompetensi (F1761–F1774)</h4>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="row in (detailItem?.competencies || [])" :key="row.label">
                                    <div class="py-1.5 flex items-center justify-between gap-2">
                                        <span class="text-slate-700 dark:text-slate-300" x-text="row.label"></span>
                                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-100 shrink-0">
                                            Lulus: <span class="text-orange-600 dark:text-orange-400" x-text="row.lulus ?? '-'"></span> &middot;
                                            Kerja: <span x-text="row.kerja ?? '-'"></span>
                                        </span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-2">
                            <h4 class="font-bold text-slate-800 dark:text-slate-100 text-xs uppercase tracking-wider">Metode Pembelajaran (F21–F27)</h4>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="row in (detailItem?.learning_methods || [])" :key="row.code">
                                    <div class="py-1.5 flex items-center justify-between gap-2">
                                        <span class="text-slate-700 dark:text-slate-300"><strong x-text="row.code"></strong> &middot; <span x-text="row.label"></span></span>
                                        <span class="font-semibold text-slate-800 dark:text-slate-100 shrink-0" x-text="row.score_label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Pencarian & Transisi Kerja --}}
                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-3">
                        <h4 class="font-bold text-slate-800 dark:text-slate-100 text-xs uppercase tracking-wider">Pencarian &amp; Transisi Kerja (F301–F1613)</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <span class="text-slate-400 block">Mulai Cari Kerja (F301):</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem?.f301_label || '-'"></span>
                                <span class="text-slate-500 block" x-show="detailItem?.f302" x-text="(detailItem?.f302 || '') + ' bln sebelum lulus'"></span>
                                <span class="text-slate-500 block" x-show="detailItem?.f303" x-text="(detailItem?.f303 || '') + ' bln sesudah lulus'"></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Lamaran (F6) / Respons (F7) / Wawancara (F7a):</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="(detailItem?.f6 ?? '-') + ' / ' + (detailItem?.f7 ?? '-') + ' / ' + (detailItem?.f7a ?? '-')"></span>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-slate-400 block">Aktif 4 Minggu Terakhir (F1001):</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="detailItem?.f1001_label || '-'"></span>
                            </div>
                        </div>

                        <div x-show="(detailItem?.search_methods || []).length > 0">
                            <span class="text-slate-400 block mb-1">Cara Mencari Kerja (F401–F415):</span>
                            <ul class="list-disc pl-5 text-slate-700 dark:text-slate-300 space-y-0.5">
                                <template x-for="m in (detailItem?.search_methods || [])" :key="m"><li x-text="m"></li></template>
                            </ul>
                        </div>

                        <div x-show="(detailItem?.situations || []).length > 0">
                            <span class="text-slate-400 block mb-1">Situasi Saat Ini (F901–F905):</span>
                            <ul class="list-disc pl-5 text-slate-700 dark:text-slate-300 space-y-0.5">
                                <template x-for="s in (detailItem?.situations || [])" :key="s"><li x-text="s"></li></template>
                            </ul>
                        </div>

                        <div x-show="(detailItem?.mismatches || []).length > 0">
                            <span class="text-slate-400 block mb-1">Alasan Pekerjaan Tidak Sesuai (F1601–F1613):</span>
                            <ul class="list-disc pl-5 text-slate-700 dark:text-slate-300 space-y-0.5">
                                <template x-for="r in (detailItem?.mismatches || [])" :key="r"><li x-text="r"></li></template>
                            </ul>
                        </div>

                        <div x-show="detailItem?.suggestions">
                            <span class="text-slate-400 block mb-1">Saran untuk Program Studi:</span>
                            <p class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/50 text-slate-700 dark:text-slate-200" x-text="detailItem?.suggestions"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($canManage)
            <div x-show="importModalOpen" x-cloak class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div @click.away="importModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Excel Tracer Study (Format Kemdiktisaintek)</h3>
                        <button type="button" @click="importModalOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                    </div>
                    <form action="{{ route('tracer-study.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                            <p>Mendukung kode kolom lengkap standar Kemdiktisaintek (<code>nimhsmsmh</code>, <code>nik</code>, <code>nmmhsmsmh</code>, <code>f8</code>, <code>f504</code>, <code>f502</code>, <code>f505</code>, <code>f14</code>, <code>f15</code>, <code>f1761–f1774</code>, <code>f21–f27</code>, <code>f301–f1613</code>) beserta sheet <em>Panduan Kode F</em>. Data otomatis tersinkronisasi ke Direktori Alumni.</p>
                            <a href="{{ route('tracer-study.import-template') }}" class="inline-flex items-center gap-1.5 text-orange-600 dark:text-orange-400 font-semibold hover:underline">
                                <span>Unduh Template Excel Kemdiktisaintek (.xlsx)</span>
                            </a>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Pilih File (.xlsx, .xls, .csv) *</label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100">
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">Maksimal 25 MB. Jika file <code>.xlsx</code> sangat besar, simpan ulang sebagai <code>.csv</code> (UTF-8) agar ukuran jauh lebih kecil dan proses import lebih cepat.</p>
                        </div>
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                            <button type="button" @click="importModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Proses Import</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;
                const isDark = document.documentElement.classList.contains('dark');
                const tickColor = isDark ? '#94a3b8' : '#475569';
                const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.08)';

                new Chart(document.getElementById('tracerF8Chart'), {
                    type: 'doughnut',
                    data: {
                        labels: @json($f8Chart['labels']),
                        datasets: [{
                            data: @json($f8Chart['values']),
                            backgroundColor: ['#10b981', '#94a3b8', '#6366f1', '#3b82f6', '#f59e0b'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 10, font: { size: 10 } } } }
                    }
                });

                new Chart(document.getElementById('tracerF14Chart'), {
                    type: 'bar',
                    data: {
                        labels: @json($f14Chart['labels']),
                        datasets: [{ data: @json($f14Chart['values']), backgroundColor: '#ea580c', borderRadius: 6 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: tickColor, font: { size: 10 } }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } }
                        }
                    }
                });

                new Chart(document.getElementById('tracerCompetencyChart'), {
                    type: 'bar',
                    data: {
                        labels: @json($competencyChart['labels']),
                        datasets: [
                            {
                                label: 'Saat Lulus (A)',
                                data: @json($competencyChart['lulus']),
                                backgroundColor: '#ea580c',
                                borderRadius: 4
                            },
                            {
                                label: 'Kebutuhan Kerja (B)',
                                data: @json($competencyChart['kerja']),
                                backgroundColor: isDark ? '#38bdf8' : '#0f172a',
                                borderRadius: 4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 10, font: { size: 10 } } } },
                        scales: {
                            x: { ticks: { color: tickColor, font: { size: 9 } }, grid: { display: false } },
                            y: { min: 0, max: 5, ticks: { stepSize: 1, color: tickColor }, grid: { color: gridColor } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
