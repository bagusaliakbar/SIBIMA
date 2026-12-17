<x-app-layout>
    @section('title', 'Hasil Survei Kepuasan')

    @php
        $totalPending = $dosenParticipation['pending_count'] + $mahasiswaParticipation['pending_count'] + ($mitraParticipation['pending_count'] ?? 0);
        $breakdownMeta = \App\Models\SatisfactionSurvey::CATEGORIES[$breakdownCategory] ?? \App\Models\SatisfactionSurvey::CATEGORIES['dosen'];
    @endphp

    <div
        class="space-y-6"
        x-data="{
            activeTab: @js($selectedCategory === 'all' ? 'overview' : 'breakdown'),
            linkMenuOpen: false,
            exportMenuOpen: false,
            importModalOpen: false,
            importCategory: @js($selectedCategory === 'all' ? 'dosen' : $selectedCategory),
            templateBaseUrl: @js(route('tracer-study.satisfaction.import-template', ['category' => '__CAT__'])),
            importBaseUrl: @js(route('tracer-study.satisfaction.import', ['category' => '__CAT__'])),
            copiedKey: '',
            copyLink(key, url) {
                navigator.clipboard.writeText(url);
                this.copiedKey = key;
                setTimeout(() => this.copiedKey = '', 2000);
            },
            switchTab(tab) {
                this.activeTab = tab;
                if (tab === 'overview') {
                    this.$nextTick(() => window.dispatchEvent(new Event('resize')));
                }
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
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(is_array(session('import_errors')) && count(session('import_errors')) > 0)
            <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 px-4 py-3 text-xs text-amber-900 dark:text-amber-200 space-y-1">
                <p class="font-bold">Detail baris yang dilewati saat import:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach(session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 2-Tier Header: Title + Filters/Links (Tier 1) & Workspace Tabs (Tier 2) --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
            <div class="px-5 py-5 sm:px-6 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Evaluasi &amp; Akreditasi SPMI
                        </span>
                        @if($activePeriod)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                Periode Aktif: {{ $activePeriod->name }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Hasil Survei Kepuasan</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Ringkasan indeks kepuasan, monitoring partisipasi dosen &amp; mahasiswa, rincian indikator, serta Tabel 8.e.2 LKPS.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <form method="GET" action="{{ route('tracer-study.employer-surveys') }}" class="flex flex-wrap items-center gap-2.5">
                        @if($periods->isNotEmpty())
                            <select name="academic_period_id" onchange="this.form.submit()" class="h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                                @foreach($periods as $period)
                                    <option value="{{ $period->id }}" @selected((int) $selectedPeriodId === (int) $period->id)>{{ $period->name }}</option>
                                @endforeach
                            </select>
                        @endif

                        <select name="category" onchange="this.form.submit()" class="h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <option value="all" @selected($selectedCategory === 'all')>Semua Kategori Survei</option>
                            @foreach($surveyCards as $card)
                                <option value="{{ $card['key'] }}" @selected($selectedCategory === $card['key'])>{{ $card['number'] }}. {{ $card['short_label'] }}</option>
                            @endforeach
                        </select>
                    </form>

                    {{-- Dropdown Salin Link Publik --}}
                    <div class="relative" @click.away="linkMenuOpen = false">
                        <button type="button"
                                @click="linkMenuOpen = !linkMenuOpen"
                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                            <span>Salin Link Publik</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="linkMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="linkMenuOpen"
                             x-cloak
                             x-transition.opacity.duration.150ms
                             class="absolute right-0 mt-2 w-80 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-lg p-2 z-30 space-y-1">
                            <p class="px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Tautan Form Eksternal</p>
                            @foreach($surveyCards as $card)
                                @if($card['public_url'])
                                    <button type="button"
                                            @click="copyLink('{{ $card['key'] }}', '{{ $card['public_url'] }}')"
                                            class="w-full px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $card['number'] }}. {{ $card['short_label'] }}</span>
                                        <span class="text-[11px] font-bold shrink-0"
                                              :class="copiedKey === '{{ $card['key'] }}' ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-600 dark:text-orange-400'"
                                              x-text="copiedKey === '{{ $card['key'] }}' ? 'Tersalin!' : 'Salin'"></span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Dropdown Export Excel --}}
                    <div class="relative" @click.away="exportMenuOpen = false">
                        <button type="button"
                                @click="exportMenuOpen = !exportMenuOpen"
                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Export Excel</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="exportMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="exportMenuOpen"
                             x-cloak
                             x-transition.opacity.duration.150ms
                             class="absolute right-0 mt-2 w-80 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-lg p-2 z-30 space-y-1">
                            <p class="px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Pilih Survei untuk Export (.xlsx)</p>
                            @foreach($surveyCards as $card)
                                <a href="{{ route('tracer-study.satisfaction.export-excel', ['category' => $card['key'], 'academic_period_id' => $selectedPeriodId ?? 'all']) }}"
                                   class="w-full px-3 py-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-between gap-2 transition">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $card['number'] }}. {{ $card['short_label'] }}</span>
                                    <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 shrink-0">.xlsx</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    {{-- Tombol Import Excel --}}
                    <button type="button"
                            @click="importModalOpen = true"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Import Excel</span>
                    </button>
                </div>
            </div>

            {{-- Tier 2: Workspace Tab Bar --}}
            <div class="px-5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 rounded-b-2xl flex flex-wrap items-center gap-1.5 py-2.5">
                <button type="button"
                        @click="switchTab('overview')"
                        :class="activeTab === 'overview' ? 'bg-orange-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Ringkasan &amp; Grafik</span>
                </button>

                <button type="button"
                        @click="switchTab('participation')"
                        :class="activeTab === 'participation' ? 'bg-orange-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Monitoring Partisipasi</span>
                    @if($totalPending > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                              :class="activeTab === 'participation' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'">
                            {{ $totalPending }}
                        </span>
                    @endif
                </button>

                <button type="button"
                        @click="switchTab('breakdown')"
                        :class="activeTab === 'breakdown' ? 'bg-orange-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    <span>Rincian Indikator &amp; LKPS</span>
                </button>

                <button type="button"
                        @click="switchTab('respondents')"
                        :class="activeTab === 'respondents' ? 'bg-orange-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    <span>Daftar Responden</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                          :class="activeTab === 'respondents' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'">
                        {{ number_format($totalAllRespondents) }}
                    </span>
                </button>
            </div>
        </section>

        {{-- TAB 1: Ringkasan & Grafik --}}
        <div x-show="activeTab === 'overview'" class="space-y-6">
            {{-- 4 KPI Cards --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Responden Survei</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1">{{ number_format($totalAllRespondents) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Gabungan seluruh kategori survei</p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Indeks Kepuasan Global</p>
                    <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{{ number_format($globalAvgScore, 2) }} <span class="text-sm font-semibold">/ 4.00</span></p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Rata-rata seluruh pemangku kepentingan</p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Layanan Manajemen &amp; Pendidikan</p>
                    <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1">{{ number_format($categorySurveyCount) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Mahasiswa, Dosen, Tendik, Mitra, Alumni</p>
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Pengguna Lulusan (Kat. 6)</p>
                    <p class="text-2xl font-bold text-blue-700 dark:text-blue-400 mt-1">{{ number_format($totalSurveys) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Penilaian Tabel 8.e.2 LKPS</p>
                </div>
            </section>

            {{-- 7 Category Summary Cards + Bar Chart --}}
            <section class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                <div class="xl:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($surveyCards as $card)
                        @php
                            $pctWidth = min(100, round(($card['avg_score'] / 4) * 100));
                            $isSelected = $selectedCategory === $card['key'];
                            $cardHref = route('tracer-study.employer-surveys', array_filter([
                                'academic_period_id' => $selectedPeriodId,
                                'category' => $card['key'],
                            ]));
                        @endphp
                        <div class="group bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm flex flex-col justify-between gap-3 transition {{ $isSelected ? 'border-orange-300 dark:border-orange-700 bg-orange-50/40 dark:bg-orange-950/20' : 'border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700' }}">
                            <a href="{{ $cardHref }}" class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-8 h-8 rounded-lg font-bold text-xs flex items-center justify-center shrink-0 {{ $isSelected ? 'bg-orange-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 group-hover:bg-orange-50 group-hover:text-orange-700 dark:group-hover:bg-orange-950/40 dark:group-hover:text-orange-300' }}">
                                        {{ $card['number'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $card['short_label'] }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ number_format($card['count']) }} responden &middot; {{ $card['target_label'] }}</p>
                                    </div>
                                </div>
                                <span class="text-sm font-bold text-orange-600 dark:text-orange-400 shrink-0">{{ number_format($card['avg_score'], 2) }}</span>
                            </a>
                            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-orange-600" style="width: {{ $pctWidth }}%"></div>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-0.5 text-[11px]">
                                <a href="{{ $cardHref }}" class="font-semibold text-slate-500 hover:text-orange-600 dark:text-slate-400 dark:hover:text-orange-400">Lihat Rincian &rarr;</a>
                                <a href="{{ route('tracer-study.satisfaction.export-excel', ['category' => $card['key'], 'academic_period_id' => $selectedPeriodId ?? 'all']) }}"
                                   class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300 inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Export Excel</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="xl:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Perbandingan Indeks Kepuasan (1&ndash;4)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 mb-3">Klik kartu kategori di samping untuk melihat rincian indikatornya.</p>
                    <div class="flex-1 min-h-[260px]">
                        <canvas id="satisfactionComparisonChart"></canvas>
                    </div>
                </div>
            </section>
        </div>

        {{-- TAB 2: Monitoring Partisipasi --}}
        <div x-show="activeTab === 'participation'" x-cloak class="space-y-6">
            {{-- Monitoring Partisipasi Dosen --}}
            @if($selectedCategory === 'all' || $selectedCategory === 'dosen')
                <section x-data="{ filter: 'all' }" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Monitoring Partisipasi Survei Kepuasan Dosen</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                <strong>{{ $dosenParticipation['submitted_count'] }}</strong> dari <strong>{{ $dosenParticipation['total'] }}</strong> dosen sudah mengisi ({{ $dosenParticipation['rate'] }}%) &middot;
                                <span class="text-amber-700 dark:text-amber-300 font-semibold">{{ $dosenParticipation['pending_count'] }} belum mengisi</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                            <button type="button" @click="filter = 'all'" :class="filter === 'all' ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'" class="h-8 px-3 rounded-lg text-xs font-semibold cursor-pointer">
                                Semua ({{ $dosenParticipation['total'] }})
                            </button>
                            <button type="button" @click="filter = 'pending'" :class="filter === 'pending' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'" class="h-8 px-3 rounded-lg text-xs font-semibold cursor-pointer">
                                Belum Mengisi ({{ $dosenParticipation['pending_count'] }})
                            </button>
                            <button type="button" @click="filter = 'submitted'" :class="filter === 'submitted' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'" class="h-8 px-3 rounded-lg text-xs font-semibold cursor-pointer">
                                Sudah Mengisi ({{ $dosenParticipation['submitted_count'] }})
                            </button>
                        </div>
                    </div>

                    <div class="px-5 pt-3">
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ min(100, $dosenParticipation['rate']) }}%"></div>
                        </div>
                    </div>

                    <div class="overflow-x-auto mt-3">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-y border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Nama Dosen</th>
                                    <th class="px-4 py-3">NIDN / NIP</th>
                                    <th class="px-4 py-3">Status Pengisian</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($dosenParticipation['items'] as $dItem)
                                    <tr x-show="filter === 'all' || (filter === 'submitted' && {{ $dItem['submitted'] ? 'true' : 'false' }}) || (filter === 'pending' && {{ $dItem['submitted'] ? 'false' : 'true' }})"
                                        class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                        <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $dItem['name'] }}</td>
                                        <td class="px-4 py-3 font-mono text-slate-500 dark:text-slate-400">{{ $dItem['identifier'] }}</td>
                                        <td class="px-4 py-3">
                                            @if($dItem['submitted'])
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                    Sudah Mengisi
                                                </span>
                                                @if($dItem['submitted_at'])
                                                    <span class="text-[11px] text-slate-400 ml-1">{{ $dItem['submitted_at'] }}</span>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                                    Belum Mengisi
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            @if(! $dItem['submitted'])
                                                @if($dItem['has_phone'])
                                                    <form action="{{ route('tracer-study.remind-dosen', $dItem['id']) }}" method="POST" class="inline">
                                                        @csrf
                                                        <button type="submit" class="h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold cursor-pointer">
                                                            Ingatkan via WA
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-[11px] text-slate-400">No. WA belum ada</span>
                                                @endif
                                            @else
                                                <span class="text-[11px] text-slate-400">&mdash;</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada akun dosen aktif.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Monitoring Partisipasi Mahasiswa --}}
            @if(in_array($selectedCategory, ['all', 'mahasiswa', 'mahasiswa_pendidikan'], true))
                <section x-data="{ filter: 'all', search: '' }" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Monitoring Partisipasi Survei Kepuasan Mahasiswa</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                <strong>{{ $mahasiswaParticipation['submitted_count'] }}</strong> dari <strong>{{ $mahasiswaParticipation['total'] }}</strong> mahasiswa aktif sudah melengkapi kedua survei ({{ $mahasiswaParticipation['rate'] }}%) &middot;
                                <span class="text-amber-700 dark:text-amber-300 font-semibold">{{ $mahasiswaParticipation['pending_count'] }} belum lengkap</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <input type="text" x-model="search" placeholder="Cari nama / NIM..." class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-700 dark:text-slate-200">
                            <button type="button" @click="filter = 'all'" :class="filter === 'all' ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'" class="h-8 px-3 rounded-lg text-xs font-semibold cursor-pointer">
                                Semua ({{ $mahasiswaParticipation['total'] }})
                            </button>
                            <button type="button" @click="filter = 'pending'" :class="filter === 'pending' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'" class="h-8 px-3 rounded-lg text-xs font-semibold cursor-pointer">
                                Belum Mengisi ({{ $mahasiswaParticipation['pending_count'] }})
                            </button>
                            <button type="button" @click="filter = 'submitted'" :class="filter === 'submitted' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'" class="h-8 px-3 rounded-lg text-xs font-semibold cursor-pointer">
                                Sudah Mengisi ({{ $mahasiswaParticipation['submitted_count'] }})
                            </button>
                        </div>
                    </div>

                    <div class="px-5 pt-3">
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ min(100, $mahasiswaParticipation['rate']) }}%"></div>
                        </div>
                    </div>

                    <div class="overflow-x-auto mt-3 max-h-[420px]">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-y border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Mahasiswa</th>
                                    <th class="px-4 py-3 text-center">Layanan Kemahasiswaan</th>
                                    <th class="px-4 py-3 text-center">Proses Pendidikan</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($mahasiswaParticipation['items'] as $mItem)
                                    @php $searchHaystack = strtolower($mItem['name'] . ' ' . $mItem['identifier'] . ' ' . ($mItem['entry_year'] ?? '')); @endphp
                                    <tr x-show="(filter === 'all' || (filter === 'submitted' && {{ $mItem['completed'] ? 'true' : 'false' }}) || (filter === 'pending' && {{ $mItem['completed'] ? 'false' : 'true' }})) && (!search || @js($searchHaystack).includes(search.toLowerCase()))"
                                        class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $mItem['name'] }}</div>
                                            <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                                {{ $mItem['identifier'] }} @if($mItem['entry_year']) &middot; Angkatan {{ $mItem['entry_year'] }} @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if($mItem['has_kemahasiswaan'])
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Sudah</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Belum</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if($mItem['has_pendidikan'])
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Sudah</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Belum</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            @if($mItem['completed'])
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Sudah Mengisi</span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">Belum Mengisi</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            @if(! $mItem['completed'])
                                                @if($mItem['has_phone'])
                                                    <form action="{{ route('tracer-study.remind-mahasiswa', $mItem['id']) }}" method="POST" class="inline">
                                                        @csrf
                                                        <button type="submit" class="h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold cursor-pointer">
                                                            Ingatkan via WA
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-[11px] text-slate-400">No. WA belum ada</span>
                                                @endif
                                            @else
                                                <span class="text-[11px] text-slate-400">&mdash;</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada akun mahasiswa aktif.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Monitoring Partisipasi Mitra --}}
            @if(in_array($selectedCategory, ['all', 'mitra'], true))
                <section x-data="{ filter: 'all', search: '' }" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Monitoring Partisipasi Survei Kepuasan Mitra</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                <strong>{{ $mitraParticipation['submitted_count'] }}</strong> dari <strong>{{ $mitraParticipation['total'] }}</strong> akun mitra sudah mengisi ({{ $mitraParticipation['rate'] }}%) &middot;
                                <span class="text-amber-700 dark:text-amber-300 font-semibold">{{ $mitraParticipation['pending_count'] }} belum mengisi</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" @click="filter = 'all'"
                                    :class="filter === 'all' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                    class="h-8 px-3 rounded-lg border text-xs font-semibold cursor-pointer">
                                Semua ({{ $mitraParticipation['total'] }})
                            </button>
                            <button type="button" @click="filter = 'pending'"
                                    :class="filter === 'pending' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                    class="h-8 px-3 rounded-lg border text-xs font-semibold cursor-pointer">
                                Belum Mengisi ({{ $mitraParticipation['pending_count'] }})
                            </button>
                            <button type="button" @click="filter = 'submitted'"
                                    :class="filter === 'submitted' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                    class="h-8 px-3 rounded-lg border text-xs font-semibold cursor-pointer">
                                Sudah Mengisi ({{ $mitraParticipation['submitted_count'] }})
                            </button>
                            <input type="text" x-model="search" placeholder="Cari mitra / instansi..." class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 w-44">
                        </div>
                    </div>
                    <div class="px-5 py-2.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                        <div class="h-2 w-full rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ min(100, $mitraParticipation['rate']) }}%"></div>
                        </div>
                    </div>
                    <div class="overflow-x-auto max-h-96">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                            <thead class="bg-slate-50/70 dark:bg-slate-800/50 sticky top-0">
                                <tr>
                                    <th class="px-5 py-2.5 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Nama Mitra / Pembimbing Lapangan</th>
                                    <th class="px-4 py-2.5 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Username / Email</th>
                                    <th class="px-4 py-2.5 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Status Pengisian</th>
                                    <th class="px-5 py-2.5 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-right">Waktu Isi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($mitraParticipation['items'] as $mtItem)
                                    <tr x-show="(filter === 'all' || (filter === 'submitted' && {{ $mtItem['submitted'] ? 'true' : 'false' }}) || (filter === 'pending' && {{ $mtItem['submitted'] ? 'false' : 'true' }})) && (@js(mb_strtolower($mtItem['name'] . ' ' . $mtItem['identifier'] . ' ' . ($mtItem['email'] ?? ''))).includes(search.toLowerCase()))"
                                        class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                        <td class="px-5 py-2.5 font-semibold text-slate-800 dark:text-slate-100">{{ $mtItem['name'] }}</td>
                                        <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">
                                            <span class="font-mono">{{ $mtItem['identifier'] }}</span>
                                            @if(!empty($mtItem['email']))
                                                <span class="text-slate-400"> &middot; {{ $mtItem['email'] }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            @if($mtItem['submitted'])
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                    Sudah Mengisi
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                                    Belum Mengisi
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-2.5 text-right text-slate-500 dark:text-slate-400">{{ $mtItem['submitted_at'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada akun mitra aktif.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if(! in_array($selectedCategory, ['all', 'dosen', 'mahasiswa', 'mahasiswa_pendidikan', 'mitra'], true))
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Monitoring akun wajib isi hanya berlaku untuk kategori <strong>Dosen</strong>, <strong>Mahasiswa</strong>, dan <strong>Mitra</strong>. Pilih <em>Semua Kategori</em> di filter atas untuk melihat seluruh monitoring partisipasi.
                </div>
            @endif
        </div>

        {{-- TAB 3: Rincian Indikator & LKPS --}}
        <div x-show="activeTab === 'breakdown'" x-cloak class="space-y-6">
            {{-- Rincian Hasil Per Indikator (Kategori 1-7) --}}
            @if($selectedCategory !== 'pengguna_lulusan_kompetensi')
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                {{ $breakdownCategory === 'dosen' ? 'Rincian Hasil Survei Kepuasan Dosen (20 Indikator)' : 'Rincian Indikator — ' . ($breakdownMeta['short_label'] ?? $breakdownMeta['target_label']) }}
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Rekap dari {{ number_format($dosenCount) }} respon pada instrumen {{ $breakdownMeta['title'] }}.
                            </p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 shrink-0">
                            {{ number_format($dosenCount) }} Respon
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Aspek / Indikator Penilaian</th>
                                    <th class="px-3 py-3 text-center">Sangat Puas</th>
                                    <th class="px-3 py-3 text-center">Puas</th>
                                    <th class="px-3 py-3 text-center">Cukup Puas</th>
                                    <th class="px-3 py-3 text-center">Kurang Puas</th>
                                    <th class="px-4 py-3 text-center">Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($dosenBreakdown as $section)
                                    <tr class="bg-slate-50/60 dark:bg-slate-800/40">
                                        <td colspan="6" class="px-5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                            {{ $section['title'] }}
                                        </td>
                                    </tr>
                                    @foreach($section['rows'] as $row)
                                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                            <td class="px-5 py-3 text-slate-700 dark:text-slate-200">{{ $row['label'] }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-700 dark:text-emerald-400 font-semibold">{{ $row['pct_4'] }}%</td>
                                            <td class="px-3 py-3 text-center text-blue-700 dark:text-blue-400 font-semibold">{{ $row['pct_3'] }}%</td>
                                            <td class="px-3 py-3 text-center text-amber-700 dark:text-amber-400">{{ $row['pct_2'] }}%</td>
                                            <td class="px-3 py-3 text-center text-rose-700 dark:text-rose-400">{{ $row['pct_1'] }}%</td>
                                            <td class="px-4 py-3 text-center font-bold text-slate-800 dark:text-slate-100">{{ number_format($row['avg'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Tabel 8.e.2 LKPS (Kategori 8) --}}
            @if($selectedCategory === 'all' || $selectedCategory === 'pengguna_lulusan_kompetensi')
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Rekapitulasi Kepuasan Pengguna Lulusan (Tabel 8.e.2 LKPS)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Total {{ number_format($totalSurveys) }} penilaian dari perusahaan/instansi pengguna lulusan.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Aspek Penilaian Kemampuan</th>
                                    <th class="px-4 py-3 text-center">Sangat Baik (%)</th>
                                    <th class="px-4 py-3 text-center">Baik (%)</th>
                                    <th class="px-4 py-3 text-center">Cukup (%)</th>
                                    <th class="px-4 py-3 text-center">Kurang (%)</th>
                                    <th class="px-4 py-3 text-center">Rata-rata (1-4)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($lkpsTable as $row)
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                        <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $row['label'] }}</td>
                                        <td class="px-4 py-3 text-center text-emerald-700 dark:text-emerald-400 font-semibold">{{ $row['pct_4'] }}%</td>
                                        <td class="px-4 py-3 text-center text-blue-700 dark:text-blue-400 font-semibold">{{ $row['pct_3'] }}%</td>
                                        <td class="px-4 py-3 text-center text-amber-700 dark:text-amber-400">{{ $row['pct_2'] }}%</td>
                                        <td class="px-4 py-3 text-center text-rose-700 dark:text-rose-400">{{ $row['pct_1'] }}%</td>
                                        <td class="px-4 py-3 text-center font-bold text-slate-800 dark:text-slate-100">{{ number_format($row['avg'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        </div>

        {{-- TAB 4: Daftar Responden --}}
        <div x-show="activeTab === 'respondents'" x-cloak class="space-y-6">
            @if($selectedCategory !== 'pengguna_lulusan_kompetensi')
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Responden Survei Kepuasan Layanan Manajemen &amp; Pendidikan</h2>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $categoryResponses->count() }} entri terbaru</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Kategori</th>
                                    <th class="px-5 py-3">Responden</th>
                                    <th class="px-5 py-3">Periode</th>
                                    <th class="px-5 py-3 text-center">Skor Rata-rata</th>
                                    <th class="px-5 py-3">Masukan / Saran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($categoryResponses as $resp)
                                    @php $respMeta = \App\Models\SatisfactionSurvey::CATEGORIES[$resp->category] ?? null; @endphp
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                        <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">
                                            {{ $respMeta['short_label'] ?? $respMeta['target_label'] ?? $resp->category }}
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $resp->respondent_name }}</div>
                                            <div class="text-slate-500 dark:text-slate-400">{{ $resp->respondent_unit ?? '-' }}</div>
                                        </td>
                                        <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $resp->academicPeriod?->name ?? $resp->survey_year }}</td>
                                        <td class="px-5 py-3 text-center font-bold text-orange-600 dark:text-orange-400">{{ number_format($resp->averageScore(), 2) }} / 4.00</td>
                                        <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $resp->feedback ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada respon survei kepuasan layanan manajemen.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if($selectedCategory === 'all' || $selectedCategory === 'pengguna_lulusan_kompetensi')
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Penilaian Pengguna Lulusan (Kategori 8)</h2>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ number_format($totalSurveys) }} penilaian</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Perusahaan / Penilai</th>
                                    <th class="px-5 py-3">Alumni yang Dinilai</th>
                                    <th class="px-5 py-3 text-center">Skor Rata-rata</th>
                                    <th class="px-5 py-3">Masukan / Saran</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($surveys as $survey)
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                        <td class="px-5 py-3.5">
                                            <div class="font-bold text-slate-800 dark:text-slate-100">{{ $survey->company_name }}</div>
                                            <div class="text-slate-500 dark:text-slate-400">{{ $survey->respondent_name }} ({{ $survey->respondent_position }})</div>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $survey->alumni_name }}</div>
                                            <div class="text-slate-500 dark:text-slate-400">{{ $survey->study_program ?? '-' }} @if($survey->graduation_year) &middot; {{ $survey->graduation_year }} @endif</div>
                                        </td>
                                        <td class="px-5 py-3.5 text-center font-bold text-blue-700 dark:text-blue-400">
                                            {{ number_format($survey->averageScore(), 2) }} / 4.00
                                        </td>
                                        <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">{{ $survey->feedback ?: '-' }}</td>
                                        <td class="px-5 py-3.5 text-right">
                                            <form action="{{ route('tracer-study.employer-surveys.destroy', $survey) }}" method="POST" onsubmit="return confirm('Hapus penilaian ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 font-semibold cursor-pointer">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada penilaian pengguna lulusan yang masuk.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($surveys->hasPages())
                        <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">{{ $surveys->links() }}</div>
                    @endif
                </section>
            @endif
        </div>

        {{-- Modal Import Excel Survei Kepuasan --}}
        <div x-show="importModalOpen" x-cloak @keydown.escape.window="importModalOpen = false"
             class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
             role="dialog" aria-modal="true" aria-labelledby="import-survey-modal-title">
            <div @click.away="importModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <h3 id="import-survey-modal-title" class="text-base font-bold text-slate-800 dark:text-slate-100">Import Data Survei Kepuasan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Pilih kategori survei, unduh template Excel, lalu unggah file (.xlsx / .csv).</p>
                    </div>
                    <button type="button" @click="importModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form :action="importBaseUrl.replace('__CAT__', importCategory)" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Kategori Survei Kepuasan</label>
                        <select x-model="importCategory"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-800 dark:text-slate-100">
                            @foreach($surveyCards as $card)
                                <option value="{{ $card['key'] }}">{{ $card['number'] }}. {{ $card['short_label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center justify-between gap-3">
                        <div class="text-xs text-blue-900 dark:text-blue-200">
                            <p class="font-bold">Template Excel Sesuai Pertanyaan Aktif</p>
                            <p class="text-[11px] text-blue-700 dark:text-blue-300 mt-0.5">Kolom pertanyaan otomatis mengikuti kategori yang dipilih.</p>
                        </div>
                        <a :href="templateBaseUrl.replace('__CAT__', importCategory)"
                           class="h-9 px-3.5 rounded-xl bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-blue-300 dark:border-blue-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Download Template</span>
                        </a>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">File Excel / CSV <span class="text-rose-500">*</span></label>
                        <input type="file" name="file" accept=".xlsx,.csv,.txt" required
                               class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 dark:file:bg-orange-950/40 dark:file:text-orange-300 border border-slate-200 dark:border-slate-700 rounded-xl p-1.5 bg-white dark:bg-slate-900">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="importModalOpen = false"
                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Mulai Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;
                const isDark = document.documentElement.classList.contains('dark');
                const tickColor = isDark ? '#94a3b8' : '#475569';
                const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.08)';

                new Chart(document.getElementById('satisfactionComparisonChart'), {
                    type: 'bar',
                    data: {
                        labels: @json($categoryChart['labels']),
                        datasets: [{
                            label: 'Indeks Kepuasan',
                            data: @json($categoryChart['values']),
                            backgroundColor: '#ea580c',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { min: 0, max: 4, ticks: { color: tickColor }, grid: { color: gridColor } },
                            y: { ticks: { color: tickColor, font: { size: 10 } }, grid: { display: false } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
