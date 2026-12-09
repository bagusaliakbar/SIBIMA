<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 w-full">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Histori Status', 'route' => null]
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Histori Perjalanan Skripsi
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Pantau pencapaian tahap akademik dan rekam jejak kronologis aktivitas skripsi Anda.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="w-full space-y-6">
        @if(!$thesis)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 sm:p-12 text-center shadow-sm">
                <div class="w-16 h-16 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center mx-auto mb-4 text-slate-400 dark:text-slate-500">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Belum Ada Data Skripsi</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto mt-1.5 leading-relaxed">
                    Data skripsi dan dosen pembimbing Anda belum terdaftar di sistem. Ajukan topik atau hubungi program studi apabila data belum muncul.
                </p>
                <div class="mt-5">
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        Kembali ke Beranda
                    </a>
                </div>
            </section>
        @else
            {{-- Ringkasan Skripsi & KPI --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-sm">
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5">
                    <div class="space-y-3 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $summary['academicStage']['badge_class'] ?? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $summary['academicStage']['dot_class'] ?? 'bg-amber-500' }}"></span>
                                {{ $summary['academicStage']['label'] ?? 'Bimbingan Proposal' }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                Status Skripsi: <span class="text-slate-700 dark:text-slate-200 font-semibold capitalize">{{ $thesis->status === 'completed' ? 'Selesai / Lulus' : 'Aktif' }}</span>
                            </span>
                        </div>

                        <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 leading-snug">
                            {{ $summary['title'] }}
                        </h2>

                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-500 dark:text-slate-400">
                            <div class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>Pembimbing 1:</span>
                                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $summary['pembimbing1'] }}</span>
                            </div>
                            @if($summary['pembimbing2'])
                                <div class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Pembimbing 2:</span>
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $summary['pembimbing2'] }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
                        <div class="px-3.5 py-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Progres Tahap</p>
                            <p class="text-lg font-bold text-orange-600 dark:text-orange-400 tabular-nums mt-0.5">{{ $progressPercent }}%</p>
                        </div>
                        <div class="px-3.5 py-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Bimbingan</p>
                            <p class="text-lg font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ $summary['completedMentoringCount'] }} Sesi</p>
                        </div>
                        <div class="px-3.5 py-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">ACC UP / Sidang</p>
                            <p class="text-lg font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">
                                {{ $summary['accUpCount'] }}/{{ $summary['supervisorCount'] }}
                                <span class="text-slate-400 dark:text-slate-500 font-normal mx-0.5">&middot;</span>
                                {{ $summary['accSidangCount'] }}/{{ $summary['supervisorCount'] }}
                            </p>
                        </div>
                        <div class="px-3.5 py-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Catatan Log</p>
                            <p class="text-lg font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ $summary['totalLogs'] }}</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Anatomy Isometric Bench --}}
            <x-student-history-anatomy-bench
                :stages="$stages"
                :active-stage-index="$activeStageIndex"
                :progress-percent="$progressPercent"
                :stage-label="$summary['academicStage']['label'] ?? 'Bimbingan Proposal'"
            />

            {{-- Synchronized 2D Chronological Activity Feed --}}
            <section
                x-data="studentHistoryFeed(@js($timelineItems), @js($stages))"
                @anatomy-stage-select.window="onAnatomySelect($event.detail)"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
            >
                {{-- Tier 1 Header --}}
                <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div>
                            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Log Aktivitas Kronologis</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Riwayat terstruktur perubahan status, bimbingan, ACC, seminar, dan revisi.
                            </p>
                        </div>
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                            :class="stageFilter ? 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                            x-text="activeFilterBadge"
                        ></span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            x-show="filteredItems.length > 0"
                            @click="toggleAllDetails()"
                            class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16" />
                            </svg>
                            <span x-text="hasAnyExpanded ? 'Tutup Detail' : 'Buka Detail'"></span>
                        </button>
                    </div>
                </div>

                {{-- Tier 2 Filter & Search Toolbar --}}
                <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                        <div class="relative flex-1 sm:max-w-xs">
                            <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 dark:text-slate-500 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input
                                type="text"
                                x-model="searchQuery"
                                placeholder="Cari aktivitas, keterangan, atau pelaku..."
                                class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-orange-500/40 focus:border-orange-500 box-border"
                            />
                        </div>

                        <select
                            x-model="stageFilter"
                            @change="syncBenchFromDropdown()"
                            aria-label="Filter tahap skripsi"
                            class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-orange-500/40 focus:border-orange-500 box-border"
                        >
                            <option value="">Semua Tahap Skripsi</option>
                            <template x-for="st in stages" :key="st.id">
                                <option :value="st.id" x-text="st.code + ' · ' + st.label"></option>
                            </template>
                            <option value="lainnya">Aktivitas Lainnya</option>
                        </select>
                    </div>

                    <button
                        type="button"
                        x-show="stageFilter !== '' || searchQuery.trim() !== ''"
                        x-cloak
                        @click="resetFilters()"
                        class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-orange-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-orange-400 border border-orange-200 dark:border-orange-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Tampilkan Semua
                    </button>
                </div>

                {{-- Feed Body --}}
                <div class="p-4 sm:p-6">
                    <template x-if="items.length === 0">
                        <div class="py-10 text-center space-y-2.5">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center mx-auto text-slate-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Histori Aktivitas</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
                                Sistem belum mencatat aktivitas signifikan pada skripsi Anda. Terus lakukan bimbingan dan pembaruan progres.
                            </p>
                        </div>
                    </template>

                    <template x-if="items.length > 0 && filteredItems.length === 0">
                        <div class="py-10 px-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 text-center space-y-2.5">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum ada aktivitas untuk filter ini</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Tahap atau kata kunci yang Anda pilih belum memiliki catatan log.
                            </p>
                            <button
                                type="button"
                                @click="resetFilters()"
                                class="h-9 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer"
                            >
                                Tampilkan Semua Aktivitas
                            </button>
                        </div>
                    </template>

                    <div class="space-y-6" x-show="groupedTimeline.length > 0">
                        <template x-for="group in groupedTimeline" :key="group.month">
                            <div class="space-y-3">
                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap" x-text="group.month"></span>
                                    <div class="h-px bg-slate-200 dark:bg-slate-800 flex-1"></div>
                                    <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 tabular-nums" x-text="group.rows.length + ' log'"></span>
                                </div>

                                <div class="relative pl-5 sm:pl-6 space-y-3 border-l-2 border-slate-200 dark:border-slate-800 ml-2">
                                    <template x-for="log in group.rows" :key="log.id">
                                        <article class="relative bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200/90 dark:border-slate-700/80 rounded-xl p-4 transition-colors hover:border-slate-300 dark:hover:border-slate-600">
                                            {{-- Timeline Dot --}}
                                            <span
                                                class="absolute -left-[27px] sm:-left-[31px] top-5 w-3 h-3 rounded-full ring-4 ring-white dark:ring-slate-900"
                                                :class="dotClass(log.tone)"
                                            ></span>

                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border"
                                                        :class="badgeClass(log.tone)"
                                                        x-text="log.badge"
                                                    ></span>
                                                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums" x-text="log.date + ' · ' + log.time + ' WIB'"></span>
                                                </div>

                                                <button
                                                    type="button"
                                                    x-show="log.diff || (log.meta && log.meta.length > 0)"
                                                    @click="toggleExpand(log.id)"
                                                    class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 cursor-pointer"
                                                    x-text="isExpanded(log.id) ? 'Tutup Detail' : 'Lihat Detail'"
                                                ></button>
                                            </div>

                                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-2" x-text="log.activity"></h3>
                                            <p
                                                x-show="log.description"
                                                class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed mt-1"
                                                x-text="log.description"
                                            ></p>

                                            {{-- Detail Perubahan (Collapsible) --}}
                                            <div
                                                x-show="isExpanded(log.id) && (log.diff || (log.meta && log.meta.length > 0))"
                                                x-transition
                                                class="mt-3 p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 space-y-2.5"
                                            >
                                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                    Detail Perubahan
                                                </p>

                                                <template x-if="log.diff">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <div class="p-2.5 rounded-lg bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                                            <span class="block text-[11px] font-semibold opacity-80">Sebelum</span>
                                                            <span class="text-xs font-medium break-words" x-text="log.diff.before"></span>
                                                        </div>
                                                        <div class="p-2.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                            <span class="block text-[11px] font-semibold opacity-80">Sesudah</span>
                                                            <span class="text-xs font-semibold break-words" x-text="log.diff.after"></span>
                                                        </div>
                                                    </div>
                                                </template>

                                                <template x-if="log.meta && log.meta.length > 0">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <template x-for="(m, mIdx) in log.meta" :key="mIdx">
                                                            <div class="px-3 py-2 rounded-lg bg-slate-50/70 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80">
                                                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 font-medium" x-text="m.k"></span>
                                                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 break-words" x-text="m.v"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>

                                            <div class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-700/70 flex items-center gap-2 text-xs">
                                                <span class="w-6 h-6 rounded-full bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200 inline-flex items-center justify-center text-[10px] font-bold shrink-0" x-text="log.actorInitials"></span>
                                                <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="log.actorName"></span>
                                                <span class="text-slate-400 dark:text-slate-500 capitalize" x-text="'· ' + log.actorRole"></span>
                                            </div>
                                        </article>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </section>
        @endif
    </div>

    @if($thesis)
        @push('scripts')
            <script>
                function studentHistoryFeed(items, stages) {
                    return {
                        items: Array.isArray(items) ? items : [],
                        stages: Array.isArray(stages) ? stages : [],
                        stageFilter: '',
                        searchQuery: '',
                        expandedIds: (() => {
                            const firstWithDetail = (Array.isArray(items) ? items : []).find((i) => i.diff || (i.meta && i.meta.length > 0));
                            return firstWithDetail ? [firstWithDetail.id] : [];
                        })(),

                        get filteredItems() {
                            const q = this.searchQuery.trim().toLowerCase();
                            return this.items.filter((item) => {
                                const stageOk = !this.stageFilter || item.stageId === this.stageFilter;
                                const searchOk = !q
                                    || item.activity.toLowerCase().includes(q)
                                    || (item.description || '').toLowerCase().includes(q)
                                    || (item.actorName || '').toLowerCase().includes(q)
                                    || (item.badge || '').toLowerCase().includes(q);
                                return stageOk && searchOk;
                            });
                        },

                        get groupedTimeline() {
                            const groups = [];
                            const indexByMonth = new Map();
                            for (const row of this.filteredItems) {
                                const month = row.monthGroup || 'Lainnya';
                                if (!indexByMonth.has(month)) {
                                    indexByMonth.set(month, groups.length);
                                    groups.push({ month, rows: [] });
                                }
                                groups[indexByMonth.get(month)].rows.push(row);
                            }
                            return groups;
                        },

                        get activeFilterBadge() {
                            const count = this.filteredItems.length;
                            if (!this.stageFilter) {
                                return 'Semua Tahap (' + count + ')';
                            }
                            if (this.stageFilter === 'lainnya') {
                                return 'Aktivitas Lainnya (' + count + ')';
                            }
                            const st = this.stages.find((s) => s.id === this.stageFilter);
                            return (st ? st.label : this.stageFilter) + ' (' + count + ')';
                        },

                        get hasAnyExpanded() {
                            return this.expandedIds.length > 0;
                        },

                        isExpanded(id) {
                            return this.expandedIds.includes(id);
                        },

                        toggleExpand(id) {
                            if (this.isExpanded(id)) {
                                this.expandedIds = this.expandedIds.filter((item) => item !== id);
                            } else {
                                this.expandedIds.push(id);
                            }
                        },

                        toggleAllDetails() {
                            if (this.hasAnyExpanded) {
                                this.expandedIds = [];
                            } else {
                                this.expandedIds = this.filteredItems
                                    .filter((i) => i.diff || (i.meta && i.meta.length > 0))
                                    .map((i) => i.id);
                            }
                        },

                        onAnatomySelect(detail) {
                            this.stageFilter = detail && detail.stageId ? detail.stageId : '';
                        },

                        syncBenchFromDropdown() {
                            window.dispatchEvent(new CustomEvent('anatomy-feed-sync', {
                                detail: { stageId: this.stageFilter || null },
                            }));
                        },

                        resetFilters() {
                            this.stageFilter = '';
                            this.searchQuery = '';
                            this.syncBenchFromDropdown();
                        },

                        badgeClass(tone) {
                            const map = {
                                emerald: 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                amber: 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                blue: 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                rose: 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                orange: 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                                slate: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                            };
                            return map[tone] || map.slate;
                        },

                        dotClass(tone) {
                            const map = {
                                emerald: 'bg-emerald-500',
                                amber: 'bg-amber-500',
                                blue: 'bg-blue-500',
                                rose: 'bg-rose-500',
                                orange: 'bg-orange-500',
                                slate: 'bg-slate-400',
                            };
                            return map[tone] || map.slate;
                        },
                    };
                }
            </script>
        @endpush
    @endif
</x-app-layout>
