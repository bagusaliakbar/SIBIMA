<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Riwayat Perwalian', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Riwayat Perwalian
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'mahasiswa')
                        Arsip seluruh catatan perwalian semester, rencana studi, dan arahan Dosen PA Anda dari semester ke semester.
                    @elseif($user->role === 'dosen')
                        Arsip catatan perwalian seluruh mahasiswa bimbingan akademik Anda lintas periode semester.
                    @else
                        Arsip lengkap pelaksanaan perwalian akademik seluruh mahasiswa dan Dosen PA lintas periode semester.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div
        x-data="{
            baseUrl: @js(route('perwalian.history.index')),
            exportExcelBase: @js(route('perwalian.export.excel')),
            exportPdfBase: @js(route('perwalian.export.pdf')),
            controlCardBase: @js(route('perwalian.control-card')),
            filters: {
                search: @js((string) request('search', '')),
                period_id: @js((string) request('period_id', '')),
                entry_year: @js((string) request('entry_year', '')),
                advisor_id: @js((string) request('advisor_id', '')),
            },
            stats: @js($stats),
            total: {{ $sessions->total() }},
            periodFiltered: {{ request()->filled('period_id') ? 'true' : 'false' }},
            loading: false,
            abortController: null,
            detailModalOpen: false,
            detailItem: {
                studentName: '',
                studentIdentifier: '',
                studentProgram: '',
                advisorName: '',
                periodName: '',
                sessionDate: '',
                sessionType: '',
                ips: '-',
                ipk: '-',
                sks: '-',
                studyPlan: '',
                advisorNotes: '',
                studentNotes: '',
                pdfUrl: '#',
            },
            openDetail(item) {
                this.detailItem = item;
                this.detailModalOpen = true;
            },
            hasActiveFilters() {
                return (this.filters.search && this.filters.search.trim() !== '')
                    || this.filters.period_id !== ''
                    || this.filters.entry_year !== ''
                    || this.filters.advisor_id !== '';
            },
            buildQueryString(includePage = false, pageUrl = null) {
                const params = new URLSearchParams();
                if (this.filters.search && this.filters.search.trim() !== '') {
                    params.set('search', this.filters.search.trim());
                }
                if (this.filters.period_id !== '') {
                    params.set('period_id', this.filters.period_id);
                }
                if (this.filters.entry_year !== '') {
                    params.set('entry_year', this.filters.entry_year);
                }
                if (this.filters.advisor_id !== '') {
                    params.set('advisor_id', this.filters.advisor_id);
                }
                if (includePage && pageUrl) {
                    try {
                        const parsed = new URL(pageUrl, window.location.origin);
                        const page = parsed.searchParams.get('page');
                        if (page && page !== '1') {
                            params.set('page', page);
                        }
                    } catch (e) {}
                }
                return params.toString();
            },
            exportExcelUrl() {
                const qs = this.buildQueryString(false);
                return qs ? `${this.exportExcelBase}?${qs}` : this.exportExcelBase;
            },
            exportPdfUrl() {
                const qs = this.buildQueryString(false);
                return qs ? `${this.exportPdfBase}?${qs}` : this.exportPdfBase;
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
                this.filters.entry_year = '';
                this.filters.advisor_id = '';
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
                    if (parsed.pathname === new URL(this.baseUrl, window.location.origin).pathname && parsed.searchParams.has('page')) {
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
                    this.stats = data.stats;
                    this.total = data.total;
                    this.periodFiltered = Boolean(data.period_filtered);
                    window.history.replaceState({}, '', url);
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        console.error(err);
                    }
                } finally {
                    if (!this.abortController.signal.aborted) {
                        this.loading = false;
                    }
                }
            }
        }"
        class="w-full space-y-6"
    >
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Sesi Perwalian</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums" x-text="stats.total_sessions">{{ $stats['total_sessions'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Periode Tercatat</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums" x-text="stats.unique_periods">{{ $stats['unique_periods'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Dengan Catatan PA</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums" x-text="stats.with_advisor_notes">{{ $stats['with_advisor_notes'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                @if($user->role === 'mahasiswa')
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perwalian Terakhir</p>
                    <p class="text-lg sm:text-xl font-bold text-orange-600 dark:text-orange-400 mt-1.5" x-text="stats.latest_date">{{ $stats['latest_date'] }}</p>
                @else
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Tercatat</p>
                    <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1 tabular-nums" x-text="stats.unique_students">{{ $stats['unique_students'] }}</p>
                @endif
            </div>
        </section>

        {{-- 2-Tier History Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Arsip Catatan Perwalian</h2>
                        <span x-show="loading" x-cloak class="inline-flex items-center gap-1 text-xs font-semibold text-orange-600 dark:text-orange-400">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Memuat...
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan <span class="font-semibold text-slate-700 dark:text-slate-200 tabular-nums" x-text="total">{{ $sessions->total() }}</span> catatan perwalian<span x-text="periodFiltered ? ' pada periode terpilih.' : ' lintas semester.'">{{ request()->filled('period_id') ? ' pada periode terpilih.' : ' lintas semester.' }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($user->role === 'mahasiswa')
                        <a
                            :href="controlCardUrl()"
                            href="{{ route('perwalian.control-card', request()->filled('period_id') ? ['period_id' => request('period_id')] : []) }}"
                            target="_blank"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Cetak Kartu Perwalian PDF
                        </a>
                    @else
                        <a
                            :href="exportExcelUrl()"
                            href="{{ route('perwalian.export.excel', request()->only(['period_id', 'entry_year', 'advisor_id', 'search'])) }}"
                            class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Export Excel
                        </a>
                        <a
                            :href="exportPdfUrl()"
                            href="{{ route('perwalian.export.pdf', request()->only(['period_id', 'entry_year', 'advisor_id', 'search'])) }}"
                            target="_blank"
                            class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                            Cetak PDF
                        </a>
                    @endif
                </div>
            </div>

            {{-- Tier 2 Live Filters --}}
            <form method="GET" action="{{ route('perwalian.history.index') }}" @submit.prevent="applyFilters()" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64 lg:w-72">
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        name="search"
                        x-model="filters.search"
                        @input.debounce.300ms="applyFilters()"
                        placeholder="{{ $user->role === 'mahasiswa' ? 'Cari rencana studi atau catatan...' : 'Cari nama, NPM, atau catatan...' }}"
                        class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors"
                    />
                    <button
                        type="button"
                        x-show="filters.search && filters.search.length > 0"
                        x-cloak
                        @click="filters.search = ''; applyFilters()"
                        aria-label="Hapus pencarian"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <select name="period_id" x-model="filters.period_id" @change="applyFilters()" class="w-full sm:w-auto min-w-[185px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors cursor-pointer">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                    @endforeach
                </select>

                @if($user->role !== 'mahasiswa' && $entryYears->isNotEmpty())
                    <select name="entry_year" x-model="filters.entry_year" @change="applyFilters()" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors cursor-pointer">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $yr)
                            <option value="{{ $yr }}">Angkatan {{ $yr }}</option>
                        @endforeach
                    </select>
                @endif

                @if(in_array($user->role, ['admin', 'kaprodi'], true) && $advisors->isNotEmpty())
                    <select name="advisor_id" x-model="filters.advisor_id" @change="applyFilters()" class="w-full sm:w-auto min-w-[180px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors cursor-pointer">
                        <option value="">Semua Dosen PA</option>
                        @foreach($advisors as $adv)
                            <option value="{{ $adv->id }}">{{ $adv->name }}</option>
                        @endforeach
                    </select>
                @endif

                <button
                    type="button"
                    x-show="hasActiveFilters()"
                    x-cloak
                    @click="resetFilters()"
                    class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shrink-0"
                >
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                    Reset
                </button>
            </form>

            {{-- Results Body (AJAX-replaceable) --}}
            <div x-ref="resultsContainer" @click="handlePaginationClick($event)" :class="{ 'opacity-60 pointer-events-none transition-opacity': loading }">
                @include('perwalian.partials.history_results', ['user' => $user, 'sessions' => $sessions])
            </div>
        </section>

        {{-- Detail Modal for Admin / Kaprodi --}}
        @if(in_array($user->role, ['admin', 'kaprodi'], true))
            <div x-show="detailModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="detailModalOpen = false" class="w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Detail Riwayat Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="detailItem.studentName + ' (' + detailItem.studentIdentifier + ')'"></p>
                        </div>
                        <button type="button" @click="detailModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4 text-xs">
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">Periode</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem.periodName"></p>
                            </div>
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">Tanggal Perwalian</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem.sessionDate"></p>
                            </div>
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">Dosen PA</p>
                                <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem.advisorName"></p>
                            </div>
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">IPS / IPK / SKS</p>
                                <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5 tabular-nums" x-text="detailItem.ips + ' / ' + detailItem.ipk + ' / ' + detailItem.sks + ' SKS'"></p>
                            </div>
                        </div>

                        <div x-show="detailItem.studyPlan" class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rencana Studi / Topik</p>
                            <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line" x-text="detailItem.studyPlan"></p>
                        </div>

                        <div x-show="detailItem.advisorNotes" class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Catatan / Arahan Dosen PA</p>
                            <p class="text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line" x-text="detailItem.advisorNotes"></p>
                        </div>

                        <div x-show="detailItem.studentNotes" class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Catatan Mahasiswa</p>
                            <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line" x-text="detailItem.studentNotes"></p>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="detailModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Tutup</button>
                            <a :href="detailItem.pdfUrl" target="_blank" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1.5">
                                Cetak Kartu PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
