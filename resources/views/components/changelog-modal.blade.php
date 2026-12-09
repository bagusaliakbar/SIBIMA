@php
    $currentVersion = config('changelog.current_version', 'v2.9.0');
    $releases = config('changelog.releases', []);
    $sectionMeta = config('changelog.section_meta', [
        'added' => ['label' => 'Added', 'description' => 'Fitur baru', 'tone' => 'emerald'],
        'changed' => ['label' => 'Changed', 'description' => 'Perubahan & peningkatan', 'tone' => 'blue'],
        'fixed' => ['label' => 'Fixed', 'description' => 'Perbaikan bug', 'tone' => 'amber'],
        'security' => ['label' => 'Security', 'description' => 'Keamanan', 'tone' => 'rose'],
        'dependencies' => ['label' => 'Dependencies', 'description' => 'Dependensi & infrastruktur', 'tone' => 'slate'],
    ]);
    $sectionOrder = array_keys($sectionMeta);

    $normalizeSections = function (array $release) use ($sectionOrder): array {
        $raw = $release['sections'] ?? null;
        if (is_array($raw) && !empty($raw)) {
            $ordered = [];
            foreach ($sectionOrder as $key) {
                if (!empty($raw[$key]) && is_array($raw[$key])) {
                    $ordered[$key] = array_values($raw[$key]);
                }
            }
            foreach ($raw as $key => $items) {
                if (!isset($ordered[$key]) && !empty($items) && is_array($items)) {
                    $ordered[$key] = array_values($items);
                }
            }
            return $ordered;
        }

        if (!empty($release['items']) && is_array($release['items'])) {
            return ['added' => array_values($release['items'])];
        }

        return [];
    };

    $normalizedReleases = collect($releases)->map(function ($r) use ($normalizeSections, $sectionMeta) {
        $sections = $normalizeSections($r);
        $totalItems = collect($sections)->sum(fn ($items) => count($items));
        $sectionKeys = array_keys($sections);

        $searchParts = [$r['version'] ?? '', $r['title'] ?? '', $r['date'] ?? '', $r['badge'] ?? ''];
        foreach ($sections as $key => $items) {
            $searchParts[] = $key;
            $searchParts[] = $sectionMeta[$key]['label'] ?? ucfirst($key);
            foreach ($items as $item) {
                $searchParts[] = $item;
            }
        }

        return [
            'release' => $r,
            'sections' => $sections,
            'section_keys' => $sectionKeys,
            'total_items' => $totalItems,
            'search' => mb_strtolower(implode(' ', $searchParts)),
        ];
    })->values();

    $releaseMeta = $normalizedReleases->map(fn ($entry) => [
        'version' => $entry['release']['version'],
        'sections' => $entry['section_keys'],
        'search' => $entry['search'],
    ])->all();

    $sectionReleaseCounts = [];
    foreach ($sectionOrder as $key) {
        $sectionReleaseCounts[$key] = $normalizedReleases
            ->filter(fn ($entry) => in_array($key, $entry['section_keys'], true))
            ->count();
    }

    $sectionBadgeClasses = [
        'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
        'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
        'amber' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        'rose' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
        'slate' => 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
    ];

    $sectionDotClasses = [
        'emerald' => 'bg-emerald-500',
        'blue' => 'bg-blue-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'slate' => 'bg-slate-500 dark:bg-slate-400',
    ];

    $sectionBulletIconClasses = [
        'emerald' => 'text-emerald-600 dark:text-emerald-400',
        'blue' => 'text-blue-600 dark:text-blue-400',
        'amber' => 'text-amber-600 dark:text-amber-400',
        'rose' => 'text-rose-600 dark:text-rose-400',
        'slate' => 'text-slate-500 dark:text-slate-400',
    ];
@endphp

<div x-data="{
        expandedVersions: ['{{ $currentVersion }}'],
        activeFilter: 'all',
        searchQuery: '',
        allReleases: @js($releaseMeta),
        get visibleVersions() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.allReleases
                .filter(r => {
                    const secOk = this.activeFilter === 'all' || r.sections.includes(this.activeFilter);
                    const queryOk = q === '' || r.search.includes(q);
                    return secOk && queryOk;
                })
                .map(r => r.version);
        },
        get areAllVisibleExpanded() {
            return this.visibleVersions.length > 0 && this.visibleVersions.every(v => this.expandedVersions.includes(v));
        },
        matchesRelease(ver) {
            return this.visibleVersions.includes(ver);
        },
        matchesSection(sectionKey) {
            return this.activeFilter === 'all' || this.activeFilter === sectionKey;
        },
        toggleVersion(ver) {
            if (this.expandedVersions.includes(ver)) {
                this.expandedVersions = this.expandedVersions.filter(v => v !== ver);
            } else {
                this.expandedVersions = [...this.expandedVersions, ver];
            }
        },
        isExpanded(ver) {
            return this.expandedVersions.includes(ver);
        },
        selectFilter(filter) {
            this.activeFilter = filter;
            if (filter === 'all' && this.searchQuery.trim() === '') {
                this.expandedVersions = ['{{ $currentVersion }}'];
            } else {
                this.expandedVersions = [...this.visibleVersions];
            }
        },
        toggleAll() {
            const visible = this.visibleVersions;
            if (visible.length === 0) return;

            if (this.areAllVisibleExpanded) {
                const keepCurrent = this.activeFilter === 'all' && visible.includes('{{ $currentVersion }}')
                    ? ['{{ $currentVersion }}']
                    : [];
                this.expandedVersions = keepCurrent;
            } else {
                this.expandedVersions = Array.from(new Set([...this.expandedVersions, ...visible]));
            }
        },
        resetFilters() {
            this.searchQuery = '';
            this.activeFilter = 'all';
            this.expandedVersions = ['{{ $currentVersion }}'];
        }
     }"
     @open-changelog-modal.window="$dispatch('open-modal', 'changelog-modal')">

    <x-modal name="changelog-modal" maxWidth="2xl" focusable>
        <!-- Header -->
        <div class="px-5 sm:px-6 py-4 border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 id="changelog-modal-title" class="text-base font-bold text-slate-900 dark:text-slate-100 tracking-tight">
                            Catatan Versi SIBIMA
                        </h3>
                        <span class="px-2 py-0.5 rounded-full bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60 text-[11px] font-mono font-bold">
                            {{ $currentVersion }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                        Riwayat {{ count($releases) }} rilis resmi dari v1.0.0 hingga {{ $currentVersion }}.
                    </p>
                </div>
            </div>

            <button type="button"
                    @click="$dispatch('close-modal', 'changelog-modal')"
                    class="p-2 text-slate-500 dark:text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition-colors cursor-pointer shrink-0"
                    aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Toolbar Search, Category Filter & Expand All -->
        <div class="px-5 sm:px-6 py-3 bg-slate-50/40 dark:bg-slate-950/40 border-b border-slate-200/70 dark:border-slate-800 space-y-2.5">
            <!-- Quick Search -->
            <div class="relative">
                <svg class="w-4 h-4 text-slate-400 dark:text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text"
                       x-model.debounce.150ms="searchQuery"
                       placeholder="Cari pembaruan, fitur, perbaikan, atau versi (misal: Turnstile, Fixed, PDF, v2.7)..."
                       class="w-full h-9 pl-9 pr-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition-colors">
                <button type="button"
                        x-show="searchQuery.length > 0"
                        @click="searchQuery = ''"
                        aria-label="Hapus pencarian"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 dark:text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                    <button type="button" @click="selectFilter('all')"
                            :class="activeFilter === 'all' ? 'bg-orange-600 text-white border-orange-600 shadow-2xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                            class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer shrink-0">
                        Semua ({{ count($releases) }})
                    </button>

                    @foreach($sectionOrder as $secKey)
                        @php
                            $meta = $sectionMeta[$secKey];
                            $tone = $meta['tone'] ?? 'slate';
                            $dotClass = $sectionDotClasses[$tone] ?? $sectionDotClasses['slate'];
                            $countForSec = $sectionReleaseCounts[$secKey] ?? 0;
                        @endphp
                        @if($countForSec > 0)
                            <button type="button" @click="selectFilter('{{ $secKey }}')"
                                    :class="activeFilter === '{{ $secKey }}' ? 'bg-orange-600 text-white border-orange-600 shadow-2xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                      :class="activeFilter === '{{ $secKey }}' ? 'bg-white' : '{{ $dotClass }}'"></span>
                                <span>{{ $meta['label'] }} ({{ $countForSec }})</span>
                            </button>
                        @endif
                    @endforeach
                </div>

                <button type="button"
                        x-show="visibleVersions.length > 0"
                        @click="toggleAll()"
                        class="text-[11px] font-bold text-slate-500 hover:text-orange-600 dark:text-slate-400 dark:hover:text-orange-400 transition-colors cursor-pointer shrink-0">
                    <span x-text="areAllVisibleExpanded ? 'Ringkas Tampilan' : 'Buka Semua'"></span>
                </button>
            </div>
        </div>

        <!-- Release Timeline Body -->
        <div class="p-5 sm:p-6 space-y-3 max-h-[62vh] overflow-y-auto custom-scrollbar">
            @foreach($normalizedReleases as $entry)
                @php
                    $release = $entry['release'];
                    $sections = $entry['sections'];
                    $ver = $release['version'];
                    $badgeType = $release['badge_type'] ?? 'slate';
                    $badgeColors = match($badgeType) {
                        'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                        'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                        'indigo' => 'bg-indigo-50 text-indigo-800 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60',
                        'amber' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                    };
                @endphp
                <div x-show="matchesRelease('{{ $ver }}')"
                     class="rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 overflow-hidden transition-colors">

                    <!-- Clickable Accordion Header -->
                    <button type="button"
                            @click="toggleVersion('{{ $ver }}')"
                            :aria-expanded="isExpanded('{{ $ver }}') || searchQuery.trim().length > 0"
                            class="w-full px-4 py-3.5 flex items-center justify-between gap-3 text-left hover:bg-slate-100/70 dark:hover:bg-slate-800/70 transition-colors cursor-pointer">
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono font-bold text-slate-900 dark:text-slate-100 px-2 py-0.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                    {{ $ver }}
                                </span>
                                @if(!empty($release['badge']))
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeColors }}">
                                        {{ $release['badge'] }}
                                    </span>
                                @endif
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    {{ $release['date'] }}
                                </span>
                            </div>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100 leading-snug">
                                {{ $release['title'] }}
                            </h4>
                            <!-- Mini Section Summary Chips -->
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                @foreach($sections as $secKey => $secItems)
                                    @php
                                        $sMeta = $sectionMeta[$secKey] ?? ['label' => ucfirst($secKey), 'tone' => 'slate'];
                                        $sTone = $sMeta['tone'] ?? 'slate';
                                        $sBadge = $sectionBadgeClasses[$sTone] ?? $sectionBadgeClasses['slate'];
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md border text-[10px] font-bold {{ $sBadge }}">
                                        <span>{{ count($secItems) }}</span>
                                        <span>{{ $sMeta['label'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 hidden sm:inline">
                                {{ $entry['total_items'] }} item
                            </span>
                            <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                                 :class="(isExpanded('{{ $ver }}') || searchQuery.trim().length > 0) ? 'rotate-180 text-orange-500' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </button>

                    <!-- Collapsible Categorized Release Sections -->
                    <div x-show="isExpanded('{{ $ver }}') || searchQuery.trim().length > 0"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="px-4 pb-4 pt-3 border-t border-slate-200/70 dark:border-slate-700/70 bg-white/70 dark:bg-slate-900/50 space-y-4">
                        @foreach($sections as $secKey => $secItems)
                            @php
                                $sMeta = $sectionMeta[$secKey] ?? ['label' => ucfirst($secKey), 'tone' => 'slate'];
                                $sTone = $sMeta['tone'] ?? 'slate';
                                $sBadge = $sectionBadgeClasses[$sTone] ?? $sectionBadgeClasses['slate'];
                                $sIconColor = $sectionBulletIconClasses[$sTone] ?? $sectionBulletIconClasses['slate'];
                            @endphp
                            <div x-show="matchesSection('{{ $secKey }}')" class="space-y-2">
                                <!-- Section Group Header -->
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg border text-[11px] font-extrabold uppercase tracking-wider {{ $sBadge }}">
                                        @if($secKey === 'added')
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        @elseif($secKey === 'changed')
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                        @elseif($secKey === 'fixed')
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        @elseif($secKey === 'security')
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                                        @else
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                        @endif
                                        <span>{{ $sMeta['label'] }}</span>
                                    </span>
                                    <div class="flex-1 h-px bg-slate-200/70 dark:bg-slate-800"></div>
                                </div>

                                <!-- Section Items -->
                                <ul class="space-y-1.5 pl-1">
                                    @foreach($secItems as $item)
                                        <li class="flex items-start gap-2 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                            <svg class="w-3.5 h-3.5 {{ $sIconColor }} shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                            </svg>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <!-- Empty Search / Filter State -->
            <div x-show="visibleVersions.length === 0" x-cloak class="py-10 text-center space-y-3">
                <div class="w-11 h-11 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Catatan versi tidak ditemukan</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tidak ada rilis yang cocok dengan kata kunci atau filter kategori saat ini.</p>
                </div>
                <button type="button"
                        @click="resetFilters()"
                        class="h-9 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-bold transition-colors cursor-pointer">
                    Reset Filter &amp; Pencarian
                </button>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-5 sm:px-6 py-3.5 bg-slate-50/70 dark:bg-slate-900 border-t border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-3 text-[11px] text-slate-500 dark:text-slate-400">
            <span x-text="'Menampilkan ' + visibleVersions.length + ' dari {{ count($releases) }} rilis • SIBIMA FASILKOM UNSUB'"></span>
            <button type="button"
                    @click="$dispatch('close-modal', 'changelog-modal')"
                    class="h-9 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-bold transition-colors cursor-pointer">
                Tutup
            </button>
        </div>
    </x-modal>
</div>
